@props(['title'])
<x-cinema :title="$title">
    <section class="page-width browse library management">
        <p class="eyebrow">CineMatch</p>
        <div class="row-heading">
            <h1>{{ $title }}</h1>
            <a href="{{ route('account') }}">My account <x-icon name="next" /></a>
        </div>
        <nav class="admin-nav" aria-label="Administration">
            @foreach(['admin' => 'Overview', 'admin.moods.index' => 'Moods', 'admin.spotlight.edit' => 'Spotlight', 'admin.members.index' => 'Members', 'admin.reviews.index' => 'Reviews'] as $key => $label)
                <a href="{{ route($key) }}" @if(request()->routeIs($key === 'admin.moods.index' ? 'admin.moods.*' : $key)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @if(session('admin_status'))
            <p class="admin-notice" role="status">{{ session('admin_status') }}</p>
        @endif
        @if($errors->any())
            <ul class="admin-notice review-error" role="alert">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        {{ $slot }}
    </section>
</x-cinema>
