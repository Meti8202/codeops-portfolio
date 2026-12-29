<?php

use App\Enum\UserRole;
use App\Models\Dish;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function managerForDishImages(): User
{
    $manager = User::factory()->create(['role' => UserRole::Admin]);
    Sanctum::actingAs($manager, ['*']);

    return $manager;
}

test('a manager can upload a valid dish image and the resource exposes its URL', function () {
    Storage::fake('public');
    managerForDishImages();
    $dish = Dish::factory()->create();

    $response = $this->post('/api/v1/dishes/'.$dish->id.'/image', [
        'image' => UploadedFile::fake()->image('doro.jpg', 800, 800)->size(500),
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.has_image', true);
    expect($response->json('data.image_url'))->toContain('/storage/dishes/'.$dish->id.'/');

    $dish->refresh();
    expect($dish->image_path)->not->toBeNull()
        ->and($dish->image_original_name)->toBe('doro.jpg')
        ->and($dish->image_bytes)->toBeGreaterThan(0);

    Storage::disk('public')->assertExists($dish->image_path);
});

test('an oversized dish image is rejected with a validation error', function () {
    Storage::fake('public');
    managerForDishImages();
    $dish = Dish::factory()->create();

    $this->post('/api/v1/dishes/'.$dish->id.'/image', [
        'image' => UploadedFile::fake()->image('large.jpg', 800, 800)->size(5121),
    ], ['Accept' => 'application/json'])->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonPath('error.meta.image.0', 'The image must be 5 MB or smaller.');

    expect($dish->fresh()->image_path)->toBeNull();
});

test('a non-image upload is rejected even when its filename ends in jpg', function () {
    Storage::fake('public');
    managerForDishImages();
    $dish = Dish::factory()->create();

    $this->post('/api/v1/dishes/'.$dish->id.'/image', [
        'image' => UploadedFile::fake()->createWithContent(
            'renamed.php.jpg',
            '<?php echo "not an image";'
        ),
    ], ['Accept' => 'application/json'])->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed');

    expect($dish->fresh()->image_path)->toBeNull();
    expect(Storage::disk('public')->allFiles("dishes/{$dish->id}"))->toBe([]);
});

test('replacing an image removes the previous file and deleting removes the current file', function () {
    Storage::fake('public');
    managerForDishImages();
    $dish = Dish::factory()->create();

    $this->post('/api/v1/dishes/'.$dish->id.'/image', [
        'image' => UploadedFile::fake()->image('first.jpg', 800, 800),
    ], ['Accept' => 'application/json'])->assertCreated();

    $oldPath = $dish->fresh()->image_path;
    Storage::disk('public')->assertExists($oldPath);

    $this->post('/api/v1/dishes/'.$dish->id.'/image', [
        'image' => UploadedFile::fake()->image('second.png', 900, 900),
    ], ['Accept' => 'application/json'])->assertCreated();

    $newPath = $dish->fresh()->image_path;
    expect($newPath)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);

    $this->deleteJson('/api/v1/dishes/'.$dish->id.'/image')->assertNoContent();
    Storage::disk('public')->assertMissing($newPath);
    expect($dish->fresh()->image_path)->toBeNull();
});

test('dish deletion removes its image directory', function () {
    Storage::fake('public');
    managerForDishImages();
    $dish = Dish::factory()->create();
    $path = "dishes/{$dish->id}/existing.jpg";
    Storage::disk('public')->put($path, 'test image bytes');
    $dish->update(['image_path' => $path]);

    $this->deleteJson('/api/v1/dishes/'.$dish->id)->assertNoContent();

    Storage::disk('public')->assertMissing($path);
});

test('the eleventh image upload in a minute is rate limited', function () {
    Storage::fake('public');
    $manager = managerForDishImages();
    $dish = Dish::factory()->create();
    RateLimiter::clear('upload-user:'.$manager->id);

    foreach (range(1, 10) as $i) {
        $this->post('/api/v1/dishes/'.$dish->id.'/image', [
            'image' => UploadedFile::fake()->image("dish-{$i}.jpg", 800, 800),
        ], ['Accept' => 'application/json'])->assertCreated();
    }

    $this->post('/api/v1/dishes/'.$dish->id.'/image', [
        'image' => UploadedFile::fake()->image('eleventh.jpg', 800, 800),
    ], ['Accept' => 'application/json'])->assertTooManyRequests()
        ->assertJsonPath('error.code', 'rate_limited');
});


test('the orphan cleanup command removes only unreferenced dish images', function () {
    Storage::fake('public');
    $dish = Dish::factory()->create();
    $referenced = "dishes/{$dish->id}/current.jpg";
    $orphan = "dishes/{$dish->id}/orphan.jpg";
    Storage::disk('public')->put($referenced, 'referenced');
    Storage::disk('public')->put($orphan, 'orphan');
    $dish->update(['image_path' => $referenced]);

    $this->artisan('storage:prune-dish-image-orphans')
        ->expectsOutput('Removed 1 orphaned dish image(s).')
        ->assertSuccessful();

    Storage::disk('public')->assertExists($referenced);
    Storage::disk('public')->assertMissing($orphan);
});
