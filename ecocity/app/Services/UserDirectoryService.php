<?php

namespace App\Services;

use App\Models\User;
use App\Support\Dates;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Выборка пользователей для таблицы администратора и её экспорт в CSV.
 * Таблица и экспорт строятся одним запросом с одинаковыми фильтрами и сортировкой.
 */
class UserDirectoryService
{
    /** @param  array{q: string|null, team: string|null, state: string|null, sort: string, dir: string}  $filters */
    public function query(array $filters): Builder
    {
        return User::query()
            ->with('activeMembership.team')
            ->when($filters['q'], fn (Builder $q, string $search) => $this->applySearch($q, $search))
            ->when($filters['team'] === 'with', fn (Builder $q) => $q->whereHas('activeMembership'))
            ->when($filters['team'] === 'without', fn (Builder $q) => $q->whereDoesntHave('activeMembership'))
            ->when($filters['state'] === 'active', fn (Builder $q) => $q->where('is_blocked', false))
            ->when($filters['state'] === 'blocked', fn (Builder $q) => $q->where('is_blocked', true))
            ->orderBy($filters['sort'], $filters['dir'])
            ->orderBy('id', $filters['dir']);
    }

    /**
     * Потоковая выгрузка: UTF-8 с BOM, разделитель «;», заголовки на русском —
     * корректно открывается в Microsoft Excel. Записи читаются порциями (lazy).
     */
    public function export(array $filters): StreamedResponse
    {
        $query = $this->query($filters);
        $filename = 'users-'.now(config('ecocity.display_timezone'))->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Имя', 'Телефон', 'Email', 'Команда', 'Капитан', 'Статус', 'Дата регистрации'], ';', '"', '');

            foreach ($query->lazy(500) as $user) {
                $team = $user->activeMembership?->team;

                fputcsv($out, [
                    $this->safeCell($user->name),
                    $user->phone_formatted,
                    $this->safeCell($user->email),
                    $this->safeCell($team?->name ?? ''),
                    $team !== null && $team->captain_id === $user->id ? 'Да' : '',
                    $user->is_blocked ? 'Заблокирован' : 'Активен',
                    Dates::format($user->created_at),
                ], ';', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Имя, email или телефон в любом формате. */
    private function applySearch(Builder $query, string $search): Builder
    {
        $like = '%'.addcslashes($search, '%_\\').'%';
        $digits = Phone::searchDigits($search);

        return $query->where(function (Builder $w) use ($like, $digits, $search) {
            $w->where('name', 'like', $like)
                ->orWhere('email', 'like', mb_strtolower($like));

            if (strlen($digits) >= 3) {
                $w->orWhere('phone', 'like', '%'.$digits.'%');

                // «8 701 …» или «+7 701 …» — первая цифра это код страны
                if (preg_match('/^\s*(\+?7|8)/', $search) === 1 && strlen($digits) > 1) {
                    $w->orWhere('phone', 'like', '+7'.substr(preg_replace('/\D+/', '', $search), 1).'%');
                }
            }
        });
    }

    /** Защита от CSV-инъекций: ячейка, начинающаяся с =, +, -, @, выводится как текст. */
    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
