<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Нагрузочные данные (раздел 11.2): 2000 пользователей, 300 команд, 200 мероприятий
 * с регистрациями. По умолчанию не вызывается; запуск поверх демонстрационных данных:
 *   php artisan db:seed --class=LoadTestSeeder
 *
 * Записи вставляются пачками напрямую в таблицы (без моделей и событий) — быстро.
 * Мероприятия идут по одному в день, поэтому пересечений по времени нет.
 */
class LoadTestSeeder extends Seeder
{
    private const USERS = 2000;

    private const TEAMS = 300;

    private const EVENTS = 200;

    private const CHUNK = 500;

    public function run(): void
    {
        mt_srand(2026);
        $now = now()->utc()->startOfMinute();
        $password = Hash::make('loadpass1');

        // Пользователи
        $firstUserId = (int) DB::table('users')->max('id') + 1;
        $users = [];
        for ($i = 0; $i < self::USERS; $i++) {
            $users[] = [
                'id' => $firstUserId + $i,
                'name' => 'Волонтёр Нагрузочный '.($i + 1),
                'email' => sprintf('load%04d@ecocity.test', $i + 1),
                'phone' => sprintf('+7708%07d', $i + 1),
                'password' => $password,
                'role' => 'user',
                'is_blocked' => false,
                'must_change_password' => false,
                'created_at' => $now->copy()->subDays(mt_rand(1, 365)),
                'updated_at' => $now,
            ];
        }
        $this->insert('users', $users);

        // Команды по 2–8 человек; капитан — первый участник
        $firstTeamId = (int) DB::table('teams')->max('id') + 1;
        $teams = [];
        $members = [];
        $teamMembers = [];
        $cursor = 0;
        for ($t = 0; $t < self::TEAMS; $t++) {
            $size = 2 + ($t % 7);
            $ids = range($firstUserId + $cursor, $firstUserId + $cursor + $size - 1);
            $cursor += $size;
            $teamId = $firstTeamId + $t;
            $teamMembers[$teamId] = $ids;

            $teams[] = [
                'id' => $teamId,
                'name' => 'Нагрузка '.($t + 1),
                'description' => 'Команда для нагрузочного тестирования.',
                'captain_id' => $ids[0],
                'created_at' => $now->copy()->subDays(200),
                'updated_at' => $now,
            ];
            foreach ($ids as $userId) {
                $members[] = [
                    'team_id' => $teamId,
                    'user_id' => $userId,
                    'joined_at' => $now->copy()->subDays(190),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        $this->insert('teams', $teams);
        $this->insert('team_members', $members);

        // Мероприятия: по одному в день, половина прошедшие (завершены), половина предстоящие
        $directionIds = DB::table('directions')->pluck('id')->all();
        $adminId = DB::table('users')->where('role', 'admin')->value('id');
        $firstEventId = (int) DB::table('events')->max('id') + 1;
        $firstRegId = (int) DB::table('event_registrations')->max('id') + 1;
        $events = [];
        $registrations = [];
        $snapshot = [];
        $teamIds = array_keys($teamMembers);

        for ($e = 0; $e < self::EVENTS; $e++) {
            $eventId = $firstEventId + $e;
            $dayOffset = $e - self::EVENTS / 2;          // −100 … +99 дней
            $start = $now->copy()->addDays($dayOffset)->setTime(5, 0); // 10:00 по Астане
            $past = $dayOffset < 0;
            $max = 20 + ($e % 9) * 10;

            $events[] = [
                'id' => $eventId,
                'direction_id' => $directionIds[$e % count($directionIds)],
                'title' => 'Нагрузочное мероприятие '.($e + 1),
                'description' => str_repeat('Описание мероприятия для нагрузочного тестирования. ', 3),
                'starts_at' => $start,
                'ends_at' => $start->copy()->addHours(4),
                'address' => 'г. Астана, тестовая площадка '.($e + 1),
                'max_participants' => $max,
                'registration_starts_at' => $start->copy()->subDays(30),
                'registration_ends_at' => $start->copy()->subDay(),
                'status' => $past ? 'completed' : 'registration_open',
                'version' => 1,
                'created_by' => $adminId,
                'created_at' => $start->copy()->subDays(31),
                'updated_at' => $now,
            ];

            // Подтверждённые регистрации, пока хватает мест
            $occupied = 0;
            shuffle($teamIds);
            foreach (array_slice($teamIds, 0, 15) as $teamId) {
                $size = count($teamMembers[$teamId]);
                if ($occupied + $size > $max) {
                    continue;
                }
                $occupied += $size;
                $regId = $firstRegId + count($registrations);
                $registrations[] = [
                    'id' => $regId,
                    'event_id' => $eventId,
                    'team_id' => $teamId,
                    'status' => 'confirmed',
                    'team_size' => $size,
                    'confirmed_at' => $start->copy()->subDays(10),
                    'created_at' => $start->copy()->subDays(10),
                    'updated_at' => $now,
                ];
                foreach ($teamMembers[$teamId] as $userId) {
                    $snapshot[] = [
                        'registration_id' => $regId,
                        'user_id' => $userId,
                        'attended' => $past ? mt_rand(0, 9) < 8 : null,
                        'attendance_marked_at' => $past ? $start->copy()->addDay() : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        $this->insert('events', $events);
        $this->insert('event_status_changes', array_map(fn ($event) => [
            'event_id' => $event['id'],
            'from_status' => null,
            'to_status' => 'draft',
            'changed_by' => $adminId,
            'comment' => 'Нагрузочные данные',
            'created_at' => $event['created_at'],
        ], $events));
        $this->insert('event_registrations', $registrations);
        $this->insert('registration_members', $snapshot);

        // После массовой вставки обновляем статистику индексов, иначе оптимизатор MySQL
        // может выбрать полный перебор вместо индексов в коррелированных подзапросах
        foreach (['users', 'teams', 'team_members', 'events', 'event_registrations', 'registration_members'] as $table) {
            DB::statement("ANALYZE TABLE {$table}");
        }

        $this->command?->info(sprintf(
            'Создано: пользователей %d, команд %d, мероприятий %d, регистраций %d, записей состава %d.',
            count($users), count($teams), count($events), count($registrations), count($snapshot),
        ));
    }

    private function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
