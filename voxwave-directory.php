<?php
/**
 * Plugin Name: VoxWave - Global Radio Station Directory
 * Plugin URI:  https://omnovawp.infy.click/
 * Description: Modern radio station directory with live stream player, filters, and favorites.
 * Version:     1.0.0
 * Author:      OmnovaWP
 * License:     GPL-2.0+
 * Text Domain: voxwave-directory
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'VOXWAVE_VERSION', '1.0.0' );
define( 'VOXWAVE_PATH', plugin_dir_path( __FILE__ ) );
define( 'VOXWAVE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Register Radio Station Custom Post Type
 */
function voxwave_register_station_cpt() {
    $labels = array(
        'name'               => __( 'Radio Stations', 'voxwave-directory' ),
        'singular_name'      => __( 'Radio Station', 'voxwave-directory' ),
        'menu_name'          => __( 'Radio Stations', 'voxwave-directory' ),
        'add_new'            => __( 'Add New Station', 'voxwave-directory' ),
        'add_new_item'       => __( 'Add New Radio Station', 'voxwave-directory' ),
        'edit_item'          => __( 'Edit Radio Station', 'voxwave-directory' ),
        'new_item'           => __( 'New Radio Station', 'voxwave-directory' ),
        'view_item'          => __( 'View Radio Station', 'voxwave-directory' ),
        'search_items'       => __( 'Search Stations', 'voxwave-directory' ),
        'not_found'          => __( 'No radio stations found', 'voxwave-directory' ),
        'not_found_in_trash' => __( 'No radio stations found in Trash', 'voxwave-directory' ),
    );

    $args = array(
        'labels'       => $labels,
        'public'       => true,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-playlist-audio',
        'supports'     => array( 'title', 'thumbnail' ),
        'has_archive'  => false,
        'rewrite'      => array( 'slug' => 'radio-station' ),
        'show_in_rest' => true,
    );

    register_post_type( 'vw_station', $args );
}
add_action( 'init', 'voxwave_register_station_cpt' );

/**
 * Helper: Get all unique dynamic Genres and Countries from published stations
 */
function voxwave_get_dynamic_filters() {
    $default_genres = array( 'Pop', 'News', 'Jazz', 'Rock' );
    $genres         = array();$countries      = array();

    $station_ids = get_posts(
        array(
            'post_type'      => 'vw_station',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        )
    );

    if ( ! empty( $station_ids ) ) {
        foreach ( $station_ids as$post_id ) {
            $g = trim( (string) get_post_meta($post_id, '_vw_genre', true ) );
            $c = trim( (string) get_post_meta($post_id, '_vw_country', true ) );

            if ( '' !== $g && ! in_array( $g,$genres, true ) ) {
                $genres[] =$g;
            }
            if ( '' !== $c && ! in_array( $c,$countries, true ) ) {
                $countries[] =$c;
            }
        }
    }

    if ( empty( $genres ) ) {
        $genres =$default_genres;
    }

    if ( empty( $countries ) && empty( $station_ids ) ) {$countries = array( 'Bangladesh', 'Germany', 'UK', 'USA' );
    }

    sort( $genres, SORT_NATURAL | SORT_FLAG_CASE );
    sort( $countries, SORT_NATURAL | SORT_FLAG_CASE );

    return array(
        'genres'    => apply_filters( 'voxwave_dynamic_genres', $genres ),
        'countries' => apply_filters( 'voxwave_dynamic_countries', $countries ),
    );
}

/**
 * Add Meta Box for Stream URL, Genre, Country, Language, Bitrate & Website
 */
function voxwave_add_station_metabox() {
    add_meta_box(
        'voxwave_station_details',
        __( 'Station Stream & Details', 'voxwave-directory' ),
        'voxwave_render_station_metabox',
        'vw_station',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'voxwave_add_station_metabox' );

/**
 * Render Meta Box Fields
 */
function voxwave_render_station_metabox( $post ) {
    wp_nonce_field( 'voxwave_save_station_meta', 'voxwave_station_nonce' );

    $stream_url  = get_post_meta($post->ID, '_vw_stream_url', true );
    $genre       = get_post_meta($post->ID, '_vw_genre', true );
    $country     = get_post_meta($post->ID, '_vw_country', true );
    $language    = get_post_meta($post->ID, '_vw_language', true );
    $bitrate     = get_post_meta($post->ID, '_vw_bitrate', true );
    $website_url = get_post_meta($post->ID, '_vw_website_url', true );

    $filters         = voxwave_get_dynamic_filters();$existing_genres = array_unique( array_merge( array( 'Pop', 'News', 'Jazz', 'Rock' ), $filters['genres'] ) );$existing_ctrys  = $filters['countries'];$common_bitrates = array( '64', '96', '128', '192', '256', '320' );
    ?>
    <table class="form-table">
        <tr>
            <th><label for="vw_stream_url"><?php echo esc_html__( 'Stream URL (MP3/AAC/Stream)', 'voxwave-directory' ); ?> *</label></th>
            <td>
                <input type="url" id="vw_stream_url" name="vw_stream_url" value="<?php echo esc_url( $stream_url ); ?>" class="regular-text" placeholder="https://example.com/stream" required>
            </td>
        </tr>
        <tr>
            <th><label for="vw_genre"><?php echo esc_html__( 'Genre', 'voxwave-directory' ); ?></label></th>
            <td>
                <input type="text" id="vw_genre" name="vw_genre" list="vw_genre_suggestions" value="<?php echo esc_attr( $genre ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'Select or type a custom genre (e.g. Pop, Classical, Lo-Fi)', 'voxwave-directory' ); ?>">
                <datalist id="vw_genre_suggestions">
                    <?php foreach ( $existing_genres as$g ) : ?>
                        <option value="<?php echo esc_attr( $g ); ?>">
                    <?php endforeach; ?>
                </datalist>
            </td>
        </tr>
        <tr>
            <th><label for="vw_country"><?php echo esc_html__( 'Country', 'voxwave-directory' ); ?></label></th>
            <td>
                <input type="text" id="vw_country" name="vw_country" list="vw_country_suggestions" value="<?php echo esc_attr( $country ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'e.g. Bangladesh, USA, UK', 'voxwave-directory' ); ?>">
                <datalist id="vw_country_suggestions">
                    <?php foreach ( $existing_ctrys as$c ) : ?>
                        <option value="<?php echo esc_attr( $c ); ?>">
                    <?php endforeach; ?>
                </datalist>
            </td>
        </tr>
        <tr>
            <th><label for="vw_language"><?php echo esc_html__( 'Language (Optional)', 'voxwave-directory' ); ?></label></th>
            <td>
                <input type="text" id="vw_language" name="vw_language" value="<?php echo esc_attr( $language ); ?>" class="regular-text" placeholder="<?php echo esc_attr__( 'e.g. English, Bengali, German', 'voxwave-directory' ); ?>">
            </td>
        </tr>
        <tr>
            <th><label for="vw_bitrate"><?php echo esc_html__( 'Bitrate in kbps (Optional)', 'voxwave-directory' ); ?></label></th>
            <td>
                <input type="number" id="vw_bitrate" name="vw_bitrate" list="vw_bitrate_suggestions" value="<?php echo esc_attr( $bitrate ); ?>" min="16" max="1411" step="1" class="small-text" placeholder="128">
                <span class="description">kbps</span>
                <datalist id="vw_bitrate_suggestions">
                    <?php foreach ( $common_bitrates as$br ) : ?>
                        <option value="<?php echo esc_attr( $br ); ?>">
                    <?php endforeach; ?>
                </datalist>
            </td>
        </tr>
        <tr>
            <th><label for="vw_website_url"><?php echo esc_html__( 'Official Website URL (Optional)', 'voxwave-directory' ); ?></label></th>
            <td>
                <input type="url" id="vw_website_url" name="vw_website_url" value="<?php echo esc_url( $website_url ); ?>" class="regular-text" placeholder="https://stationwebsite.com">
            </td>
        </tr>
    </table>
    <p class="description">
        <?php echo esc_html__( 'Tip: Set the "Featured Image" on the right panel to use it as the Station Logo.', 'voxwave-directory' ); ?>
    </p>
    <?php
}

/**
 * Save Meta Box Data
 */
function voxwave_save_station_meta( $post_id ) {
    if (
        ! isset( $_POST['voxwave_station_nonce'] ) ||
        ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['voxwave_station_nonce'] ) ), 'voxwave_save_station_meta' )
    ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( isset( $_POST['vw_stream_url'] ) ) {
        update_post_meta( $post_id, '_vw_stream_url', esc_url_raw( wp_unslash($_POST['vw_stream_url'] ) ) );
    }

    if ( isset( $_POST['vw_genre'] ) ) {
        update_post_meta( $post_id, '_vw_genre', sanitize_text_field( wp_unslash($_POST['vw_genre'] ) ) );
    }

    if ( isset( $_POST['vw_country'] ) ) {
        update_post_meta( $post_id, '_vw_country', sanitize_text_field( wp_unslash($_POST['vw_country'] ) ) );
    }

    if ( isset( $_POST['vw_language'] ) ) {
        update_post_meta( $post_id, '_vw_language', sanitize_text_field( wp_unslash($_POST['vw_language'] ) ) );
    }

    if ( isset( $_POST['vw_bitrate'] ) ) {$raw_bitrate = trim( (string) wp_unslash( $_POST['vw_bitrate'] ) );$clean_br    = '' !== $raw_bitrate ? absint( $raw_bitrate ) : '';
        update_post_meta( $post_id, '_vw_bitrate',$clean_br );
    }

    if ( isset( $_POST['vw_website_url'] ) ) {
        update_post_meta( $post_id, '_vw_website_url', esc_url_raw( wp_unslash($_POST['vw_website_url'] ) ) );
    }
}
add_action( 'save_post_vw_station', 'voxwave_save_station_meta' );

/**
 * Get normalized VoxWave plugin settings
 */
function voxwave_get_settings() {
    $defaults = array(
        'theme_accent'   => '#ec4899',
        'default_volume' => 0.8,
    );

    $saved = get_option( 'voxwave_plugin_settings', array() );
    if ( ! is_array( $saved ) ) {$saved = array();
    }

    return wp_parse_args( $saved,$defaults );
}

/**
 * Sanitize VoxWave plugin settings
 */
function voxwave_sanitize_settings( $input ) {
    $current = voxwave_get_settings();$output  = array();

    if ( isset( $input['theme_accent'] ) ) {
        $hex = sanitize_hex_color( wp_unslash($input['theme_accent'] ) );
        $output['theme_accent'] =$hex ? $hex :$current['theme_accent'];
    } else {
        $output['theme_accent'] =$current['theme_accent'];
    }

    if ( isset( $input['default_volume'] ) ) {
        $vol = floatval( wp_unslash($input['default_volume'] ) );
        if ( $vol < 0 ) {$vol = 0;
        } elseif ( $vol > 1 ) {$vol = 1;
        }
        $output['default_volume'] = round($vol, 2 );
    } else {
        $output['default_volume'] =$current['default_volume'];
    }

    return $output;
}

/**
 * Register Settings Submenu Page
 */
function voxwave_register_settings_page() {
    add_submenu_page(
        'edit.php?post_type=vw_station',
        __( 'VoxWave Settings', 'voxwave-directory' ),
        __( 'Settings', 'voxwave-directory' ),
        'manage_options',
        'voxwave-settings',
        'voxwave_render_settings_page'
    );
}
add_action( 'admin_menu', 'voxwave_register_settings_page' );

/**
 * Register Settings Fields
 */
function voxwave_register_settings_fields() {
    register_setting(
        'voxwave_settings_group',
        'voxwave_plugin_settings',
        array(
            'sanitize_callback' => 'voxwave_sanitize_settings',
            'default'           => array(
                'theme_accent'   => '#ec4899',
                'default_volume' => 0.8,
            ),
        )
    );

    add_settings_section(
        'voxwave_general_section',
        __( 'Player & Appearance Settings', 'voxwave-directory' ),
        'voxwave_render_general_section_desc',
        'voxwave-settings'
    );

    add_settings_field(
        'vw_theme_accent',
        __( 'Accent Color', 'voxwave-directory' ),
        'voxwave_render_accent_field',
        'voxwave-settings',
        'voxwave_general_section'
    );

    add_settings_field(
        'vw_default_volume',
        __( 'Default Volume (0.0 to 1.0)', 'voxwave-directory' ),
        'voxwave_render_volume_field',
        'voxwave-settings',
        'voxwave_general_section'
    );
}
add_action( 'admin_init', '