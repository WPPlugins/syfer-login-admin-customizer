<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ------------------------------------------------------------------ */
/*  Build the login-page CSS                                          */
/* ------------------------------------------------------------------ */
function wcui_build_login_css( $o ) {
    $d = wcui_default_login_options();

    // Saved value, or the default when empty / missing.
    $v = function ( $key ) use ( $o, $d ) {
        return ( isset( $o[ $key ] ) && '' !== $o[ $key ] ) ? $o[ $key ] : $d[ $key ];
    };
    $col = function ( $key ) use ( $v, $d ) {
        return wcui_color( $v( $key ), $d[ $key ] );
    };

    // Images: attachment ID first, saved URL as fallback.
    $logo_css_url = wcui_css_url( wcui_resolve_image_url( $o['logo_id'] ?? '', $o['logo_url'] ?? '' ) );
    $bg_css_url   = wcui_css_url( wcui_resolve_image_url( $o['page_bg_image_id'] ?? '', $o['page_bg_image'] ?? '' ) );

    $logo_w          = min( 600, max( 50, absint( $v( 'logo_width' ) ) ) );
    $logo_h          = min( 400, max( 30, absint( $v( 'logo_height' ) ) ) );
    $page_bg_blur    = min( 30, absint( $v( 'page_bg_blur' ) ) );
    $overlay_opacity = min( 100, absint( $v( 'page_bg_overlay_opacity' ) ) );
    $form_radius     = min( 50, absint( $v( 'form_border_radius' ) ) );
    $label_fs        = min( 30, max( 10, absint( $v( 'label_font_size' ) ) ) );
    $field_radius    = min( 30, absint( $v( 'field_border_radius' ) ) );
    $btn_radius      = min( 50, absint( $v( 'btn_border_radius' ) ) );
    $msg_radius      = min( 30, absint( $v( 'msg_border_radius' ) ) );

    $page_bg      = $col( 'page_bg_color' );
    $form_bg      = $col( 'form_bg_color' );
    $label_color  = $col( 'label_color' );
    $field_bg     = $col( 'field_bg_color' );
    $field_color  = $col( 'field_text_color' );
    $field_border = $col( 'field_border_color' );
    $field_focus  = $col( 'field_focus_border' );
    $btn_bg       = $col( 'btn_bg_color' );
    $btn_color    = $col( 'btn_text_color' );
    $btn_hover_bg = $col( 'btn_hover_bg_color' );
    $btn_hover_c  = $col( 'btn_hover_text_color' );
    $link_color   = $col( 'link_color' );
    $link_hover   = $col( 'link_hover_color' );
    $chk_accent   = $col( 'checkbox_accent' );
    $chk_border   = $col( 'checkbox_border' );
    $toggle_color = $col( 'toggle_icon_color' );
    $toggle_hover = $col( 'toggle_icon_hover' );
    $tooltip      = $col( 'tooltip_color' );
    $msg_bg       = $col( 'msg_bg_color' );
    $msg_color    = $col( 'msg_text_color' );
    $msg_border   = $col( 'msg_border_color' );
    $msg_link     = $col( 'msg_link_color' );
    $err_bg       = $col( 'err_bg_color' );
    $err_color    = $col( 'err_text_color' );
    $err_border   = $col( 'err_border_color' );
    $err_link     = $col( 'err_link_color' );
    $ov_rgb       = wcui_hex_to_rgb( $col( 'page_bg_overlay' ) );
    $ov_a         = round( $overlay_opacity / 100, 2 );

    $shadow_css = ( '1' === (string) $v( 'form_shadow' ) )
        ? 'box-shadow: 0 2px 12px rgba(0,0,0,.08);'
        : 'box-shadow: none;';

    $bg_image_css    = '';
    $blur_pseudo_css = '';
    $overlay_css     = '';

    if ( $bg_css_url ) {
        if ( $page_bg_blur > 0 ) {
            $offset       = max( 20, $page_bg_blur * 2 );
            $mobile_blur  = min( $page_bg_blur, 12 ); // big blurs are costly on phones
            $blur_pseudo_css = "
            body.login {
                position: relative;
                overflow-x: hidden;
            }
            body.login::before {
                content: '';
                position: fixed;
                top: -{$offset}px;
                left: -{$offset}px;
                right: -{$offset}px;
                bottom: -{$offset}px;
                background-image: {$bg_css_url} !important;
                background-size: cover !important;
                background-position: center !important;
                background-repeat: no-repeat !important;
                filter: blur({$page_bg_blur}px) !important;
                transform: scale(1.05);
                z-index: 0;
                pointer-events: none;
            }
            @media (max-width: 782px) {
                body.login::before {
                    filter: blur({$mobile_blur}px) !important;
                }
            }
            #login,
            .login .language-switcher,
            .login .privacy-policy-page-link {
                position: relative;
                z-index: 2;
            }";
        } else {
            $bg_image_css = "background-image: {$bg_css_url} !important; background-size: cover !important; background-position: center !important; background-repeat: no-repeat !important; background-attachment: fixed !important;";
        }
    }

    // Overlay (only with a background image and opacity > 0).
    if ( $bg_css_url && $overlay_opacity > 0 ) {
        $overlay_css = "
        body.login::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba({$ov_rgb}, {$ov_a}) !important;
            z-index: 1;
            pointer-events: none;
        }
        #login,
        .login .language-switcher,
        .login .privacy-policy-page-link {
            position: relative;
            z-index: 2;
        }";

        if ( $page_bg_blur <= 0 ) {
            $overlay_css = "
            body.login {
                position: relative;
            }" . $overlay_css;
        }
    }

    $logo_css = '';
    if ( $logo_css_url ) {
        $logo_css = "
        #login h1 a,
        .login h1 a {
            background-image: {$logo_css_url};
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            width: {$logo_w}px;
            height: {$logo_h}px;
            max-width: 100%;
        }";
    }

    $check_svg = "url(\"data:image/svg+xml;utf8,%3Csvg%20xmlns%3D%27http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%27%20viewBox%3D%270%200%2020%2020%27%3E%3Cpath%20d%3D%27M14.83%204.89l1.34.94-5.81%208.38H9.02L5.78%209.67l1.34-1.25%202.57%202.4z%27%20fill%3D%27%23ffffff%27%2F%3E%3C%2Fsvg%3E\")";

    $css = "
        /* -- Page -- (flex column keeps #login, language switcher and any
              injected siblings stacked instead of side by side) */
        body.login {
            background-color: {$page_bg} !important;
            {$bg_image_css}
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            min-height: 100vh !important;
        }
        {$blur_pseudo_css}
        {$overlay_css}

        /* -- Center login container -- */
        #login {
            padding-top: 0 !important;
            padding-bottom: 0 !important;
        }

        /* -- Logo to form gap -- */
        .login h1 {
            margin-bottom: 40px !important;
        }

        /* -- Logo -- */
        {$logo_css}

        /* -- Form box -- */
        .login form {
            background: {$form_bg} !important;
            border-radius: {$form_radius}px !important;
            {$shadow_css}
            border: none !important;
        }

        /* -- Labels -- */
        .login label {
            color: {$label_color} !important;
            font-size: {$label_fs}px !important;
        }

        /* -- Input fields -- */
        .login form .input,
        .login input[type='text'],
        .login input[type='password'] {
            background: {$field_bg} !important;
            color: {$field_color} !important;
            border: 1px solid {$field_border} !important;
            border-radius: {$field_radius}px !important;
        }
        .login form .input:focus,
        .login input[type='text']:focus,
        .login input[type='password']:focus {
            border-color: {$field_focus} !important;
            box-shadow: 0 0 0 1px {$field_focus} !important;
        }

        /* -- Button -- */
        .login .button-primary,
        .wp-core-ui .button-primary {
            background: {$btn_bg} !important;
            border-color: {$btn_bg} !important;
            color: {$btn_color} !important;
            border-radius: {$btn_radius}px !important;
            text-shadow: none !important;
            box-shadow: none !important;
        }
        .login .button-primary:hover,
        .login .button-primary:focus,
        .wp-core-ui .button-primary:hover,
        .wp-core-ui .button-primary:focus {
            background: {$btn_hover_bg} !important;
            border-color: {$btn_hover_bg} !important;
            color: {$btn_hover_c} !important;
        }
        .login .button-primary:focus,
        .login .button-primary:focus-visible,
        .wp-core-ui .button-primary:focus,
        .wp-core-ui .button-primary:focus-visible {
            box-shadow: 0 0 0 1px #ffffff, 0 0 0 3px {$btn_bg} !important;
            outline: 2px solid transparent !important;
            outline-offset: 1px;
        }

        /* -- Links -- */
        .login #nav a,
        .login #backtoblog a {
            color: {$link_color} !important;
        }
        .login #nav a:hover,
        .login #backtoblog a:hover {
            color: {$link_hover} !important;
        }

        /* -- Language switcher link colour -- */
        .login .language-switcher a {
            color: {$link_color} !important;
        }
        .login .language-switcher a:hover {
            color: {$link_hover} !important;
        }

        /* -- Checkbox accent & border -- */
        .login input[type='checkbox'] {
            accent-color: {$chk_accent} !important;
            border-color: {$chk_border} !important;
        }
        .login input[type='checkbox']:checked::before {
            content: {$check_svg};
        }
        .login input[type='checkbox']:checked {
            background: {$chk_accent} !important;
            border-color: {$chk_accent} !important;
        }
        .login input[type='checkbox']:focus {
            border-color: {$chk_accent} !important;
            box-shadow: 0 0 0 1px {$chk_accent} !important;
        }

        /* -- Password toggle (eye icon) -- */
        .login .wp-hide-pw,
        .login .wp-hide-pw .dashicons {
            color: {$toggle_color} !important;
        }
        .login .wp-hide-pw {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }
        .login .wp-hide-pw:hover,
        .login .wp-hide-pw:hover .dashicons {
            color: {$toggle_hover} !important;
        }
        .login .wp-hide-pw:focus,
        .login .wp-hide-pw:focus-visible {
            color: {$toggle_hover} !important;
            box-shadow: 0 0 0 2px {$toggle_hover} !important;
            outline: 2px solid transparent !important;
            border-radius: 4px !important;
        }

        /* -- Tooltip / help icon -- */
        .login .dashicons-editor-help,
        .login #login form p.forgetmenot .dashicons {
            color: {$tooltip} !important;
        }

        /* -- Language switcher button -- */
        .login .language-switcher .button {
            background: {$btn_bg} !important;
            color: {$btn_color} !important;
            border-color: {$btn_bg} !important;
            border-radius: {$btn_radius}px !important;
            text-shadow: none !important;
            box-shadow: none !important;
        }
        .login .language-switcher .button:hover {
            background: {$btn_hover_bg} !important;
            border-color: {$btn_hover_bg} !important;
            color: {$btn_hover_c} !important;
        }
        .login .language-switcher .button:focus,
        .login .language-switcher .button:focus-visible {
            box-shadow: 0 0 0 1px #ffffff, 0 0 0 3px {$btn_bg} !important;
            outline: 2px solid transparent !important;
        }

        /* -- Info / success messages -- */
        .login .message,
        .login .success {
            background: {$msg_bg} !important;
            color: {$msg_color} !important;
            border-left: 4px solid {$msg_border} !important;
            border-radius: {$msg_radius}px !important;
            box-shadow: none !important;
        }
        .login .message a,
        .login .success a {
            color: {$msg_link} !important;
        }

        /* -- Error messages -- */
        .login #login_error {
            background: {$err_bg} !important;
            color: {$err_color} !important;
            border-left: 4px solid {$err_border} !important;
            border-radius: {$msg_radius}px !important;
            box-shadow: none !important;
        }
        .login #login_error a {
            color: {$err_link} !important;
        }
    ";

    return wcui_minify_css( $css );
}

/* ------------------------------------------------------------------ */
/*  Inject custom CSS into wp-login.php                               */
/* ------------------------------------------------------------------ */
add_action( 'login_enqueue_scripts', 'wcui_login_styles' );

function wcui_login_styles() {
    $css = wcui_build_login_css( wcui_get_login_options() );

    // Attach to core's login stylesheet; if it is not available, use our own
    // empty handle so the CSS is still printed through the enqueue system.
    $handle = 'login';
    if ( ! wp_style_is( 'login', 'enqueued' ) && ! wp_style_is( 'login', 'registered' ) ) {
        $handle = 'wcui-login';
        wp_register_style( $handle, false, array(), WCUI_VERSION );
        wp_enqueue_style( $handle );
    }

    wp_add_inline_style( $handle, $css );
}

/* ------------------------------------------------------------------ */
/*  Point the logo link to the site URL instead of wordpress.org      */
/*  (the deprecated login_headertitle filter is intentionally not     */
/*  used: it raises a deprecation notice and core discourages the     */
/*  title attribute on the logo link)                                 */
/* ------------------------------------------------------------------ */
add_filter( 'login_headerurl', function () {
    return home_url( '/' );
} );

add_filter( 'login_headertext', function () {
    return esc_html( get_bloginfo( 'name' ) );
} );
