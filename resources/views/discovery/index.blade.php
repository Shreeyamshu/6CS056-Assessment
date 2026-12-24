<x-cinema :title="$sections[$section] ?? 'Home'">
    <section class="spotlight" aria-label="Featured titles" aria-roledescription="carousel">
        <div aria-live="polite">
            @foreach ($spotlight as $id => $film)
                <article class="feature page-width" @if(!$loop->first) hidden @endif>
                    <img @class(['still', 'subject-left' => $film['subject_left'] ?? false]) src="https://images.metahub.space/background/medium/{{ $id }}/img" alt="" fetchpriority="{{ $loop->first ? 'high' : 'low' }}">
                    <div class="feature-copy">
                        <p class="eyebrow">Featured {{ $film['section'] === 'movies' ? 'film' : $sections[$film['section']] }}</p>
                        <h1 @class(['long' => mb_strlen($film['title']) > 20])>{{ $film['title'] }}</h1>
                        <x-film-meta :film="$film" />
                        <p class="synopsis">{{ $film['summary'] }}</p>
                        <div class="actions">
                            <x-trailer :film="$film" />
                            <a class="action secondary" href="{{ route($film['section'].'.show', $id) }}"><x-icon name="info" /> More info</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="controls" hidden>
            <button data-step="-1" aria-label="Previous title"><x-icon name="prev" /></button>
            @foreach ($spotlight as $film)
                <button class="dot" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="Show {{ $film['title'] }}"></button>
            @endforeach
            <button data-step="1" aria-label="Next title"><x-icon name="next" /></button>
        </div>
    </section>
    @if(! $section && $moods->isNotEmpty())
        <section class="page-width mood-section">
            <h2>What’s your mood?</h2>
            <div class="moods">
                @foreach ($moods as $mood)
                    <a href="{{ route('discover', ['mood' => $mood->name]) }}" title="{{ $mood->description ?? $mood->name }}">
                        <x-icon :name="$mood->original_tag ?? 'star'" />{{ $mood->name }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    @if(session('catalogue_error'))
        <p class="page-width quantity" role="alert">{{ session('catalogue_error') }}</p>
    @endif
    @if($section && $live)
        <section class="page-width picks" data-live="{{ route('catalogue', $section) }}" aria-live="polite">
            <p class="quantity">Loading trending titles…</p>
        </section>
    @endif
    @foreach($rows as $key => $picks)
        <section class="page-width picks" data-picks>
            <div class="row-heading">
                <h2>{{ $section ? 'Handpicked '.$sections[$key] : $sections[$key] }}</h2>
                @if($section)
                    <a href="{{ route('discover', ['type' => $key]) }}">Filter <x-icon name="next" /></a>
                @else
                    <a href="{{ route($key) }}">View all <x-icon name="next" /></a>
                @endif
            </div>
            <div class="movies">
                @foreach($picks as $id => $film)
                    <x-movie-card :id="$id" :film="$film" />
                @endforeach
            </div>
        </section>
    @endforeach
</x-cinema>
