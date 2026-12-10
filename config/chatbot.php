<?php

// ======================================================================
// CẤU HÌNH CHATBOT GỢI Ý KHÁCH SẠN (app/Services/Chat/)
// Chọn nhà cung cấp AI qua CHATBOT_PROVIDER:
//   gemini -> Google Gemini (có gói API miễn phí, lấy key ở Google AI Studio)
//   openai -> mọi API theo chuẩn OpenAI /chat/completions: OpenAI, hoặc Ollama chạy trên máy
//             (OPENAI_BASE_URL=http://localhost:11434/v1, không cần key)
// API key chỉ để trong .env, không bao giờ gửi xuống trình duyệt.
// ======================================================================

return [
    'provider' => env('CHATBOT_PROVIDER', 'gemini'),

    // Giới hạn chung
    'timeout' => 30,              // giây chờ API trả lời (model có bước "suy nghĩ" nên cần dư thời gian)
    'max_tool_rounds' => 3,       // số vòng AI được gọi công cụ cho 1 tin nhắn
    'history_messages' => 20,     // số tin nhắn (10 lượt hỏi - đáp) giữ trong session
    'max_message_length' => 500,  // ký tự tối đa của 1 tin nhắn khách gửi

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        // Mức "suy nghĩ" của model Gemini 3 (minimal / low / medium / high). low: trả lời nhanh, đủ cho việc lọc khách sạn.
        // Để trống nếu model không hỗ trợ.
        'thinking_level' => env('GEMINI_THINKING_LEVEL', 'low'),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],
];
