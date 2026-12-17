<?php

namespace Database\Seeders;

use App\Models\Direction;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public const PARKS = 'parks';

    public const WATER = 'water';

    public const STREETS = 'streets';

    public const GREENING = 'greening';

    public function run(): void
    {
        $directions = [
            [
                'slug' => self::PARKS,
                'name' => 'Уборка парков и скверов',
                'description' => 'Сбор мусора, уборка листвы и уход за зелёными зонами городских парков и скверов.',
                'placeholder_image' => 'event-park.jpg',
            ],
            [
                'slug' => self::WATER,
                'name' => 'Очистка берегов водоёмов',
                'description' => 'Очистка берегов рек, озёр и каналов от пластика и бытовых отходов.',
                'placeholder_image' => 'event-river.jpg',
            ],
            [
                'slug' => self::STREETS,
                'name' => 'Уборка городских улиц',
                'description' => 'Уборка дворов, улиц и общественных пространств вместе с жителями района.',
                'placeholder_image' => 'event-street.jpg',
            ],
            [
                'slug' => self::GREENING,
                'name' => 'Озеленение территорий',
                'description' => 'Высадка деревьев и кустарников, разбивка клумб и уход за молодыми насаждениями.',
                'placeholder_image' => 'event-greening.jpg',
            ],
        ];

        foreach ($directions as $order => $data) {
            Direction::create($data + ['sort_order' => $order + 1]);
        }
    }
}
