<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Support\Dates;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Команды и членство (модуль C): создание, заявки, вступление, выход, исключение,
 * капитанство, расформирование и блокировка пользователя.
 * Любое изменение состава проходит проверки раздела 8.4 (RosterService) в одной транзакции.
 */
class TeamMembershipService
{
    public function __construct(
        private readonly RosterService $roster,
        private readonly WaitlistService $waitlist,
        private readonly AuditLogger $audit,
    ) {}

    /* ---------------------------------------------------------------- Команда */

    public function createTeam(User $user, array $data): Team
    {
        return $this->transaction(function () use ($user, $data) {
            $this->lockUser($user);
            $this->assertCanJoinAnyTeam($user);

            $team = new Team($data);
            $team->captain_id = $user->id;
            $team->save();

            $this->addMember($team, $user);
            $this->audit->log('team.created', $team, new: ['name' => $team->name]);

            return $team;
        });
    }

    public function updateTeam(Team $team, array $data): Team
    {
        return $this->transaction(function () use ($team, $data) {
            $team->fill($data);
            $team->save();

            [$old, $new] = AuditLogger::diff($team);
            if ($new !== []) {
                $this->audit->log('team.updated', $team, $old, $new);
            }

            return $team;
        });
    }

    /* ---------------------------------------------------------------- Заявки */

    public function submitRequest(User $user, Team $team, ?string $message): TeamJoinRequest
    {
        return $this->transaction(function () use ($user, $team, $message) {
            $this->lockUser($user);
            $team = $this->lockTeam($team);
            $this->assertCanJoinAnyTeam($user);
            $this->assertTeamActive($team);

            $last = TeamJoinRequest::query()->where('team_id', $team->id)->where('user_id', $user->id)->latest('id')->first();

            if ($last?->status === JoinRequestStatus::Pending) {
                throw new BusinessRuleException(__('messages.request_already_pending', ['team' => $team->name]));
            }

            if ($last?->status === JoinRequestStatus::Rejected) {
                $allowedAt = $last->reviewed_at->copy()->addHours((int) config('ecocity.reapply_cooldown_hours'));
                if ($allowedAt->isFuture()) {
                    throw new BusinessRuleException(__('messages.reapply_cooldown', [
                        'team' => $team->name,
                        'datetime' => Dates::format($allowedAt),
                    ]));
                }
            }

            $this->assertTeamNotFull($team);

            $request = new TeamJoinRequest(['team_id' => $team->id, 'user_id' => $user->id, 'message' => $message]);
            $request->status = JoinRequestStatus::Pending;
            $request->save();

            $team->captain?->notify(new PlatformNotification(
                'join_request.created',
                'Новая заявка на вступление в команду «'.$team->name.'» от '.$user->name.'.',
                url('/teams/'.$team->id),
            ));
            $this->audit->log('join_request.created', $request, new: ['team_id' => $team->id]);

            return $request;
        });
    }

    public function withdrawRequest(TeamJoinRequest $request): void
    {
        $this->transaction(function () use ($request) {
            $request = $this->lockPendingRequest($request);
            $request->status = JoinRequestStatus::Withdrawn;
            $request->save();

            $this->audit->log('join_request.withdrawn', $request, ['status' => 'pending'], ['status' => 'withdrawn']);
        });
    }

    public function approveRequest(TeamJoinRequest $request, User $captain, ?string $comment = null): void
    {
        $this->transaction(function () use ($request, $captain, $comment) {
            $request = $this->lockPendingRequest($request);
            $user = $this->lockUser($request->user);
            $team = $this->lockTeam($request->team);

            $this->assertTeamActive($team);
            $this->assertCanJoinAnyTeam($user);
            $this->assertTeamNotFull($team);

            $this->roster->change($team, +1, fn () => $this->addMember($team, $user));

            $request->status = JoinRequestStatus::Approved;
            $request->review_comment = $comment;
            $request->reviewed_by = $captain->id;
            $request->reviewed_at = now();
            $request->save();

            $user->notify(new PlatformNotification(
                'join_request.approved',
                'Ваша заявка в команду «'.$team->name.'» одобрена. Добро пожаловать в команду!',
                url('/teams/'.$team->id),
            ));
            $this->audit->log('join_request.approved', $request, ['status' => 'pending'], ['status' => 'approved', 'user_id' => $user->id]);
        });
    }

    public function rejectRequest(TeamJoinRequest $request, User $captain, ?string $comment = null): void
    {
        $this->transaction(function () use ($request, $captain, $comment) {
            $request = $this->lockPendingRequest($request);

            $request->status = JoinRequestStatus::Rejected;
            $request->review_comment = $comment;
            $request->reviewed_by = $captain->id;
            $request->reviewed_at = now();
            $request->save();

            $team = $request->team;
            $text = 'Ваша заявка в команду «'.$team->name.'» отклонена.'.($comment ? ' Комментарий капитана: '.$comment : '');
            $request->user->notify(new PlatformNotification('join_request.rejected', $text, url('/teams/'.$team->id)));
            $this->audit->log('join_request.rejected', $request, ['status' => 'pending'], ['status' => 'rejected']);
        });
    }

    /* ---------------------------------------------------------------- Вступление по приглашению */

    /** Вызывается из InviteService внутри его транзакции (после атомарного учёта использования). */
    public function joinByInvite(User $user, Team $team): void
    {
        $this->lockUser($user);
        $team = $this->lockTeam($team);

        $this->assertTeamActive($team);
        $this->assertCanJoinAnyTeam($user);
        $this->assertTeamNotFull($team);

        $this->roster->change($team, +1, fn () => $this->addMember($team, $user));

        $team->captain?->notify(new PlatformNotification(
            'team.member_joined',
            $user->name.' вступил(а) в команду «'.$team->name.'» по приглашению.',
            url('/teams/'.$team->id),
        ));
        $this->audit->log('team.joined_by_invite', $team, new: ['user_id' => $user->id]);
    }

    /* ---------------------------------------------------------------- Выход и исключение */

    /** Пользователь покидает команду сам. Единственный участник-капитан — команда расформировывается. */
    public function leave(User $user): Team
    {
        return $this->transaction(function () use ($user) {
            $this->lockUser($user);
            $membership = $this->activeMembershipOf($user);
            $team = $this->lockTeam($membership->team);

            if ($team->captain_id === $user->id) {
                if ($team->activeMemberships()->count() > 1) {
                    throw new BusinessRuleException(__('messages.captain_cannot_leave'));
                }

                $this->disband($team, MembershipEndReason::TeamDisbanded);

                return $team;
            }

            $this->roster->change($team, -1, fn () => $this->closeMembership($membership, MembershipEndReason::Left));
            $this->audit->log('team.left', $team, new: ['user_id' => $user->id]);

            return $team;
        });
    }

    /** Исключение участника капитаном или администратором. */
    public function removeMember(Team $team, User $member, User $actor): void
    {
        $this->transaction(function () use ($team, $member, $actor) {
            $team = $this->lockTeam($team);
            $this->lockUser($member);

            if ($member->id === $team->captain_id) {
                throw new BusinessRuleException(__('messages.cannot_remove_captain'));
            }

            $membership = $team->activeMemberships()->where('user_id', $member->id)->first()
                ?? throw new BusinessRuleException(__('messages.not_team_member', ['name' => $member->name, 'team' => $team->name]));

            $reason = $actor->isAdmin() ? MembershipEndReason::RemovedByAdmin : MembershipEndReason::RemovedByCaptain;

            $this->roster->change($team, -1, fn () => $this->closeMembership($membership, $reason));

            $member->notify(new PlatformNotification(
                'team.member_removed',
                'Вы исключены из команды «'.$team->name.'».',
                url('/teams/'.$team->id),
            ));
            $this->audit->log('team.member_removed', $team, new: ['user_id' => $member->id, 'reason' => $reason->value]);
        });
    }

    /** Передача капитанства участнику своей команды (пароль проверяет Form Request). */
    public function transferCaptaincy(Team $team, User $newCaptain): void
    {
        $this->transaction(function () use ($team, $newCaptain) {
            $team = $this->lockTeam($team);

            if (! $team->activeMemberships()->where('user_id', $newCaptain->id)->exists() || $newCaptain->id === $team->captain_id) {
                throw new BusinessRuleException(__('messages.not_team_member', ['name' => $newCaptain->name, 'team' => $team->name]));
            }

            $old = $team->captain_id;
            $team->captain_id = $newCaptain->id;
            $team->save();

            $newCaptain->notify(new PlatformNotification(
                'team.captain_assigned',
                'Вам переданы права капитана команды «'.$team->name.'».',
                url('/teams/'.$team->id),
            ));
            $this->audit->log('team.captain_transferred', $team, ['captain_id' => $old], ['captain_id' => $newCaptain->id]);
        });
    }

    /* ---------------------------------------------------------------- Блокировка */

    /**
     * Блокировка пользователя администратором: пользователь исключается из команды
     * по обычным правилам; капитан с другими участниками — блокировка не выполняется.
     */
    public function block(User $user, User $admin, string $reason): void
    {
        $this->transaction(function () use ($user, $admin, $reason) {
            $user = $this->lockUser($user);

            if ($user->isAdmin()) {
                throw new BusinessRuleException(__('messages.cannot_block_admin'));
            }
            if ($user->is_blocked) {
                return;
            }

            $membership = $user->activeMembership()->first();

            if ($membership !== null) {
                $team = $this->lockTeam($membership->team);

                if ($team->captain_id === $user->id) {
                    if ($team->activeMemberships()->count() > 1) {
                        throw new BusinessRuleException(__('messages.block_captain', ['team' => $team->name]));
                    }
                    $this->disband($team, MembershipEndReason::Blocked);
                } else {
                    $this->roster->change($team, -1, fn () => $this->closeMembership($membership, MembershipEndReason::Blocked));
                }
            }

            // Заявки заблокированного пользователя на рассмотрении больше не актуальны
            $this->annulPendingRequestsOf($user);

            $user->is_blocked = true;
            $user->blocked_reason = $reason;
            $user->blocked_at = now();
            $user->save();

            $this->audit->log('user.blocked', $user, ['is_blocked' => false], ['is_blocked' => true, 'blocked_reason' => $reason], $admin);
        });
    }

    public function unblock(User $user, User $admin): void
    {
        $this->transaction(function () use ($user, $admin) {
            $user = $this->lockUser($user);
            $user->is_blocked = false;
            $user->blocked_reason = null;
            $user->blocked_at = null;
            $user->save();

            $this->audit->log('user.unblocked', $user, ['is_blocked' => true], ['is_blocked' => false], $admin);
        });
    }

    /* ---------------------------------------------------------------- Расформирование */

    /**
     * Расформирование команды, в которой остался один участник: регистрации на мероприятия
     * с открытой регистрацией отменяются (с обработкой листа ожидания), заявки аннулируются,
     * приглашения отзываются. Подтверждённая регистрация на закрытое мероприятие — отказ.
     */
    private function disband(Team $team, MembershipEndReason $reason): void
    {
        $registrations = $this->roster->lockActiveRegistrations($team);

        foreach ($registrations as $registration) {
            $event = $registration->event;
            if (! in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)
                && $registration->status === RegistrationStatus::Confirmed
                && $event->isRegistrationClosedForChanges()) {
                throw new BusinessRuleException(__('messages.roster_registration_closed', ['event' => $event->title]));
            }
        }

        foreach ($registrations as $registration) {
            $event = $registration->event;
            if (in_array($event->status, [EventStatus::Completed, EventStatus::Cancelled], true)) {
                continue;
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;
            $this->endRegistration($registration, RegistrationStatus::CancelledByTeam, 'Команда расформирована');

            if ($wasConfirmed) {
                $this->waitlist->process($event);
            }
        }

        $team->joinRequests()->where('status', JoinRequestStatus::Pending)->update(['status' => JoinRequestStatus::Annulled]);
        $team->invites()->whereNull('revoked_at')->update(['revoked_at' => now()]);

        foreach ($team->activeMemberships()->get() as $membership) {
            $this->closeMembership($membership, $reason === MembershipEndReason::Blocked ? $reason : MembershipEndReason::TeamDisbanded);
        }

        $team->disbanded_at = now();
        $team->save();

        $this->audit->log('team.disbanded', $team, new: ['reason' => $reason->value]);
    }

    private function endRegistration(EventRegistration $registration, RegistrationStatus $status, string $reason): void
    {
        $registration->status = $status;
        $registration->ended_at = now();
        $registration->end_reason = $reason;
        $registration->ended_by = auth()->id();
        $registration->save();
    }

    /* ---------------------------------------------------------------- Вспомогательное */

    private function addMember(Team $team, User $user): TeamMember
    {
        try {
            $membership = TeamMember::create(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
        } catch (QueryException $e) {
            // Уникальный индекс active_user_id: пользователь уже состоит в другой команде
            throw new BusinessRuleException(__('messages.already_in_team', ['team' => $user->currentTeam()?->name ?? '']), previous: $e);
        }

        // При вступлении все остальные заявки пользователя на рассмотрении аннулируются
        $this->annulPendingRequestsOf($user, exceptTeamId: $team->id);

        return $membership;
    }

    private function closeMembership(TeamMember $membership, MembershipEndReason $reason): void
    {
        $membership->left_at = now();
        $membership->leave_reason = $reason;
        $membership->save();
    }

    private function annulPendingRequestsOf(User $user, ?int $exceptTeamId = null): void
    {
        TeamJoinRequest::query()
            ->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending)
            ->when($exceptTeamId, fn ($q) => $q->where('team_id', '!=', $exceptTeamId))
            ->update(['status' => JoinRequestStatus::Annulled, 'updated_at' => now()]);
    }

    private function assertCanJoinAnyTeam(User $user): void
    {
        if ($user->isAdmin()) {
            throw new BusinessRuleException(__('messages.admin_cannot_join'));
        }

        $current = $user->activeMembership()->with('team')->first();
        if ($current !== null) {
            throw new BusinessRuleException(__('messages.already_in_team', ['team' => $current->team->name]));
        }
    }

    private function assertTeamActive(Team $team): void
    {
        if ($team->isDisbanded()) {
            throw new BusinessRuleException(__('messages.team_disbanded', ['team' => $team->name]));
        }
    }

    private function assertTeamNotFull(Team $team): void
    {
        $max = (int) config('ecocity.max_team_size');

        if ($team->activeMemberships()->count() >= $max) {
            throw new BusinessRuleException(__('messages.team_full', ['team' => $team->name, 'max' => $max]));
        }
    }

    private function activeMembershipOf(User $user): TeamMember
    {
        return $user->activeMembership()->with('team')->first()
            ?? throw new BusinessRuleException(__('messages.not_in_any_team'));
    }

    private function lockPendingRequest(TeamJoinRequest $request): TeamJoinRequest
    {
        $locked = TeamJoinRequest::query()->with(['team', 'user'])->lockForUpdate()->findOrFail($request->id);

        if ($locked->status !== JoinRequestStatus::Pending) {
            throw new BusinessRuleException(__('messages.request_not_pending'));
        }

        return $locked;
    }

    private function lockTeam(Team $team): Team
    {
        return Team::query()->lockForUpdate()->findOrFail($team->id);
    }

    private function lockUser(User $user): User
    {
        return User::query()->lockForUpdate()->findOrFail($user->id);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
