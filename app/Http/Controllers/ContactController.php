<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

// Trang liên hệ: /contact (index) và nơi nhận form: /contact/send (send)
// Form gửi bằng AJAX (trả JSON, xem js/site.js) hoặc gửi thường (redirect + flash message)
class ContactController extends Controller
{
    public function index()
    {
        return view('site.contact', [
            'page_css' => ['styles/contact_styles.css', 'styles/contact_responsive.css'],
            'page_js' => ['plugins/parallax-js-master/parallax.min.js', 'js/contact_custom.js'],
        ]);
    }

    public function send(Request $request)
    {
        $isAjax = $request->ajax();

        // Chống spam: mỗi IP gửi tối đa 5 tin nhắn / 10 phút
        if ($deny = $this->throttle('contact_send', 5, 600, $this->csrf())) {
            return $isAjax ? $deny : redirect('/')->with('contact_error', 'You have sent too many messages. Please try again later.');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            $msg = implode(' ', $validator->errors()->all());

            return $isAjax ? $this->json(false, $msg) : redirect('/')->with('contact_error', $msg);
        }

        Contact::create($validator->validated() + ['is_read' => 0]);   // is_read = 0: admin chưa đọc

        $ok = 'Thank you, we have received your message.';

        return $isAjax ? $this->json(true, $ok) : redirect('/')->with('contact_success', $ok);
    }

    // JSON cho js/site.js, kèm tên + giá trị CSRF token để JS cập nhật ô ẩn trong form
    private function json(bool $success, string $message)
    {
        return response()->json(['success' => $success, 'message' => $message] + $this->csrf());
    }

    private function csrf(): array
    {
        return ['csrf_name' => '_token', 'csrf_hash' => csrf_token()];
    }
}
