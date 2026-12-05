<?php

namespace App\Http\Controllers;

use App\Http\Requests\changePasswordRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class dashboardController extends Controller
{
    public function index()
    {
        // 6 separate COUNT round-trips -> 1 query with sub-selects
        $counts = DB::selectOne(
            'select (select count(*) from authers) as authors, (select count(*) from publishers) as publishers, '
            . '(select count(*) from categories) as categories, (select count(*) from books) as books, '
            . '(select count(*) from students) as students, (select count(*) from book_issues) as issued_books'
        );

        return view('dashboard', array_map('intval', (array) $counts));
    }

    public function change_password_view()
    {
        return view('reset_password');
    }

    public function change_password(Request $request)
    {
        $request->validate([
            'c_password' => 'required',
            'password' => 'required|string|min:8|confirmed|different:c_password',
        ]);

        $user = Auth::user();

        if (Hash::check($request->c_password, $user->password)) {
            $user->password = Hash::make($request->password);
            $user->save();
            return redirect()->route("dashboard")->with('success', 'Password changed successfully');
        } else {
            return redirect()->back()->withErrors(['c_password' => 'Old password is incorrect']);
        }
    }
}
