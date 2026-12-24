<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewModerationController extends Controller
{
    public function index(): View
    {
        $reviews = Review::with(['user:id,name', 'movie'])->latest('id')->simplePaginate(10);

        return view('reviews', ['reviews' => $reviews, 'moderating' => true]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $request->validate(['hidden' => ['required', 'boolean']]);
        $hide = $request->boolean('hidden');
        $review->hidden_at = $hide ? ($review->hidden_at ?? now()) : null;
        $review->save();

        return back()->with('review_status', $hide ? 'Rating and review hidden.' : 'Rating and review restored.');
    }
}
