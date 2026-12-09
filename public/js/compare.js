/* So sánh khách sạn: nút "Compare" cạnh nút "Book" (partial site/partials/compare_button.blade.php).
 * Danh sách khách sạn đã chọn lưu trong localStorage (tối đa 4) dạng [{id, name}].
 * - Nút Compare: bấm để thêm / bỏ; khách sạn đã chọn thì nút đổi thành "added".
 * - Menu "compare": hiện số khách sạn đang chọn, link tới compare?hotels=<id,id>.
 * - Thanh nổi dưới màn hình: liệt kê khách sạn đã chọn + nút "Compare now".
 * - Trang /compare: danh sách trên URL là chuẩn (mở link người khác gửi cũng thấy đúng), nút × xoá rồi tải lại.
 */
$(function ()
{
	'use strict';

	var KEY = 'travelvn_compare';
	var MAX = 4;

	// Đọc danh sách; localStorage bị chặn / dữ liệu hỏng -> coi như rỗng
	function load()
	{
		try {
			var list = JSON.parse(localStorage.getItem(KEY) || '[]');
			return $.isArray(list) ? list.filter(function (h) { return h && parseInt(h.id, 10) > 0; }).slice(0, MAX) : [];
		} catch (e) { return []; }
	}

	function save(list)
	{
		try { localStorage.setItem(KEY, JSON.stringify(list.slice(0, MAX))); } catch (e) { /* trình duyệt chặn lưu */ }
		render();
	}

	function has(list, id) { return list.some(function (h) { return +h.id === +id; }); }

	function compareUrl(list)
	{
		var ids = list.map(function (h) { return +h.id; });
		return BASE_URL + 'compare' + (ids.length ? '?hotels=' + ids.join(',') : '');
	}

	// Thanh nổi: tạo 1 lần, nội dung vẽ lại mỗi khi danh sách đổi
	var $bar = $('<div class="compare_bar" role="region" aria-label="Hotels to compare"></div>').appendTo('body');

	function render()
	{
		var list = load();

		// Nút Compare trên trang
		$('.compare_toggle').each(function ()
		{
			var on = has(list, $(this).data('id'));
			$(this).attr('aria-pressed', on ? 'true' : 'false')
				.closest('.compare_button').toggleClass('active', on);
			$(this).find('.compare_toggle_text').text(on ? 'added' : 'compare');
		});

		// Menu
		$('.compare_nav_link').attr('href', compareUrl(list));
		$('.compare_count').text(list.length ? '(' + list.length + ')' : '');

		// Thanh nổi: không hiện trên chính trang so sánh hoặc khi chưa chọn gì
		if (!list.length || $('#compare_page').length) { $bar.removeClass('show').empty(); return; }

		var $items = $('<div class="compare_bar_items"></div>');
		list.forEach(function (h)
		{
			$('<span class="compare_bar_item"></span>')
				.text(h.name || ('Hotel #' + h.id))
				.append($('<button type="button" class="compare_bar_remove" title="Remove">&times;</button>').attr('data-id', h.id))
				.appendTo($items);
		});
		var $go = $('<a class="compare_bar_go"></a>').attr('href', compareUrl(list))
			.text(list.length > 1 ? 'Compare now (' + list.length + ')' : 'Pick 1 more hotel');
		if (list.length < 2) { $go.addClass('disabled').attr('aria-disabled', 'true'); }

		$bar.empty().append($items, $go, $('<button type="button" class="compare_bar_clear">Clear</button>')).addClass('show');
	}

	// Thông báo ngắn (vd: đã đủ 4 khách sạn)
	function toast(msg)
	{
		var $t = $('<div class="compare_toast"></div>').text(msg).appendTo('body');
		setTimeout(function () { $t.addClass('show'); }, 10);
		setTimeout(function () { $t.removeClass('show'); setTimeout(function () { $t.remove(); }, 300); }, 2600);
	}

	$(document).on('click', '.compare_toggle', function ()
	{
		var id = +$(this).data('id');
		var list = load();

		if (has(list, id)) {
			save(list.filter(function (h) { return +h.id !== id; }));
			return;
		}
		if (list.length >= MAX) {
			toast('You can compare up to ' + MAX + ' hotels. Remove one first.');
			return;
		}
		list.push({ id: id, name: String($(this).data('name') || '') });
		save(list);
	});

	$(document).on('click', '.compare_bar_remove', function ()
	{
		var id = +$(this).data('id');
		save(load().filter(function (h) { return +h.id !== id; }));
	});

	$(document).on('click', '.compare_bar_clear', function () { save([]); });

	$(document).on('click', '.compare_bar_go.disabled', function (e) { e.preventDefault(); });

	// ---- Trang /compare ----
	var $page = $('#compare_page');
	if ($page.length) {
		// Đồng bộ danh sách trình duyệt theo đúng các khách sạn đang hiển thị (lấy tên từ bảng)
		var ids = String($page.data('ids') || '').split(',').filter(Boolean);
		if (ids.length) {
			save(ids.map(function (id)
			{
				var name = $page.find('.compare_remove[data-id="' + id + '"]').closest('th').find('.cmp_name').text();
				return { id: +id, name: $.trim(name) };
			}));
		} else if (load().length) {
			// Mở /compare không có id nhưng trình duyệt đã có danh sách -> chuyển sang trang có id
			window.location.replace(compareUrl(load()));
			return;
		}

		$page.on('click', '.compare_remove', function ()
		{
			var id = +$(this).data('id');
			var list = load().filter(function (h) { return +h.id !== id; });
			save(list);
			window.location.href = compareUrl(list);
		});

		$page.on('click', '.compare_clear', function ()
		{
			save([]);
			window.location.href = compareUrl([]);
		});
	}

	render();
});
