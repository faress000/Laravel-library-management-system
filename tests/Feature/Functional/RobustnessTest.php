<?php

namespace Tests\Feature\Functional;

use App\Models\auther;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RobustnessTest extends TestCase
{
    use RefreshDatabase;

    /** Missing records must give 404, never a 500 "call to a member function on null". */
    public function test_actions_on_missing_records_return_404()
    {
        $this->librarian();
        $this->settingsRow();

        foreach ([
            '/authors/update/999' => ['name' => 'x'], '/authors/delete/999' => [],
            '/publisher/delete/999' => [], '/category/delete/999' => [],
            '/book/delete/999' => [], '/student/delete/999' => [],
            '/book-issue/update/999' => [], '/book-issue/delete/999' => [],
        ] as $url => $data) {
            $this->post($url, $data)->assertNotFound();
        }
        $this->get('/book-issue/edit/999')->assertNotFound();
    }

    /** unique rule must ignore the row being updated. */
    public function test_author_can_be_saved_without_changing_its_name()
    {
        $this->librarian();
        $author = auther::factory()->create(['name' => 'Naguib Mahfouz']);

        $this->post('/authors/update/' . $author->id, ['name' => 'Naguib Mahfouz'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('authors'));
    }

    public function test_duplicate_author_name_is_rejected_on_create()
    {
        $this->librarian();
        auther::factory()->create(['name' => 'Naguib Mahfouz']);
        $this->post('/authors/create', ['name' => 'Naguib Mahfouz'])->assertSessionHasErrors('name');
    }

    public function test_book_requires_existing_foreign_keys()
    {
        $this->librarian();
        $this->post('/book/create', [
            'name' => 'Ghost', 'category_id' => 999, 'auther_id' => 999, 'publisher_id' => 999,
        ])->assertSessionHasErrors(['category_id', 'auther_id', 'publisher_id']);
    }

    public function test_settings_must_be_positive_integers()
    {
        $this->librarian();
        $this->settingsRow();
        $this->post('/settings', ['return_days' => 'abc', 'fine' => -5])
            ->assertSessionHasErrors(['return_days', 'fine']);
    }

    /** Deleting a book that has loan history must not crash with an FK error. */
    public function test_deleting_a_book_with_history_is_refused_gracefully()
    {
        $this->librarian();
        $this->settingsRow();
        $book = $this->books(1)->first();
        $this->issue($this->student(), $book, ['issue_status' => 'Y', 'return_day' => now()]);

        $this->post('/book/delete/' . $book->id)->assertRedirect()->assertSessionHasErrors();
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }
}
