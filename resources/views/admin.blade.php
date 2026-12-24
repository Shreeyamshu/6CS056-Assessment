<x-layout title="Administration">
    <h1 id="heading">Administration</h1>
    <p class="intro">You’re signed in as a CineMatch administrator.</p>
    <p class="mb-3"><a href="{{ route('admin.reviews.index') }}">Moderate reviews →</a></p>
    <a href="{{ route('account') }}">← My account</a>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="primary">Sign out</button>
    </form>
</x-layout>
