<?php

namespace Tests\Feature;

use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReviewModelTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_one_member_cannot_rate_the_same_title_twice(): void
    {
        $review = Review::factory()->create();
        $this->expectException(UniqueConstraintViolationException::class);
        Review::factory()->for($review->user)->for($review->movie)->create();
    }

    public function test_deleting_a_member_removes_only_their_reviews_and_keeps_the_movie(): void
    {
        $review = Review::factory()->create();
        $other = Review::factory()->for($review->movie)->create();
        $this->assertTrue($review->user->reviews()->sole()->is($review));
        $review->user->delete();
        $this->assertTrue($review->movie->reviews()->sole()->is($other));
    }
}
