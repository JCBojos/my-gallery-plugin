/* My Gallery – admin */
(function ($) {
	'use strict';

	var t = (window.mygalAdmin && window.mygalAdmin.i18n) || {};

	/* ---------- Item editor: type toggle + media pickers ---------- */
	function togglePanels() {
		var type = $('input[name="mygal_type"]:checked').val();
		$('.mygal-box__panel').each(function () {
			$(this).prop('hidden', $(this).data('panel') !== type);
		});
		var src = $('input[name="mygal_video_src"]:checked').val();
		$('[data-vsrc]').each(function () {
			$(this).prop('hidden', $(this).data('vsrc') !== src);
		});
	}
	$(document).on('change', 'input[name="mygal_type"], input[name="mygal_video_src"]', togglePanels);

	$(document).on('click', '.mygal-pick__btn', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.mygal-pick');
		var type = $box.data('type');
		var frame = wp.media({
			title: type === 'video' ? t.chooseVideo : t.chooseImage,
			button: { text: t.use },
			library: { type: type },
			multiple: false
		});
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			$box.find('.mygal-pick__input').val(a.id);
			var html;
			if (type === 'image') {
				var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
				html = '<img class="mygal-pick__img" src="' + url + '" alt="" />';
			} else {
				html = '<span class="mygal-pick__file"></span>';
			}
			$box.find('.mygal-pick__preview').html(html);
			if (type !== 'image') { $box.find('.mygal-pick__file').text(a.filename || a.title); }
			$box.find('.mygal-pick__clear').prop('hidden', false);
		});
		frame.open();
	});

	$(document).on('click', '.mygal-pick__clear', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.mygal-pick');
		$box.find('.mygal-pick__input').val('');
		$box.find('.mygal-pick__preview').empty();
		$(this).prop('hidden', true);
	});

	/* ---------- Settings: tabs, colour pickers, range read-outs ---------- */
	function showTab(id) {
		$('.mygal-tabs .nav-tab').removeClass('nav-tab-active').filter('[data-tab="' + id + '"]').addClass('nav-tab-active');
		$('.mygal-tabpanel').prop('hidden', true).filter('#mygal-tab-' + id).prop('hidden', false);
		try { window.sessionStorage.setItem('mygalTab', id); } catch (e) {}
	}
	$(document).on('click', '.mygal-tabs .nav-tab', function (e) {
		e.preventDefault();
		showTab($(this).data('tab'));
	});

	$(function () {
		togglePanels();

		if ($('.mygal-tabs').length) {
			var saved = null;
			try { saved = window.sessionStorage.getItem('mygalTab'); } catch (e) {}
			if (saved && $('#mygal-tab-' + saved).length) { showTab(saved); }
		}
		if ($.fn.wpColorPicker) { $('.mygal-color').wpColorPicker(); }
	});

	$(document).on('input change', '.mygal-range', function () {
		$(this).siblings('.mygal-range__out').text(this.value);
	});

	/* ---------- Bulk add ---------- */
	var bulkFrame;
	$('#mygal-bulk-btn').on('click', function (e) {
		e.preventDefault();
		if (!bulkFrame) {
			bulkFrame = wp.media({
				title: t.bulkTitle,
				button: { text: t.bulkUse },
				library: { type: ['image', 'video'] },
				multiple: 'add'
			});
			bulkFrame.on('select', function () {
				var ids = bulkFrame.state().get('selection').map(function (m) { return m.id; });
				if (!ids.length) { return; }
				var cats = $('.mygal-bulk__catbox:checked').map(function () { return this.value; }).get();
				var $s = $('#mygal-bulk-status').removeClass('is-error').text(t.working);
				$.post(window.mygalAdmin.ajax, {
					action: 'mygal_bulk_add',
					nonce: window.mygalAdmin.nonce,
					ids: ids,
					cats: cats
				}).done(function (r) {
					if (r && r.success) { $s.text(r.data.count + ' ' + t.added); }
					else { $s.addClass('is-error').text(t.error); }
				}).fail(function () { $s.addClass('is-error').text(t.error); });
			});
		}
		bulkFrame.open();
	});
})(jQuery);
