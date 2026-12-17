<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Запись в журнал аудита. Пароли, токены и хеши в журнал не попадают.
 */
class AuditLogger
{
    /** Поля, которые никогда не записываются в журнал. */
    private const SENSITIVE = ['password', 'password_confirmation', 'current_password', 'remember_token', 'token', 'token_hash'];

    /**
     * @param  Model|array{0: string, 1: int|null}|null  $subject  модель или пара [тип, id]
     * @param  User|false|null  $actor  null — текущий пользователь, false — «Система»
     */
    public function log(
        string $action,
        Model|array|null $subject = null,
        array $old = [],
        array $new = [],
        User|false|null $actor = null,
    ): AuditLog {
        [$type, $id] = match (true) {
            $subject instanceof Model => [class_basename($subject), $subject->getKey()],
            is_array($subject) => [$subject[0], $subject[1] ?? null],
            default => [null, null],
        };

        $actor = $actor === null ? Auth::user() : ($actor ?: null);

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $id,
            'old_values' => $this->clean($old) ?: null,
            'new_values' => $this->clean($new) ?: null,
            'ip_address' => app()->runningInConsole() ? null : Request::ip(),
        ]);
    }

    /** Только изменившиеся поля модели: [старые, новые]. */
    public static function diff(Model $model): array
    {
        $changes = $model->getChanges();
        unset($changes['updated_at']);

        $old = [];
        foreach (array_keys($changes) as $key) {
            $old[$key] = $model->getOriginal($key);
        }

        return [$old, $changes];
    }

    private function clean(array $values): array
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::SENSITIVE, true) || str_contains((string) $key, 'password') || str_contains((string) $key, 'token')) {
                unset($values[$key]);

                continue;
            }
            if ($value instanceof \BackedEnum) {
                $values[$key] = $value->value;
            } elseif ($value instanceof \DateTimeInterface) {
                $values[$key] = $value->format('Y-m-d H:i:s');
            }
        }

        return $values;
    }
}
