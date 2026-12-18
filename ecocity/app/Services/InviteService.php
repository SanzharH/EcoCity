<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Ссылки-приглашения в команду (раздел 6.6). В БД хранится только SHA-256 хеш токена.
 */
class InviteService
{
    public const TOKEN_LENGTH = 48;

    public function __construct(
        private readonly TeamMembershipService $membership,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{invite: TeamInvite, url: string} полная ссылка возвращается один раз */
    public function create(Team $team, User $captain): array
    {
        // Криптографически стойкая строка (Str::random использует random_bytes)
        $token = Str::random(self::TOKEN_LENGTH);

        $invite = TeamInvite::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => TeamInvite::hashToken($token),
            'expires_at' => now()->addHours((int) config('ecocity.invite_ttl_hours')),
            'max_uses' => (int) config('ecocity.invite_max_uses'),
        ]);

        $this->audit->log('invite.created', $invite, new: ['team_id' => $team->id, 'expires_at' => $invite->expires_at]);

        return ['invite' => $invite, 'url' => route('invites.show', $token)];
    }

    public function revoke(TeamInvite $invite): void
    {
        if ($invite->revoked_at === null) {
            $invite->revoked_at = now();
            $invite->save();
            $this->audit->log('invite.revoked', $invite);
        }
    }

    /**
     * Действующее приглашение по токену. Недействительный, просроченный, отозванный или
     * исчерпанный токен — одно и то же сообщение и 404, причина не раскрывается.
     */
    public function findUsable(string $token): TeamInvite
    {
        $invite = TeamInvite::query()
            ->where('token_hash', TeamInvite::hashToken($token))
            ->with('team.captain')
            ->first();

        if ($invite === null || ! $invite->isUsable() || $invite->team->isDisbanded()) {
            throw new NotFoundHttpException(__('messages.invite_invalid'));
        }

        return $invite;
    }

    /**
     * Вступление по приглашению. Счётчик использований увеличивается атомарным UPDATE
     * с условием uses < max_uses: при одновременных переходах лимит не будет превышен.
     * Если вступление запрещено правилами, транзакция откатывается вместе со счётчиком.
     */
    public function accept(string $token, User $user): Team
    {
        $invite = $this->findUsable($token);

        return DB::transaction(function () use ($invite, $user) {
            $updated = TeamInvite::query()
                ->whereKey($invite->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->whereColumn('uses', '<', 'max_uses')
                ->increment('uses');

            if ($updated === 0) {
                throw new NotFoundHttpException(__('messages.invite_invalid'));
            }

            $this->membership->joinByInvite($user, $invite->team);

            return $invite->team;
        });
    }
}
