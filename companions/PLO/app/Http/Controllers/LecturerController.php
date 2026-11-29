<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Lecturer;
use App\Models\Module;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class LecturerController extends Controller
{
    public function Index()
    {
        return view('lecturer.lecturer_login');
    } // End Method

    public function LecturerDashboard()
    {
        // Get modules for the authenticated lecturer
        $modules = Module::where('lect_id', Auth::guard('lecturer')->id())
            ->with('semester')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('modules.index', compact('modules'));
    }

    public function LecturerLogin(Request $request)
    {
        // Validate first
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::guard('lecturer')->attempt($credentials)) {
            return redirect()->intended(route('lecturer.dashboard'));
        }

        // If login fails, redirect back with error message
        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->withInput($request->only('email'));
    }

    public function LecturerRegister()
    {
        return view('lecturer.lecturer_register');
    } //End Method

    public function LecturerRegisterCreate(Request $request)
    {
        // Validation first
        $request->validate([
            'name' => 'required|string|max:255',
            'faculty' => 'required|string|max:255',
            'contact' => 'required|string|max:20',
            'email' => 'required|email|unique:lecturers,email',
            'password' => 'required|confirmed|min:8',
        ]);

        // Use create() instead of insert()
        Lecturer::create([
            'name' => $request->name,
            'faculty' => $request->faculty,
            'contact' => $request->contact,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('lecturer_login_from')
            ->with('success', 'Lecturer Created Successfully!');
    }


    public function LecturerLogout()
    {
        Auth::guard('lecturer')->logout();
        return redirect()->route('lecturer_login_from');
    }
}
