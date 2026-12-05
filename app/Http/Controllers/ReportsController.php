<?php

namespace App\Http\Controllers;

use App\Models\book;
use App\Models\book_issue;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportsController extends Controller
{
    public function index()
    {
        return view('report.index');
    }

    public function date_wise()
    {
        return view('report.dateWise', ['books' => '']);
    }

    public function generate_date_wise_report(Request $request)
    {
        $request->validate(['date' => "required|date"]);
        return view('report.dateWise', [
            'books' => book_issue::with(['student', 'book'])
                ->whereBetween('issue_date', [
                    Carbon::parse($request->date)->startOfDay(),
                    Carbon::parse($request->date)->endOfDay(),
                ])->latest()->get()
        ]);
    }

    public function month_wise()
    {
        return view('report.monthWise', ['books' => '']);
    }

    public function generate_month_wise_report(Request $request)
    {
        $request->validate(['month' => "required|date_format:Y-m"]);
        $month = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();

        // A range (not LIKE '%..%' on a timestamp) can use the issue_date index.
        return view('report.monthWise', [
            'books' => book_issue::with(['student', 'book'])
                ->whereBetween('issue_date', [$month, $month->copy()->endOfMonth()])
                ->latest()->get(),
        ]);
    }

    public function not_returned()
    {
        return view('report.notReturned',[
            'books' => book_issue::with(['student', 'book'])
                ->where('issue_status', 'N')
                ->latest()
                ->get(),
        ]);
    }
}
