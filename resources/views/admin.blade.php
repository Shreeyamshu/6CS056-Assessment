<x-admin-panel title="Administration">
    <dl class="admin-stats">
        @foreach($stats as $label => $count)
            <div><dt>{{ $label }}</dt><dd>{{ number_format($count) }}</dd></div>
        @endforeach
    </dl>
    <div class="admin-columns">
        <section>
            <div class="row-heading">
                <h2>Homepage spotlight</h2>
                <a href="{{ route('admin.spotlight.edit') }}">Edit <x-icon name="next" /></a>
            </div>
            <div class="admin-posters">
                @foreach($spotlight as $id => $film)
                    <x-movie-card :film="$film" :id="$id" />
                @endforeach
            </div>
        </section>
        <section>
            <div class="row-heading">
                <h2>Latest ratings</h2>
                <a href="{{ route('admin.reviews.index') }}">Moderate <x-icon name="next" /></a>
            </div>
            @forelse($latest as $review)
                <div class="admin-row">
                    <div>
                        <a href="{{ route($review->movie->section.'.show', $review->movie->catalogue_id) }}#reviews"><strong>{{ $review->movie->title }}</strong></a>
                        <p class="quantity">{{ $review->user->name }} · {{ $review->created_at->format('j M Y') }}{{ $review->hidden_at ? ' · Hidden' : '' }}</p>
                    </div>
                    <span class="review-points">{{ $review->rating }}/10</span>
                </div>
            @empty
                <p class="quantity">Member ratings will appear here once someone rates a title.</p>
            @endforelse
        </section>
    </div>
</x-admin-panel>
