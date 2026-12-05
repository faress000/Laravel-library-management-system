<?php

namespace Tests;

use App\Models\auther;
use App\Models\book;
use App\Models\category;
use App\Models\publisher;
use App\Models\settings;
use App\Models\student;
use App\Models\User;
use Database\Factories\BookIssueFactory;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /** Logged-in librarian (the app has a single role). */
    protected function librarian(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    /** Settings row required by issue/return flows. */
    protected function settingsRow(int $returnDays = 20, int $fine = 5): settings
    {
        return settings::factory()->create(['return_days' => $returnDays, 'fine' => $fine]);
    }

    /** Create $n books with real (existing) category/author/publisher rows. */
    protected function books(int $n = 1, array $attrs = [])
    {
        $category = category::factory()->create();
        $author = auther::factory()->create();
        $publisher = publisher::factory()->create();

        return book::factory()->count($n)->create($attrs + [
            'category_id' => $category->id,
            'auther_id' => $author->id,
            'publisher_id' => $publisher->id,
            'status' => 'Y',
        ]);
    }

    protected function student(array $attrs = []): student
    {
        return student::factory()->create($attrs);
    }

    protected function issue(student $student, book $book, array $attrs = [])
    {
        return BookIssueFactory::new()->create($attrs + [
            'student_id' => $student->id,
            'book_id' => $book->id,
        ]);
    }
}
