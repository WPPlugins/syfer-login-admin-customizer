/**
 * Syfer Login & Admin Customizer – Admin JS
 * Colour pickers, media uploader, presets, contrast warnings and live previews.
 *
 * Data comes from PHP through the `wcuiAdmin` object:
 *   page    'login' | 'admin'
 *   presets { key: { primary_color, admin_bg, ... } }
 *   pairs   [ { label, fg, bg } ]   colour pairs checked for WCAG contrast
 *   i18n    translated strings
 */
(function ($) {
    'use strict';

    var cfg = window.wcuiAdmin || { page: '', presets: {}, pairs: [], i18n: {} };
    var LOGIN = 'wcui_login_options';
    var ADMIN = 'wcui_admin_options';
    var HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;

    var raf = window.requestAnimationFrame || function (fn) { return window.setTimeout(fn, 16); };
    var applyingPreset = false;
    var scheduled = false;

    /* ------------------------------------------------------------------ */
    /*  Colour maths (mirrors includes/helpers.php)                       */
    /* ------------------------------------------------------------------ */
    function expandHex(hex) {
        hex = String(hex || '').replace('#', '');
        if (hex.length === 3) {
            hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
        }
        return /^[0-9a-f]{6}$/i.test(hex) ? hex.toLowerCase() : '';
    }

    function luminance(hex) {
        hex = expandHex(hex);
        if (!hex) { return 0; }
        var ch = [0, 2, 4].map(function (i) {
            var c = parseInt(hex.substr(i, 2), 16) / 255;
            return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * ch[0] + 0.7152 * ch[1] + 0.0722 * ch[2];
    }

    function contrast(a, b) {
        var la = luminance(a), lb = luminance(b);
        if (lb > la) { var t = la; la = lb; lb = t; }
        return (la + 0.05) / (lb + 0.05);
    }

    function readableText(bg) {
        var light = '#ffffff', dark = '#111827';
        var cl = contrast(light, bg);
        if (cl >= 4.5) { return light; }
        return contrast(dark, bg) >= cl ? dark : light;
    }

    function isDark(hex) {
        return luminance(hex) < 0.179;
    }

    /* ------------------------------------------------------------------ */
    /*  Safe URL handling (never build HTML from user input)              */
    /* ------------------------------------------------------------------ */
    function safeUrl(url) {
        return /^(https?:\/\/|\/)/i.test(String(url || ''));
    }

    function cssUrl(url) {
        if (!safeUrl(url)) { return 'none'; }
        return 'url("' + String(url).replace(/["\\\n\r]/g, encodeURIComponent) + '")';
    }

    function setThumb(sel, url, cls) {
        var $box = $(sel).empty();
        if (safeUrl(url)) {
            $('<img>', { 'class': cls, alt: '' }).attr('src', url).appendTo($box);
        }
    }

    function setVar($el, name, value) {
        if ($el.length) { $el[0].style.setProperty(name, value); }
    }

    /* ------------------------------------------------------------------ */
    /*  Field access (jQuery sets are cached once)                        */
    /* ------------------------------------------------------------------ */
    var cache = {};

    function field(group, key) {
        var name = group + '[' + key + ']';
        if (!cache[name] || !cache[name].length) {
            cache[name] = $('[name="' + name + '"]');
        }
        return cache[name];
    }

    function raw(group, key) {
        var $f = field(group, key);
        if (!$f.length) { return ''; }
        var $cb = $f.filter(':checkbox');
        if ($cb.length) { return $cb.is(':checked') ? '1' : '0'; }
        return $.trim($f.last().val());
    }

    function color(group, key, fallback) {
        var v = raw(group, key);
        if (HEX.test(v)) { return v; }
        var def = field(group, key).data('default-color');
        return fallback || def || '';
    }

    function num(group, key, fallback) {
        var n = parseInt(raw(group, key), 10);
        return isNaN(n) ? fallback : n;
    }

    /* ------------------------------------------------------------------ */
    /*  Coalesced refresh: one repaint per animation frame                */
    /* ------------------------------------------------------------------ */
    function schedule() {
        if (scheduled) { return; }
        scheduled = true;
        raf(function () {
            scheduled = false;
            if (cfg.page === 'login') { refreshLoginPreview(); }
            if (cfg.page === 'admin') { refreshAdminPreview(); }
            updateContrastWarnings();
        });
    }

    function clearActivePreset() {
        $('.wcui-preset-btn').removeClass('active');
    }

    /* ------------------------------------------------------------------ */
    /*  Colour pickers                                                    */
    /* ------------------------------------------------------------------ */
    function initPickers() {
        $('.wcui-color-field').wpColorPicker({
            change: function (event, ui) {
                if (ui && ui.color) { $(this).val(ui.color.toString()); }
                if (!applyingPreset) { clearActivePreset(); }
                schedule();
            },
            clear: function () {
                $(this).val('');
                if (!applyingPreset) { clearActivePreset(); }
                schedule();
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Media library (one reusable frame per field)                      */
    /* ------------------------------------------------------------------ */
    var frames = {};

    $(document).on('click', '.wcui-upload-btn', function (e) {
        e.preventDefault();
        var urlSel = $(this).data('target');
        var idSel = $(this).data('idTarget');

        if (!frames[urlSel]) {
            var frame = wp.media({
                title: cfg.i18n.chooseImage,
                button: { text: cfg.i18n.useImage },
                library: { type: 'image' },
                multiple: false
            });
            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                $(urlSel).val(att.url);
                $(idSel).val(att.id);
                renderThumbs();
                schedule();
            });
            frames[urlSel] = frame;
        }
        frames[urlSel].open();
    });

    $(document).on('click', '.wcui-remove-btn', function (e) {
        e.preventDefault();
        $($(this).data('target')).val('');
        $($(this).data('idTarget')).val('');
        renderThumbs();
        schedule();
    });

    function renderThumbs() {
        if (!$('#wcui_logo_preview').length) { return; }
        setThumb('#wcui_logo_preview', $('#wcui_logo_url').val(), 'wcui-thumb-logo');
        setThumb('#wcui_bg_image_preview', $('#wcui_page_bg_image').val(), 'wcui-thumb-bg');
    }

    /* ------------------------------------------------------------------ */
    /*  Range sliders, generic input handling, reset confirmation         */
    /* ------------------------------------------------------------------ */
    $(document).on('input change', '.wcui-wrap input[type="range"]', function () {
        var $val = $('#' + this.id + '_val');
        var unit = $val.data('unit');
        if (unit === undefined) {
            unit = $val.text().replace(/[0-9.\-\s]/g, '');
            $val.data('unit', unit);
        }
        $val.text(this.value + unit);
    });

    $(document).on('input change', '.wcui-wrap input, .wcui-wrap select, .wcui-wrap textarea', schedule);

    $(document).on('click', '[data-wcui-confirm]', function (e) {
        if (!window.confirm(cfg.i18n.confirmReset)) {
            e.preventDefault();
        }
    });

    /* ------------------------------------------------------------------ */
    /*  Contrast warnings                                                 */
    /* ------------------------------------------------------------------ */
    function resolveToken(group, token) {
        if (token.charAt(0) === '#') { return token; }
        if (token.indexOf('auto:') === 0) { return readableText(color(group, token.substr(5))); }
        return color(group, token);
    }

    function updateContrastWarnings() {
        var $box = $('#wcui-contrast-warnings');
        if (!$box.length || !cfg.pairs) { return; }
        var group = cfg.page === 'login' ? LOGIN : ADMIN;
        var $list = $box.find('.wcui-contrast-list').empty();
        var count = 0;

        $.each(cfg.pairs, function (i, pair) {
            var fg = resolveToken(group, pair.fg);
            var bg = resolveToken(group, pair.bg);
            if (!expandHex(fg) || !expandHex(bg)) { return; }
            var ratio = contrast(fg, bg);
            if (ratio < 4.5) {
                count++;
                $('<li>').text(
                    cfg.i18n.contrastLine
                        .replace('%1$s', pair.label)
                        .replace('%2$s', ratio.toFixed(2))
                ).appendTo($list);
            }
        });
        $box.prop('hidden', count === 0);
    }

    /* ------------------------------------------------------------------ */
    /*  Login page live preview                                           */
    /* ------------------------------------------------------------------ */
    var lastLogo = null;

    function refreshLoginPreview() {
        var $bg = $('#wcui-preview-bg');
        if (!$bg.length) { return; }

        var g = LOGIN;
        var $form = $('#wcui-preview-form');
        var $btn = $('#wcui-preview-btn');
        var $layer = $('#wcui-preview-bg-layer');

        // Background, blur and overlay
        $bg.css('background-color', color(g, 'page_bg_color'));
        var bgImg = raw(g, 'page_bg_image');
        var blur = num(g, 'page_bg_blur', 0);
        if (safeUrl(bgImg)) {
            $layer.css({
                'background-image': cssUrl(bgImg),
                'filter': blur > 0 ? 'blur(' + blur + 'px)' : 'none',
                'transform': blur > 0 ? 'scale(1.08)' : 'none'
            });
        } else {
            $layer.css({ 'background-image': 'none', 'filter': 'none', 'transform': 'none' });
        }

        var opacity = num(g, 'page_bg_overlay_opacity', 0);
        var ov = expandHex(color(g, 'page_bg_overlay', '#000000'));
        if (safeUrl(bgImg) && opacity > 0 && ov) {
            $('#wcui-preview-overlay').css('background-color',
                'rgba(' + parseInt(ov.substr(0, 2), 16) + ',' + parseInt(ov.substr(2, 2), 16) + ',' +
                parseInt(ov.substr(4, 2), 16) + ',' + (opacity / 100).toFixed(2) + ')');
        } else {
            $('#wcui-preview-overlay').css('background-color', 'transparent');
        }

        // Logo (DOM nodes, never an HTML string)
        var logoUrl = raw(g, 'logo_url');
        var $logo = $('#wcui-preview-logo');
        if (logoUrl !== lastLogo) {
            lastLogo = logoUrl;
            $logo.empty();
            if (safeUrl(logoUrl)) {
                $('<img>', { alt: '' }).attr('src', logoUrl).appendTo($logo);
            } else {
                $('<span>', { 'class': 'dashicons dashicons-wordpress wcui-preview-wp-logo' }).appendTo($logo);
            }
        }
        $logo.find('img').css({
            'max-width': num(g, 'logo_width', 200) + 'px',
            'max-height': num(g, 'logo_height', 80) + 'px'
        });

        // Form box
        $form.css({
            'background-color': color(g, 'form_bg_color'),
            'border-radius': num(g, 'form_border_radius', 4) + 'px',
            'box-shadow': raw(g, 'form_shadow') === '0' ? 'none' : '0 2px 12px rgba(0,0,0,.08)'
        });
        $form.find('label').css({
            'color': color(g, 'label_color'),
            'font-size': num(g, 'label_font_size', 14) + 'px'
        });
        $form.find('input[type="text"], input[type="password"]').css({
            'background-color': color(g, 'field_bg_color'),
            'color': color(g, 'field_text_color'),
            'border': '1px solid ' + color(g, 'field_border_color'),
            'border-radius': num(g, 'field_border_radius', 4) + 'px'
        });

        // Button
        $btn.css({
            'background-color': color(g, 'btn_bg_color'),
            'color': color(g, 'btn_text_color'),
            'border-radius': num(g, 'btn_border_radius', 4) + 'px'
        });

        // Links and small controls
        $('#wcui-preview-links .wcui-fake-link').css('color', color(g, 'link_color'));
        $('#wcui-preview-checkbox').css({
            'accent-color': color(g, 'checkbox_accent'),
            'border-color': color(g, 'checkbox_border')
        });
        $('#wcui-preview-toggle').css('color', color(g, 'toggle_icon_color'));
        $('#wcui-preview-tooltip').css('color', color(g, 'tooltip_color'));

        // Messages
        var msgRadius = num(g, 'msg_border_radius', 4) + 'px';
        $('#wcui-preview-msg').css({
            'background-color': color(g, 'msg_bg_color'),
            'color': color(g, 'msg_text_color'),
            'border-left-color': color(g, 'msg_border_color'),
            'border-radius': msgRadius
        });
        $('#wcui-preview-err').css({
            'background-color': color(g, 'err_bg_color'),
            'color': color(g, 'err_text_color'),
            'border-left-color': color(g, 'err_border_color'),
            'border-radius': msgRadius
        }).find('.wcui-fake-link').css('color', color(g, 'err_link_color'));

        // Hover colours travel as CSS custom properties (no <style> churn)
        setVar($bg, '--wcui-btn-hover-bg', color(g, 'btn_hover_bg_color'));
        setVar($bg, '--wcui-btn-hover-text', color(g, 'btn_hover_text_color'));
        setVar($bg, '--wcui-toggle-hover', color(g, 'toggle_icon_hover'));
    }

    /* ------------------------------------------------------------------ */
    /*  Admin palette: presets and live mock-up                           */
    /* ------------------------------------------------------------------ */
    function paintSwatches() {
        $('.wcui-preset-btn').each(function () {
            var p = cfg.presets[$(this).data('preset')];
            if (!p) { return; }
            var $sw = $(this).find('.wcui-preset-swatch');
            $sw.css('background-color', p.base_bg);
            $sw.children().css('background-color', p.primary_color);
            $sw.toggleClass('wcui-swatch-light', !isDark(p.base_bg));
        });
    }

    function markMatchingPreset() {
        var current = {};
        $.each(['primary_color', 'admin_bg', 'base_bg', 'base_text', 'hover_bg', 'submenu_bg'], function (i, k) {
            current[k] = color(ADMIN, k).toLowerCase();
        });
        $('.wcui-preset-btn').each(function () {
            var p = cfg.presets[$(this).data('preset')];
            var same = !!p;
            $.each(current, function (k, v) { if (!p || String(p[k]).toLowerCase() !== v) { same = false; } });
            $(this).toggleClass('active', same);
        });
    }

    $(document).on('click', '.wcui-preset-btn', function (e) {
        e.preventDefault();
        var p = cfg.presets[$(this).data('preset')];
        if (!p) { return; }

        applyingPreset = true;
        $.each(p, function (key, value) {
            var $input = field(ADMIN, key);
            if (!$input.length) { return; }
            $input.val(value);
            if ($input.closest('.wp-picker-container').length) {
                $input.wpColorPicker('color', value);
            }
        });
        applyingPreset = false;

        clearActivePreset();
        $(this).addClass('active');
        schedule();
    });

    function refreshAdminPreview() {
        var $root = $('#wcui-mock-admin-container');
        if (!$root.length) { return; }

        var g = ADMIN;
        var primary = color(g, 'primary_color');
        var baseBg = color(g, 'base_bg');
        var adminBg = color(g, 'admin_bg');
        var baseText = color(g, 'base_text');
        var hoverBg = color(g, 'hover_bg');
        var subBg = color(g, 'submenu_bg');

        var darkAdmin = isDark(adminBg);
        var primaryText = readableText(primary);
        var hoverText = readableText(hoverBg);
        var subHover = readableText(subBg);
        var subActive = contrast(primary, subBg) >= 4.5 ? primary : subHover;

        $('#wcui-mock-adminbar').css({ 'background-color': baseBg, 'color': baseText });
        $('#wcui-mock-adminbar .dashicons').css('color', baseText);

        $('#wcui-mock-sidebar').css('background-color', baseBg);
        $('.wcui-mock-menu-item:not(.active)').css('color', baseText);
        $('.wcui-mock-menu-item:not(.active) .wcui-mock-menu-icon').css('color', baseText);
        $('.wcui-mock-menu-item.active').css({ 'background-color': primary, 'color': primaryText });
        $('.wcui-mock-menu-item.active .wcui-mock-menu-icon').css('color', primaryText);

        $('#wcui-mock-submenu').css('background-color', subBg);
        $('.wcui-mock-sub-item:not(.active)').css('color', baseText);
        $('#wcui-mock-sub-active').css({ 'color': subActive, 'font-weight': '700' });
        $('#wcui-mock-collapse').css('color', baseText);
        $('#wcui-mock-badge').css({ 'background-color': primary, 'color': primaryText });

        $('#wcui-mock-content').css('background-color', adminBg);
        $('#wcui-mock-content h3').css('color', darkAdmin ? '#f1f5f9' : '#1e1e1e');
        $('.wcui-mock-notice').css('border-left-color', primary);
        $('.wcui-mock-card').css({
            'background': darkAdmin ? '#1e293b' : '#ffffff',
            'border-color': darkAdmin ? '#334155' : '#c3c4c7'
        });
        $('.wcui-mock-card h4').css('color', darkAdmin ? '#f1f5f9' : '#1e1e1e');
        $('.wcui-mock-card p').css('color', darkAdmin ? '#94a3b8' : '#50575e');

        $('#wcui-mock-primary-btn').css({ 'background-color': primary, 'border-color': primary, 'color': primaryText });
        $('#wcui-mock-secondary-btn').css({ 'border-color': primary, 'color': primary });
        $('#wcui-mock-link').css('color', primary);

        // Hover states use custom properties, applied by admin.css
        setVar($root, '--wcui-hover-bg', hoverBg);
        setVar($root, '--wcui-hover-text', hoverText);
        setVar($root, '--wcui-sub-hover-text', subHover);
        setVar($root, '--wcui-primary', primary);
    }

    /* ------------------------------------------------------------------ */
    /*  Boot                                                              */
    /* ------------------------------------------------------------------ */
    $(function () {
        initPickers();
        paintSwatches();
        if (cfg.page === 'admin') { markMatchingPreset(); }
        refreshLoginPreview();
        refreshAdminPreview();
        updateContrastWarnings();
    });

})(jQuery);
