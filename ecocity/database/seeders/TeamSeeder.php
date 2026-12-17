<?php

namespace Database\Seeders;

use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Support\SeedClock;
use Illuminate\Database\Seeder;

class TeamSeeder extends Seeder
{
    /** Открытые токены демо-приглашений (в БД попадает только их SHA-256). */
    public const ACTIVE_INVITE_TOKEN = 'TESTINVITE0000000000000000000000000000001';

    public const EXPIRED_INVITE_TOKEN = 'TESTINVITE0000000000000000000000000000002';

    public function run(): void
    {
        $users = User::query()->where('email', 'like', 'user%')->get()->keyBy('email');
        $u = fn (int $n): User => $users[sprintf('user%02d@ecocity.wsk', $n)];

        // Зелёный патруль: user05 вступил в D−10, остальные — в D−40
        $green = $this->createTeam('Зелёный патруль', 'Убираем парки и скверы каждые выходные. Новичкам всегда рады!', $u(1), -45);
        foreach (range(1, 4) as $n) {
            $this->addMember($green, $u($n), SeedClock::days(-40));
        }
        $this->addMember($green, $u(5), SeedClock::days(-10));

        $shore = $this->createTeam('Чистый берег', 'Команда, которая очищает берега Есиля и городских прудов от пластика.', $u(6), -50);
        foreach (range(6, 12) as $n) {
            $this->addMember($shore, $u($n), SeedClock::days(-48));
        }

        $desant = $this->createTeam('Эко-десант', 'Выезжаем туда, где нужна помощь: от дворов до набережных.', $u(13), -60);
        foreach (range(13, 20) as $n) {
            $this->addMember($desant, $u($n), SeedClock::days(-55));
        }

        $leaf = $this->createTeam('Листопад', 'Сажаем деревья и ухаживаем за молодыми саженцами.', $u(21), -35);
        foreach (range(21, 23) as $n) {
            $this->addMember($leaf, $u($n), SeedClock::days(-30));
        }

        $gardeners = $this->createTeam('Городские садовники', 'Разбиваем клумбы и озеленяем дворы.', $u(24), -25);
        foreach (range(24, 25) as $n) {
            $this->addMember($gardeners, $u($n), SeedClock::days(-20));
        }

        $solo = $this->createTeam('Одиночка', 'Пока нас один, но мы ищем единомышленников.', $u(26), -15);
        $this->addMember($solo, $u(26), SeedClock::days(-15));

        // Старая гвардия: расформирована в D−30, ранее в ней состоял user27
        $oldGuard = $this->createTeam('Старая гвардия', 'Одна из первых команд EcoCity.', null, -100);
        $oldGuard->disbanded_at = SeedClock::days(-30);
        $oldGuard->save();
        $membership = $this->addMember($oldGuard, $u(27), SeedClock::days(-95));
        $membership->left_at = SeedClock::days(-30);
        $membership->leave_reason = MembershipEndReason::TeamDisbanded;
        $membership->save();

        // Заявки на рассмотрении
        $this->createRequest($leaf, $u(27), JoinRequestStatus::Pending, SeedClock::hours(-30));
        $this->createRequest($green, $u(28), JoinRequestStatus::Pending, SeedClock::hours(-20));
        $this->createRequest($desant, $u(28), JoinRequestStatus::Pending, SeedClock::hours(-19));

        // Отклонённая заявка user29 → «Чистый берег» в D−2 ч (повторная подача ещё недоступна)
        $rejected = $this->createRequest($shore, $u(29), JoinRequestStatus::Rejected, SeedClock::days(-1));
        $rejected->review_comment = 'Сейчас команда укомплектована, попробуйте позже.';
        $rejected->reviewed_by = $u(6)->id;
        $rejected->reviewed_at = SeedClock::hours(-2);
        $rejected->save();

        // Приглашения «Чистого берега»: активное (0 из 5) и просроченное
        $this->createInvite($shore, $u(6), self::ACTIVE_INVITE_TOKEN, SeedClock::now(), SeedClock::hours(config('ecocity.invite_ttl_hours')));
        $this->createInvite($shore, $u(6), self::EXPIRED_INVITE_TOKEN, SeedClock::days(-5), SeedClock::days(-2));
    }

    private function createTeam(string $name, string $description, ?User $captain, int $createdDaysAgo): Team
    {
        $team = new Team(['name' => $name, 'description' => $description]);
        $team->captain_id = $captain?->id;
        $team->created_at = SeedClock::days($createdDaysAgo);
        $team->updated_at = $team->created_at;
        $team->save();

        return $team;
    }

    private function addMember(Team $team, User $user, CarbonImmutable $joinedAt): TeamMember
    {
        $member = new TeamMember([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'joined_at' => $joinedAt,
        ]);
        $member->created_at = $joinedAt;
        $member->updated_at = $joinedAt;
        $member->save();

        return $member;
    }

    private function createRequest(Team $team, User $user, JoinRequestStatus $status, CarbonImmutable $createdAt): TeamJoinRequest
    {
        $request = new TeamJoinRequest(['team_id' => $team->id, 'user_id' => $user->id]);
        $request->status = $status;
        $request->created_at = $createdAt;
        $request->updated_at = $createdAt;
        $request->save();

        return $request;
    }

    private function createInvite(Team $team, User $creator, string $token, CarbonImmutable $createdAt, CarbonImmutable $expiresAt): void
    {
        $invite = new TeamInvite([
            'team_id' => $team->id,
            'created_by' => $creator->id,
            'token_hash' => TeamInvite::hashToken($token),
            'expires_at' => $expiresAt,
            'max_uses' => config('ecocity.invite_max_uses'),
        ]);
        $invite->created_at = $createdAt;
        $invite->updated_at = $createdAt;
        $invite->save();
    }
}
