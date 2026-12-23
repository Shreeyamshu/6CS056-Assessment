@props(['film'])
<a class="action watch" href="https://www.youtube.com/watch?v={{ $film['trailer'] }}" data-video="{{ $film['trailer'] }}" data-title="{{ $film['title'] }}">
    <x-icon name="play" /> Watch trailer
</a>
