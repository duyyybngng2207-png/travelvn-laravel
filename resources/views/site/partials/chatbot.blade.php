{{-- [VIEW] Chatbot gợi ý khách sạn: nút tròn góc dưới bên phải + khung chat (mọi trang khách, include trong site/layout).
Hành vi ở public/js/chatbot.js (gửi POST /chat, vẽ tin nhắn và thẻ khách sạn), giao diện ở public/css/chatbot.css.
data-csrf: token gửi kèm header X-CSRF-TOKEN cho request AJAX. --}}
<div id="chatbot" data-csrf="{{ csrf_token() }}">
    <button type="button" id="chatbot_toggle" class="chatbot_toggle" aria-controls="chatbot_panel" aria-expanded="false" aria-label="Open travel assistant">
        <i class="fa fa-comments" aria-hidden="true"></i>
    </button>

    <div id="chatbot_panel" class="chatbot_panel" role="dialog" aria-label="TravelVN Assistant" hidden>
        <div class="chatbot_header">
            <div class="chatbot_title"><i class="fa fa-magic" aria-hidden="true"></i> TravelVN Assistant</div>
            <button type="button" id="chatbot_reset" class="chatbot_header_btn" title="New chat"><i class="fa fa-refresh" aria-hidden="true"></i></button>
            <button type="button" class="chatbot_header_btn chatbot_close" title="Close"><i class="fa fa-times" aria-hidden="true"></i></button>
        </div>

        <div id="chatbot_messages" class="chatbot_messages" aria-live="polite">
            <div class="chatbot_msg chatbot_msg_bot chatbot_greeting">Hi! Tell me where you're going and your budget per night, and I'll find hotels for you.</div>
            <div class="chatbot_suggestions">
                @foreach (['Hotels in Vietnam under $60', 'Where can I go with $50/night?', 'Family hotel with a pool'] as $suggestion)
                    <button type="button" class="chatbot_suggestion">{{ $suggestion }}</button>
                @endforeach
            </div>
        </div>

        <form id="chatbot_form" class="chatbot_form" autocomplete="off">
            <input type="text" name="message" class="chatbot_input" maxlength="{{ (int) config('chatbot.max_message_length') }}" placeholder="Type a message..." aria-label="Message">
            <button type="submit" class="chatbot_send" aria-label="Send"><i class="fa fa-paper-plane" aria-hidden="true"></i></button>
        </form>
    </div>
</div>
