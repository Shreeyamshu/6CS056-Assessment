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
<body>
    <main class="entry">
        <aside class="poster" aria-label="CineMatch">
            <a class="brand" href="{{ route('home') }}">
                <svg width="38" height="38" viewBox="0 0 40 40" aria-hidden="true">
                    <path fill="#ff794a" d="M35 9A18 18 0 1 0 35 31L29 26A10 10 0 1 1 29 14Z"/>
                    <path fill="currentColor" d="M18 13 31 20 18 27Z"/>
                </svg>
                CineMatch
            </a>
            <p>Find your next<br><em>favourite film.</em></p>
        </aside>
        <section class="panel" aria-labelledby="heading">
            <div class="content">{{ $slot }}</div>
        </section>
    </main>
</body>
</html>
