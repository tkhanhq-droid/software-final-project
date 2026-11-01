<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DangNhapRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DangNhapController extends Controller
{
    public function create(): View
    {
        return view('auth.dang-nhap');
    }

    public function store(DangNhapRequest $request): RedirectResponse
    {
        // FormRequest chịu trách nhiệm validation và giới hạn lần nhập sai.
        $request->xacThuc();

        // Chống session fixation.
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);
        $request->session()->put('auth_version', (int) $request->user()->auth_version);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
