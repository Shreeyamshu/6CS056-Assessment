<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GenreController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $visible = $request->validate([
            'visible' => ['required', 'array', 'min:1'],
            'visible.*' => ['integer', 'distinct', 'exists:genres,id'],
        ], ['visible.required' => 'Keep at least one genre visible in Discover.'])['visible'];

        DB::transaction(function () use ($visible): void {
            Genre::whereIn('id', $visible)->update(['visible' => true]);
            Genre::whereNotIn('id', $visible)->update(['visible' => false]);
        });

        return to_route('admin.moods.index')->with('admin_status', 'Discover genres updated.');
    }
}
