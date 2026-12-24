<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $search = $filters['q'] ?? '';
        $members = User::query()->when($search !== '', function (Builder $query) use ($search): void {
            $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%');
        })->latest('id')->simplePaginate(12)->withQueryString();

        return view('members', compact('members', 'search'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'member' && ! $request->user()->is($user), 403);
        $request->validate(['suspended' => ['required', 'boolean']]);
        $suspended = $request->boolean('suspended');
        User::whereKey($user->id)->where('role', 'member')->update([
            'suspended_at' => $suspended ? now() : null,
        ]);

        return back()->with('admin_status', $suspended ? 'Member access suspended.' : 'Member access restored.');
    }
}
