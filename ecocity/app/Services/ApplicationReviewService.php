<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Рассмотрение заявок волонтёров администратором (одобрение/отклонение).
 * Заявка блокируется на время транзакции (SELECT … FOR UPDATE), поэтому два администратора
 * не могут обработать её одновременно: второй получит «Заявка №… уже рассмотрена».
 */
class ApplicationReviewService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Создаёт пользователя с временным паролем, отправляет письмо и, если указана
     * существующая команда, подаёт от его имени заявку на вступление.
     *
     * @return array{user: User, team: Team|null, team_requested: bool}
     */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        $temporaryPassword = Str::password((int) config('ecocity.temporary_password_length'), symbols: false);

        return DB::transaction(function () use ($application, $admin, $temporaryPassword) {
            $application = $this->lockPending($application);

            if (User::where('email', $application->email)->exists()) {
                throw new BusinessRuleException(__('messages.application_user_exists', ['id' => $application->id]));
            }
            if (User::where('phone', $application->phone)->exists()) {
                throw new BusinessRuleException(__('messages.application_phone_exists', ['id' => $application->id]));
            }

            $user = new User([
                'name' => $application->full_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'password' => $temporaryPassword,
            ]);
            $user->must_change_password = true;
            $user->save();

            $application->status = VolunteerApplicationStatus::Approved;
            $application->user_id = $user->id;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->save();

            [$team, $requested] = $this->requestTeamMembership($application, $user);

            $this->audit->log('volunteer_application.approved', $application, ['status' => 'pending'], [
                'status' => 'approved',
                'user_id' => $user->id,
                'team_request' => $requested ? $team->name : null,
            ], $admin);

            // Временный пароль уходит только в письмо (задание очереди зашифровано)
            Mail::to($user->email)->queue(new VolunteerApprovedMail($user->name, $user->email, $temporaryPassword));

            return ['user' => $user, 'team' => $team, 'team_requested' => $requested];
        });
    }

    public function reject(VolunteerApplication $application, User $admin, string $reason): VolunteerApplication
    {
        return DB::transaction(function () use ($application, $admin, $reason) {
            $application = $this->lockPending($application);

            $application->status = VolunteerApplicationStatus::Rejected;
            $application->reject_reason = $reason;
            $application->reviewed_by = $admin->id;
            $application->reviewed_at = now();
            $application->save();

            $this->audit->log('volunteer_application.rejected', $application, ['status' => 'pending'], [
                'status' => 'rejected',
                'reject_reason' => $reason,
            ], $admin);

            Mail::to($application->email)->queue(new VolunteerRejectedMail($application->full_name, $application->id, $reason));

            return $application;
        });
    }

    /** Повторно блокирует заявку в БД и проверяет, что она всё ещё на рассмотрении. */
    private function lockPending(VolunteerApplication $application): VolunteerApplication
    {
        $locked = VolunteerApplication::query()->lockForUpdate()->findOrFail($application->id);

        if ($locked->status !== VolunteerApplicationStatus::Pending) {
            throw new BusinessRuleException(__('messages.application_already_reviewed', ['id' => $locked->id]));
        }

        return $locked;
    }

    /**
     * Формат «в составе команды»: ищем активную команду с таким названием
     * (без учёта регистра и лишних пробелов) и подаём заявку на вступление.
     *
     * @return array{0: Team|null, 1: bool}
     */
    private function requestTeamMembership(VolunteerApplication $application, User $user): array
    {
        if ($application->participation_format !== ParticipationFormat::Team || blank($application->team_name)) {
            return [null, false];
        }

        $team = Team::query()
            ->whereNull('disbanded_at')
            ->where('name_key', Team::normalizeName($application->team_name))
            ->with('captain')
            ->first();

        if ($team === null) {
            return [null, false];
        }

        $request = new TeamJoinRequest([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'message' => 'Заявка создана автоматически по одобренной заявке волонтёра №'.$application->id.'.',
        ]);
        $request->status = JoinRequestStatus::Pending;
        $request->save();

        $team->captain?->notify(new PlatformNotification(
            'join_request.created',
            'Новая заявка на вступление в команду «'.$team->name.'» от '.$user->name.'.',
            url('/teams/'.$team->id),
        ));

        return [$team, true];
    }
}
