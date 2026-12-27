<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
        ]);

        if ($data['email'] !== $user->email) {
            $request->validate(['current_password' => ['required', 'string', 'current_password']]);
            $user->email_verified_at = null;
        }

        $user->fill($data)->save();

        return to_route('account')->with('profile_status', 'Profile saved.');
    }
}
