<?php

namespace App\Http\Controllers;

use App\Models\book_issue;
use App\Http\Requests\Storebook_issueRequest;
use App\Models\book;
use App\Models\settings;
use App\Models\student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookIssueController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('book.issueBooks', [
            'books' => book_issue::with(['student', 'book'])->latest()->paginate(5)
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('book.issueBook_add', [
            'students' => student::latest()->get(),
            'books' => book::where('status', 'Y')->get(),
        ]);
    }

    /**
     * Issue a book to a student.
     *
     * The availability check and the status change happen in ONE transaction
     * with a row lock, so the same copy can never be issued twice
     * (laravel-database-optimization: lock-pessimistic-locking, lock-short-transactions).
     */
    public function store(Storebook_issueRequest $request)
    {
        $returnDays = (int) settings::latest()->firstOrFail()->return_days;

        DB::transaction(function () use ($request, $returnDays) {
            $book = book::whereKey($request->book_id)->lockForUpdate()->firstOrFail();

            if ($book->status !== 'Y') {
                throw ValidationException::withMessages(['book_id' => 'This book is already issued.']);
            }

            book_issue::create([
                'student_id' => $request->student_id,
                'book_id' => $book->id,
                'issue_date' => today(),
                'return_date' => today()->addDays($returnDays),
                'issue_status' => 'N',
            ]);

            $book->update(['status' => 'N']);
        });

        return redirect()->route('book_issued');
    }

    /**
     * Show the return form with the fine due.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $book = book_issue::with(['student', 'book'])->findOrFail($id);

        // fine = days overdue * fine per day; 0 when returned on time
        // (was: absolute difference, so a fine was charged even BEFORE the due date)
        $daysOverdue = 0;
        if ($book->return_date && $book->return_date->copy()->startOfDay()->lt(today())) {
            $daysOverdue = $book->return_date->copy()->startOfDay()->diffInDays(today());
        }
        $fine = (int) settings::latest()->firstOrFail()->fine * $daysOverdue;

        return view('book.issueBook_edit', [
            'book' => $book,
            'fine' => $fine,
        ]);
    }

    /**
     * Mark a loan as returned.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $issue = book_issue::findOrFail($id);

        DB::transaction(function () use ($issue) {
            $issue->update(['issue_status' => 'Y', 'return_day' => now()]);
            book::whereKey($issue->book_id)->update(['status' => 'Y']);
        });

        return redirect()->route('book_issued');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $issue = book_issue::findOrFail($id);

        DB::transaction(function () use ($issue) {
            // deleting an open loan must give the copy back to the shelf
            if ($issue->issue_status === 'N') {
                book::whereKey($issue->book_id)->update(['status' => 'Y']);
            }
            $issue->delete();
        });

        return redirect()->route('book_issued');
    }
}
