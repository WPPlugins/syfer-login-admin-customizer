<?php
/**
 * Shared helpers: defaults, presets, colour maths, CSS utilities.
 *
 * Single source of truth for every default value and every admin preset.
 * The presets are also handed to the settings-page JavaScript, so they are
 * never duplicated in the JS file or in the page templates.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ------------------------------------------------------------------ */
/*  Defaults                                                          */
/* ------------------------------------------------------------------ */
function wcui_default_login_options() {
    return array(
        // Logo
        'logo_url'                => '',
        'logo_id'                 => '',
        'logo_width'              => '200',
        'logo_height'             => '80',

        // Page
        'page_bg_color'           => '#f0f0f1',
        'page_bg_image'           => '',
        'page_bg_image_id'        => '',
        'page_bg_blur'            => '0',
        'page_bg_overlay'         => '#000000',
        'page_bg_overlay_opacity' => '0',

        // Form
        'form_bg_color'           => '#ffffff',
        'form_border_radius'      => '4',
        'form_shadow'             => '1',

        // Labels
        'label_color'             => '#1e1e1e',
        'label_font_size'         => '14',

        // Fields
        'field_bg_color'          => '#ffffff',
        'field_text_color'        => '#1e1e1e',
        'field_border_color'      => '#8c8f94',
        'field_focus_border'      => '#2271b1',
        'field_border_radius'     => '4',

        // Checkbox & toggle
        'checkbox_accent'         => '#2271b1',
        'checkbox_border'         => '#8c8f94',
        'toggle_icon_color'       => '#2271b1',
        'toggle_icon_hover'       => '#135e96',

        // Help tooltip
        'tooltip_color'           => '#2271b1',

        // Button
        'btn_bg_color'            => '#2271b1',
        'btn_text_color'          => '#ffffff',
        'btn_hover_bg_color'      => '#135e96',
        'btn_hover_text_color'    => '#ffffff',
        'btn_border_radius'       => '4',

        // Links
        'link_color'              => '#50575e',
        'link_hover_color'        => '#135e96',

        // Below-form text

        // Messages & errors
        'msg_bg_color'            => '#ffffff',
        'msg_text_color'          => '#3c434a',
        'msg_border_color'        => '#72aee6',
        'msg_link_color'          => '#2271b1',
        'err_bg_color'            => '#ffffff',
        'err_text_color'          => '#3c434a',
        'err_border_color'        => '#d63638',
        'err_link_color'          => '#d63638',
        'msg_border_radius'       => '4',
    );
}

function wcui_default_admin_options() {
    return array(
        'enable_palette'    => '1',
        'primary_color'     => '#2271b1',
        'admin_bg'          => '#f0f0f1',
        'base_bg'           => '#1d2327',
        'base_text'         => '#f0f0f1',
        'hover_bg'          => '#2c3338',
        'submenu_bg'        => '#2c3338',
        'adminbar_frontend' => '0',
        'excluded_screens'  => '',
        'css_version'       => '',
        'schema'            => WCUI_SCHEMA,
    );
}

/**
 * Admin colour keys that are user-editable colours.
 */
function wcui_admin_color_keys() {
    return array( 'primary_color', 'admin_bg', 'base_bg', 'base_text', 'hover_bg', 'submenu_bg' );
}

/**
 * Pre-built admin palettes (label + colours). Brand colours are chosen so
 * that white (or dark) text on the brand colour and the brand colour as link
 * text on the page background both reach WCAG AA (4.5:1).
 */
function wcui_admin_presets() {
    return array(
        'wp_default'     => array(
            'label'  => __( 'Default WP', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#2271b1',
                'admin_bg'      => '#f0f0f1',
                'base_bg'       => '#1d2327',
                'base_text'     => '#f0f0f1',
                'hover_bg'      => '#2c3338',
                'submenu_bg'    => '#2c3338',
            ),
        ),
        'midnight_navy'  => array(
            'label'  => __( 'Midnight Navy', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#0369a1',
                'admin_bg'      => '#f1f5f9',
                'base_bg'       => '#0f172a',
                'base_text'     => '#e2e8f0',
                'hover_bg'      => '#1e293b',
                'submenu_bg'    => '#1e293b',
            ),
        ),
        'modern_violet'  => array(
            'label'  => __( 'Modern Violet', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#7c3aed',
                'admin_bg'      => '#f5f3ff',
                'base_bg'       => '#181824',
                'base_text'     => '#ede9fe',
                'hover_bg'      => '#262338',
                'submenu_bg'    => '#262338',
            ),
        ),
        'emerald_forest' => array(
            'label'  => __( 'Emerald Forest', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#047857',
                'admin_bg'      => '#f0fdf4',
                'base_bg'       => '#0b1a13',
                'base_text'     => '#ecfdf5',
                'hover_bg'      => '#163325',
                'submenu_bg'    => '#163325',
            ),
        ),
        'coffee_amber'   => array(
            'label'  => __( 'Coffee & Amber', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#b45309',
                'admin_bg'      => '#fefce8',
                'base_bg'       => '#211814',
                'base_text'     => '#fef3c7',
                'hover_bg'      => '#382a22',
                'submenu_bg'    => '#382a22',
            ),
        ),
        'ruby_crimson'   => array(
            'label'  => __( 'Ruby Crimson', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#be123c',
                'admin_bg'      => '#fff1f2',
                'base_bg'       => '#18181b',
                'base_text'     => '#fafafa',
                'hover_bg'      => '#27272a',
                'submenu_bg'    => '#27272a',
            ),
        ),
        'teal_breeze'    => array(
            'label'  => __( 'Teal Breeze', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#0f766e',
                'admin_bg'      => '#f0fdfa',
                'base_bg'       => '#0c1e24',
                'base_text'     => '#f0fdfa',
                'hover_bg'      => '#132d36',
                'submenu_bg'    => '#132d36',
            ),
        ),
        'clean_light'    => array(
            'label'  => __( 'Clean Light', 'syfer-login-admin-customizer' ),
            'colors' => array(
                'primary_color' => '#2563eb',
                'admin_bg'      => '#f8fafc',
                'base_bg'       => '#ffffff',
                'base_text'     => '#334155',
                'hover_bg'      => '#f1f5f9',
                'submenu_bg'    => '#f8fafc',
            ),
        ),
    );
}

/* ------------------------------------------------------------------ */
/*  Option getters (always return a well-formed array)                */
/* ------------------------------------------------------------------ */
/**
 * Defence in depth: values are validated on save, but colours are re-checked
 * on read because they end up inside generated CSS. Anything that is not a
 * hex colour falls back to the default.
 */
function wcui_guard_colors( $options, $defaults ) {
    foreach ( $defaults as $key => $default ) {
        if ( is_string( $default ) && preg_match( '/^#[0-9a-fA-F]{3,8}$/', $default ) ) {
            $value = isset( $options[ $key ] ) ? $options[ $key ] : '';
            if ( ! is_string( $value ) || ! preg_match( '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ) {
                $options[ $key ] = $default;
            }
        }
    }
    return $options;
}

function wcui_get_login_options() {
    $saved = get_option( 'wcui_login_options', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }
    $defaults = wcui_default_login_options();
    return wcui_guard_colors( wp_parse_args( $saved, $defaults ), $defaults );
}

function wcui_get_admin_options() {
    $saved = get_option( 'wcui_admin_options', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }
    $defaults = wcui_default_admin_options();
    return wcui_guard_colors( wp_parse_args( $saved, $defaults ), $defaults );
}

/**
 * Resolve an image to a URL. A stored attachment ID wins, so the URL follows
 * the site through domain / HTTPS migrations; the saved URL is only a fallback.
 */
function wcui_resolve_image_url( $id, $url ) {
    $id = absint( $id );
    if ( $id ) {
        $resolved = wp_get_attachment_image_url( $id, 'full' );
        if ( $resolved ) {
            return $resolved;
        }
    }
    return (string) $url;
}

/* ------------------------------------------------------------------ */
/*  Colour maths                                                      */
/* ------------------------------------------------------------------ */

/**
 * Normalise #abc / #aabbcc to a 6-char lowercase hex string (no '#'), or false.
 */
function wcui_expand_hex( $hex ) {
    $hex = ltrim( trim( (string) $hex ), '#' );
    if ( 3 === strlen( $hex ) && ctype_xdigit( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
        return false;
    }
    return strtolower( $hex );
}

/**
 * @return int[]|false [r,g,b] or false when $hex is not a valid colour.
 */
function wcui_hex_to_rgb_array( $hex ) {
    $hex = wcui_expand_hex( $hex );
    if ( false === $hex ) {
        return false;
    }
    return array(
        hexdec( substr( $hex, 0, 2 ) ),
        hexdec( substr( $hex, 2, 2 ) ),
        hexdec( substr( $hex, 4, 2 ) ),
    );
}

/**
 * "124, 58, 237" string for use inside rgba().
 */
function wcui_hex_to_rgb( $hex ) {
    $rgb = wcui_hex_to_rgb_array( $hex );
    if ( false === $rgb ) {
        return '34, 113, 177';
    }
    return implode( ', ', $rgb );
}

function wcui_rgb_to_hex( $r, $g, $b ) {
    return sprintf(
        '#%02x%02x%02x',
        max( 0, min( 255, (int) round( $r ) ) ),
        max( 0, min( 255, (int) round( $g ) ) ),
        max( 0, min( 255, (int) round( $b ) ) )
    );
}

/**
 * WCAG relative luminance (0 = black, 1 = white).
 */
function wcui_relative_luminance( $hex ) {
    $rgb = wcui_hex_to_rgb_array( $hex );
    if ( false === $rgb ) {
        return 0.0;
    }
    $lin = array();
    foreach ( $rgb as $c ) {
        $c     = $c / 255;
        $lin[] = ( $c <= 0.03928 ) ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
    }
    return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
}

/**
 * WCAG contrast ratio between two colours (1:1 to 21:1).
 */
function wcui_contrast_ratio( $a, $b ) {
    $la = wcui_relative_luminance( $a );
    $lb = wcui_relative_luminance( $b );
    if ( $lb > $la ) {
        $tmp = $la;
        $la  = $lb;
        $lb  = $tmp;
    }
    return ( $la + 0.05 ) / ( $lb + 0.05 );
}

/**
 * Pick the readable text colour for a background: white when it reaches
 * AA (4.5:1), otherwise dark when that reaches AA, otherwise whichever is
 * better.
 */
function wcui_readable_text( $bg, $light = '#ffffff', $dark = '#111827' ) {
    $c_light = wcui_contrast_ratio( $light, $bg );
    if ( $c_light >= 4.5 ) {
        return $light;
    }
    $c_dark = wcui_contrast_ratio( $dark, $bg );
    return ( $c_dark >= $c_light ) ? $dark : $light;
}

/**
 * Is the colour dark (white text would beat black text on it)?
 */
function wcui_is_dark( $hex ) {
    return wcui_relative_luminance( $hex ) < 0.179;
}

/**
 * Hover / active shade of a colour using HSL lightness: darkens normal
 * colours, lightens very dark ones (so a near-black brand colour still gets a
 * visible hover state). $steps = 1 for hover, 2 for pressed.
 */
function wcui_shade( $hex, $steps = 1 ) {
    $rgb = wcui_hex_to_rgb_array( $hex );
    if ( false === $rgb ) {
        return '#135e96';
    }
    $r = $rgb[0] / 255;
    $g = $rgb[1] / 255;
    $b = $rgb[2] / 255;

    $max = max( $r, $g, $b );
    $min = min( $r, $g, $b );
    $l   = ( $max + $min ) / 2;
    $h   = 0;
    $s   = 0;

    if ( $max !== $min ) {
        $d = $max - $min;
        $s = ( $l > 0.5 ) ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
        if ( $max === $r ) {
            $h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
        } elseif ( $max === $g ) {
            $h = ( $b - $r ) / $d + 2;
        } else {
            $h = ( $r - $g ) / $d + 4;
        }
        $h /= 6;
    }

    $delta = 0.09 * $steps;
    $l     = ( $l > 0.22 ) ? max( 0, $l - $delta ) : min( 1, $l + $delta );

    if ( 0 === $s ) {
        $v = $l * 255;
        return wcui_rgb_to_hex( $v, $v, $v );
    }

    $q = ( $l < 0.5 ) ? $l * ( 1 + $s ) : $l + $s - $l * $s;
    $p = 2 * $l - $q;

    $hue = function ( $t ) use ( $p, $q ) {
        if ( $t < 0 ) {
            $t += 1;
        }
        if ( $t > 1 ) {
            $t -= 1;
        }
        if ( $t < 1 / 6 ) {
            return $p + ( $q - $p ) * 6 * $t;
        }
        if ( $t < 1 / 2 ) {
            return $q;
        }
        if ( $t < 2 / 3 ) {
            return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
        }
        return $p;
    };

    return wcui_rgb_to_hex(
        $hue( $h + 1 / 3 ) * 255,
        $hue( $h ) * 255,
        $hue( $h - 1 / 3 ) * 255
    );
}

/**
 * Sanitize a colour; returns '#rrggbb' / '#rgb' or $fallback.
 */
function wcui_color( $value, $fallback ) {
    $clean = sanitize_hex_color( is_string( $value ) ? trim( $value ) : '' );
    return $clean ? $clean : $fallback;
}

/* ------------------------------------------------------------------ */
/*  Contrast pairs (one definition, used by PHP warnings and the JS)  */
/* ------------------------------------------------------------------ */

/**
 * Colour pairs worth checking against WCAG AA (4.5:1).
 *
 * fg / bg are either an option key, a literal '#hex', or 'auto:<key>' meaning
 * "the readable text colour the plugin picks for that background".
 *
 * @param string $page 'admin' or 'login'.
 * @return array[]
 */
function wcui_contrast_pair_defs( $page ) {
    if ( 'admin' === $page ) {
        return array(
            array( 'label' => __( 'Menu text on menu background', 'syfer-login-admin-customizer' ), 'fg' => 'base_text', 'bg' => 'base_bg' ),
            array( 'label' => __( 'Menu text on submenu background', 'syfer-login-admin-customizer' ), 'fg' => 'base_text', 'bg' => 'submenu_bg' ),
            array( 'label' => __( 'Button text on brand color', 'syfer-login-admin-customizer' ), 'fg' => 'auto:primary_color', 'bg' => 'primary_color' ),
            array( 'label' => __( 'Brand color on white (links, outlined buttons)', 'syfer-login-admin-customizer' ), 'fg' => 'primary_color', 'bg' => '#ffffff' ),
            array( 'label' => __( 'Brand color on page background', 'syfer-login-admin-customizer' ), 'fg' => 'primary_color', 'bg' => 'admin_bg' ),
        );
    }
    return array(
        array( 'label' => __( 'Label text on form box', 'syfer-login-admin-customizer' ), 'fg' => 'label_color', 'bg' => 'form_bg_color' ),
        array( 'label' => __( 'Field text on field background', 'syfer-login-admin-customizer' ), 'fg' => 'field_text_color', 'bg' => 'field_bg_color' ),
        array( 'label' => __( 'Login button text', 'syfer-login-admin-customizer' ), 'fg' => 'btn_text_color', 'bg' => 'btn_bg_color' ),
        array( 'label' => __( 'Login button hover text', 'syfer-login-admin-customizer' ), 'fg' => 'btn_hover_text_color', 'bg' => 'btn_hover_bg_color' ),
        array( 'label' => __( 'Info message text', 'syfer-login-admin-customizer' ), 'fg' => 'msg_text_color', 'bg' => 'msg_bg_color' ),
        array( 'label' => __( 'Error message text', 'syfer-login-admin-customizer' ), 'fg' => 'err_text_color', 'bg' => 'err_bg_color' ),
    );
}

function wcui_resolve_contrast_token( $token, $colors ) {
    if ( 0 === strpos( $token, '#' ) ) {
        return $token;
    }
    if ( 0 === strpos( $token, 'auto:' ) ) {
        $base = isset( $colors[ substr( $token, 5 ) ] ) ? $colors[ substr( $token, 5 ) ] : '';
        return false === wcui_hex_to_rgb_array( $base ) ? '' : wcui_readable_text( $base );
    }
    return isset( $colors[ $token ] ) ? $colors[ $token ] : '';
}

/**
 * @param string $page   'admin' or 'login'.
 * @param array  $colors Option values (already merged with defaults).
 * @return string[] Human-readable warnings for pairs below 4.5:1.
 */
function wcui_contrast_issues_for( $page, $colors ) {
    $issues = array();
    foreach ( wcui_contrast_pair_defs( $page ) as $pair ) {
        $fg = wcui_resolve_contrast_token( $pair['fg'], $colors );
        $bg = wcui_resolve_contrast_token( $pair['bg'], $colors );
        if ( false === wcui_hex_to_rgb_array( $fg ) || false === wcui_hex_to_rgb_array( $bg ) ) {
            continue;
        }
        $ratio = wcui_contrast_ratio( $fg, $bg );
        if ( $ratio < 4.5 ) {
            /* translators: 1: colour pair label, 2: contrast ratio number */
            $issues[] = sprintf( __( '%1$s has a contrast of %2$s:1 (WCAG AA needs 4.5:1).', 'syfer-login-admin-customizer' ), $pair['label'], number_format_i18n( $ratio, 2 ) );
        }
    }
    return $issues;
}

/* ------------------------------------------------------------------ */
/*  CSS utilities                                                     */
/* ------------------------------------------------------------------ */

/**
 * Safe CSS url("…") for an http(s)/relative URL, or '' when unusable.
 * esc_url() is an HTML escaper, so the URL is escaped for a CSS string here.
 */
function wcui_css_url( $url ) {
    $url = esc_url_raw( trim( (string) $url ), array( 'http', 'https' ) );
    if ( '' === $url ) {
        return '';
    }
    $url = str_replace(
        array( '"', '\\', "\n", "\r", "\t", ' ', '(', ')', '*' ),
        array( '%22', '%5C', '%0A', '%0D', '%09', '%20', '%28', '%29', '%2A' ),
        $url
    );
    return 'url("' . $url . '")';
}

/**
 * Conservative CSS minifier: strips comments and collapses whitespace around
 * structural characters. It never touches ':' or '+' so selectors and calc()
 * stay intact.
 */
function wcui_minify_css( $css ) {
    $css = preg_replace( '!/\*.*?\*/!s', '', $css );
    $css = preg_replace( '/\s+/', ' ', $css );
    $css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
    return trim( $css );
}

/**
 * Parse the "excluded screens" textarea into a clean array of screen IDs.
 */
function wcui_parse_screen_list( $raw ) {
    $ids = array();
    foreach ( preg_split( '/[\s,]+/', strtolower( (string) $raw ) ) as $id ) {
        $id = preg_replace( '/[^a-z0-9_\-]/', '', $id );
        if ( '' !== $id ) {
            $ids[ $id ] = $id;
        }
    }
    return array_values( $ids );
}
