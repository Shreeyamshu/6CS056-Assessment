@php
    $moderating = $moderating ?? false;
    $heading = $moderating ? 'Review moderation' : 'My reviews';
@endphp
<x-cinema :title="$heading">
    <section class="page-width browse library">
        <p class="eyebrow">{{ $moderating ? 'Administration' : 'My account' }}</p>
        <div class="row-heading">
            <h1>{{ $heading }}</h1>
            <a href="{{ $moderating ? route('admin') : route('watchlist.index') }}">{{ $moderating ? 'Admin' : 'Watchlist' }} <x-icon name="next" /></a>
        </div>
        @if(session('review_status'))
            <p class="review-note" role="status">{{ session('review_status') }}</p>
        @endif
        @forelse($reviews as $review)
            @php
                $movie = $review->movie;
                $url = route($movie->section.'.show', $movie->catalogue_id).'#reviews';
            @endphp
            <article class="member-review history-entry">
                @if($movie->poster)
                    <a href="{{ $url }}" aria-label="{{ $movie->title }}">
                        <img src="{{ $movie->poster }}" alt="" width="80" height="120" loading="lazy">
                    </a>
                @endif
                <section>
                    <h2><a href="{{ $url }}">{{ $movie->title }}</a></h2>
                    <div class="review-info">
                        <span class="review-points">{{ $review->rating }}/10</span>
                        @if($moderating)<strong>{{ $review->user->name }}</strong>@endif
                        <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('j M Y') }}</time>
                        @if($review->hidden_at)<span class="review-error">Hidden by a moderator</span>@endif
                    </div>
                    @if($review->body !== null)<p>{{ $review->body }}</p>@endif
                    @if($moderating)
                        <form class="mt-4" method="post" action="{{ route('admin.reviews.update', $review) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="hidden" value="{{ $review->hidden_at ? '0' : '1' }}">
                            <button class="action secondary">{{ $review->hidden_at ? 'Restore' : 'Hide' }} rating and review</button>
                        </form>
                    @else
                        <a class="manage-review" href="{{ $url }}">Edit rating or review</a>
                    @endif
                </section>
            </article>
        @empty
            <div class="empty">
                <h2>No ratings yet</h2>
                <p>{{ $moderating ? 'New member ratings will appear here.' : 'Open a title and give it a score to start your review history.' }}</p>
                <a href="{{ route('discover') }}">Browse titles</a>
            </div>
        @endforelse
        @if($reviews->hasPages())
            <nav class="review-pages" aria-label="Review pages">
                @if($reviews->previousPageUrl())<a href="{{ $reviews->previousPageUrl() }}">← Newer entries</a>@endif
                @if($reviews->nextPageUrl())<a href="{{ $reviews->nextPageUrl() }}">Older entries →</a>@endif
            </nav>
        @endif
    </section>
</x-cinema>
