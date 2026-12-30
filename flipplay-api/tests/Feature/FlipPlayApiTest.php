<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    private array $json = ['Accept' => 'application/json'];

    private function creatorHeaders(): array
    {
        $creator = User::factory()->create(['role' => 'creator']);

        return [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . auth('api')->login($creator),
        ];
    }

    private function userHeaders(?User $user = null): array
    {
        $user ??= User::factory()->create(['role' => 'user']);

        return [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . auth('api')->login($user),
        ];
    }

    public function test_store_returns_201_and_resource(): void
    {
        $this->postJson('/api/creator/media', ['title' => 'Interstellar', 'type' => 'film', 'genre' => 'Sci-Fi'], $this->creatorHeaders())
            ->assertCreated()
            ->assertJsonPath('data.title', 'Interstellar');
    }

    public function test_store_empty_title_returns_422(): void
    {
        $this->postJson('/api/creator/media', ['type' => 'film'], $this->creatorHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_store_duplicate_title_returns_422(): void
    {
        Media::factory()->create(['title' => 'Inception']);

        $this->postJson('/api/creator/media', ['title' => 'Inception', 'type' => 'film'], $this->creatorHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_index_search_and_pagination(): void
    {
        Media::factory()->create(['title' => 'Naruto Shippuden', 'type' => 'anime']);
        Media::factory()->count(3)->create();

        $this->getJson('/api/media?search=naruto')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_includes_users_via_when_loaded_and_404_for_missing(): void
    {
        $media = Media::factory()->create();
        $user = User::factory()->create();
        $user->media()->attach($media);

        $this->getJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath('data.users.0.id', $user->id);

        $this->getJson('/api/media/9999')->assertNotFound();
    }

    public function test_update_same_title_is_allowed_for_same_row(): void
    {
        $media = Media::factory()->create(['title' => 'Dune']);

        $this->patchJson("/api/creator/media/{$media->id}", ['title' => 'Dune', 'genre' => 'Sci-Fi'], $this->creatorHeaders())
            ->assertOk()
            ->assertJsonPath('data.genre', 'Sci-Fi');
    }

    public function test_creator_can_update_thumbnail_path_directly(): void
    {
        $media = Media::factory()->create([
            'thumbnail_path' => 'media/old-cover.jpg',
        ]);

        $this->patchJson("/api/creator/media/{$media->id}", [
            'thumbnail_path' => 'media/new-cover.jpg',
        ], $this->creatorHeaders())
            ->assertOk()
            ->assertJsonPath('data.thumbnail_path', 'media/new-cover.jpg');

        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'thumbnail_path' => 'media/new-cover.jpg',
        ]);
    }

    public function test_creator_can_update_thumbnail_with_multipart_post(): void
    {
        Storage::fake('public');
        $media = Media::factory()->create([
            'thumbnail_path' => 'media/old-cover.jpg',
        ]);
        Storage::disk('public')->put($media->thumbnail_path, 'old image');

        $this->post("/api/creator/media/{$media->id}/thumbnail", [
            'thumbnail' => UploadedFile::fake()->image('new-cover.jpg', 100, 100),
        ], $this->creatorHeaders())
            ->assertOk()
            ->assertJsonStructure(['data' => ['thumbnail_path', 'thumbnail_url']]);

        $media->refresh();
        $this->assertNotSame('media/old-cover.jpg', $media->thumbnail_path);
        Storage::disk('public')->assertExists($media->thumbnail_path);
        Storage::disk('public')->assertMissing('media/old-cover.jpg');
    }

    public function test_thumbnail_update_requires_creator_role(): void
    {
        $media = Media::factory()->create();
        $user = User::factory()->create(['role' => 'user']);
        $token = auth('api')->login($user);

        $this->post("/api/creator/media/{$media->id}/thumbnail", [
            'thumbnail' => UploadedFile::fake()->image('cover.jpg'),
        ], [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->assertForbidden();
    }

    public function test_destroy_removes_media(): void
    {
        $media = Media::factory()->create();

        $this->deleteJson("/api/creator/media/{$media->id}", [], $this->creatorHeaders())->assertOk();
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_add_to_collection_then_duplicate_returns_409(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $media = Media::factory()->create();
        $headers = $this->userHeaders($user);

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id], $headers)
            ->assertCreated();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id], $headers)
            ->assertStatus(409);

        $this->assertDatabaseCount('media_user', 1);
    }

    public function test_add_unknown_media_returns_422(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => 9999], $this->userHeaders($user))
            ->assertStatus(422);
    }

    public function test_list_and_remove_from_collection(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $media = Media::factory()->create();
        $user->media()->attach($media);
        $headers = $this->userHeaders($user);

        $this->getJson("/api/users/{$user->id}/collection")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}", [], $headers)->assertOk();
        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}", [], $headers)->assertNotFound();
    }

    public function test_collection_mutations_require_user_role_and_own_collection(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $creator = User::factory()->create(['role' => 'creator']);
        $media = Media::factory()->create();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id])
            ->assertUnauthorized();

        $creatorHeaders = [
            'Authorization' => 'Bearer ' . auth('api')->login($creator),
            'Accept' => 'application/json',
        ];
        $this->postJson("/api/users/{$creator->id}/collection", ['media_id' => $media->id], $creatorHeaders)
            ->assertForbidden();

        $userHeaders = $this->userHeaders($user);
        $this->postJson("/api/users/{$otherUser->id}/collection", ['media_id' => $media->id], $userHeaders)
            ->assertForbidden();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id], $userHeaders)
            ->assertCreated();
    }

    public function test_register_login_me_logout_and_role_default(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Flip User',
            'email' => 'flip@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'flip@example.test',
            'role' => 'user',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'flip@example.test',
            'password' => 'password123',
        ])->assertOk();

        $token = $login->json('token');
        $headers = ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'];

        $this->getJson('/api/auth/me', $headers)
            ->assertOk()
            ->assertJsonPath('data.role', 'user');

        $this->postJson('/api/auth/logout', [], $headers)->assertOk();
        $this->getJson('/api/auth/me', $headers)->assertUnauthorized();
    }

    public function test_creator_studio_rejects_missing_and_user_tokens(): void
    {
        $this->postJson('/api/creator/media', [
            'title' => 'Protected',
            'type' => 'film',
        ])->assertUnauthorized();

        $user = User::factory()->create(['role' => 'user']);
        $token = auth('api')->login($user);

        $this->postJson('/api/creator/media', [
            'title' => 'Forbidden',
            'type' => 'film',
        ], [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ])->assertForbidden();
    }

    public function test_creator_can_upload_thumbnail(): void
    {
        Storage::fake('public');
        $headers = $this->creatorHeaders();

        $this->post('/api/creator/media', [
            'title' => 'Uploaded Cover',
            'type' => 'film',
            'thumbnail' => UploadedFile::fake()->image('cover.jpg', 100, 100),
        ], $headers)
            ->assertCreated()
            ->assertJsonStructure(['data' => ['thumbnail_path', 'thumbnail_url']]);

        $path = Media::where('title', 'Uploaded Cover')->firstOrFail()->thumbnail_path;
        Storage::disk('public')->assertExists($path);
    }
}
