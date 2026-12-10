<?php

namespace Tests\Feature\Chat;

use Tests\TestCase;

class ChatWidgetTest extends TestCase
{
    public function test_partial_renders_greeting_and_suggestions(): void
    {
        // So trên chữ đã giải mã HTML: dấu ' có thể bị Blade mã hoá thành &#039;
        $html = html_entity_decode(view('site.partials.chatbot')->render(), ENT_QUOTES);

        $this->assertStringContainsString('id="chatbot"', $html);
        $this->assertStringContainsString('data-csrf="', $html);
        $this->assertStringContainsString("Hi! Tell me where you're going and your budget per night, and I'll find hotels for you.", $html);
        foreach (['Hotels in Vietnam under $60', 'Where can I go with $50/night?', 'Family hotel with a pool'] as $suggestion) {
            $this->assertStringContainsString($suggestion, $html);
        }
        foreach (['chatbot_toggle', 'chatbot_panel', 'chatbot_messages', 'chatbot_form', 'chatbot_reset'] as $id) {
            $this->assertStringContainsString('id="' . $id . '"', $html);
        }
    }

    public function test_layout_includes_chatbot_assets(): void
    {
        $layout = file_get_contents(resource_path('views/site/layout.blade.php'));
        $footer = file_get_contents(resource_path('views/site/partials/footer.blade.php'));
        $header = file_get_contents(resource_path('views/site/partials/header.blade.php'));

        $this->assertStringContainsString("@include('site.partials.chatbot')", $layout);
        $this->assertStringContainsString("js/chatbot.js", $footer);
        $this->assertStringContainsString("css/chatbot.css", $header);
    }
}
