<?php
/**
 * Syfer Login & Admin Customizer – Uninstall
 * Removes the stored options and the generated CSS file (every site on multisite).
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

function wcui_uninstall_current_site() {
    delete_option( 'wcui_login_options' );
    delete_option( 'wcui_admin_options' );
    delete_transient( 'wcui_feedback_sent' );

    $uploads = wp_upload_dir( null, false );
    if ( empty( $uploads['error'] ) ) {
        // Current folder, plus the one used by pre-1.2 builds.
        foreach ( array( 'syfer-login-admin-customizer', 'wp-custom-ui' ) as $folder ) {
            $dir = trailingslashit( $uploads['basedir'] ) . $folder;
            foreach ( array( 'admin-palette.css', 'index.php' ) as $file ) {
                if ( is_file( $dir . '/' . $file ) ) {
                    wp_delete_file( $dir . '/' . $file );
                }
            }
            if ( is_dir( $dir ) ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
                @rmdir( $dir ); // only succeeds when empty
            }
        }
    }
}

if ( is_multisite() ) {
    $wcui_site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
    foreach ( $wcui_site_ids as $wcui_site_id ) {
        switch_to_blog( $wcui_site_id );
        wcui_uninstall_current_site();
        restore_current_blog();
    }
} else {
    wcui_uninstall_current_site();
}
