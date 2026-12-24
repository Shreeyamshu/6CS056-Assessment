<?php

namespace App\Http\Controllers;

use App\Http\Catalogue;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __invoke(Catalogue $catalogue): View
    {
        $titles = $catalogue->handpicked();

        return view('admin', [
            'stats' => [
                'Accounts' => User::count(),
                'Watchlist saves' => DB::table('watchlist_items')->count(),
                'Ratings' => Review::count(),
                'Written reviews' => Review::whereNotNull('body')->count(),
            ],
            'spotlight' => collect(config('cinema.spotlight'))->mapWithKeys(fn (string $id): array => [$id => $titles[$id]]),
            'latest' => Review::with(['movie', 'user:id,name'])->latest('id')->limit(5)->get(),
        ]);
    }
}
