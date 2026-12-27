<x-cinema title="Discover">
    <section class="page-width browse">
        <h1>Discover</h1>
        @auth
            <details id="preferences" hidden>
                <summary>Discovery preferences</summary>
                <p class="quantity">Saved in this browser until you sign out.</p>
                <label>Theme
                    <select data-theme>
                        <option value="cinema">Cinema red</option>
                        <option value="midnight">Midnight blue</option>
                    </select>
                </label>
                <fieldset>
                    <legend>Favourite genres</legend>
                    <div class="genre-options">
                        @foreach($genres as $genre)
                            <label><input type="checkbox" value="{{ $genre }}"> {{ $genre }}</label>
                        @endforeach
                    </div>
                </fieldset>
                <p role="status"></p>
            </details>
            <details id="recent" hidden>
                <summary>Recent activity</summary>
                <div hidden>
                    <h2>Searches</h2>
                    <nav class="personal-links" data-searches aria-label="Recent searches"></nav>
                </div>
                <div hidden>
                    <h2>Recently viewed</h2>
                    <nav class="personal-links" data-titles aria-label="Recently viewed"></nav>
                </div>
                <div class="personal-links">
                    <a data-restore hidden>Restore filters from this tab</a>
                    <button type="button">Clear history</button>
                </div>
            </details>
            <nav class="personal-links" data-favourites aria-label="Favourite genres" hidden></nav>
        @endauth
        <form id="filters" action="{{ route('discover') }}" role="search">
            <label class="searchbox"><x-icon name="search" />
                <input type="search" id="query" name="q" aria-label="Title or director" placeholder="Search by title or director" maxlength="100" value="{{ $selected['q'] ?? '' }}">
            </label>
            <select name="type" aria-label="Type">
                <option value="">All types</option>
                @foreach($sections as $key => $label)
                    <option value="{{ $key }}" @selected(($selected['type'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @foreach(['mood' => $moods, 'genre' => $genres] as $key => $options)
                <select name="{{ $key }}" aria-label="{{ ucfirst($key) }}">
                    <option value="">All {{ $key }}s</option>
                    @foreach($options as $option)
                        <option @selected(($selected[$key] ?? '') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            @endforeach
            <select name="minutes" aria-label="Maximum runtime per movie or episode">
                <option value="">Any runtime</option>
                @foreach($limits as $limit)
                    <option value="{{ $limit }}" @selected(($selected['minutes'] ?? '') == $limit)>Up to {{ $limit }} min</option>
                @endforeach
            </select>
            <button class="action">Search</button>
            <a href="{{ route('discover') }}">Reset</a>
        </form>
        <p class="filter-hint">Search live catalogues by title. Mood, genre and runtime filters narrow your search to CineMatch picks.</p>
        <p id="filter-status" role="status"></p>
        <div id="results" aria-live="polite">
            <x-movie-grid :films="$films" :live-sections="$liveSections" :selected="$selected" />
        </div>
    </section>
</x-cinema>
