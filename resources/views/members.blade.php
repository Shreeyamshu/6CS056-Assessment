<x-admin-panel title="Members">
    <form class="admin-tools member-search" action="{{ route('admin.members.index') }}" role="search">
        <input name="q" type="search" aria-label="Name or email" placeholder="Find a member by name or email" value="{{ $search }}" maxlength="100">
        <button class="action">Search</button>
        @if($search !== '')<a href="{{ route('admin.members.index') }}">Reset</a>@endif
    </form>
    @forelse($members as $member)
        <article class="admin-row">
            <div>
                <strong>{{ $member->name }}</strong>
                <p class="quantity">{{ $member->email }}</p>
            </div>
            <div class="admin-tools">
                @if($member->role === 'admin')
                    <span class="review-points">Administrator</span>
                @else
                    <span class="quantity">{{ $member->suspended_at ? 'Suspended' : 'Active' }}</span>
                    <details class="member-access">
                        <summary>{{ $member->suspended_at ? 'Restore' : 'Suspend' }} access</summary>
                        <form action="{{ route('admin.members.update', $member) }}" method="post">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="suspended" value="{{ $member->suspended_at ? '0' : '1' }}">
                            <p>{{ $member->suspended_at ? 'Allow this member to sign in again?' : 'Block sign-in and end access on their next request? Their reviews and watchlist will be kept.' }}</p>
                            <button class="action secondary">{{ $member->suspended_at ? 'Confirm restore' : 'Confirm suspension' }}</button>
                        </form>
                    </details>
                @endif
            </div>
        </article>
    @empty
        <p class="quantity">No members match your search.</p>
    @endforelse
    @if($members->hasPages())
        <nav class="review-pages" aria-label="Member pages">
            @if($members->previousPageUrl())<a href="{{ $members->previousPageUrl() }}">← Previous</a>@endif
            @if($members->nextPageUrl())<a href="{{ $members->nextPageUrl() }}">Next →</a>@endif
        </nav>
    @endif
</x-admin-panel>
