<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AvatarController extends Controller
{
    public function show(Request $request): StreamedResponse
    {
        $path = $request->user()->avatar_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['bail', 'required', 'file', 'max:2048', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=4096,max_height=4096'],
        ], [
            'avatar.uploaded' => 'Choose a photo up to 2 MB.',
            'avatar.max' => 'Choose a photo up to 2 MB.',
            'avatar.dimensions' => 'Choose a photo up to 4096 pixels on each side.',
            'avatar.image' => 'Choose a JPEG, PNG or WebP photo.',
            'avatar.mimes' => 'Choose a JPEG, PNG or WebP photo.',
        ]);

        $path = $request->file('avatar')->store('avatars', 'local');
        if (! $path) {
            throw ValidationException::withMessages(['avatar' => 'Unable to store your photo. Please try again.']);
        }

        return $this->replace($request->user(), $path);
    }

    public function destroy(Request $request): RedirectResponse
    {
        return $this->replace($request->user(), null);
    }

    private function replace(User $user, ?string $path): RedirectResponse
    {
        $previous = $user->avatar_path;
        $user->avatar_path = $path;

        try {
            $user->saveOrFail();
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return to_route('profile.edit')->with('photo_status', $path ? 'Photo saved.' : 'Photo removed.');
    }
}
