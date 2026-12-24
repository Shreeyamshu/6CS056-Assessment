<x-admin-panel title="Homepage spotlight">
    <div class="row-heading">
        <p class="quantity">Choose four handpicked titles. The first one appears when visitors open CineMatch.</p>
        <a href="{{ route('home') }}">View homepage <x-icon name="next" /></a>
    </div>
    <form method="post" action="{{ route('admin.spotlight.update') }}">
        @csrf
        @method('PUT')
        <div class="admin-posters">
            @foreach($selected as $position => $current)
                <label class="spotlight-slot">
                    <span class="cover"><img alt="" src="https://images.metahub.space/poster/medium/{{ $current }}/img"></span>
                    Position {{ $position + 1 }}
                    <select name="slots[]" required>
                        @foreach($choices as $section => $titles)
                            <optgroup label="{{ config('cinema.sections.'.$section) }}">
                                @foreach($titles as $id => $film)
                                    <option value="{{ $id }}" @selected(old('slots.'.$position, $current) === $id)>{{ $film['title'] }} ({{ $film['year'] }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </label>
            @endforeach
        </div>
        <button class="action mt-6">Save spotlight</button>
    </form>
</x-admin-panel>
