@props(['section', 'id', 'movie', 'mine', 'reviews'])
<section class="page-width picks review-area" id="reviews" aria-labelledby="reviews-title">
    <div class="review-heading">
        <h2 id="reviews-title">Ratings &amp; reviews</h2>
        <div class="score">
            <x-icon name="star" />
            @if($movie?->public_reviews_count)
                <strong>{{ number_format($movie->public_reviews_avg_rating, 1) }}</strong>
                <span>/ 10 · {{ $movie->public_reviews_count }} {{ $movie->public_reviews_count === 1 ? 'rating' : 'ratings' }}</span>
            @else
                <span>No ratings yet</span>
            @endif
        </div>
    </div>
    @if(session('review_status'))
        <p class="review-note" role="status">{{ session('review_status') }}</p>
    @endif
    <div class="review-columns">
        <div class="rating-panel">
            @auth
                <form method="post" action="{{ $mine ? route('reviews.update', $mine) : route('reviews.store', [$section, $id]) }}#reviews">
                    @csrf
                    @if($mine)
                        @method('PATCH')
                    @endif
                    @if($mine?->hidden_at)
                        <p class="review-note">Hidden by a moderator. Editing this review won’t make it public.</p>
                    @endif
                    <fieldset>
                        <legend>Your rating</legend>
                        <div class="rating-scale">
                            @for($score = 1; $score <= 10; $score++)
                                <label>
                                    <input type="radio" name="rating" value="{{ $score }}" required
                                        @checked(old('rating', $mine?->rating) == $score)>
                                    <span>{{ $score }}</span>
                                </label>
                            @endfor
                        </div>
                        @error('rating') <p class="review-error" role="alert">{{ $message }}</p> @enderror
                    </fieldset>
                    <label for="review-body">Your review <span class="quantity">(optional)</span></label>
                    <textarea name="body" id="review-body" rows="4" maxlength="2000" placeholder="What stood out to you?">{{ is_string(old('body')) ? old('body') : $mine?->body }}</textarea>
                    @error('body') <p class="review-error" role="alert">{{ $message }}</p> @enderror
                    <p class="review-help">{{ $mine?->hidden_at ? 'Only you and moderators can see this.' : 'Your rating counts towards the average. Written reviews show your name.' }}</p>
                    <button class="action">{{ $mine ? 'Save changes' : 'Submit rating' }}</button>
                </form>
                @if($mine)
                    <details class="review-delete">
                        <summary>Delete rating and review</summary>
                        <form method="post" action="{{ route('reviews.destroy', $mine) }}">
                            @csrf
                            @method('DELETE')
                            <p>This permanently removes your score and any text you wrote.</p>
                            <button class="action secondary">Confirm deletion</button>
                        </form>
                    </details>
                @endif
            @else
                <h3>What did you think?</h3>
                <p class="quantity">Sign in to give this title a score out of 10 and share a review.</p>
                <a class="action" href="{{ route('reviews.return', [$section, $id]) }}">Sign in to rate</a>
            @endauth
        </div>
        <div class="member-reviews">
            <h3>Member reviews</h3>
            @forelse($reviews ?? [] as $review)
                <article class="member-review">
                    <div>
                        <strong>{{ $review->user->name }}</strong>
                        <span class="review-points">{{ $review->rating }}/10</span>
                        <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('j M Y') }}</time>
                    </div>
                    <p>{{ $review->body }}</p>
                </article>
            @empty
                <p class="quantity">No written reviews yet.</p>
            @endforelse
            @if($reviews?->hasPages())
                <nav class="review-pages" aria-label="Review pages">
                    @if($reviews->previousPageUrl())<a href="{{ $reviews->previousPageUrl() }}">← Newer reviews</a>@endif
                    @if($reviews->nextPageUrl())<a href="{{ $reviews->nextPageUrl() }}">Older reviews →</a>@endif
                </nav>
            @endif
        </div>
    </div>
</section>
