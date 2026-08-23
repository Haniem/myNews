<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\City;
use App\Models\Publication;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_field_errors_in_unified_format(): void
    {
        $this->postJson('/api/v1/auth/login', [])->assertUnprocessable()->assertJsonPath('message', 'Проверьте правильность заполнения формы.')->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_profile_returns_errors_for_invalid_contacts_and_avatar(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/profile', ['name' => 'A', 'phone' => 'телефон', 'telegram' => '@x', 'website' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'phone', 'telegram', 'website']);
    }

    public function test_publication_returns_errors_for_empty_and_short_content(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/publications', ['type' => 'news', 'title' => 'Нет', 'body' => 'Коротко'])->assertUnprocessable()->assertJsonValidationErrors(['city_id', 'title', 'body']);
    }

    public function test_comment_and_report_return_field_errors(): void
    {
        $author = User::factory()->create(); $reporter = User::factory()->create(); Sanctum::actingAs($reporter);
        $region = Region::query()->create(['name' => 'Тестовая область', 'slug' => 'test-region']);
        $city = City::query()->create(['region_id' => $region->id, 'name' => 'Тестоград', 'slug' => 'test-city']);
        $publication = Publication::query()->create(['city_id' => $city->id, 'author_id' => $author->id, 'type' => PublicationType::News, 'status' => PublicationStatus::Published, 'title' => 'Тестовая публикация', 'body' => 'Достаточно длинное содержание публикации.', 'published_at' => now()]);
        $this->postJson("/api/v1/publications/{$publication->id}/comments", ['body' => ''])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson("/api/v1/users/{$author->id}/reports", ['reason' => 'мало'])->assertUnprocessable()->assertJsonValidationErrors('reason');
    }
}
