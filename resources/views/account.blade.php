<x-layout title="My account">
    @if(auth()->user()->avatar_path)
        <img class="profile-photo mb-4" src="{{ route('avatar.show') }}" alt="Your profile photo">
    @endif
    <h1 id="heading">My account</h1>
    <p class="intro">Signed in as {{ auth()->user()->name }}</p>
    @if(session('profile_status'))
        <p class="mb-4" role="status">{{ session('profile_status') }}</p>
    @endif
    <dl>
        <dt>Email address</dt>
        <dd>{{ auth()->user()->email }}</dd>
        <dt>Account type</dt>
        <dd>{{ ucfirst(auth()->user()->role) }}</dd>
    </dl>
    <p class="mb-3"><a href="{{ route('profile.edit') }}">Edit profile →</a></p>
    <p class="mb-3"><a href="{{ route('home') }}">Explore movies →</a></p>
    <p class="mb-3"><a href="{{ route('watchlist.index') }}">My watchlist →</a></p>
    <p class="mb-3"><a href="{{ route('reviews.index') }}">My reviews →</a></p>
    @can('access-admin')
        <a href="{{ route('admin') }}">Administration →</a>
    @endcan
    <p class="mb-3"><a href="{{ route('discover') }}#preferences">Discovery preferences →</a></p>
    <form data-logout method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="primary">Sign out</button>
    </form>
</x-layout>
