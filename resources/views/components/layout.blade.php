@props(['title'])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · CineMatch</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @auth data-member="{{ auth()->id() }}" data-base="{{ request()->getBaseUrl() }}"
    data-session-url="{{ route('account.session') }}" data-login-url="{{ route('login') }}" @endauth>
    <main class="entry">
        <aside class="poster" aria-label="CineMatch">
            <x-brand />
        </aside>
        <section class="panel" aria-labelledby="heading">
            <div class="content">{{ $slot }}</div>
        </section>
    </main>
</body>
</html>
