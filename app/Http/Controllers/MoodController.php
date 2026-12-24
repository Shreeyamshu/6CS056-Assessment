<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Mood;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MoodController extends Controller
{
    public function index(): View
    {
        return view('moods', [
            'moods' => Mood::with('genres')->orderBy('id')->get(),
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Mood);
    }

    public function edit(Mood $mood): View
    {
        return $this->form($mood);
    }

    private function form(Mood $mood): View
    {
        return view('mood-form', ['mood' => $mood, 'genres' => Genre::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Mood);
    }

    public function update(Request $request, Mood $mood): RedirectResponse
    {
        return $this->save($request, $mood);
    }

    private function save(Request $request, Mood $mood): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40', Rule::unique('moods')->ignore($mood)],
            'description' => ['nullable', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
            'genres' => [Rule::requiredIf(! $mood->original_tag), 'array', 'min:1'],
            'genres.*' => ['integer', 'distinct', 'exists:genres,id'],
        ], ['genres.required' => 'Select at least one genre for a new mood.']);

        DB::transaction(function () use ($mood, $data): void {
            $mood->fill([
                'name' => $data['name'], 'description' => $data['description'] ?? null, 'active' => $data['active'],
            ])->save();
            $mood->genres()->sync($data['genres'] ?? []);
        });

        return to_route('admin.moods.index')->with('admin_status', 'Mood saved.');
    }

    public function destroy(Mood $mood): RedirectResponse
    {
        $mood->delete();

        return to_route('admin.moods.index')->with('admin_status', 'Mood deleted.');
    }
}
