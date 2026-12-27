@php
    $code = $exception->getStatusCode();
    [$title, $message] = match ($code) {
        403 => ['Access restricted', 'Your account does not have permission to open this page.'],
        404 => ['Page not found', 'This link may be out of date. Search for another title in Discover.'],
        419 => ['Session expired', 'Return to the site and sign in again before retrying your changes.'],
        422 => ['Check your selection', 'A filter or country in this link is no longer available. Start a new search in Discover.'],
        429 => ['Please wait', 'Too many requests arrived at once. Try again in a minute.'],
        default => ['Unable to open this page', 'Check the link or start again from the homepage.'],
    };
@endphp
<x-layout :title="$title">
    <p class="intro">CineMatch · {{ $code }}</p>
    <h1 id="heading">{{ $title }}</h1>
    <p class="intro">{{ $message }}</p>
    <p class="mb-3"><a href="{{ route('discover') }}">Explore titles →</a></p>
    <p><a href="{{ route('home') }}">Back to home</a></p>
</x-layout>
