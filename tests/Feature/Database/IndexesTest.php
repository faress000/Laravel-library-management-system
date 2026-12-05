<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Columns used in WHERE/ORDER BY of reports must be indexed. */
class IndexesTest extends TestCase
{
    use RefreshDatabase;

    private function indexedColumns(string $table): array
    {
        $cols = [];
        foreach (DB::select("PRAGMA index_list('$table')") as $idx) {
            foreach (DB::select("PRAGMA index_info('{$idx->name}')") as $info) {
                $cols[] = $info->name;
            }
        }

        return $cols;
    }

    public function test_report_filter_columns_are_indexed()
    {
        $this->assertContains('issue_status', $this->indexedColumns('book_issues'));
        $this->assertContains('issue_date', $this->indexedColumns('book_issues'));
        $this->assertContains('status', $this->indexedColumns('books'));
    }
}
