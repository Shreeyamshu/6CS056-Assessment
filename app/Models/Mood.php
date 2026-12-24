<?php

namespace App\Models;

use Database\Factories\MoodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'description', 'active'])]
class Mood extends Model
{
    /** @use HasFactory<MoodFactory> */
    use HasFactory;

    /** @return BelongsToMany<Genre, $this> */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @param array{genres: list<string>, moods: list<string>} $film */
    public function matches(array $film): bool
    {
        if ($this->genres->isEmpty()) {
            return in_array($this->original_tag, $film['moods'], true);
        }

        return $this->genres->contains(fn (Genre $genre): bool => in_array($genre->name, $film['genres'], true));
    }
}
