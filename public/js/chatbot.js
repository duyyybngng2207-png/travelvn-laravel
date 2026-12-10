/* Chatbot gợi ý khách sạn (partial site/partials/chatbot.blade.php, xử lý server ở ChatController).
 * - Nút tròn góc phải: mở / đóng khung chat.
 * - Gửi tin nhắn: POST BASE_URL + 'chat' {message} -> {reply, hotels, configured}.
 * - Câu gợi ý: bấm là gửi luôn câu đó.
 * - Thẻ khách sạn: ảnh, tên, thành phố, giá, sao, lý do, link "View" và nút Compare
 *   (dùng lại markup .compare_toggle, compare.js tự bắt sự kiện bấm).
 * - Chữ do AI viết luôn chèn bằng .text() (không chèn HTML) để tránh XSS.
 */
$(function ()
{
	'use strict';

	var $root = $('#chatbot');
	if (!$root.length) { return; }

	var BUSY = 'The assistant is busy right now. Please try again in a minute.';
	var $toggle = $('#chatbot_toggle');
	var $panel = $('#chatbot_panel');
	var $messages = $('#chatbot_messages');
	var $form = $('#chatbot_form');
	var $input = $form.find('.chatbot_input');
	var $send = $form.find('.chatbot_send');
	var greetingHtml = $messages.html();  // lời chào + câu gợi ý, dùng lại khi bấm "New chat"
	var sending = false;

	function open(show)
	{
		$panel.prop('hidden', !show);
		$toggle.attr('aria-expanded', show ? 'true' : 'false');
		if (show) { $input.trigger('focus'); }
	}

	function scrollDown() { $messages.scrollTop($messages[0].scrollHeight); }

	function addMessage(text, who)
	{
		$('<div class="chatbot_msg"></div>').addClass('chatbot_msg_' + who).text(text).appendTo($messages);
		scrollDown();
	}

	function stars(n)
	{
		var $s = $('<span></span>');
		for (var i = 0; i < (n || 0); i++) { $s.append('<i class="fa fa-star" aria-hidden="true"></i>'); }
		return $s;
	}

	function addCards(hotels)
	{
		if (!hotels || !hotels.length) { return; }
		var $cards = $('<div class="chatbot_cards"></div>');

		$.each(hotels, function (_, h)
		{
			var $card = $('<div class="chatbot_card"></div>');
			$('<div class="chatbot_card_img"></div>').css('background-image', 'url("' + encodeURI(h.thumbnail) + '")').appendTo($card);

			var $body = $('<div class="chatbot_card_body"></div>').appendTo($card);
			$('<div class="chatbot_card_name"></div>').text(h.name).appendTo($body);
			$('<div class="chatbot_card_meta"></div>')
				.append($('<span></span>').text(h.city + ' · '))
				.append($('<span class="chatbot_card_price"></span>').text('$' + h.price + '/night'))
				.append(' ').append(stars(h.stars))
				.appendTo($body);
			if (h.reason) { $('<div class="chatbot_card_reason"></div>').text(h.reason).appendTo($body); }

			var $actions = $('<div class="chatbot_card_actions"></div>').appendTo($body);
			$('<a class="chatbot_card_view" target="_blank" rel="noopener">View <i class="fa fa-angle-right"></i></a>').attr('href', h.url).appendTo($actions);
			var $cmp = $('<span class="compare_button"><button type="button" class="compare_toggle" aria-pressed="false"><i class="fa fa-balance-scale"></i> compare</button></span>');
			$cmp.find('button').attr('data-id', h.id).attr('data-name', h.name);
			$cmp.appendTo($actions);

			$cards.append($card);
		});

		$messages.append($cards);
		scrollDown();
	}

	function setBusy(busy)
	{
		sending = busy;
		$input.prop('disabled', busy);
		$send.prop('disabled', busy);
		if (busy) {
			$('<div class="chatbot_msg chatbot_msg_bot chatbot_typing_row"><span class="chatbot_typing"><i></i><i></i><i></i></span></div>').appendTo($messages);
			scrollDown();
		} else {
			$messages.find('.chatbot_typing_row').remove();
			$input.trigger('focus');
		}
	}

	function send(text)
	{
		text = $.trim(text);
		if (!text || sending) { return; }

		$messages.find('.chatbot_suggestions').remove();
		addMessage(text, 'user');
		$input.val('');
		setBusy(true);

		$.ajax({
			url: BASE_URL + 'chat',
			method: 'POST',
			data: { message: text },
			dataType: 'json',
			headers: { 'X-CSRF-TOKEN': $root.data('csrf') },
			timeout: 60000
		}).done(function (res)
		{
			setBusy(false);
			addMessage(res.reply || BUSY, res.configured === false ? 'error' : 'bot');
			addCards(res.hotels);
		}).fail(function (xhr)
		{
			setBusy(false);
			// 422: tin nhắn không hợp lệ (quá dài); còn lại (429 quá nhiều tin, mất mạng, 419 hết phiên...) -> báo bận
			var msg = xhr.status === 422 ? 'Your message is too long. Please keep it under 500 characters.' : BUSY;
			addMessage(msg, 'error');
		});
	}

	$toggle.on('click', function () { open($panel.prop('hidden')); });
	$panel.on('click', '.chatbot_close', function () { open(false); });
	$(document).on('keydown', function (e) { if (e.key === 'Escape' && !$panel.prop('hidden')) { open(false); } });

	$form.on('submit', function (e) { e.preventDefault(); send($input.val()); });
	$messages.on('click', '.chatbot_suggestion', function () { send($(this).text()); });

	$('#chatbot_reset').on('click', function ()
	{
		$.ajax({ url: BASE_URL + 'chat/reset', method: 'POST', headers: { 'X-CSRF-TOKEN': $root.data('csrf') } });
		$messages.html(greetingHtml);
		$input.val('').trigger('focus');
	});
});
