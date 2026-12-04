<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn trang quản trị: bắt buộc đăng nhập với role = admin (thay cho Admin_Controller của bản CI).
 * Gắn vào route bằng ->middleware('admin') (khai báo alias ở bootstrap/app.php).
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Session 'is_logged_in' được ghi lúc đăng nhập thành công (AuthController::login)
        if (!$request->session()->get('is_logged_in')) {
            return $this->deny($request, 401, 'Bạn cần đăng nhập', 'login');
        }

        // Đã đăng nhập nhưng không phải admin -> về trang chủ
        if ($request->session()->get('role') !== 'admin') {
            return $this->deny($request, 403, 'Bạn không có quyền truy cập trang này', '/');
        }

        return $next($request);
    }

    /** Request AJAX nhận JSON 401/403, request thường bị chuyển hướng. */
    private function deny(Request $request, int $status, string $message, string $redirect): Response
    {
        if ($request->ajax()) {
            return response()->json(['status' => false, 'message' => $message], $status);
        }

        return redirect($redirect);
    }
}
