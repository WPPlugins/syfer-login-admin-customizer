<?php
/**
 * Admin dashboard palette: CSS builder, static-file cache, enqueueing,
 * front-end admin bar support and the schema upgrade routine.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ------------------------------------------------------------------ */
/*  Colours used by the builder (always valid, with defaults)         */
/* ------------------------------------------------------------------ */
function wcui_admin_colors( $o ) {
    $d = wcui_default_admin_options();
    $c = array();
    foreach ( wcui_admin_color_keys() as $k ) {
        $c[ $k ] = wcui_color( isset( $o[ $k ] ) ? $o[ $k ] : '', $d[ $k ] );
    }
    return $c;
}

/* ------------------------------------------------------------------ */
/*  CSS: top admin bar (shared by wp-admin and the front end)         */
/* ------------------------------------------------------------------ */
function wcui_build_admin_bar_css( $c ) {
    $base_bg    = $c['base_bg'];
    $base_text  = $c['base_text'];
    $hover_bg   = $c['hover_bg'];
    $submenu_bg = $c['submenu_bg'];
    $hover_text = wcui_readable_text( $hover_bg );

    return strtr(
        '#wpadminbar {
    background: {$base_bg} !important;
    color: {$base_text} !important;
}
#wpadminbar .ab-item,
#wpadminbar a.ab-item,
#wpadminbar > #wp-toolbar span.ab-label,
#wpadminbar > #wp-toolbar span.noticon {
    color: {$base_text} !important;
}
#wpadminbar .ab-icon::before,
#wpadminbar .ab-item::before {
    color: {$base_text} !important;
}
#wpadminbar:not(.mobile) .ab-top-menu > li:hover > .ab-item,
#wpadminbar:not(.mobile) .ab-top-menu > li.hover > .ab-item,
#wpadminbar:not(.mobile) .ab-top-menu > li > .ab-item:focus {
    background: {$hover_bg} !important;
    color: {$hover_text} !important;
}
#wpadminbar:not(.mobile) .ab-top-menu > li:hover > .ab-item .ab-icon::before,
#wpadminbar:not(.mobile) .ab-top-menu > li.hover > .ab-item .ab-icon::before {
    color: {$hover_text} !important;
}
#wpadminbar .menupop .ab-sub-wrapper {
    background: {$submenu_bg} !important;
}
#wpadminbar .quicklinks .menupop ul li a {
    color: {$base_text} !important;
}
#wpadminbar .quicklinks .menupop ul li a:hover,
#wpadminbar .quicklinks .menupop ul li a:focus {
    color: {$hover_text} !important;
    background: {$hover_bg} !important;
}',
        array(
        '{$base_bg}' => $base_bg,
        '{$base_text}' => $base_text,
        '{$hover_bg}' => $hover_bg,
        '{$hover_text}' => $hover_text,
        '{$submenu_bg}' => $submenu_bg
        )
    );
}

/* ------------------------------------------------------------------ */
/*  Dropdown (<select>) list styling                                  */
/* ------------------------------------------------------------------ */

/**
 * The open list of a normal <select> is drawn by the browser / OS, so its
 * highlight cannot be coloured with regular CSS. Chromium-based browsers
 * (Chrome, Edge, ...) offer `appearance: base-select`, which makes the list
 * stylable. Everything is wrapped in @supports, so other browsers simply keep
 * their native dropdown.
 */
function wcui_build_select_css( $c ) {
    $primary      = $c['primary_color'];
    $primary_rgb  = wcui_hex_to_rgb( $primary );
    $primary_text = wcui_readable_text( $primary );

    return strtr(
        '@supports (appearance: base-select) {
    body.wp-admin select:not([multiple]):not([size]),
    body.wp-admin select:not([multiple]):not([size])::picker(select) {
        appearance: base-select;
    }
    body.wp-admin select:not([multiple]):not([size])::picker-icon {
        display: none;
    }
    body.wp-admin select:not([multiple]):not([size])::picker(select) {
        margin-top: 2px;
        padding: 4px 0;
        background: #ffffff;
        border: 1px solid {$primary};
        border-radius: 4px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
    }
    body.wp-admin select:not([multiple]):not([size]) option {
        display: flex;
        align-items: center;
        box-sizing: border-box;
        height: auto;
        min-height: 30px;
        padding: 4px 12px;
        color: #2c3338;
        background: transparent;
        font-size: 13px;
        line-height: 1.5;
        overflow: visible;
        height: auto;
        min-height: 0;
        text-shadow: none;
        white-space: nowrap;
    }
    body.wp-admin select:not([multiple]):not([size]) option::checkmark {
        display: none;
    }
    body.wp-admin select:not([multiple]):not([size]) option:checked {
        background: rgba({$primary_rgb}, 0.12);
    }
    body.wp-admin select:not([multiple]):not([size]) option:hover,
    body.wp-admin select:not([multiple]):not([size]) option:focus,
    body.wp-admin select:not([multiple]):not([size]) option:active {
        background: {$primary};
        color: {$primary_text};
    }
}',
        array(
        '{$primary}' => $primary,
        '{$primary_rgb}' => $primary_rgb,
        '{$primary_text}' => $primary_text
        )
    );
}

/* ------------------------------------------------------------------ */
/*  Block editor (Add / Edit Post, Page, Site Editor)                 */
/* ------------------------------------------------------------------ */

/**
 * The block editor is a React app. Its components read their colours from
 * --wp-components-color-accent*, and some wrappers set those variables inline
 * (which beats a normal stylesheet rule). Declaring them with !important on
 * every element of the editor screen makes the brand colour win everywhere,
 * including popovers and modals, which render outside the editor wrapper.
 */
function wcui_build_editor_css( $c ) {
    $primary      = $c['primary_color'];
    $primary_rgb  = wcui_hex_to_rgb( $primary );
    $primary_text = wcui_readable_text( $primary );
    $p10          = wcui_shade( $primary, 1 );
    $p20          = wcui_shade( $primary, 2 );

    return strtr(
        'body.block-editor-page *,
body.site-editor-php * {
    --wp-admin-theme-color: {$primary} !important;
    --wp-admin-theme-color--rgb: {$primary_rgb} !important;
    --wp-admin-theme-color-darker-10: {$p10} !important;
    --wp-admin-theme-color--darker-10: {$p10} !important;
    --wp-admin-theme-color-darker-20: {$p20} !important;
    --wp-admin-theme-color--darker-20: {$p20} !important;
    --wp-components-color-accent: {$primary} !important;
    --wp-components-color-accent-darker-10: {$p10} !important;
    --wp-components-color-accent-darker-20: {$p20} !important;
    --wp-components-color-accent-inverted: {$primary_text} !important;
}
body.block-editor-page .components-button.is-primary,
body.site-editor-php .components-button.is-primary {
    background: {$primary};
    color: {$primary_text};
}
body.block-editor-page .components-button.is-primary:hover:not(:disabled),
body.site-editor-php .components-button.is-primary:hover:not(:disabled) {
    background: {$p10};
    color: {$primary_text};
}
body.block-editor-page .components-button.is-link,
body.site-editor-php .components-button.is-link {
    color: {$primary};
}',
        array(
        '{$primary}' => $primary,
        '{$primary_rgb}' => $primary_rgb,
        '{$p10}' => $p10,
        '{$p20}' => $p20,
        '{$primary_text}' => $primary_text
        )
    );
}

/**
 * Same variables inside the editor canvas (an iframe that does not inherit
 * the page's stylesheets): block selection outlines, links, etc.
 */
add_filter( 'block_editor_settings_all', 'wcui_editor_canvas_styles' );

function wcui_editor_canvas_styles( $settings ) {
    $o = wcui_get_admin_options();
    if ( '1' !== (string) $o['enable_palette'] ) {
        return $settings;
    }
    $primary = $o['primary_color'];
    $rgb     = wcui_hex_to_rgb( $primary );
    $css     = ':root{--wp-admin-theme-color:' . $primary . ';--wp-admin-theme-color--rgb:' . $rgb
        . ';--wp-admin-theme-color-darker-10:' . wcui_shade( $primary, 1 )
        . ';--wp-admin-theme-color-darker-20:' . wcui_shade( $primary, 2 ) . ';}';

    if ( ! isset( $settings['styles'] ) || ! is_array( $settings['styles'] ) ) {
        $settings['styles'] = array();
    }
    $settings['styles'][] = array( 'css' => $css );
    return $settings;
}

/* ------------------------------------------------------------------ */
/*  CSS: full wp-admin palette                                        */
/* ------------------------------------------------------------------ */
function wcui_build_admin_css( $o ) {
    $c = wcui_admin_colors( $o );

    $primary    = $c['primary_color'];
    $admin_bg   = $c['admin_bg'];
    $base_bg    = $c['base_bg'];
    $base_text  = $c['base_text'];
    $hover_bg   = $c['hover_bg'];
    $submenu_bg = $c['submenu_bg'];

    // Derived values.
    $primary_rgb  = wcui_hex_to_rgb( $primary );
    $p10          = wcui_shade( $primary, 1 );
    $p20          = wcui_shade( $primary, 2 );
    $primary_text = wcui_readable_text( $primary );
    $hover_text   = wcui_readable_text( $hover_bg );
    $sub_hover    = wcui_readable_text( $submenu_bg );
    $sub_active   = ( wcui_contrast_ratio( $primary, $submenu_bg ) >= 4.5 ) ? $primary : $sub_hover;
    $dark_admin   = wcui_is_dark( $admin_bg );
    $check_fill   = '%23' . ltrim( $primary_text, '#' );

    $secondary_sel = '.wp-core-ui .button:not(.wp-color-result):not(.wcui-preset-btn):not(.button-primary):not(.media-button)';
    $secondary_alt = '.wp-core-ui .button-secondary:not(.wp-color-result):not(.wcui-preset-btn)';

    // Tables: light canvases keep a light table, dark canvases get a dark one.
    // Only ONE of the two blocks is emitted so they can never override each other.
    if ( $dark_admin ) {
        $canvas_rules = '#wpbody-content,
#wpbody-content h1,
#wpbody-content h2:not(.nav-tab-wrapper *),
#wpbody-content h3,
#wpbody-content h4,
.wrap > h1 {
    color: #f1f5f9 !important;
}
#wpbody-content .description,
#wpbody-content p.description {
    color: #94a3b8 !important;
}
.postbox,
.card,
.wcui-card,
.welcome-panel,
.wp-list-table,
table.widefat {
    background: #1e293b !important;
    border-color: #334155 !important;
    color: #f1f5f9 !important;
}
.widefat td,
.widefat th,
.wp-list-table td,
.wp-list-table th {
    color: #e2e8f0 !important;
}
.striped > tbody > :nth-child(odd),
ul.striped > :nth-child(odd),
.alternate {
    background-color: #223049 !important;
}
.wp-list-table thead th,
.wp-list-table tfoot th {
    background: #0f172a !important;
    color: #f1f5f9 !important;
    border-bottom-color: #334155 !important;
}
.postbox .postbox-header,
.wcui-card h2 {
    border-bottom-color: #334155 !important;
    color: #f1f5f9 !important;
}
.form-table th,
.form-table td {
    color: #f1f5f9 !important;
}';
    } else {
        $canvas_rules = '.wp-list-table,
table.widefat {
    background: #ffffff !important;
    border: 1px solid #c3c4c7 !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04) !important;
    border-radius: 4px !important;
}
.wp-list-table thead th,
.wp-list-table tfoot th {
    background: #f8fafc !important;
    color: #1e293b !important;
    font-weight: 600 !important;
    border-bottom: 1px solid #e2e8f0 !important;
}';
    }

    $admin_bar_css = wcui_build_admin_bar_css( $c );
    $select_css    = wcui_build_select_css( $c );
    $editor_css    = wcui_build_editor_css( $c );

    $css = strtr(
        '/* Syfer Login & Admin Customizer - admin palette */

/* 1. Global theme colour variables */
:root,
body.wp-admin,
#wpwrap {
    --wp-admin-theme-color: {$primary} !important;
    --wp-admin-theme-color--rgb: {$primary_rgb} !important;
    --wp-admin-theme-color-darker-10: {$p10} !important;
    --wp-admin-theme-color--darker-10: {$p10} !important;
    --wp-admin-theme-color-darker-20: {$p20} !important;
    --wp-admin-theme-color--darker-20: {$p20} !important;
    --wp-admin-border-width-focus: 2px !important;
}

/* Remove the default blue hover flash on menus (hover transitions only) */
#adminmenu li.menu-top,
#adminmenu li.menu-top > a,
#adminmenu .wp-submenu a,
#wpadminbar .ab-item {
    transition: none !important;
}

/* 2. Page canvas */
html.wp-toolbar,
body.wp-admin,
#wpwrap,
#wpcontent,
#wpbody,
#wpbody-content {
    background-color: {$admin_bg} !important;
    background: {$admin_bg} !important;
}
{$canvas_rules}

/* 3. Primary buttons */
.wp-core-ui .button-primary,
.wp-core-ui .button-primary.active {
    background: {$primary} !important;
    border-color: {$primary} !important;
    color: {$primary_text} !important;
    text-shadow: none !important;
    box-shadow: none !important;
}
.wp-core-ui .button-primary:hover,
.wp-core-ui .button-primary:focus {
    background: {$p10} !important;
    border-color: {$p10} !important;
    color: {$primary_text} !important;
}
.wp-core-ui .button-primary:active {
    background: {$p20} !important;
    border-color: {$p20} !important;
    color: {$primary_text} !important;
}
.wp-core-ui .button-primary:focus,
.wp-core-ui .button-primary:focus-visible {
    box-shadow: 0 0 0 1px #ffffff, 0 0 0 3px {$primary} !important;
    outline: 2px solid transparent !important;
    outline-offset: 1px;
}

/* 4. Secondary buttons */
{$secondary_sel},
{$secondary_alt},
.wp-core-ui input[type="button"]:not(.wp-picker-clear):not(.wp-picker-default),
.wp-core-ui input[type="reset"],
.page-title-action {
    color: {$primary} !important;
    border-color: {$primary} !important;
    background: #ffffff !important;
    transition: all 0.15s ease !important;
}
{$secondary_sel}:hover,
{$secondary_alt}:hover,
.page-title-action:hover {
    color: {$p10} !important;
    border-color: {$p10} !important;
    background: rgba({$primary_rgb}, 0.08) !important;
    box-shadow: none !important;
}
{$secondary_sel}:focus,
{$secondary_alt}:focus,
.page-title-action:focus {
    color: {$p10} !important;
    border-color: {$primary} !important;
    background: rgba({$primary_rgb}, 0.08) !important;
    box-shadow: 0 0 0 1px {$primary} !important;
    outline: 2px solid transparent !important;
}
{$secondary_sel}:active,
{$secondary_alt}:active,
.page-title-action:active {
    color: {$p20} !important;
    border-color: {$p20} !important;
    background: rgba({$primary_rgb}, 0.15) !important;
}

/* Colour picker swatches keep their own look */
.wp-core-ui .wp-color-result.button {
    border: 1px solid #c3c4c7 !important;
    padding: 0 0 0 32px !important;
    min-height: 32px !important;
    box-shadow: 0 1px 0 rgba(0, 0, 0, 0.05) !important;
}
.wp-core-ui .wp-color-result.button:hover,
.wp-core-ui .wp-color-result.button:focus {
    border-color: {$primary} !important;
}
.wp-core-ui .wp-color-result.button .wp-color-result-text {
    background: #f6f7f7 !important;
    color: #2c3338 !important;
    border-left: 1px solid #c3c4c7 !important;
    display: block !important;
    line-height: 30px !important;
    padding: 0 8px !important;
}
.wp-core-ui .wp-color-result.button:hover .wp-color-result-text,
.wp-core-ui .wp-color-result.button:focus .wp-color-result-text {
    background: #f0f0f1 !important;
    color: #1d2327 !important;
}

/* Link buttons */
.wp-core-ui .button-link,
.wp-core-ui .button.button-link {
    color: {$primary} !important;
}
.wp-core-ui .button-link:hover,
.wp-core-ui .button.button-link:hover {
    color: {$p10} !important;
}

/* 5. Links. Low specificity on purpose so core\'s red delete / trash links,
      notices and third-party components keep their own colours. */
a {
    color: {$primary};
}
a:hover,
a:focus {
    color: {$p10};
}

/* 6. Form focus states */
input[type=text]:focus,
input[type=search]:focus,
input[type=radio]:focus,
input[type=tel]:focus,
input[type=time]:focus,
input[type=url]:focus,
input[type=week]:focus,
input[type=password]:focus,
input[type=checkbox]:focus,
input[type=color]:focus,
input[type=date]:focus,
input[type=datetime]:focus,
input[type=datetime-local]:focus,
input[type=email]:focus,
input[type=month]:focus,
input[type=number]:focus,
select:focus,
textarea:focus {
    border-color: {$primary} !important;
    box-shadow: 0 0 0 1px {$primary} !important;
    outline: 2px solid transparent !important;
}

/* Resting borders of form controls (search box, dropdowns, text fields) */
input[type=text],
input[type=search],
input[type=tel],
input[type=time],
input[type=url],
input[type=week],
input[type=password],
input[type=color],
input[type=date],
input[type=datetime],
input[type=datetime-local],
input[type=email],
input[type=month],
input[type=number],
input[type=checkbox],
input[type=radio],
select,
textarea,
.wp-core-ui select,
.wp-core-ui .tablenav select,
.wp-core-ui .tablenav .actions select,
.search-box input[type=search],
.search-box input[name=s],
.wp-core-ui .button-secondary + select {
    border-color: {$primary} !important;
}
.wp-core-ui .button-link,
.wp-core-ui input[type=reset] {
    color: {$primary};
}
input[type=text]:hover,
input[type=search]:hover,
input[type=password]:hover,
input[type=email]:hover,
input[type=url]:hover,
input[type=number]:hover,
select:hover,
textarea:hover {
    border-color: {$p10} !important;
}

/* Checkboxes and radios */
input[type=checkbox]:checked {
    background-color: {$primary} !important;
    border-color: {$primary} !important;
}
input[type=checkbox]:checked::before {
    content: url("data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20viewBox%3D%270%200%2020%2020%27%3E%3Cpath%20d%3D%27M14.83%204.89l1.34.94-5.81%208.38H9.02L5.78%209.67l1.34-1.25%202.57%202.4z%27%20fill%3D%27{$check_fill}%27%2F%3E%3C%2Fsvg%3E") !important;
    background-color: transparent !important;
}
input[type=radio]:checked {
    border-color: {$primary} !important;
}
input[type=radio]:checked::before {
    background-color: {$primary} !important;
}

/* 7. View filters and pagination */
.subsubsub a.current {
    color: {$primary} !important;
    font-weight: 700 !important;
    border-bottom: 2px solid {$primary} !important;
    padding-bottom: 1px !important;
}
.tablenav .tablenav-pages .current-page {
    border-color: {$primary} !important;
}
.tablenav .tablenav-pages a:hover,
.tablenav .tablenav-pages a:focus {
    color: {$primary} !important;
    border-color: {$primary} !important;
}

/* 8. Tabs */
.nav-tab-active,
.nav-tab-active:focus,
.nav-tab-active:focus:active,
.nav-tab-active:hover {
    border-bottom-color: {$admin_bg} !important;
    border-top: 3px solid {$primary} !important;
    color: #1e1e1e !important;
}
.nav-tab:hover,
.nav-tab:focus {
    color: {$primary} !important;
}

/* 8b. Dropdown lists (Chromium: base-select) */
{$select_css}

/* 8c. Block editor */
{$editor_css}

/* 9. Top admin bar */
{$admin_bar_css}

/* 10. Sidebar menu */
#adminmenuback,
#adminmenuwrap,
#adminmenu {
    background-color: {$base_bg} !important;
}
#adminmenu a,
#adminmenu a:link,
#adminmenu a:visited {
    color: {$base_text} !important;
}
#adminmenu div.wp-menu-image::before {
    color: {$base_text} !important;
    opacity: 0.85;
}
#adminmenu > li.menu-top:hover,
#adminmenu > li.menu-top:hover > a,
#adminmenu > li.menu-top > a:hover,
#adminmenu > li.menu-top > a:focus,
#adminmenu > li.opensub > a.menu-top {
    background-color: {$hover_bg} !important;
    background: {$hover_bg} !important;
    color: {$hover_text} !important;
}
#adminmenu > li.menu-top:hover div.wp-menu-image::before,
#adminmenu > li.menu-top:hover a div.wp-menu-image::before,
#adminmenu > li.opensub > a.menu-top div.wp-menu-image::before {
    color: {$hover_text} !important;
    opacity: 1 !important;
}

/* Current top-level item */
#adminmenu > li.current > a.menu-top,
#adminmenu > li.wp-has-current-submenu > a.menu-top,
#adminmenu > li.wp-has-current-submenu.opensub > a.menu-top,
#adminmenu > li.current > a.menu-top:hover,
#adminmenu > li.wp-has-current-submenu > a.menu-top:hover,
.folded #adminmenu > li.current.menu-top,
.folded #adminmenu > li.wp-has-current-submenu {
    background: {$primary} !important;
    background-color: {$primary} !important;
    color: {$primary_text} !important;
}
#adminmenu > li.current > a.menu-top div.wp-menu-image::before,
#adminmenu > li.wp-has-current-submenu > a.menu-top div.wp-menu-image::before {
    color: {$primary_text} !important;
    opacity: 1 !important;
}
#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu .wp-menu-arrow div,
#adminmenu > li.current > a.menu-top .wp-menu-arrow div {
    border-right-color: {$admin_bg} !important;
}

/* Keyboard focus must stay visible inside the sidebar */
#adminmenu a:focus-visible {
    outline: 2px solid {$hover_text} !important;
    outline-offset: -2px;
    box-shadow: none !important;
}

/* Submenu */
#adminmenu .wp-submenu,
#adminmenu .wp-has-current-submenu .wp-submenu,
#adminmenu .wp-has-current-submenu.opensub .wp-submenu,
.folded #adminmenu .wp-has-current-submenu .wp-submenu {
    background-color: {$submenu_bg} !important;
    background: {$submenu_bg} !important;
}
#adminmenu .wp-submenu li,
#adminmenu .wp-submenu li.current,
#adminmenu .wp-submenu li:hover {
    background: transparent !important;
    background-color: transparent !important;
}
#adminmenu .wp-submenu a {
    color: {$base_text} !important;
    background: transparent !important;
}
#adminmenu .wp-submenu a:focus,
#adminmenu .wp-submenu a:hover {
    color: {$sub_hover} !important;
    background: transparent !important;
}
#adminmenu .wp-submenu li.current a,
#adminmenu .wp-submenu li.current a:hover,
#adminmenu .wp-submenu li.current a:focus,
#adminmenu .wp-submenu a[aria-current="page"] {
    background: transparent !important;
    background-color: transparent !important;
    color: {$sub_active} !important;
    font-weight: 700 !important;
}

/* Badges and collapse button */
#adminmenu .awaiting-mod,
#adminmenu .update-plugins,
#adminmenu li.current a .awaiting-mod,
#adminmenu li a.wp-has-current-submenu .update-plugins {
    background-color: {$primary} !important;
    color: {$primary_text} !important;
}
#collapse-button {
    color: {$base_text} !important;
}
#collapse-button:hover,
#collapse-button:focus {
    color: {$hover_text} !important;
    background-color: {$hover_bg} !important;
}',
        array(
        '{$primary}' => $primary,
        '{$primary_rgb}' => $primary_rgb,
        '{$p10}' => $p10,
        '{$p20}' => $p20,
        '{$admin_bg}' => $admin_bg,
        '{$canvas_rules}' => $canvas_rules,
        '{$primary_text}' => $primary_text,
        '{$secondary_sel}' => $secondary_sel,
        '{$secondary_alt}' => $secondary_alt,
        '{$check_fill}' => $check_fill,
        '{$select_css}' => $select_css,
        '{$editor_css}' => $editor_css,
        '{$admin_bar_css}' => $admin_bar_css,
        '{$base_bg}' => $base_bg,
        '{$base_text}' => $base_text,
        '{$hover_bg}' => $hover_bg,
        '{$hover_text}' => $hover_text,
        '{$submenu_bg}' => $submenu_bg,
        '{$sub_hover}' => $sub_hover,
        '{$sub_active}' => $sub_active
        )
    );

    return wcui_minify_css( $css );
}

/* ------------------------------------------------------------------ */
/*  Static CSS file (browser-cacheable) with inline fallback          */
/* ------------------------------------------------------------------ */
function wcui_admin_css_location() {
    $u = wp_upload_dir( null, false );
    if ( ! empty( $u['error'] ) ) {
        return false;
    }
    $dir = trailingslashit( $u['basedir'] ) . 'syfer-login-admin-customizer';
    return array(
        'dir'  => $dir,
        'path' => $dir . '/admin-palette.css',
        'url'  => set_url_scheme( trailingslashit( $u['baseurl'] ) . 'syfer-login-admin-customizer/admin-palette.css' ),
    );
}

/**
 * Write the compiled CSS to uploads/syfer-login-admin-customizer/admin-palette.css.
 *
 * @return bool True when the file was written.
 */
function wcui_write_admin_css( $css ) {
    $loc = wcui_admin_css_location();
    if ( ! $loc || ! wp_mkdir_p( $loc['dir'] ) ) {
        return false;
    }
    $index = $loc['dir'] . '/index.php';
    if ( ! file_exists( $index ) ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        @file_put_contents( $index, "<?php\n// Silence is golden.\n" );
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
    return false !== @file_put_contents( $loc['path'], $css, LOCK_EX );
}

/* ------------------------------------------------------------------ */
/*  wp-admin: enqueue                                                 */
/* ------------------------------------------------------------------ */
function wcui_is_screen_excluded( $o ) {
    $list = wcui_parse_screen_list( isset( $o['excluded_screens'] ) ? $o['excluded_screens'] : '' );
    if ( ! $list || ! function_exists( 'get_current_screen' ) ) {
        return false;
    }
    $screen = get_current_screen();
    return $screen && in_array( $screen->id, $list, true );
}

add_action( 'admin_enqueue_scripts', 'wcui_enqueue_admin_palette', 99 );

function wcui_enqueue_admin_palette() {
    $o = wcui_get_admin_options();

    if ( '1' !== (string) $o['enable_palette'] || wcui_is_screen_excluded( $o ) ) {
        return;
    }

    // Depend on core's stylesheets so the palette always prints after the
    // colour scheme, whatever scheme the user has picked.
    $deps = array();
    foreach ( array( 'common', 'colors' ) as $handle ) {
        if ( wp_style_is( $handle, 'registered' ) ) {
            $deps[] = $handle;
        }
    }

    $file = wcui_admin_css_location();
    if ( $file && '' !== (string) $o['css_version'] && is_readable( $file['path'] ) ) {
        wp_enqueue_style( 'wcui-admin-palette', $file['url'], $deps, $o['css_version'] );
        return;
    }

    // Fallback (read-only uploads dir, file deleted, ...): inline CSS.
    wp_register_style( 'wcui-admin-palette', false, $deps, WCUI_VERSION );
    wp_enqueue_style( 'wcui-admin-palette' );
    wp_add_inline_style( 'wcui-admin-palette', wcui_build_admin_css( $o ) );
}

/* ------------------------------------------------------------------ */
/*  Front end: optional admin bar styling                             */
/* ------------------------------------------------------------------ */
add_action( 'wp_enqueue_scripts', 'wcui_enqueue_frontend_admin_bar', 99 );

function wcui_enqueue_frontend_admin_bar() {
    if ( ! is_admin_bar_showing() ) {
        return;
    }
    $o = wcui_get_admin_options();
    if ( '1' !== (string) $o['enable_palette'] || '1' !== (string) $o['adminbar_frontend'] ) {
        return;
    }
    $deps = wp_style_is( 'admin-bar', 'registered' ) ? array( 'admin-bar' ) : array();
    wp_register_style( 'wcui-admin-bar', false, $deps, WCUI_VERSION );
    wp_enqueue_style( 'wcui-admin-bar' );
    wp_add_inline_style( 'wcui-admin-bar', wcui_minify_css( wcui_build_admin_bar_css( wcui_admin_colors( $o ) ) ) );
}

/* ------------------------------------------------------------------ */
/*  Upgrade routine (runs once per site when the schema changes)      */
/* ------------------------------------------------------------------ */
add_action( 'admin_init', 'wcui_maybe_upgrade', 20 );

function wcui_maybe_upgrade() {
    // admin_init also fires for anonymous admin-ajax.php requests: only admins upgrade.
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $raw = get_option( 'wcui_admin_options', false );
    if ( is_array( $raw ) && isset( $raw['schema'] ) && (int) $raw['schema'] >= WCUI_SCHEMA ) {
        return;
    }

    $o = is_array( $raw ) ? $raw : array();

    // Legacy keys from 1.0.x.
    if ( empty( $o['primary_color'] ) && ! empty( $o['accent_color'] ) ) {
        $o['primary_color'] = $o['accent_color'];
    }
    if ( empty( $o['base_bg'] ) && ! empty( $o['menu_bg'] ) ) {
        $o['base_bg'] = $o['menu_bg'];
    }

    // Keep only known keys (drops accent_color, menu_bg and the old cached values).
    $defaults         = wcui_default_admin_options();
    $o                = array_intersect_key( wp_parse_args( $o, $defaults ), $defaults );
    $o['schema']      = WCUI_SCHEMA;
    $o['css_version'] = '';

    // Autoload = yes: this option is read on every wp-admin request, so a
    // separate query for it would cost more than loading ~300 bytes.
    // The sanitize callback compiles and writes the CSS file.
    if ( false === $raw ) {
        add_option( 'wcui_admin_options', $o, '', 'yes' );
    } else {
        update_option( 'wcui_admin_options', $o, true );
    }
}
