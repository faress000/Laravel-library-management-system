<?php

namespace Tests\Feature\Functional;

use App\Models\book;
use App\Models\book_issue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookIssueTest extends TestCase
{
    use RefreshDatabase;

    public function test_issuing_an_available_book_marks_it_unavailable()
    {
        $this->librarian();
        $this->settingsRow(20, 5);
        $book = $this->books(1)->first();
        $student = $this->student();

        $this->post('/book-issue/create', ['student_id' => $student->id, 'book_id' => $book->id])
            ->assertRedirect(route('book_issued'));

        $this->assertDatabaseHas('book_issues', ['book_id' => $book->id, 'issue_status' => 'N']);
        $this->assertSame('N', $book->fresh()->status);
    }

    /** Data integrity: the same copy cannot be issued twice. */
    public function test_an_already_issued_book_cannot_be_issued_again()
    {
        $this->librarian();
        $this->settingsRow();
        $book = $this->books(1)->first();
        $a = $this->student();
        $b = $this->student();

        $this->post('/book-issue/create', ['student_id' => $a->id, 'book_id' => $book->id]);
        $this->post('/book-issue/create', ['student_id' => $b->id, 'book_id' => $book->id])
            ->assertSessionHasErrors('book_id');

        $this->assertSame(1, book_issue::where('book_id', $book->id)->count());
    }

    public function test_issue_with_unknown_student_or_book_is_a_validation_error()
    {
        $this->librarian();
        $this->settingsRow();
        $this->post('/book-issue/create', ['student_id' => 999, 'book_id' => 999])
            ->assertSessionHasErrors(['student_id', 'book_id']);
    }

    /** Business bug: no fine before the return date. */
    public function test_no_fine_when_book_is_not_overdue()
    {
        $this->librarian();
        $this->settingsRow(20, 5);
        $issue = $this->issue($this->student(), $this->books(1)->first(), [
            'issue_date' => now()->subDays(2), 'return_date' => now()->addDays(10),
        ]);

        $this->get('/book-issue/edit/' . $issue->id)->assertOk()->assertViewHas('fine', 0);
    }

    public function test_fine_is_days_overdue_times_daily_fine()
    {
        $this->librarian();
        $this->settingsRow(20, 5);
        $issue = $this->issue($this->student(), $this->books(1)->first(), [
            'issue_date' => now()->subDays(30), 'return_date' => now()->subDays(4),
        ]);

        $this->get('/book-issue/edit/' . $issue->id)->assertOk()->assertViewHas('fine', 20);
    }

    public function test_returning_a_book_makes_it_available_again()
    {
        $this->librarian();
        $this->settingsRow();
        $book = $this->books(1, ['status' => 'N'])->first();
        $issue = $this->issue($this->student(), $book);

        $this->post('/book-issue/update/' . $issue->id)->assertRedirect(route('book_issued'));
        $this->assertSame('Y', $issue->fresh()->issue_status);
        $this->assertSame('Y', $book->fresh()->status);
    }

    public function test_not_returned_report_excludes_returned_books()
    {
        $this->librarian();
        $this->settingsRow();
        $books = $this->books(2);
        $s = $this->student();
        $open = $this->issue($s, $books[0]);
        $returned = $this->issue($s, $books[1], ['issue_status' => 'Y', 'return_day' => now()]);

        $this->get('/reports/not-returned')
            ->assertOk()
            ->assertSee($books[0]->name)
            ->assertDontSee($books[1]->name);
    }
}
