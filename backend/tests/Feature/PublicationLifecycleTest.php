<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\City;
use App\Models\Comment;
use App\Models\Publication;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_schedule_a_draft_and_find_it_in_unpublished_list(): void
    {
        [$author, $city] = $this->authorAndCity();
        Sanctum::actingAs($author);
        $publication = $this->draft($author, $city);

        $this->postJson("/api/v1/publications/{$publication->id}/schedule", ['scheduled_at' => now()->addDay()->toIso8601String()])
            ->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson('/api/v1/my/publications/unpublished')->assertOk()->assertJsonPath('data.0.id', $publication->id);
    }

    public function test_user_cannot_edit_another_authors_draft(): void
    {
        [$author, $city] = $this->authorAndCity();
        $publication = $this->draft($author, $city);
        Sanctum::actingAs(User::factory()->create());
        $this->patchJson("/api/v1/publications/{$publication->id}", ['title' => 'Чужая правка'])
            ->assertForbidden();
    }

    public function test_author_can_reply_to_comment_and_toggle_like(): void
    {
        [$author, $city] = $this->authorAndCity();
        $other = User::factory()->create();
        $publication = $this->published($author, $city);
        $comment = Comment::query()->create(['publication_id' => $publication->id, 'user_id' => $author->id, 'body' => 'Первый комментарий']);
        Sanctum::actingAs($other);

        $this->postJson("/api/v1/publications/{$publication->id}/comments/{$comment->id}/replies", ['body' => 'Ответ'])
            ->assertCreated()->assertJsonPath('data.parent_id', $comment->id);
        $this->postJson("/api/v1/publications/{$publication->id}/comments/{$comment->id}/like")
            ->assertOk()->assertJsonPath('data.likes_count', 1)->assertJsonPath('data.liked_by_me', true);
    }

    public function test_publishing_an_event_dispatches_weather_job(): void
    {
        Queue::fake();
        [$author, $city] = $this->authorAndCity();
        Sanctum::actingAs($author);
        $publication = $this->draft($author, $city, PublicationType::Event);
        $publication->event()->create(['starts_at' => now()->addDay(), 'venue' => 'Площадь', 'latitude' => 55.7, 'longitude' => 37.6]);

        $this->postJson("/api/v1/publications/{$publication->id}/publish")->assertOk()->assertJsonPath('data.status', 'published');
        Queue::assertPushed(\App\Jobs\FetchEventWeatherJob::class);
    }

    private function authorAndCity(): array
    {
        $region = Region::query()->create(['name' => 'Тестовая область', 'slug' => 'test-region']);
        return [User::factory()->create(), City::query()->create(['region_id' => $region->id, 'name' => 'Тестоград', 'slug' => 'test-city'])];
    }
    private function draft(User $author, City $city, PublicationType $type = PublicationType::News): Publication
    {
        return Publication::query()->create(['author_id' => $author->id, 'city_id' => $city->id, 'type' => $type, 'status' => PublicationStatus::Draft, 'title' => 'Достаточно длинный заголовок', 'body' => 'Достаточно длинный текст тестовой публикации.']);
    }
    private function published(User $author, City $city): Publication
    {
        return Publication::query()->create(['author_id' => $author->id, 'city_id' => $city->id, 'type' => PublicationType::News, 'status' => PublicationStatus::Published, 'title' => 'Достаточно длинный заголовок', 'body' => 'Достаточно длинный текст тестовой публикации.', 'published_at' => now()]);
    }
}
