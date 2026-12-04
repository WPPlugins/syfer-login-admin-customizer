<?php
/**
 * Optional deactivation survey.
 *
 * Shows a modal on the Plugins screen when this plugin's Deactivate link is
 * clicked. NOTHING is sent unless the user presses "Submit & Deactivate":
 * "Skip & Deactivate" and "Cancel" never contact anything. When submitted, the
 * chosen reason, the optional comment and the plugin / WordPress / PHP versions
 * are emailed from the site's own mail system to Syfer Studio. No site URL,
 * user name or email address is included in the message body.
 *
 * Disable completely with:  add_filter( 'wcui_deactivation_feedback_enabled', '__return_false' );
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WCUI_FEEDBACK_EMAIL', 'contactsyferstudio@gmail.com' );

/**
 * Reason key => label (+ optional follow-up field placeholder).
 * Used for the modal and as the server-side whitelist.
 */
function wcui_feedback_reasons() {
    return array(
        'short_period'   => array(
            'label'       => __( 'I only needed the plugin for a short period', 'syfer-login-admin-customizer' ),
            'placeholder' => '',
        ),
        'better_plugin'  => array(
            'label'       => __( 'I found a better plugin', 'syfer-login-admin-customizer' ),
            'placeholder' => __( 'Which plugin, and what does it do better?', 'syfer-login-admin-customizer' ),
        ),
        'broke_site'     => array(
            'label'       => __( 'The plugin broke my site', 'syfer-login-admin-customizer' ),
            'placeholder' => __( 'What happened? Any error message?', 'syfer-login-admin-customizer' ),
        ),
        'stopped_working' => array(
            'label'       => __( 'The plugin suddenly stopped working', 'syfer-login-admin-customizer' ),
            'placeholder' => __( 'What stopped working?', 'syfer-login-admin-customizer' ),
        ),
        'no_longer_need' => array(
            'label'       => __( 'I no longer need the plugin', 'syfer-login-admin-customizer' ),
            'placeholder' => '',
        ),
        'temporary'      => array(
            'label'       => __( "It's a temporary deactivation. I'm just debugging an issue.", 'syfer-login-admin-customizer' ),
            'placeholder' => '',
        ),
        'other'          => array(
            'label'       => __( 'Other', 'syfer-login-admin-customizer' ),
            'placeholder' => __( "Would you like to share what's the reason?", 'syfer-login-admin-customizer' ),
        ),
    );
}

function wcui_feedback_enabled() {
    return (bool) apply_filters( 'wcui_deactivation_feedback_enabled', true );
}

/* ------------------------------------------------------------------ */
/*  Assets: Plugins screen only                                       */
/* ------------------------------------------------------------------ */
add_action( 'admin_enqueue_scripts', 'wcui_feedback_assets' );

function wcui_feedback_assets( $hook ) {
    if ( 'plugins.php' !== $hook || ! current_user_can( 'activate_plugins' ) || ! wcui_feedback_enabled() ) {
        return;
    }

    wp_enqueue_style( 'wcui-feedback', WCUI_PLUGIN_URL . 'assets/css/deactivate-feedback.css', array(), WCUI_VERSION );
    wp_enqueue_script( 'wcui-feedback', WCUI_PLUGIN_URL . 'assets/js/deactivate-feedback.js', array(), WCUI_VERSION, true );

    $reasons = array();
    foreach ( wcui_feedback_reasons() as $key => $r ) {
        $reasons[] = array(
            'key'         => $key,
            'label'       => $r['label'],
            'placeholder' => $r['placeholder'],
        );
    }

    wp_localize_script( 'wcui-feedback', 'wcuiFeedback', array(
        'plugin'  => plugin_basename( WCUI_PLUGIN_FILE ),
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'wcui_feedback' ),
        'reasons' => $reasons,
        'i18n'    => array(
            'title'    => __( 'Quick feedback about Syfer Login & Admin Customizer', 'syfer-login-admin-customizer' ),
            'question' => __( 'If you have a moment, please let us know why you are deactivating:', 'syfer-login-admin-customizer' ),
            'privacy'  => __( 'Only the reason you choose, your optional comment and the plugin, WordPress and PHP versions are sent to Syfer Studio, and only if you press Submit.', 'syfer-login-admin-customizer' ),
            'skip'     => __( 'Skip & Deactivate', 'syfer-login-admin-customizer' ),
            'submit'   => __( 'Submit & Deactivate', 'syfer-login-admin-customizer' ),
            'sending'  => __( 'Sending…', 'syfer-login-admin-customizer' ),
            'cancel'   => __( 'Cancel', 'syfer-login-admin-customizer' ),
        ),
    ) );
}

/* ------------------------------------------------------------------ */
/*  Receive the answer and email it                                   */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_wcui_deactivation_feedback', 'wcui_handle_feedback' );

function wcui_handle_feedback() {
    check_ajax_referer( 'wcui_feedback', 'nonce' );

    if ( ! current_user_can( 'activate_plugins' ) || ! wcui_feedback_enabled() ) {
        wp_send_json_error( null, 403 );
    }

    // Let the mail finish even if the browser navigates away.
    ignore_user_abort( true );

    $reasons = wcui_feedback_reasons();
    $key     = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
    if ( ! isset( $reasons[ $key ] ) ) {
        wp_send_json_error( null, 400 );
    }

    $comment = isset( $_POST['comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) ) : '';
    $comment = function_exists( 'mb_substr' ) ? mb_substr( $comment, 0, 1000 ) : substr( $comment, 0, 1000 );

    // One message per minute is plenty.
    if ( get_transient( 'wcui_feedback_sent' ) ) {
        wp_send_json_success();
    }
    global $wp_version;
    $lines = array(
        'Reason:         ' . $reasons[ $key ]['label'],
        'Comment:        ' . ( '' !== $comment ? $comment : '-' ),
        'Plugin version: ' . WCUI_VERSION,
        'WordPress:      ' . $wp_version,
        'PHP:            ' . PHP_VERSION,
    );

    $sent = wp_mail(
        WCUI_FEEDBACK_EMAIL,
        '[Syfer Login & Admin Customizer] Deactivation feedback: ' . $reasons[ $key ]['label'],
        implode( "\n", $lines ),
        array( 'Content-Type: text/plain; charset=UTF-8' )
    );

    if ( $sent ) {
        // Rate limit only after a successful send, so a failed attempt can be retried.
        set_transient( 'wcui_feedback_sent', 1, MINUTE_IN_SECONDS );
    } elseif ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        error_log( '[Syfer Login & Admin Customizer] wp_mail() could not send the deactivation feedback email. Check the site mail configuration.' );
    }

    wp_send_json_success();
}
