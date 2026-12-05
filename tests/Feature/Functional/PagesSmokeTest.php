<?php

namespace Tests\Feature\Functional;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every screen of the UI renders for a logged-in librarian with data present. */
class PagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_away_from_protected_pages()
    {
        $this->get('/dashboard')->assertRedirect();
        $this->get('/books')->assertRedirect();
    }

    public function test_all_screens_render_for_librarian()
    {
        $this->librarian();
        $this->settingsRow();
        $books = $this->books(3);
        $student = $this->student();
        $this->issue($student, $books[0]);
        $this->issue($student, $books[1], ['issue_status' => 'Y', 'return_day' => now()]);

        foreach ([
            '/dashboard', '/authors', '/authors/create', '/publishers', '/publisher/create',
            '/categories', '/category/create', '/books', '/book/create', '/book/edit/' . $books[0]->id,
            '/students', '/student/create', '/student/edit/' . $student->id,
            '/book_issue', '/book-issue/create', '/reports', '/reports/Date-Wise',
            '/reports/monthly-Wise', '/reports/not-returned', '/settings', '/change-password',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->post('/reports/Date-Wise', ['date' => now()->subDays(3)->format('Y-m-d')])->assertOk();
        $this->post('/reports/monthly-Wise', ['month' => now()->subDays(3)->format('Y-m')])->assertOk();
    }
}
