<?php

namespace App\Http\Controllers;

use App\Http\Catalogue;
use App\Models\Movie;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    /** @return array{rating: int|string, body: ?string} */
    private function validatedReview(Request $request): array
    {
        return $request->validate([
            'rating' => ['required', 'integer', 'between:1,10'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]) + ['body' => null];
    }

    public function store(Request $request, Catalogue $catalogue, string $section, string $id): RedirectResponse
    {
        $data = $this->validatedReview($request);
        $target = $catalogue->aliases()[$section.'/'.$id] ?? compact('section', 'id');
        $film = $catalogue->find($target['section'], $target['id']);
        if (! $film || blank($film['title'])) {
            throw ValidationException::withMessages(['rating' => 'This title is temporarily unavailable. Please try again later.']);
        }

        try {
            DB::transaction(function () use ($request, $target, $film, $data): void {
                $movie = Movie::rememberTitle($target['section'], $target['id'], $film);
                $review = new Review($data);
                $review->user()->associate($request->user());
                $review->movie()->associate($movie);
                $review->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['rating' => 'You already rated this title. Edit your existing rating instead.']);
        }

        return to_route($target['section'].'.show', $target['id'])->withFragment('reviews')
            ->with('review_status', $data['body'] === null ? 'Rating saved.' : 'Review published.');
    }
}
