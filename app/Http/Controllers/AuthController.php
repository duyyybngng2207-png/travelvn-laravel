<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

// Đăng nhập / đăng xuất trang quản trị
//   GET  /login  -> form đăng nhập
//   POST /login  -> đúng: ghi session rồi vào /admin/places; sai: báo lỗi, quay lại /login
//   GET  /logout -> huỷ session
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('users.login');
    }

    public function login(Request $request)
    {
        $user = User::where('username', (string) $request->input('username'))->first();

        // Mật khẩu trong DB đã mã hoá bằng password_hash -> so bằng password_verify
        if (!$user || !password_verify((string) $request->input('password'), $user->password)) {
            return redirect('login')->with('error', 'Sai tài khoản hoặc mật khẩu');
        }

        // Đổi session id sau khi đăng nhập -> chống chiếm phiên (session fixation)
        $request->session()->regenerate();

        // Middleware EnsureAdmin đọc 'is_logged_in' và 'role' để cho vào trang admin
        $request->session()->put([
            'user_id' => $user->id,
            'username' => $user->username,
            'role' => $user->role,
            'is_logged_in' => true,
        ]);

        return redirect('admin/places');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();       // huỷ toàn bộ session
        $request->session()->regenerateToken();  // CSRF token mới

        return redirect('login');
    }
}
