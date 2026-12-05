<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * N+1 guard (skills: performance-eager-loading, laravel-database-optimization).
 * The number of queries of a list page must not grow with the number of rows.
 */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private function queriesFor(string $method, string $url, array $data = []): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->call($method, $url, $data)->assertOk();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    }

    private function seedIssues(int $n): void
    {
        $books = $this->books($n);
        foreach ($books as $book) {
            $this->issue($this->student(), $book, ['issue_date' => now()->startOfDay()]);
        }
    }

    public function test_list_pages_use_a_constant_number_of_queries()
    {
        $this->librarian();
        $this->settingsRow();
        $this->seedIssues(3);
        $small = [
            'books' => $this->queriesFor('GET', '/books'),
            'issues' => $this->queriesFor('GET', '/book_issue'),
            'not_returned' => $this->queriesFor('GET', '/reports/not-returned'),
            'date_wise' => $this->queriesFor('POST', '/reports/Date-Wise', ['date' => now()->format('Y-m-d')]),
        ];

        $this->seedIssues(12);
        $large = [
            'books' => $this->queriesFor('GET', '/books'),
            'issues' => $this->queriesFor('GET', '/book_issue'),
            'not_returned' => $this->queriesFor('GET', '/reports/not-returned'),
            'date_wise' => $this->queriesFor('POST', '/reports/Date-Wise', ['date' => now()->format('Y-m-d')]),
        ];

        foreach ($small as $page => $n) {
            $this->assertSame($n, $large[$page], "$page: $n queries with few rows, {$large[$page]} with more rows (N+1)");
        }
    }
}
