<?php

namespace Database\Seeders;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use Carbon\CarbonImmutable;
use Database\Seeders\Support\SeedClock;
use Illuminate\Database\Seeder;

class VolunteerApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $directions = Direction::all()->keyBy('slug');

        // 3 заявки «На рассмотрении» — старые первыми
        $this->create([
            'full_name' => 'Ербол Касенов',
            'email' => 'erbol.kassenov@example.kz',
            'phone' => '+7 (702) 555-12-34',
            'participation_format' => ParticipationFormat::Individual,
            'direction_id' => $directions[DirectionSeeder::PARKS]->id,
            'prefers_weekend' => true,
            'comment' => 'Хочу помогать в уборке парков по выходным.',
        ], SeedClock::days(-3));

        $this->create([
            'full_name' => 'Светлана Ким',
            'email' => 'svetlana.kim@example.kz',
            'phone' => '87075551235',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Листопад',
            'direction_id' => $directions[DirectionSeeder::GREENING]->id,
            'prefers_weekday_evening' => true,
            'prefers_weekend' => true,
            'comment' => 'Мои друзья уже в команде «Листопад», хочу к ним.',
        ], SeedClock::days(-2));

        $this->create([
            'full_name' => 'Нурлан Абенов',
            'email' => 'nurlan.abenov@example.kz',
            'phone' => '7 747 555 12 36',
            'participation_format' => ParticipationFormat::Team,
            'team_name' => 'Новые лица',
            'direction_id' => $directions[DirectionSeeder::STREETS]->id,
            'prefers_weekday_morning' => true,
        ], SeedClock::days(-1));

        // Одобренная заявка — из неё создан user29
        $user29 = User::where('email', 'user29@ecocity.wsk')->firstOrFail();
        $approved = $this->create([
            'full_name' => $user29->name,
            'email' => $user29->email,
            'phone' => $user29->phone,
            'participation_format' => ParticipationFormat::Individual,
            'direction_id' => $directions[DirectionSeeder::WATER]->id,
            'prefers_weekday_evening' => true,
            'prefers_weekend' => true,
            'comment' => 'Живу рядом с набережной, готова выходить на уборку берега.',
        ], SeedClock::days(-20));
        $approved->status = VolunteerApplicationStatus::Approved;
        $approved->reviewed_by = $admin->id;
        $approved->reviewed_at = SeedClock::days(-19);
        $approved->user_id = $user29->id;
        $approved->save();

        // Отклонённая заявка
        $rejected = $this->create([
            'full_name' => 'Игорь Сидоренко',
            'email' => 'igor.sidorenko@example.kz',
            'phone' => '+77775551237',
            'participation_format' => ParticipationFormat::Individual,
            'direction_id' => $directions[DirectionSeeder::STREETS]->id,
            'prefers_weekday_morning' => true,
            'comment' => 'Рекламирую свои услуги по вывозу мусора.',
        ], SeedClock::days(-10));
        $rejected->status = VolunteerApplicationStatus::Rejected;
        $rejected->reject_reason = 'Заявка содержит рекламу коммерческих услуг и не связана с волонтёрством.';
        $rejected->reviewed_by = $admin->id;
        $rejected->reviewed_at = SeedClock::days(-9);
        $rejected->save();
    }

    private function create(array $data, CarbonImmutable $createdAt): VolunteerApplication
    {
        $application = new VolunteerApplication($data + ['consented_at' => $createdAt]);
        $application->status = VolunteerApplicationStatus::Pending;
        $application->ip_address = '127.0.0.1';
        $application->created_at = $createdAt;
        $application->updated_at = $createdAt;
        $application->save();

        return $application;
    }
}
