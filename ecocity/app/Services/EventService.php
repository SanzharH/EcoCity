<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Support\Dates;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Создание, редактирование и удаление мероприятий (раздел 7.6).
 */
class EventService
{
    /** Поля, которые нельзя менять в статусах «Регистрация закрыта», «Завершено», «Отменено». */
    private const LOCKED_FIELDS = ['starts_at', 'ends_at', 'max_participants'];

    /** Изменение этих полей — повод уведомить участников подтверждённых команд (раздел 9.1). */
    private const NOTIFY_FIELDS = ['starts_at', 'ends_at', 'address'];

    public function __construct(
        private readonly EventImageService $images,
        private readonly WaitlistService $waitlist,
        private readonly RegistrationRules $rules,
        private readonly AuditLogger $audit,
    ) {}

    public function create(array $data, ?UploadedFile $image, User $actor): Event
    {
        $imageName = $image ? $this->images->store($image) : null;

        try {
            return DB::transaction(function () use ($data, $imageName, $actor) {
                $event = new Event($data);
                $event->status = EventStatus::Draft;
                $event->image = $imageName;
                $event->version = 1;
                $event->created_by = $actor->id;
                $event->save();

                $this->audit->log('event.created', $event, new: ['title' => $event->title, 'status' => EventStatus::Draft->value]);

                return $event;
            });
        } catch (\Throwable $e) {
            // Транзакция откатилась — новые файлы не нужны
            $this->images->delete($imageName);
            throw $e;
        }
    }

    /**
     * Сохранение формы редактирования. $version — версия записи на момент открытия формы:
     * если с тех пор мероприятие изменилось, ничего не сохраняется (оптимистическая блокировка).
     */
    public function update(Event $event, array $data, int $version, ?UploadedFile $image, bool $removeImage): Event
    {
        $newImage = $image ? $this->images->store($image) : null;
        $oldImage = null;

        try {
            $event = DB::transaction(function () use ($event, $data, $version, $newImage, $removeImage, &$oldImage) {
                /** @var Event $locked */
                $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

                if ($locked->version !== $version) {
                    throw new BusinessRuleException(__('messages.optimistic_lock'));
                }

                $oldMax = $locked->max_participants;
                $locked->fill($data);
                $this->assertEditable($locked);

                if ($newImage !== null || $removeImage) {
                    $oldImage = $locked->image;
                    $locked->image = $newImage;
                }

                if (! $locked->isDirty()) {
                    return $locked;
                }

                $notify = $locked->status !== EventStatus::Draft && $locked->isDirty(self::NOTIFY_FIELDS);
                $old = array_intersect_key($locked->getOriginal(), $locked->getDirty());
                $new = $locked->getDirty();

                $locked->version++;
                $locked->save();

                $this->audit->log('event.updated', $locked, $old, $new);

                // Лимит увеличен при открытой регистрации — освободились места для листа ожидания
                if ($locked->status === EventStatus::RegistrationOpen && $locked->max_participants > $oldMax) {
                    $this->waitlist->process($locked);
                }

                if ($notify) {
                    $this->notifyScheduleChanged($locked);
                }

                return $locked;
            });
        } catch (\Throwable $e) {
            $this->images->delete($newImage);
            throw $e;
        }

        // Старые файлы удаляются только после успешной фиксации
        $this->images->delete($oldImage);

        return $event;
    }

    public function delete(Event $event): void
    {
        $image = DB::transaction(function () use ($event) {
            /** @var Event $locked */
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== EventStatus::Draft) {
                throw new BusinessRuleException(__('messages.event_delete_not_draft'));
            }

            $this->audit->log('event.deleted', $locked, ['title' => $locked->title]);
            $locked->delete();

            return $locked->image;
        });

        $this->images->delete($image);
    }

    /** Ограничения редактирования по статусу (раздел 7.6). */
    private function assertEditable(Event $event): void
    {
        $locked = [EventStatus::RegistrationClosed, EventStatus::Completed, EventStatus::Cancelled];

        if (in_array($event->status, $locked, true) && $event->isDirty(self::LOCKED_FIELDS)) {
            $message = __('messages.event_locked_fields', ['status' => $event->status->label()]);
            throw ValidationException::withMessages(array_fill_keys(
                array_keys(array_intersect_key($event->getDirty(), array_flip(self::LOCKED_FIELDS))),
                $message,
            ));
        }

        if (in_array($event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
            $occupied = $this->rules->occupiedSeats($event);
            if ($event->max_participants < $occupied) {
                throw ValidationException::withMessages([
                    'max_participants' => __('messages.event_limit_below_occupied', ['occupied' => $occupied]),
                ]);
            }
        }
    }

    private function notifyScheduleChanged(Event $event): void
    {
        $registrations = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed)
            ->with('team.activeMemberships.user')
            ->get();

        $message = 'Изменены дата, время или адрес мероприятия «'.$event->title.'»: '
            .Dates::format($event->starts_at).'–'.Dates::format($event->ends_at, 'H:i').', '.$event->address.'.';

        foreach ($registrations as $registration) {
            foreach ($registration->team->activeMemberships as $membership) {
                $membership->user->notify(new PlatformNotification('event.changed', $message, url('/events/'.$event->id)));
            }
        }
    }
}
