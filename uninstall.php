<?php
/**
 * Uninstall VoxWave - Global Radio Station Directory
 *
 * Fired when the plugin is deleted via WordPress Admin.
 *
 * @package VoxWave_Directory
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Clean up plugin options and custom post type data.
 */
function voxwave_uninstall_cleanup() {
    if ( is_multisite() ) {
        $site_ids = get_sites( array( 'fields' => 'ids' ) );
        if ( ! empty( $site_ids ) ) {
            foreach ( $site_ids as $site_id ) {
                switch_to_blog( (int) $site_id );
                delete_option( 'voxwave_plugin_settings' );
                voxwave_delete_all_station_posts();
                restore_current_blog();
            }
            return;
        }
    }

    delete_option( 'voxwave_plugin_settings' );
    voxwave_delete_all_station_posts();
}

/**
 * Permanently delete all vw_station posts and post meta.
 */
function voxwave_delete_all_station_posts() {
    $station_ids = get_posts(
        array(
            'post_type'      => 'vw_station',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        )
    );

    if ( empty( $station_ids ) ) {
        return;
    }

    foreach ( $station_ids as $station_id ) {
        wp_delete_post( (int) $station_id, true );
    }
}

voxwave_uninstall_cleanup();