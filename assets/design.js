/* AxioStyle: color boxes, choice buttons and live previews (Design tab and the page Design panel). */
jQuery(function ($) {
	'use strict';

	var D = window.SPPJM_DESIGN || {};
	var L = D.i18n || {};
	var HOOKS = window.SPPJM_DESIGN_HOOKS = window.SPPJM_DESIGN_HOOKS || [];

	/* ---------- Color math (same as SPPJM_Style in PHP) ---------- */

	function hex(h) {
		h = String(h || '').replace('#', '').trim();
		if (/^[0-9a-f]{3}$/i.test(h)) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
		return /^[0-9a-f]{6}$/i.test(h) ? '#' + h.toLowerCase() : null;
	}
	function rgb(h) { h = hex(h) || '#000000'; return [parseInt(h.substr(1, 2), 16), parseInt(h.substr(3, 2), 16), parseInt(h.substr(5, 2), 16)]; }
	function mix(a, b, t) {
		var x = rgb(a), y = rgb(b);
		return '#' + [0, 1, 2].map(function (i) { return ('0' + Math.round(x[i] + (y[i] - x[i]) * t).toString(16)).slice(-2); }).join('');
	}
	function lum(h) {
		return rgb(h).map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); })
			.reduce(function (s, v, i) { return s + v * [0.2126, 0.7152, 0.0722][i]; }, 0);
	}
	function contrast(a, b) { var l1 = lum(a), l2 = lum(b); return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05); }
	function bestOn(h) { return contrast(h, '#ffffff') >= contrast(h, '#111827') ? '#ffffff' : '#111827'; }
	function parseColor(text, allowNone) {
		var v = String(text || '').trim().toLowerCase();
		if (!v) { return ''; }
		if (v === 'transparent' || v === 'none') { return allowNone ? 'transparent' : null; }
		var m = v.match(/^(?:rgba?\s*\()?\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*(?:[,/]\s*[\d.]+%?\s*)?\)?$/);
		if (m) {
			return '#' + [m[1], m[2], m[3]].map(function (n) { return ('0' + Math.min(255, parseInt(n, 10)).toString(16)).slice(-2); }).join('');
		}
		return hex(v);
	}
	window.SPPJM_COLOR = { parse: parseColor, bestOn: bestOn, mix: mix, hex: hex, contrast: contrast };

	/* ---------- Color boxes (work anywhere on the page, also in blocks added later) ---------- */

	var $openPop = null;
	function closePop() {
		if ($openPop) {
			$openPop.prop('hidden', true).closest('.sppjm-cc').find('.sppjm-cc__swatch').attr('aria-expanded', 'false');
			$openPop = null;
		}
	}

	function initCC($cc) {
		if ($cc.data('ready')) { return; }
		$cc.data('ready', 1);
		var none = String($cc.data('none')) === '1';
		var $hex = $cc.find('.sppjm-cc__hex');
		var $rgb = $cc.find('.sppjm-cc__rgb');
		var $sw = $cc.find('.sppjm-cc__swatch');
		var $pop = $cc.find('.sppjm-cc__pop');
		var $iris = $cc.find('.sppjm-cc__iris');
		var $err = $cc.find('.sppjm-cc__error');
		var irisReady = false;
		var quiet = false;

		function paint(v) {
			$sw.toggleClass('is-empty', v === '').toggleClass('is-none', v === 'transparent');
			$sw.css('background-color', v && v !== 'transparent' ? v : '');
		}
		function setValue(v, from) {
			$err.prop('hidden', true).text('');
			$cc.removeClass('is-bad');
			if (from !== 'hex') { $hex.val(v === 'transparent' ? 'none' : v); }
			if (from !== 'rgb') { $rgb.val(v && v !== 'transparent' ? rgb(v).join(', ') : ''); }
			if (from !== 'iris' && irisReady && v && v !== 'transparent') { quiet = true; $iris.iris('color', v); quiet = false; }
			paint(v);
			$cc.data('value', v);
			$cc.trigger('sppjm:change');
		}
		function bad() {
			$cc.addClass('is-bad');
			$err.text(L.bad || '').prop('hidden', false);
		}

		$cc.data('value', parseColor($hex.val(), none) || '');
		paint($cc.data('value'));

		$hex.on('input', function () {
			var v = parseColor($hex.val(), none);
			if (v === null) { bad(); return; }
			setValue(v, 'hex');
		}).on('blur', function () {
			var v = parseColor($hex.val(), none);
			if (v !== null) { $hex.val(v === 'transparent' ? 'none' : v); }
		});
		$rgb.on('input', function () {
			if (!$rgb.val().trim()) { setValue('', 'rgb'); return; }
			var v = parseColor($rgb.val(), false);
			if (!v) { bad(); return; }
			setValue(v, 'rgb');
		});
		$cc.find('.sppjm-cc__clear').on('click', function () { setValue(''); });
		$cc.find('.sppjm-cc__none').on('click', function () { setValue('transparent'); });

		$sw.on('click', function (e) {
			e.preventDefault();
			e.stopPropagation();
			if ($openPop && $openPop[0] === $pop[0]) { closePop(); return; }
			closePop();
			if (!irisReady && $.fn.iris) {
				$iris.iris({
					hide: false,
					width: 230,
					palettes: ['#03002e', '#1f51ff', '#2f7bff', '#ffffff', '#f1f4ff', '#1f2a44', '#15171c', '#d4a72c'],
					change: function (event, ui) {
						if (quiet) { return; }
						setValue(ui.color.toString(), 'iris');
					}
				});
				irisReady = true;
				var v = $cc.data('value');
				if (v && v !== 'transparent') { quiet = true; $iris.iris('color', v); quiet = false; }
			}
			$pop.prop('hidden', false);
			$sw.attr('aria-expanded', 'true');
			$openPop = $pop;
		});
		$pop.on('click', function (e) { e.stopPropagation(); });
	}
	window.SPPJM_initColors = function (root) { $(root || document).find('.sppjm-cc').each(function () { initCC($(this)); }); };
	window.SPPJM_initColors();
	$(document).on('focusin mousedown', '.sppjm-cc', function () { initCC($(this)); });
	$(document).on('click', closePop).on('keydown', function (e) { if (e.key === 'Escape') { closePop(); } });

	/* ---------- Designs ---------- */

	var COLOR_KEYS = ['bg', 'fg', 'title', 'link', 'accent', 'border'];

	/** Read the design fields inside a container. Empty values are kept (they mean "sitewide" on a page). */
	function read($root) {
		var d = {};
		$root.find('.sppjm-themes[data-key] input:checked').each(function () { d.theme = this.value; });
		$root.find('.sppjm-cc[data-key]').each(function () {
			if ($(this).closest('[data-sppjm-design]')[0] !== $root[0]) { return; }
			d[$(this).data('key')] = $(this).data('value') || '';
		});
		$root.find('.sppjm-seg[data-key]').each(function () {
			if ($(this).closest('[data-sppjm-design]')[0] !== $root[0]) { return; }
			var $c = $(this).find('input:checked');
			d[$(this).data('key')] = $c.length ? $c.val() : '';
		});
		$root.find('[data-dkey]').each(function () {
			var k = this.getAttribute('data-dkey');
			if (this.type === 'radio') { if (this.checked) { d[k] = this.value; } else if (!(k in d)) { d[k] = ''; } return; }
			if (this.type === 'checkbox') { d[k] = this.checked ? (this.value || '1') : ''; return; }
			d[k] = String($(this).val() || '').trim();
		});
		return d;
	}

	/** Same as SPPJM_Style::merge(). */
	function merge(base, layers) {
		var d = $.extend({}, base);
		(layers || []).forEach(function (layer) {
			if (!layer) { return; }
			if (layer.theme) { COLOR_KEYS.forEach(function (c) { d[c] = ''; }); }
			Object.keys(layer).forEach(function (k) {
				if (String(layer[k]) !== '') { d[k] = layer[k]; }
			});
		});
		return d;
	}

	/** Same as SPPJM_Style::compile(). */
	function compile(d) {
		var v = {}, classes = [];
		var col = { bg: '', fg: '', title: '', accent: '', link: '', border: '' };
		var t = (D.themes || {})[d.theme];
		if (t) { col.bg = t[0]; col.fg = t[1]; col.title = t[2]; col.accent = t[3]; col.link = t[4]; col.border = t[5]; }
		Object.keys(col).forEach(function (k) { if (d[k]) { col[k] = d[k]; } });
		if (d.bg && d.bg !== 'transparent' && !d.fg) {
			col.fg = bestOn(d.bg);
			if (!d.title) { col.title = col.fg; }
			if (!d.link && col.link && contrast(col.link, d.bg) < 3) { col.link = col.fg; }
		}
		if (col.bg && col.bg !== 'transparent') { v['--sppjm-bg'] = col.bg; classes.push('sppjm-has-bg'); }
		if (col.border && col.border !== 'transparent') { v['--sppjm-border'] = col.border; classes.push('sppjm-has-border'); }
		if (col.fg) { v['--sppjm-fg'] = col.fg; classes.push('sppjm-has-fg'); }
		if (col.link) { v['--sppjm-link'] = col.link; classes.push('sppjm-has-link'); }
		if (col.title) { v['--sppjm-title'] = col.title; classes.push('sppjm-has-title'); }
		var accent = col.accent || col.title;
		if (accent) { v['--sppjm-accent'] = accent; v['--sppjm-accent-on'] = bestOn(accent); }
		if (d.title_style && d.title_style !== 'theme') { classes.push('sppjm-ts-' + d.title_style); }
		if (classes.indexOf('sppjm-has-bg') !== -1 || classes.indexOf('sppjm-has-border') !== -1) {
			v['--sppjm-pad'] = { s: '10px 12px', m: '16px 18px', l: '22px 24px' }[d.pad] || '16px 18px';
			v['--sppjm-radius'] = { none: '0px', s: '4px', m: '10px', l: '18px' }[d.corners] || '10px';
		}
		var gaps = { s: '12px', m: '22px', l: '34px' };
		if (gaps[d.gap]) { v['--sppjm-gap'] = gaps[d.gap]; classes.push('sppjm-has-gap'); }
		var out = { vars: v, classes: classes };
		HOOKS.forEach(function (fn) { fn(d, out); });
		if (Object.keys(out.vars).length || out.classes.length) { out.classes.unshift('sppjm-look'); }
		return out;
	}
	window.SPPJM_DESIGN_API = { read: read, merge: merge, compile: compile };

	function paintPreview($pv, c) {
		$pv.find('.sppjm-pv-block').each(function () {
			var el = this;
			var ps = [];
			for (var i = 0; i < el.style.length; i++) { if (el.style[i].indexOf('--') === 0) { ps.push(el.style[i]); } }
			ps.forEach(function (p) { el.style.removeProperty(p); });
			el.className = 'widget sppjm-block sppjm-pv-block ' + c.classes.join(' ');
			Object.keys(c.vars).forEach(function (k) { el.style.setProperty(k, c.vars[k]); });
		});
		// The sample button uses the accent too.
		$pv.find('.sppjm-pv-btn').each(function () {
			this.style.setProperty('--sppjm-accent', c.vars['--sppjm-accent'] || '');
			this.style.setProperty('--sppjm-accent-on', c.vars['--sppjm-accent-on'] || '');
		});
	}

	$('[data-sppjm-design]').each(function () {
		var $root = $(this);
		var mode = $root.attr('data-sppjm-design');
		var $pv = $root.find($root.attr('data-preview') || '.sppjm-pv').first();
		var $state = $root.find('.sppjm-design-panel__state');
		function render() {
			var d = read($root);
			var full = mode === 'page' ? merge(D.site || {}, [d]) : merge({}, [d]);
			if (mode === 'page' && $state.length) {
				var any = Object.keys(d).some(function (k) { return String(d[k]) !== ''; });
				$state.toggleClass('is-set', any);
			}
			paintPreview($pv, compile(full));
		}
		$root.data('render', render);
		$root.on('change input', 'input, select, textarea', render);
		$root.on('sppjm:change', '.sppjm-cc', render);
		render();
	});

	/* ---------- Unsaved changes (Design tab only) ---------- */

	var $form = $('form[data-sppjm-design="site"]');
	if ($form.length && D.warn) {
		var dirty = false, submitting = false;
		var mark = function () {
			if (dirty) { return; }
			dirty = true;
			$('.sppjm-design-state').text(L.unsaved || '').addClass('is-warn');
		};
		$form.on('change input', 'input, select, textarea', mark);
		$form.on('sppjm:change', '.sppjm-cc', mark);
		$form.on('submit', function () { submitting = true; });
		window.addEventListener('beforeunload', function (e) {
			if (dirty && !submitting) { e.preventDefault(); e.returnValue = L.leave || ''; return L.leave; }
		});
	}
});
