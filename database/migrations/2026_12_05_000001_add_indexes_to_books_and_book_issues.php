<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * laravel-database-optimization skill: index-composite-indexes / index-foreign-keys.
 * Reports filter book_issues by issue_status and by issue_date, and the
 * issue form filters books by status; none of these columns had an index.
 */
class AddIndexesToBooksAndBookIssues extends Migration
{
    public function up()
    {
        Schema::table('book_issues', function (Blueprint $table) {
            $table->index(['issue_status', 'created_at'], 'book_issues_status_created_idx');
            $table->index('issue_date', 'book_issues_issue_date_idx');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->index('status', 'books_status_idx');
        });
    }

    public function down()
    {
        Schema::table('book_issues', function (Blueprint $table) {
            $table->dropIndex('book_issues_status_created_idx');
            $table->dropIndex('book_issues_issue_date_idx');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex('books_status_idx');
        });
    }
}
