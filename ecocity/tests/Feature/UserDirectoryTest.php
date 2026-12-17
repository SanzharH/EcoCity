<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
    }

    #[DataProvider('phoneQueries')]
    public function test_search_by_phone_in_any_format(string $format): void
    {
        $target = User::where('email', 'user05@ecocity.wsk')->firstOrFail();
        $digits = substr($target->phone, 2); // 10 цифр без +7
        $query = sprintf($format, substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6, 2), substr($digits, 8, 2));

        $this->actingAs($this->admin)->get('/users?q='.urlencode($query))
            ->assertOk()
            ->assertSee($target->email)
            ->assertDontSee('user06@ecocity.wsk');
    }

    public static function phoneQueries(): array
    {
        return [
            '+7 (701) 123-45-67' => ['+7 (%s) %s-%s-%s'],
            '87011234567' => ['8%s%s%s%s'],
            '7 701 123 45 67' => ['7 %s %s %s %s'],
            '+77011234567' => ['+7%s%s%s%s'],
        ];
    }

    public function test_filters_and_sorting(): void
    {
        $this->actingAs($this->admin)->get('/users?state=blocked')
            ->assertSee('user30@ecocity.wsk')
            ->assertDontSee('user01@ecocity.wsk');

        $this->actingAs($this->admin)->get('/users?team=without&state=active')
            ->assertSee('user29@ecocity.wsk')
            ->assertDontSee('user01@ecocity.wsk');

        $names = User::orderBy('name')->orderBy('id')->limit(3)->pluck('name')->all();
        $this->actingAs($this->admin)->get('/users?sort=name&dir=asc')->assertSeeInOrder($names);
    }

    public function test_csv_export_respects_filters_and_is_excel_friendly(): void
    {
        $response = $this->actingAs($this->admin)->get('/users/export.csv?state=blocked');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $lines = array_values(array_filter(explode("\n", substr($csv, 3))));
        $this->assertSame('Имя;Телефон;Email;Команда;Капитан;Статус;"Дата регистрации"', $lines[0]);
        $this->assertCount(1 + User::where('is_blocked', true)->count(), $lines);
        $this->assertStringContainsString('user30@ecocity.wsk', $csv);
        $this->assertStringContainsString('Заблокирован', $csv);
    }

    public function test_regular_user_gets_403(): void
    {
        $user = User::where('email', 'user01@ecocity.wsk')->firstOrFail();

        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/users/export.csv')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }
}
