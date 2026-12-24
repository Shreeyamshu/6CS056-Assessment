<?php

namespace App\Models;

use Database\Factories\MovieFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['section', 'catalogue_id', 'title', 'year', 'poster'])]
class Movie extends Model
{
    /** @use HasFactory<MovieFactory> */
    use HasFactory;

    /** @return BelongsToMany<User, $this> */
    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'watchlist_items')->withTimestamps();
    }

    /**
     * @param  array{title: string, year: string|int, poster?: ?string}  $film
     */
    public static function rememberTitle(string $section, string $id, array $film): self
    {
        return self::firstOrCreate(
            ['section' => $section, 'catalogue_id' => $id],
            [
                'title' => $film['title'],
                'year' => $film['year'] ?: null,
                'poster' => $film['poster'] ?? (str_starts_with($id, 'tt')
                    ? 'https://images.metahub.space/poster/medium/'.$id.'/img' : null),
            ]
        );
    }
}
