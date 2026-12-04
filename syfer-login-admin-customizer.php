<?php
/**
 * Plugin Name:       Syfer Login & Admin Customizer
 * Description:       Customize the WordPress login page and admin dashboard colors with live preview, color presets and custom logo. By Syfer Studio.
 * Version:           1.3.8
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Syfer Studio
 * Author URI:        https://syferstudio.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       syfer-login-admin-customizer
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WCUI_VERSION', '1.3.8' );
define( 'WCUI_SCHEMA', 6 ); // bump when the stored option layout changes
define( 'WCUI_PLUGIN_FILE', __FILE__ );
define( 'WCUI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCUI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/* ------------------------------------------------------------------ */
/*  Settings Shortcut Link on Plugins Page                            */
/* ------------------------------------------------------------------ */
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wcui_action_links' );

function wcui_action_links( $links ) {
    $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=syfer-login-admin-customizer' ) ) . '">' . esc_html__( 'Settings', 'syfer-login-admin-customizer' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
}

/* ------------------------------------------------------------------ */
/*  Includes                                                          */
/* ------------------------------------------------------------------ */
require_once WCUI_PLUGIN_DIR . 'includes/helpers.php';
require_once WCUI_PLUGIN_DIR . 'includes/admin-menu.php';
require_once WCUI_PLUGIN_DIR . 'includes/login-customizer.php';
require_once WCUI_PLUGIN_DIR . 'includes/admin-customizer.php';
require_once WCUI_PLUGIN_DIR . 'includes/deactivation-feedback.php';

/* ------------------------------------------------------------------ */
/*  Activation – seed default options                                 */
/* ------------------------------------------------------------------ */
register_activation_hook( __FILE__, 'wcui_activate' );

function wcui_activate() {
    // Login options are only needed on wp-login.php: not autoloaded.
    if ( false === get_option( 'wcui_login_options' ) ) {
        add_option( 'wcui_login_options', wcui_default_login_options(), '', 'no' );
    }

    // Admin options are read on every wp-admin request: autoloaded.
    if ( false === get_option( 'wcui_admin_options' ) ) {
        $admin = wcui_default_admin_options();
        $css   = wcui_build_admin_css( $admin );
        if ( wcui_write_admin_css( $css ) ) {
            $admin['css_version'] = substr( md5( $css ), 0, 12 );
        }
        add_option( 'wcui_admin_options', $admin, '', 'yes' );
    }
}
