<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ------------------------------------------------------------------ */
/*  Remember the screen hook suffixes (exact match, locale-proof)     */
/* ------------------------------------------------------------------ */
function wcui_screen_hooks( $key = null, $hook = null ) {
    static $hooks = array();
    if ( null !== $key && $hook ) {
        $hooks[ $key ][] = $hook;
    }
    return $hooks;
}

/* ------------------------------------------------------------------ */
/*  Top-level menu + sub-pages                                        */
/* ------------------------------------------------------------------ */
add_action( 'admin_menu', 'wcui_register_menu' );

function wcui_register_menu() {
    wcui_screen_hooks(
        'login',
        add_menu_page(
            __( 'Syfer Customizer', 'syfer-login-admin-customizer' ),
            __( 'Syfer Customizer', 'syfer-login-admin-customizer' ),
            'manage_options',
            'syfer-login-admin-customizer',
            'wcui_login_page_cb',
            'dashicons-art',
            80
        )
    );

    // Same slug as the parent, so the first submenu entry is "Login UI".
    wcui_screen_hooks(
        'login',
        add_submenu_page(
            'syfer-login-admin-customizer',
            __( 'Login UI', 'syfer-login-admin-customizer' ),
            __( 'Login UI', 'syfer-login-admin-customizer' ),
            'manage_options',
            'syfer-login-admin-customizer',
            'wcui_login_page_cb'
        )
    );

    wcui_screen_hooks(
        'admin',
        add_submenu_page(
            'syfer-login-admin-customizer',
            __( 'Admin UI', 'syfer-login-admin-customizer' ),
            __( 'Admin UI', 'syfer-login-admin-customizer' ),
            'manage_options',
            'syfer-login-admin-customizer-admin',
            'wcui_admin_ui_page_cb'
        )
    );
}

/* ------------------------------------------------------------------ */
/*  Register settings                                                 */
/* ------------------------------------------------------------------ */
add_action( 'admin_init', 'wcui_register_settings' );

function wcui_register_settings() {
    // Access is enforced by options.php (manage_options by default).
    register_setting( 'wcui_login_group', 'wcui_login_options', array(
        'sanitize_callback' => 'wcui_sanitize_login_options',
    ) );

    register_setting( 'wcui_admin_group', 'wcui_admin_options', array(
        'sanitize_callback' => 'wcui_sanitize_admin_options',
    ) );
}

/* ------------------------------------------------------------------ */
/*  Sanitizing helpers                                                */
/* ------------------------------------------------------------------ */

/**
 * Was the "reset" submit button used? options.php has already verified the
 * nonce and the capability before this callback runs.
 */
function wcui_is_reset_request( $button ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing
    return ! empty( $_POST[ $button ] );
}

function wcui_clamp_int( $input, $key, $min, $max, $fallback ) {
    if ( ! isset( $input[ $key ] ) || ! is_scalar( $input[ $key ] ) ) {
        return (string) $fallback;
    }
    return (string) min( $max, max( $min, absint( $input[ $key ] ) ) );
}

function wcui_is_local_url( $url ) {
    $host = wp_parse_url( $url, PHP_URL_HOST );
    if ( ! $host ) {
        return true; // relative URL
    }
    foreach ( array( home_url(), site_url() ) as $own ) {
        if ( 0 === strcasecmp( (string) wp_parse_url( $own, PHP_URL_HOST ), $host ) ) {
            return true;
        }
    }
    return false;
}

/**
 * Validate an image field pair (URL + attachment ID).
 * Images must come from the Media Library (or this site), so the login page
 * never hot-links third-party hosts.
 *
 * @return array [ url, id, rejected(bool) ]
 */
function wcui_sanitize_image_pair( $input, $url_key, $id_key, $old ) {
    $id  = ( isset( $input[ $id_key ] ) && is_scalar( $input[ $id_key ] ) ) ? absint( $input[ $id_key ] ) : 0;
    $url = ( isset( $input[ $url_key ] ) && is_scalar( $input[ $url_key ] ) )
        ? esc_url_raw( trim( (string) $input[ $url_key ] ), array( 'http', 'https' ) )
        : '';

    if ( $id && wp_attachment_is_image( $id ) ) {
        $att_url = wp_get_attachment_url( $id );
        return array( $att_url ? $att_url : $url, (string) $id, false );
    }

    if ( '' === $url ) {
        return array( '', '', false );
    }

    // A pasted / legacy URL: map it back to an attachment when possible.
    $found = attachment_url_to_postid( $url );
    if ( $found && wp_attachment_is_image( $found ) ) {
        $att_url = wp_get_attachment_url( $found );
        return array( $att_url ? $att_url : $url, (string) $found, false );
    }

    if ( wcui_is_local_url( $url ) ) {
        return array( $url, '', false );
    }

    // External host: keep what was saved before.
    return array( (string) $old[ $url_key ], (string) $old[ $id_key ], true );
}

/**
 * add_settings_error() only while options.php is saving the form, so
 * programmatic updates (activation, upgrade) never queue admin notices.
 */
function wcui_notice( $setting, $code, $message, $type ) {
    global $pagenow;
    if ( 'options.php' === $pagenow ) {
        add_settings_error( $setting, $code, $message, $type );
    }
}

function wcui_prettify_keys( $keys ) {
    return implode( ', ', array_map( function ( $k ) {
        return str_replace( '_', ' ', $k );
    }, $keys ) );
}

/**
 * Sanitize a set of hex colour fields. Invalid input keeps the previous value
 * and is reported, instead of silently turning into "default".
 */
function wcui_sanitize_color_fields( $input, $keys, $old, $defaults, &$invalid ) {
    $clean = array();
    foreach ( $keys as $k ) {
        if ( ! isset( $input[ $k ] ) || ! is_scalar( $input[ $k ] ) ) {
            $clean[ $k ] = $old[ $k ];
            continue;
        }
        $raw = trim( (string) $input[ $k ] );
        if ( '' === $raw ) {
            $clean[ $k ] = ''; // cleared: the default is used on output
            continue;
        }
        $hex = sanitize_hex_color( $raw );
        if ( $hex ) {
            $clean[ $k ] = $hex;
        } else {
            $clean[ $k ]  = wcui_color( $old[ $k ], $defaults[ $k ] );
            $invalid[]    = $k;
        }
    }
    return $clean;
}

function wcui_report_contrast( $setting, $page, $colors ) {
    $issues = wcui_contrast_issues_for( $page, $colors );
    if ( $issues ) {
        wcui_notice(
            $setting,
            'wcui_contrast',
            '<strong>' . esc_html__( 'Low contrast detected (saved anyway):', 'syfer-login-admin-customizer' ) . '</strong><br />' . implode( '<br />', array_map( 'esc_html', $issues ) ),
            'warning'
        );
    }
}

/* ------------------------------------------------------------------ */
/*  Sanitize: login options                                           */
/* ------------------------------------------------------------------ */
function wcui_sanitize_login_options( $input ) {
    $d   = wcui_default_login_options();
    $old = get_option( 'wcui_login_options', array() );
    $old = wp_parse_args( is_array( $old ) ? $old : array(), $d );

    if ( wcui_is_reset_request( 'wcui_reset_login' ) ) {
        wcui_notice( 'wcui_login_options', 'wcui_reset', __( 'Login settings were reset to the defaults.', 'syfer-login-admin-customizer' ), 'success' );
        return $d;
    }

    if ( ! is_array( $input ) ) {
        $input = array();
    }

    $invalid = array();
    $clean   = array();

    // Images (Media Library only).
    $rejected = false;
    list( $clean['logo_url'], $clean['logo_id'], $r1 )                   = wcui_sanitize_image_pair( $input, 'logo_url', 'logo_id', $old );
    list( $clean['page_bg_image'], $clean['page_bg_image_id'], $r2 )     = wcui_sanitize_image_pair( $input, 'page_bg_image', 'page_bg_image_id', $old );
    $rejected = $r1 || $r2;

    // Colours.
    $color_keys = array(
        'page_bg_color', 'page_bg_overlay', 'form_bg_color', 'label_color',
        'field_bg_color', 'field_text_color', 'field_border_color', 'field_focus_border',
        'checkbox_accent', 'checkbox_border', 'toggle_icon_color', 'toggle_icon_hover', 'tooltip_color',
        'btn_bg_color', 'btn_text_color', 'btn_hover_bg_color', 'btn_hover_text_color',
        'link_color', 'link_hover_color',
        'msg_bg_color', 'msg_text_color', 'msg_border_color', 'msg_link_color',
        'err_bg_color', 'err_text_color', 'err_border_color', 'err_link_color',
    );
    $clean = array_merge( $clean, wcui_sanitize_color_fields( $input, $color_keys, $old, $d, $invalid ) );

    // Clamped integers.
    $clean['logo_width']              = wcui_clamp_int( $input, 'logo_width', 50, 600, $old['logo_width'] );
    $clean['logo_height']             = wcui_clamp_int( $input, 'logo_height', 30, 400, $old['logo_height'] );
    $clean['page_bg_blur']            = wcui_clamp_int( $input, 'page_bg_blur', 0, 30, $old['page_bg_blur'] );
    $clean['page_bg_overlay_opacity'] = wcui_clamp_int( $input, 'page_bg_overlay_opacity', 0, 100, $old['page_bg_overlay_opacity'] );
    $clean['form_border_radius']      = wcui_clamp_int( $input, 'form_border_radius', 0, 50, $old['form_border_radius'] );
    $clean['label_font_size']         = wcui_clamp_int( $input, 'label_font_size', 10, 30, $old['label_font_size'] );
    $clean['field_border_radius']     = wcui_clamp_int( $input, 'field_border_radius', 0, 30, $old['field_border_radius'] );
    $clean['btn_border_radius']       = wcui_clamp_int( $input, 'btn_border_radius', 0, 50, $old['btn_border_radius'] );
    $clean['msg_border_radius']       = wcui_clamp_int( $input, 'msg_border_radius', 0, 30, $old['msg_border_radius'] );

    // Toggle (the form posts a hidden 0 before the checkbox).
    $clean['form_shadow'] = isset( $input['form_shadow'] )
        ? ( '1' === (string) $input['form_shadow'] ? '1' : '0' )
        : $old['form_shadow'];

    // Feedback.
    wcui_notice( 'wcui_login_options', 'wcui_saved', __( 'Settings saved.', 'syfer-login-admin-customizer' ), 'success' );
    if ( $invalid ) {
        wcui_notice(
            'wcui_login_options',
            'wcui_invalid_color',
            /* translators: %s: list of setting names */
            /* translators: %s: comma-separated list of colour field names. */
            sprintf( esc_html__( 'These colors were not valid hex values and were left unchanged: %s', 'syfer-login-admin-customizer' ), esc_html( wcui_prettify_keys( $invalid ) ) ),
            'error'
        );
    }
    if ( $rejected ) {
        wcui_notice(
            'wcui_login_options',
            'wcui_external_image',
            esc_html__( 'Images must come from the Media Library (or this site). The external image URL was not saved.', 'syfer-login-admin-customizer' ),
            'error'
        );
    }
    $merged = array();
    foreach ( $clean as $k => $val ) {
        $merged[ $k ] = ( '' === $val && isset( $d[ $k ] ) ) ? $d[ $k ] : $val;
    }
    wcui_report_contrast( 'wcui_login_options', 'login', $merged );

    return $clean;
}

/* ------------------------------------------------------------------ */
/*  Sanitize: admin options                                           */
/* ------------------------------------------------------------------ */
function wcui_sanitize_admin_options( $input ) {
    $d   = wcui_default_admin_options();
    $old = get_option( 'wcui_admin_options', array() );
    $old = wp_parse_args( is_array( $old ) ? $old : array(), $d );

    if ( ! is_array( $input ) ) {
        $input = array();
    }

    $reset = wcui_is_reset_request( 'wcui_reset_admin' );
    if ( $reset ) {
        // Reset the colours only; keep the on/off switch and the other settings.
        foreach ( wcui_admin_color_keys() as $k ) {
            $input[ $k ] = $d[ $k ];
        }
        foreach ( array( 'enable_palette', 'adminbar_frontend', 'excluded_screens' ) as $k ) {
            $input[ $k ] = $old[ $k ];
        }
    }

    $invalid = array();
    $clean   = wcui_sanitize_color_fields( $input, wcui_admin_color_keys(), $old, $d, $invalid );

    // Switches (the form posts a hidden 0 before each checkbox).
    foreach ( array( 'enable_palette', 'adminbar_frontend' ) as $k ) {
        $clean[ $k ] = isset( $input[ $k ] )
            ? ( '1' === (string) $input[ $k ] ? '1' : '0' )
            : $old[ $k ];
    }

    $clean['excluded_screens'] = isset( $input['excluded_screens'] ) && is_scalar( $input['excluded_screens'] )
        ? implode( "\n", wcui_parse_screen_list( $input['excluded_screens'] ) )
        : $old['excluded_screens'];

    $clean['schema'] = WCUI_SCHEMA;

    // Compile once, here, so wp-admin requests only have to enqueue a file.
    $css = wcui_build_admin_css( $clean );
    $clean['css_version'] = wcui_write_admin_css( $css ) ? substr( md5( $css ), 0, 12 ) : '';

    // Feedback.
    if ( $reset ) {
        wcui_notice( 'wcui_admin_options', 'wcui_reset', __( 'Admin colors were reset to the defaults.', 'syfer-login-admin-customizer' ), 'success' );
    } else {
        wcui_notice( 'wcui_admin_options', 'wcui_saved', __( 'Settings saved.', 'syfer-login-admin-customizer' ), 'success' );
    }
    if ( $invalid ) {
        wcui_notice(
            'wcui_admin_options',
            'wcui_invalid_color',
            sprintf( esc_html__( 'These colors were not valid hex values and were left unchanged: %s', 'syfer-login-admin-customizer' ), esc_html( wcui_prettify_keys( $invalid ) ) ),
            'error'
        );
    }
    wcui_report_contrast( 'wcui_admin_options', 'admin', wcui_admin_colors( $clean ) );

    return $clean;
}

/* ------------------------------------------------------------------ */
/*  Enqueue admin assets (only on this plugin's screens)              */
/* ------------------------------------------------------------------ */
add_action( 'admin_enqueue_scripts', 'wcui_admin_assets' );

function wcui_admin_assets( $hook ) {
    $page = false;
    foreach ( wcui_screen_hooks() as $key => $list ) {
        if ( in_array( $hook, $list, true ) ) {
            $page = $key;
            break;
        }
    }
    if ( false === $page ) {
        return;
    }

    wp_enqueue_style( 'wp-color-picker' );

    // The media modal is only needed where images can be chosen.
    if ( 'login' === $page ) {
        wp_enqueue_media();
    }

    wp_enqueue_style( 'wcui-admin', WCUI_PLUGIN_URL . 'assets/css/admin.css', array( 'wp-color-picker', 'dashicons' ), WCUI_VERSION );

    wp_enqueue_script( 'wcui-admin', WCUI_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), WCUI_VERSION, true );

    wp_localize_script( 'wcui-admin', 'wcuiAdmin', array(
        'page'    => $page,
        'presets' => wp_list_pluck( wcui_admin_presets(), 'colors' ),
        'pairs'   => wcui_contrast_pair_defs( 'login' === $page ? 'login' : 'admin' ),
        'i18n'    => array(
            'chooseImage'    => __( 'Choose Image', 'syfer-login-admin-customizer' ),
            'useImage'       => __( 'Use This Image', 'syfer-login-admin-customizer' ),
            'confirmReset'   => __( 'Reset to the default values? This cannot be undone.', 'syfer-login-admin-customizer' ),
            'lowContrast'    => __( 'Low contrast detected:', 'syfer-login-admin-customizer' ),
            /* translators: 1: colour pair label, 2: contrast ratio number */
            'contrastLine'   => __( '%1$s has a contrast of %2$s:1 (WCAG AA needs 4.5:1).', 'syfer-login-admin-customizer' ),
        ),
    ) );
}

/* ------------------------------------------------------------------ */
/*  Field renderers                                                   */
/* ------------------------------------------------------------------ */
function wcui_row_open( $id, $label ) {
    ?>
    <tr>
        <th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
        <td>
    <?php
}

function wcui_row_close( $desc = '' ) {
    if ( $desc ) {
        echo '<p class="description">' . esc_html( $desc ) . '</p>';
    }
    echo '</td></tr>';
}

function wcui_field_color( $group, $key, $label, $opts, $defaults, $desc = '' ) {
    $id = 'wcui_' . $key;
    wcui_row_open( $id, $label );
    printf(
        '<input type="text" id="%1$s" name="%2$s[%3$s]" value="%4$s" class="wcui-color-field" data-default-color="%5$s" />',
        esc_attr( $id ),
        esc_attr( $group ),
        esc_attr( $key ),
        esc_attr( isset( $opts[ $key ] ) ? $opts[ $key ] : '' ),
        esc_attr( $defaults[ $key ] )
    );
    wcui_row_close( $desc );
}

function wcui_field_number( $group, $key, $label, $opts, $min, $max ) {
    $id = 'wcui_' . $key;
    wcui_row_open( $id, $label );
    printf(
        '<input type="number" id="%1$s" name="%2$s[%3$s]" value="%4$s" min="%5$d" max="%6$d" />',
        esc_attr( $id ),
        esc_attr( $group ),
        esc_attr( $key ),
        esc_attr( $opts[ $key ] ),
        (int) $min,
        (int) $max
    );
    wcui_row_close();
}

function wcui_field_range( $group, $key, $label, $opts, $max, $unit, $desc ) {
    $id = 'wcui_' . $key;
    wcui_row_open( $id, $label );
    printf(
        '<div class="wcui-range-wrap"><input type="range" id="%1$s" name="%2$s[%3$s]" value="%4$s" min="0" max="%5$d" step="1" /><span id="%1$s_val" class="wcui-range-val">%4$s%6$s</span></div>',
        esc_attr( $id ),
        esc_attr( $group ),
        esc_attr( $key ),
        esc_attr( $opts[ $key ] ),
        (int) $max,
        esc_html( $unit )
    );
    wcui_row_close( $desc );
}

function wcui_field_switch( $group, $key, $label, $opts, $text, $desc = '' ) {
    $id = 'wcui_' . $key;
    wcui_row_open( $id, $label );
    printf( '<input type="hidden" name="%1$s[%2$s]" value="0" />', esc_attr( $group ), esc_attr( $key ) );
    printf(
        '<label><input type="checkbox" id="%1$s" name="%2$s[%3$s]" value="1" %4$s /> %5$s</label>',
        esc_attr( $id ),
        esc_attr( $group ),
        esc_attr( $key ),
        checked( '1', (string) $opts[ $key ], false ),
        esc_html( $text )
    );
    wcui_row_close( $desc );
}

function wcui_field_image( $group, $key, $id_key, $label, $opts, $preview_id, $preview_class ) {
    $url = wcui_resolve_image_url( $opts[ $id_key ], $opts[ $key ] );
    $id  = 'wcui_' . $key;
    wcui_row_open( $id, $label );
    ?>
    <div class="wcui-upload-field-wrap">
        <input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $group . '[' . $key . ']' ); ?>"
               value="<?php echo esc_url( $url ); ?>" class="regular-text" readonly="readonly" />
        <input type="hidden" id="wcui_<?php echo esc_attr( $id_key ); ?>" name="<?php echo esc_attr( $group . '[' . $id_key . ']' ); ?>"
               value="<?php echo esc_attr( $opts[ $id_key ] ); ?>" />
        <button type="button" class="button wcui-upload-btn" data-target="#<?php echo esc_attr( $id ); ?>" data-id-target="#wcui_<?php echo esc_attr( $id_key ); ?>">
            <?php esc_html_e( 'Choose', 'syfer-login-admin-customizer' ); ?>
        </button>
        <button type="button" class="button wcui-remove-btn" data-target="#<?php echo esc_attr( $id ); ?>" data-id-target="#wcui_<?php echo esc_attr( $id_key ); ?>">
            <?php esc_html_e( 'Remove', 'syfer-login-admin-customizer' ); ?>
        </button>
    </div>
    <div id="<?php echo esc_attr( $preview_id ); ?>" class="wcui-thumb-preview">
        <?php if ( $url ) : ?>
            <img class="<?php echo esc_attr( $preview_class ); ?>" src="<?php echo esc_url( $url ); ?>" alt="" />
        <?php endif; ?>
    </div>
    <?php
    wcui_row_close();
}

function wcui_credit() {
    echo '<p class="wcui-credit">' . wp_kses_post( sprintf( /* translators: %s: link to the developer */ __( 'Syfer Login & Admin Customizer by %s.', 'syfer-login-admin-customizer' ), '<a href="https://syferstudio.com/" target="_blank" rel="noopener noreferrer">Syfer Studio</a>' ) ) . '</p>';
}

function wcui_contrast_notice() {
    ?>
    <div id="wcui-contrast-warnings" class="notice notice-warning inline" hidden>
        <p><strong><?php esc_html_e( 'Low contrast detected:', 'syfer-login-admin-customizer' ); ?></strong></p>
        <ul class="wcui-contrast-list"></ul>
    </div>
    <?php
}

/* ------------------------------------------------------------------ */
/*  Login UI page                                                     */
/* ------------------------------------------------------------------ */
function wcui_login_page_cb() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $g = 'wcui_login_options';
    $o = wcui_get_login_options();
    $d = wcui_default_login_options();
    $c = function ( $key, $label, $desc = '' ) use ( $g, $o, $d ) {
        wcui_field_color( $g, $key, $label, $o, $d, $desc );
    };
    $n = function ( $key, $label, $min, $max ) use ( $g, $o ) {
        wcui_field_number( $g, $key, $label, $o, $min, $max );
    };
    ?>
    <div class="wrap wcui-wrap">
        <h1><?php esc_html_e( 'Login UI Customizer', 'syfer-login-admin-customizer' ); ?></h1>
        <p class="description"><?php esc_html_e( 'Customize the look and feel of your WordPress login page.', 'syfer-login-admin-customizer' ); ?></p>
        <?php settings_errors( 'wcui_login_options' ); ?>

        <form method="post" action="options.php">
            <?php settings_fields( 'wcui_login_group' ); ?>

            <div class="wcui-grid">

                <!-- ============ COLUMN 1 - Settings ============ -->
                <div class="wcui-settings-col">

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Logo', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php wcui_field_image( $g, 'logo_url', 'logo_id', __( 'Logo Image', 'syfer-login-admin-customizer' ), $o, 'wcui_logo_preview', 'wcui-thumb-logo' ); ?>
                            <?php $n( 'logo_width', __( 'Logo Width (px)', 'syfer-login-admin-customizer' ), 50, 600 ); ?>
                            <?php $n( 'logo_height', __( 'Logo Height (px)', 'syfer-login-admin-customizer' ), 30, 400 ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Page Background', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php $c( 'page_bg_color', __( 'Background Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php wcui_field_image( $g, 'page_bg_image', 'page_bg_image_id', __( 'Background Image', 'syfer-login-admin-customizer' ), $o, 'wcui_bg_image_preview', 'wcui-thumb-bg' ); ?>
                            <?php wcui_field_range( $g, 'page_bg_blur', __( 'Background Blur (px)', 'syfer-login-admin-customizer' ), $o, 30, 'px', __( 'Add blur to the background image (0 = no blur). Capped at 12px on phones for performance.', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'page_bg_overlay', __( 'Overlay Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php wcui_field_range( $g, 'page_bg_overlay_opacity', __( 'Overlay Opacity (%)', 'syfer-login-admin-customizer' ), $o, 100, '%', __( 'Semi-transparent color over the background image (0% = hidden).', 'syfer-login-admin-customizer' ) ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Form Box', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php $c( 'form_bg_color', __( 'Background Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $n( 'form_border_radius', __( 'Border Radius (px)', 'syfer-login-admin-customizer' ), 0, 50 ); ?>
                            <?php wcui_field_switch( $g, 'form_shadow', __( 'Box Shadow', 'syfer-login-admin-customizer' ), $o, __( 'Enable subtle shadow', 'syfer-login-admin-customizer' ) ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Labels', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php $c( 'label_color', __( 'Text Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $n( 'label_font_size', __( 'Font Size (px)', 'syfer-login-admin-customizer' ), 10, 30 ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Input Fields', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php $c( 'field_bg_color', __( 'Background', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'field_text_color', __( 'Text Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'field_border_color', __( 'Border Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'field_focus_border', __( 'Focus Border Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $n( 'field_border_radius', __( 'Border Radius (px)', 'syfer-login-admin-customizer' ), 0, 30 ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Checkbox, Toggle & Tooltip', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php $c( 'checkbox_accent', __( 'Checkbox Accent', 'syfer-login-admin-customizer' ), __( '"Remember Me" checked color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'checkbox_border', __( 'Checkbox Border', 'syfer-login-admin-customizer' ), __( 'Unchecked checkbox border color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'toggle_icon_color', __( 'Password Toggle Icon', 'syfer-login-admin-customizer' ), __( 'Show/hide password eye icon', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'toggle_icon_hover', __( 'Toggle Icon Hover', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'tooltip_color', __( 'Tooltip Icon Color', 'syfer-login-admin-customizer' ), __( 'The "?" help icon next to Remember Me', 'syfer-login-admin-customizer' ) ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Login Button', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php $c( 'btn_bg_color', __( 'Background Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'btn_text_color', __( 'Text Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'btn_hover_bg_color', __( 'Hover Background', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'btn_hover_text_color', __( 'Hover Text Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $n( 'btn_border_radius', __( 'Border Radius (px)', 'syfer-login-admin-customizer' ), 0, 50 ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Links & Text', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table"><tbody>
                            <?php $c( 'link_color', __( 'Link Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'link_hover_color', __( 'Link Hover Color', 'syfer-login-admin-customizer' ) ); ?>
                        </tbody></table>
                    </div>

                    <div class="wcui-card">
                        <h2><?php esc_html_e( 'Messages & Errors', 'syfer-login-admin-customizer' ); ?></h2>
                        <table class="form-table wcui-table-tight"><tbody>
                            <?php $n( 'msg_border_radius', __( 'Border Radius (px)', 'syfer-login-admin-customizer' ), 0, 30 ); ?>
                        </tbody></table>

                        <h3 class="wcui-subhead"><?php esc_html_e( 'Info / Success Message', 'syfer-login-admin-customizer' ); ?></h3>
                        <table class="form-table"><tbody>
                            <?php $c( 'msg_bg_color', __( 'Background', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'msg_text_color', __( 'Text Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'msg_border_color', __( 'Border Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'msg_link_color', __( 'Link Color', 'syfer-login-admin-customizer' ) ); ?>
                        </tbody></table>

                        <h3 class="wcui-subhead"><?php esc_html_e( 'Error Message', 'syfer-login-admin-customizer' ); ?></h3>
                        <table class="form-table"><tbody>
                            <?php $c( 'err_bg_color', __( 'Background', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'err_text_color', __( 'Text Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'err_border_color', __( 'Border Color', 'syfer-login-admin-customizer' ) ); ?>
                            <?php $c( 'err_link_color', __( 'Link Color', 'syfer-login-admin-customizer' ) ); ?>
                        </tbody></table>
                    </div>

                    <?php wcui_contrast_notice(); ?>

                    <div class="wcui-actions">
                        <?php submit_button( __( 'Save Changes', 'syfer-login-admin-customizer' ), 'primary', 'submit', false ); ?>
                        <?php submit_button( __( 'Reset to defaults', 'syfer-login-admin-customizer' ), 'secondary', 'wcui_reset_login', false, array( 'data-wcui-confirm' => '1' ) ); ?>
                    </div>

                </div><!-- /.wcui-settings-col -->

                <!-- ============ COLUMN 2 - Live Preview ============ -->
                <div class="wcui-preview-col">
                    <div class="wcui-card wcui-sticky">
                        <h2><?php esc_html_e( 'Live Preview', 'syfer-login-admin-customizer' ); ?></h2>
                        <div id="wcui-preview-frame" aria-hidden="true" inert>
                            <div class="wcui-preview-bar">
                                <span class="wcui-dot"></span>
                                <span class="wcui-dot"></span>
                                <span class="wcui-dot"></span>
                                <span class="wcui-preview-title">wp-login.php</span>
                            </div>
                            <div id="wcui-preview-bg">
                                <div id="wcui-preview-bg-layer"></div>
                                <div id="wcui-preview-overlay"></div>
                                <div id="wcui-preview-logo">
                                    <?php $logo_url = wcui_resolve_image_url( $o['logo_id'], $o['logo_url'] ); ?>
                                    <?php if ( $logo_url ) : ?>
                                        <img src="<?php echo esc_url( $logo_url ); ?>" alt="" />
                                    <?php else : ?>
                                        <span class="dashicons dashicons-wordpress wcui-preview-wp-logo"></span>
                                    <?php endif; ?>
                                </div>
                                <div id="wcui-preview-form">
                                    <label><?php esc_html_e( 'Username or Email Address', 'syfer-login-admin-customizer' ); ?></label>
                                    <input type="text" disabled />
                                    <label><?php esc_html_e( 'Password', 'syfer-login-admin-customizer' ); ?></label>
                                    <div class="wcui-preview-pw-wrap">
                                        <input type="password" disabled />
                                        <span id="wcui-preview-toggle" class="dashicons dashicons-visibility"></span>
                                    </div>
                                    <div class="wcui-preview-row">
                                        <label class="wcui-remember"><input type="checkbox" disabled id="wcui-preview-checkbox" /> <?php esc_html_e( 'Remember Me', 'syfer-login-admin-customizer' ); ?> <span id="wcui-preview-tooltip" class="dashicons dashicons-editor-help"></span></label>
                                        <span id="wcui-preview-btn" class="wcui-preview-button"><?php esc_html_e( 'Log In', 'syfer-login-admin-customizer' ); ?></span>
                                    </div>
                                </div>
                                <div id="wcui-preview-msg" class="wcui-preview-notice">
                                    <?php esc_html_e( 'Check your email for the confirmation link.', 'syfer-login-admin-customizer' ); ?>
                                </div>
                                <div id="wcui-preview-err" class="wcui-preview-notice wcui-preview-error">
                                    <strong><?php esc_html_e( 'Error:', 'syfer-login-admin-customizer' ); ?></strong> <?php esc_html_e( 'Invalid username.', 'syfer-login-admin-customizer' ); ?> <span class="wcui-fake-link"><?php esc_html_e( 'Lost your password?', 'syfer-login-admin-customizer' ); ?></span>
                                </div>
                                <div id="wcui-preview-links">
                                    <span class="wcui-fake-link"><?php esc_html_e( 'Lost your password?', 'syfer-login-admin-customizer' ); ?></span>
                                    <span class="wcui-fake-link">&larr; <?php esc_html_e( 'Go to Site', 'syfer-login-admin-customizer' ); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div><!-- /.wcui-preview-col -->

            </div><!-- /.wcui-grid -->
        </form>
        <?php wcui_credit(); ?>
    </div>
    <?php
}

/* ------------------------------------------------------------------ */
/*  Admin UI page                                                     */
/* ------------------------------------------------------------------ */
function wcui_mock_menu_item( $icon, $label, $extra_class = '', $id = '', $badge = false ) {
    printf(
        '<div class="wcui-mock-menu-item %1$s"%2$s><span class="dashicons dashicons-%3$s wcui-mock-menu-icon"></span><span class="wcui-mock-menu-label">%4$s</span>%5$s</div>',
        esc_attr( $extra_class ),
        $id ? ' id="' . esc_attr( $id ) . '"' : '',
        esc_attr( $icon ),
        esc_html( $label ),
        $badge ? '<span class="wcui-mock-badge" id="wcui-mock-badge">3</span>' : ''
    );
}

function wcui_admin_ui_page_cb() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $g = 'wcui_admin_options';
    $o = wcui_get_admin_options();
    $d = wcui_default_admin_options();
    $c = function ( $key, $label, $desc ) use ( $g, $o, $d ) {
        wcui_field_color( $g, $key, $label, $o, $d, $desc );
    };
    ?>
    <div class="wrap wcui-wrap">
        <h1><?php esc_html_e( 'Admin UI Color Palette', 'syfer-login-admin-customizer' ); ?></h1>
        <p class="description"><?php esc_html_e( 'Customize the WordPress admin dashboard color scheme, top admin bar, sidebar menu, buttons, and links.', 'syfer-login-admin-customizer' ); ?></p>
        <?php settings_errors( 'wcui_admin_options' ); ?>

        <form method="post" action="options.php" id="wcui-admin-palette-form">
            <?php settings_fields( 'wcui_admin_group' ); ?>

            <div class="wcui-grid">

                <!-- ============ COLUMN 1 - Settings ============ -->
                <div class="wcui-settings-col">

                    <div class="wcui-card">
                        <h2><span class="dashicons dashicons-art wcui-title-icon"></span> <?php esc_html_e( 'Palette Control & Presets', 'syfer-login-admin-customizer' ); ?></h2>

                        <div class="wcui-section-block">
                            <h3 class="wcui-section-title"><?php esc_html_e( 'General', 'syfer-login-admin-customizer' ); ?></h3>
                            <table class="form-table wcui-admin-color-table"><tbody>
                                <?php wcui_field_switch( $g, 'enable_palette', __( 'Custom palette', 'syfer-login-admin-customizer' ), $o, __( 'Apply the custom palette in wp-admin', 'syfer-login-admin-customizer' ), __( 'Turn this off to get the stock WordPress look back without losing your saved colors.', 'syfer-login-admin-customizer' ) ); ?>
                                <?php wcui_field_switch( $g, 'adminbar_frontend', __( 'Front-end admin bar', 'syfer-login-admin-customizer' ), $o, __( 'Also style the admin bar on the public site', 'syfer-login-admin-customizer' ) ); ?>
                                <tr>
                                    <th scope="row"><label for="wcui_excluded_screens"><?php esc_html_e( 'Excluded screens', 'syfer-login-admin-customizer' ); ?></label></th>
                                    <td>
                                        <textarea id="wcui_excluded_screens" name="wcui_admin_options[excluded_screens]" rows="3" class="large-text code"><?php echo esc_textarea( $o['excluded_screens'] ); ?></textarea>
                                        <p class="description"><?php esc_html_e( 'One screen ID per line, for example: edit-post, upload, plugins, options-general. The palette is not applied on these screens.', 'syfer-login-admin-customizer' ); ?></p>
                                    </td>
                                </tr>
                            </tbody></table>
                        </div>

                        <div class="wcui-section-divider"></div>

                        <div class="wcui-section-block">
                            <h3 class="wcui-section-title"><?php esc_html_e( 'Pre-Built Palettes', 'syfer-login-admin-customizer' ); ?></h3>
                            <p class="description"><?php esc_html_e( 'Click any preset to instantly apply coordinated colors:', 'syfer-login-admin-customizer' ); ?></p>
                            <div class="wcui-presets-grid">
                                <?php foreach ( wcui_admin_presets() as $key => $preset ) : ?>
                                    <button type="button" class="button wcui-preset-btn" data-preset="<?php echo esc_attr( $key ); ?>">
                                        <span class="wcui-preset-swatch"><span></span></span>
                                        <span class="wcui-preset-name"><?php echo esc_html( $preset['label'] ); ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="wcui-section-divider"></div>

                        <div class="wcui-section-block">
                            <h3 class="wcui-section-title"><?php esc_html_e( 'Custom Color Selection', 'syfer-login-admin-customizer' ); ?></h3>
                            <p class="description"><?php esc_html_e( 'Fine-tune individual colors to match your brand identity:', 'syfer-login-admin-customizer' ); ?></p>
                            <table class="form-table wcui-admin-color-table"><tbody>
                                <?php $c( 'primary_color', __( 'Primary / Brand Color', 'syfer-login-admin-customizer' ), __( 'Replaces WordPress default blue everywhere: buttons, action borders, links, focus rings, checkboxes & badges.', 'syfer-login-admin-customizer' ) ); ?>
                                <?php $c( 'admin_bg', __( 'Page Background', 'syfer-login-admin-customizer' ), __( 'Canvas background color across all WordPress setting and admin pages.', 'syfer-login-admin-customizer' ) ); ?>
                                <?php $c( 'base_bg', __( 'Admin Bar & Menu Background', 'syfer-login-admin-customizer' ), __( 'Main background for the top admin bar and the left sidebar.', 'syfer-login-admin-customizer' ) ); ?>
                                <?php $c( 'base_text', __( 'Menu Text & Icons', 'syfer-login-admin-customizer' ), __( 'Sidebar and top bar typography and icons.', 'syfer-login-admin-customizer' ) ); ?>
                                <?php $c( 'hover_bg', __( 'Menu Hover Background', 'syfer-login-admin-customizer' ), __( 'Background applied when hovering over admin bar and sidebar items. Hover text color is picked automatically for readability.', 'syfer-login-admin-customizer' ) ); ?>
                                <?php $c( 'submenu_bg', __( 'Submenu Background', 'syfer-login-admin-customizer' ), __( 'Background for dropdown submenus and flyouts.', 'syfer-login-admin-customizer' ) ); ?>
                            </tbody></table>
                        </div>

                        <?php wcui_contrast_notice(); ?>

                        <div class="wcui-card-footer">
                            <?php submit_button( __( 'Save Admin Palette', 'syfer-login-admin-customizer' ), 'primary large', 'submit', false ); ?>
                            <?php submit_button( __( 'Reset colors', 'syfer-login-admin-customizer' ), 'secondary large', 'wcui_reset_admin', false, array( 'data-wcui-confirm' => '1' ) ); ?>
                        </div>

                    </div><!-- /.wcui-card -->

                </div><!-- /.wcui-settings-col -->

                <!-- ============ COLUMN 2 - Live Admin Mockup ============ -->
                <div class="wcui-preview-col">
                    <div class="wcui-card wcui-sticky">
                        <h2><?php esc_html_e( 'Live Admin Preview', 'syfer-login-admin-customizer' ); ?></h2>
                        <div id="wcui-admin-preview-frame" aria-hidden="true" inert>
                            <div class="wcui-preview-bar">
                                <span class="wcui-dot"></span>
                                <span class="wcui-dot"></span>
                                <span class="wcui-dot"></span>
                                <span class="wcui-preview-title">wp-admin/index.php</span>
                            </div>

                            <div id="wcui-mock-admin-container">
                                <div id="wcui-mock-adminbar">
                                    <div class="wcui-mock-bar-left">
                                        <span class="dashicons dashicons-wordpress wcui-mock-wp-icon"></span>
                                        <span class="wcui-mock-site-title"><span class="dashicons dashicons-admin-home"></span> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
                                        <span class="wcui-mock-bar-item"><span class="dashicons dashicons-plus"></span> <?php esc_html_e( 'New', 'syfer-login-admin-customizer' ); ?></span>
                                    </div>
                                    <div class="wcui-mock-bar-right">
                                        <span class="wcui-mock-bar-item"><?php esc_html_e( 'Howdy, Admin', 'syfer-login-admin-customizer' ); ?> <span class="dashicons dashicons-admin-users wcui-mock-avatar"></span></span>
                                    </div>
                                </div>

                                <div id="wcui-mock-body">
                                    <div id="wcui-mock-sidebar">
                                        <?php
                                        wcui_mock_menu_item( 'dashboard', __( 'Dashboard', 'syfer-login-admin-customizer' ), 'active', 'wcui-mock-item-dash' );
                                        wcui_mock_menu_item( 'admin-post', __( 'Posts', 'syfer-login-admin-customizer' ), '', '', true );
                                        wcui_mock_menu_item( 'admin-media', __( 'Media', 'syfer-login-admin-customizer' ) );
                                        wcui_mock_menu_item( 'admin-page', __( 'Pages', 'syfer-login-admin-customizer' ) );
                                        wcui_mock_menu_item( 'admin-plugins', __( 'Plugins', 'syfer-login-admin-customizer' ) );
                                        wcui_mock_menu_item( 'art', __( 'Syfer Customizer', 'syfer-login-admin-customizer' ), 'current-branch' );
                                        ?>
                                        <div id="wcui-mock-submenu">
                                            <div class="wcui-mock-sub-item"><?php esc_html_e( 'Login UI', 'syfer-login-admin-customizer' ); ?></div>
                                            <div class="wcui-mock-sub-item active" id="wcui-mock-sub-active"><?php esc_html_e( 'Admin UI', 'syfer-login-admin-customizer' ); ?></div>
                                        </div>
                                        <?php wcui_mock_menu_item( 'admin-settings', __( 'Settings', 'syfer-login-admin-customizer' ) ); ?>
                                        <div id="wcui-mock-collapse">
                                            <span class="dashicons dashicons-arrow-left-alt2"></span>
                                            <span><?php esc_html_e( 'Collapse menu', 'syfer-login-admin-customizer' ); ?></span>
                                        </div>
                                    </div>

                                    <div id="wcui-mock-content">
                                        <div class="wcui-mock-header">
                                            <h3><?php esc_html_e( 'Dashboard', 'syfer-login-admin-customizer' ); ?></h3>
                                        </div>

                                        <div class="wcui-mock-notice">
                                            <p><?php esc_html_e( 'Welcome to your customized WordPress admin workspace.', 'syfer-login-admin-customizer' ); ?></p>
                                        </div>

                                        <div class="wcui-mock-card">
                                            <h4><?php esc_html_e( 'Welcome to WordPress!', 'syfer-login-admin-customizer' ); ?></h4>
                                            <p><?php esc_html_e( 'We\'ve assembled some links to get you started customizing your website:', 'syfer-login-admin-customizer' ); ?></p>
                                            <div class="wcui-mock-actions">
                                                <span id="wcui-mock-primary-btn" class="wcui-mock-btn"><?php esc_html_e( 'Add New Post', 'syfer-login-admin-customizer' ); ?></span>
                                                <span id="wcui-mock-secondary-btn" class="wcui-mock-btn wcui-mock-btn-outline"><?php esc_html_e( 'Filter Pages', 'syfer-login-admin-customizer' ); ?></span>
                                                <span id="wcui-mock-link" class="wcui-fake-link"><?php esc_html_e( 'Learn more', 'syfer-login-admin-customizer' ); ?> &rarr;</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div><!-- /.wcui-preview-col -->

            </div><!-- /.wcui-grid -->
        </form>
        <?php wcui_credit(); ?>
    </div>
    <?php
}
