@props(['section', 'id', 'saved', 'title', 'compact' => false])
@auth
    <form class="watch-form" method="post" action="{{ route($saved ? 'watchlist.destroy' : 'watchlist.store', [$section, $id]) }}">
        @csrf
        @method($saved ? 'DELETE' : 'PUT')
        <button type="submit" class="action watch-toggle secondary" aria-pressed="{{ $saved ? 'true' : 'false' }}"
            @if($compact) aria-label="Remove {{ $title }} from watchlist" @endif>
            <x-icon name="bookmark" />
            <span>{{ $compact ? 'Remove' : ($saved ? 'Saved' : 'Watchlist') }}</span>
        </button>
    </form>
@else
    <a class="action secondary" href="{{ route('watchlist.return', [$section, $id]) }}"><x-icon name="bookmark" /> Sign in to save</a>
@endauth
