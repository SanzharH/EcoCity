<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\Support\SeedClock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /** Имена user01…user30 (по порядку). */
    private const NAMES = [
        'Айгерим Касымова', 'Данияр Нурланов', 'Алия Сейткали', 'Тимур Абдрахманов', 'Мадина Жумабаева',
        'Ерлан Мухамедиев', 'Анна Кузнецова', 'Арман Ахметов', 'Сабина Есенова', 'Дмитрий Волков',
        'Жанар Омарова', 'Руслан Бекмуханов', 'Асель Темирбекова', 'Нурсултан Иманов', 'Екатерина Смирнова',
        'Бауыржан Сапаров', 'Динара Калиева', 'Ильяс Тулегенов', 'Камила Рахимова', 'Олжас Жаксылыков',
        'Мария Петренко', 'Азамат Исаев', 'Гульнара Ибраимова', 'Санжар Утепов', 'Диана Ли',
        'Максат Ермеков', 'Айжан Бейсенова', 'Алексей Морозов', 'Лаура Аманжолова', 'Кайрат Шаяхметов',
    ];

    /** Коды мобильных операторов Казахстана для реалистичных номеров. */
    private const OPERATOR_CODES = ['701', '702', '705', '707', '708', '747', '771', '775', '777', '778'];

    public function run(): void
    {
        // Один хеш на всех демо-пользователей — сидер быстрее, а пароль одинаковый по заданию
        $userPassword = Hash::make('userpass1');

        $this->createAdmin('admin@ecocity.wsk', 'Администратор EcoCity', 'adminpass', '+77010000001');
        $this->createAdmin('admin2@ecocity.wsk', 'Второй администратор', 'adminpass2', '+77010000002');

        foreach (self::NAMES as $index => $name) {
            $number = $index + 1;

            $user = new User([
                'name' => $name,
                'email' => sprintf('user%02d@ecocity.wsk', $number),
                'phone' => $this->phoneFor($number),
            ]);
            $user->password = $userPassword;
            // Регистрация «размазана» по последним двум месяцам
            $user->created_at = SeedClock::days(-90 + $number);
            $user->updated_at = $user->created_at;

            if ($number === 30) {
                $user->is_blocked = true;
                $user->blocked_reason = 'Нарушение правил сообщества';
                $user->blocked_at = SeedClock::days(-3);
            }

            $user->save();
        }
    }

    private function createAdmin(string $email, string $name, string $password, string $phone): void
    {
        $admin = new User(compact('email', 'name', 'password', 'phone'));
        $admin->role = UserRole::Admin;
        $admin->created_at = SeedClock::days(-120);
        $admin->save();
    }

    /** Детерминированный уникальный номер для userNN, например +77052417316. */
    private function phoneFor(int $number): string
    {
        $code = self::OPERATOR_CODES[$number % count(self::OPERATOR_CODES)];

        return sprintf('+7%s%03d%02d%02d', $code, 200 + $number * 7, ($number * 13) % 100, ($number * 29) % 100);
    }
}
