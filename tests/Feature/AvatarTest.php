<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_cannot_view_upload_or_remove_photos(): void
    {
        $this->get(route('avatar.show'))->assertRedirectToRoute('login');
        $this->post(route('avatar.store'))->assertRedirectToRoute('login');
        $this->delete(route('avatar.destroy'))->assertRedirectToRoute('login');
    }

    public function test_only_the_owner_can_view_their_photo(): void
    {
        $disk = Storage::fake('local');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $file = UploadedFile::fake()->image('photo.png');

        $this->actingAs($user)->post(route('avatar.store'), ['avatar' => $file, 'user_id' => $other->id])
            ->assertRedirectToRoute('profile.edit');

        $disk->assertExists($user->refresh()->avatar_path);
        $this->get(route('avatar.show'))->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertStreamedContent($file->get());
        $this->actingAs($other)->get(route('avatar.show', ['user' => $user->id]))->assertNotFound();
    }

    public function test_replacing_and_removing_photos_cleans_up_the_previous_files(): void
    {
        $disk = Storage::fake('local');
        $old = UploadedFile::fake()->image('old.jpg')->store('avatars', 'local');
        $member = User::factory()->create(['avatar_path' => $old]);

        $this->actingAs($member)->post(route('avatar.store'), ['avatar' => UploadedFile::fake()->image('new.jpg')])
            ->assertRedirectToRoute('profile.edit');

        $disk->assertMissing($old);
        $new = $member->refresh()->avatar_path;
        $disk->assertExists($new);
        $this->delete(route('avatar.destroy'))->assertRedirectToRoute('profile.edit');
        $disk->assertMissing($new);
        $this->assertNull($member->refresh()->avatar_path);
    }

    public static function invalidPhotos(): array
    {
        return [
            'too large' => ['large', 'Choose a photo up to 2 MB.'],
            'too wide' => ['wide', 'Choose a photo up to 4096 pixels on each side.'],
            'fake jpeg' => ['fake', 'Choose a JPEG, PNG or WebP photo.'],
            'unsupported image' => ['gif', 'Choose a JPEG, PNG or WebP photo.'],
        ];
    }

    #[DataProvider('invalidPhotos')]
    public function test_invalid_photos_leave_the_current_photo_unchanged(string $kind, string $message): void
    {
        $disk = Storage::fake('local');
        $old = UploadedFile::fake()->image('old.jpg')->store('avatars', 'local');
        $member = User::factory()->create(['avatar_path' => $old]);
        $file = match ($kind) {
            'large' => UploadedFile::fake()->image('photo.jpg')->size(2049),
            'wide' => UploadedFile::fake()->image('wide.png', 4097, 10),
            'fake' => UploadedFile::fake()->createWithContent('photo.jpg', 'text')->mimeType('text/plain'),
            'gif' => UploadedFile::fake()->image('photo.gif'),
        };

        $this->actingAs($member)->post(route('avatar.store'), ['avatar' => $file])
            ->assertSessionHasErrors(['avatar' => $message]);

        $this->assertSame($old, $member->refresh()->avatar_path);
        $disk->assertExists($old);
    }
}
