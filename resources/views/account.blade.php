<x-layout title="My account">
    <h1 id="heading">My account</h1>
    <p class="intro">Signed in as {{ auth()->user()->name }}</p>
    <dl>
        <dt>Email address</dt>
        <dd>{{ auth()->user()->email }}</dd>
        <dt>Account type</dt>
        <dd>{{ ucfirst(auth()->user()->role) }}</dd>
    </dl>
    @can('access-admin')
        <a href="{{ route('admin') }}">Administration →</a>
    @endcan
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="primary">Sign out</button>
    </form>
</x-layout>
