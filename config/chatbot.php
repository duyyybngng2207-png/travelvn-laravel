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
    'timeout' => 20,              // giây chờ API trả lời
    'max_tool_rounds' => 3,       // số vòng AI được gọi công cụ cho 1 tin nhắn
    'history_messages' => 20,     // số tin nhắn (10 lượt hỏi - đáp) giữ trong session
    'max_message_length' => 500,  // ký tự tối đa của 1 tin nhắn khách gửi

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],
];
