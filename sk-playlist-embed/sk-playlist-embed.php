<?php
/**
 * Plugin Name: SK Playlist Embed
 * Plugin URI:  https://sarojkhanal.com
 * Description: Embed YouTube playlists and channel videos in responsive grid, list, and card layouts with caching, auto-refresh, and SEO-friendly display.
 * Version:     2.6.0
 * Requires at least: 6.0
 * Requires PHP:     7.4
 * Author:      khanalsaroj083
 * Author URI:  https://sarojkhanal.com
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: sk-playlist-embed
 * Domain Path: /languages
 * Tags:       youtube embed, youtube playlist, youtube channel, video gallery, responsive grid, video cards, caching, autoplay, shortcode
 *
 * @package SK_Playlist_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SYEP_VERSION', '2.6.0' );
define( 'SYEP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SYEP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoload plugin classes.
 */
require_once SYEP_PATH . 'includes/class-syep-settings.php';
require_once SYEP_PATH . 'includes/class-syep-api.php';
require_once SYEP_PATH . 'includes/class-syep-cron.php';
require_once SYEP_PATH . 'includes/class-syep-shortcode.php';

/**
 * Initialize plugin components.
 */
function syep_init() {
    $settings = new SYEP_Settings();
    $api      = new SYEP_API();
    $cron     = new SYEP_Cron();
    $shortcode = new SYEP_Shortcode();

    $shortcode->register();
}
add_action( 'init', 'syep_init' );

/**
 * Admin menu registration.
 */
function syep_admin_menu() {
    add_menu_page(
        esc_html__( 'SK Playlist Embed', 'sk-playlist-embed' ),
        esc_html__( 'SK Playlist', 'sk-playlist-embed' ),
        'manage_options',
        'sk-playlist-embed',
        'syep_render_admin_page',
        'dashicons-video-alt3',
        30
    );
}
add_action( 'admin_menu', 'syep_admin_menu' );

/**
 * Render admin page.
 */
function syep_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have sufficient permissions.', 'sk-playlist-embed' ) );
    }
    require_once SYEP_PATH . 'admin/admin-page.php';
}

/**
 * Activation hook.
 */
function syep_activate() {
    $defaults = array(
        'syep_api_key'           => '',
        'syep_cache_duration'    => 300,
        'syep_refresh_enabled'   => 'no',
        'syep_refresh_interval'  => 60,
        'syep_daily_refresh_enabled' => 'no',
        'syep_daily_refresh_times'   => array(),
        'syep_default_columns'   => 5,
        'syep_thumbnail_size'    => 'medium',
        'syep_max_results'       => 12,
        'syep_saved_sources'     => array(),
    );

    foreach ( $defaults as $key => $value ) {
        if ( false === get_option( $key ) ) {
            update_option( $key, $value );
        }
    }

    $cron = new SYEP_Cron();
    $cron->schedule_events();
}
register_activation_hook( __FILE__, 'syep_activate' );

/**
 * Deactivation hook.
 */
function syep_deactivate() {
    $cron = new SYEP_Cron();
    $cron->clear_events();
}
register_deactivation_hook( __FILE__, 'syep_deactivate' );

/**
 * Enqueue admin assets.
 */
function syep_admin_enqueue( $hook ) {
    if ( 'toplevel_page_sk-playlist-embed' !== $hook ) {
        return;
    }

    wp_enqueue_style(
        'syep-public',
        SYEP_URL . 'public/css/public.css',
        array(),
        SYEP_VERSION
    );

    wp_enqueue_style(
        'syep-admin',
        SYEP_URL . 'admin/css/admin.css',
        array( 'syep-public' ),
        SYEP_VERSION
    );

    wp_enqueue_script(
        'syep-admin',
        SYEP_URL . 'admin/js/admin.js',
        array(),
        SYEP_VERSION,
        true
    );

    wp_localize_script(
        'syep-admin',
        'syepAdmin',
        array(
            'ajaxUrl' => rest_url( 'syep/v1/' ),
            'nonce'   => wp_create_nonce( 'wp_rest' ),
        )
    );
}
add_action( 'admin_enqueue_scripts', 'syep_admin_enqueue' );

/**
 * Enqueue public assets.
 */
function syep_public_enqueue() {
    wp_enqueue_style(
        'syep-public',
        SYEP_URL . 'public/css/public.css',
        array(),
        SYEP_VERSION
    );

    wp_enqueue_script(
        'syep-public',
        SYEP_URL . 'public/js/public.js',
        array(),
        SYEP_VERSION,
        true
    );

    wp_localize_script(
        'syep-public',
        'syepPublic',
        array(
            'ajaxUrl' => rest_url( 'syep/v1/' ),
            'nonce'   => wp_create_nonce( 'wp_rest' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'syep_public_enqueue' );

/**
 * Render modal HTML in footer.
 */
function syep_render_modal() {
    ?>
    <div class="syep-modal" aria-hidden="true">
        <div class="syep-modal__overlay"></div>
        <div class="syep-modal__content">
            <button class="syep-modal__close" aria-label="<?php echo esc_attr__( 'Close', 'sk-playlist-embed' ); ?>">&times;</button>
            <div class="syep-modal__video-wrapper">
                <iframe src="" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>
            </div>
        </div>
    </div>
    <?php
}
add_action( 'wp_footer', 'syep_render_modal' );

/**
 * Register REST API routes.
 */
function syep_register_rest_routes() {
    register_rest_route( 'syep/v1', '/test-api', array(
        'methods'             => 'GET',
        'callback'            => 'syep_rest_test_api',
        'permission_callback' => function () {
            return current_user_can( 'manage_options' );
        },
    ) );

    register_rest_route( 'syep/v1', '/preview', array(
        'methods'             => 'GET',
        'callback'            => 'syep_rest_preview',
        'permission_callback' => function () {
            return current_user_can( 'manage_options' );
        },
    ) );

    register_rest_route( 'syep/v1', '/refresh', array(
        'methods'             => 'POST',
        'callback'            => 'syep_rest_refresh',
        'permission_callback' => function () {
            return current_user_can( 'manage_options' );
        },
    ) );
}
add_action( 'rest_api_init', 'syep_register_rest_routes' );

/**
 * REST callback: Test API key.
 */
function syep_rest_test_api( WP_REST_Request $request ) {
    $api  = new SYEP_API();
    $key  = $api->get_api_key();

    if ( empty( $key ) ) {
        return new WP_REST_Response( array(
            'success' => false,
            'message' => __( 'API key is not configured.', 'sk-playlist-embed' ),
        ), 200 );
    }

    $test_url = add_query_arg(
        array(
            'part' => 'snippet',
            'q'    => 'test',
            'maxResults' => 1,
            'key'  => $key,
        ),
        'https://www.googleapis.com/youtube/v3/search'
    );

    $response = wp_remote_get( $test_url, array( 'timeout' => 15 ) );

    if ( is_wp_error( $response ) ) {
        return new WP_REST_Response( array(
            'success' => false,
            'message' => $response->get_error_message(),
        ), 200 );
    }

    $code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 200 === $code ) {
        return new WP_REST_Response( array(
            'success' => true,
            'message' => __( 'API key is valid and working.', 'sk-playlist-embed' ),
        ), 200 );
    }

    $error = isset( $body['error']['message'] ) ? $body['error']['message'] : __( 'Unknown error.', 'sk-playlist-embed' );
    return new WP_REST_Response( array(
        'success' => false,
        'message' => $error,
    ), 200 );
}

/**
 * REST callback: Preview videos.
 */
function syep_rest_preview( WP_REST_Request $request ) {
    $type       = sanitize_text_field( $request->get_param( 'type' ) );
    $id         = sanitize_text_field( $request->get_param( 'id' ) );
    $layout     = sanitize_text_field( $request->get_param( 'layout' ) );
    $columns    = absint( $request->get_param( 'columns' ) );
    $max        = absint( $request->get_param( 'max' ) );
    $thumbnail  = sanitize_text_field( $request->get_param( 'thumbnail' ) );
    $page       = max( 1, absint( $request->get_param( 'page' ) ) );
    $per_page   = 4;

    if ( empty( $type ) || empty( $id ) ) {
        return new WP_REST_Response( array(
            'success' => false,
            'data'    => '<p>' . esc_html__( 'Please select a source.', 'sk-playlist-embed' ) . '</p>',
        ), 200 );
    }

    $api  = new SYEP_API();
    $videos = array();

    if ( 'channel' === $type ) {
        $videos = $api->get_channel_videos( $id, $max ? $max : 12 );
    } elseif ( 'playlist' === $type ) {
        $videos = $api->get_playlist_videos( $id, $max ? $max : 12 );
    }

    if ( empty( $videos ) ) {
        return new WP_REST_Response( array(
            'success' => false,
            'data'    => '<p>' . esc_html__( 'No videos found.', 'sk-playlist-embed' ) . '</p>',
        ), 200 );
    }

    $total      = count( $videos );
    $total_pages = ceil( $total / $per_page );
    $page        = min( $page, $total_pages );
    $offset      = ( $page - 1 ) * $per_page;
    $page_videos = array_slice( $videos, $offset, $per_page );

    $show_count = sanitize_text_field( $request->get_param( 'show_count' ) );
    $paginate   = sanitize_text_field( $request->get_param( 'paginate' ) );

    ob_start();
    $shortcode = new SYEP_Shortcode();
    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is escaped inside render_videos()
    echo $shortcode->render_videos( $page_videos, array(
        'layout'    => $layout ? $layout : 'grid',
        'columns'   => $columns ? $columns : 5,
        'thumbnail' => $thumbnail ? $thumbnail : 'medium',
        'title'     => 'yes',
        'description' => 'yes',
        'show_count'  => $show_count ? $show_count : 'yes',
        'paginate'    => $paginate ? $paginate : 'no',
        'per_page'    => 4,
    ) );
    // phpcs:enable

    $prev_page = $page > 1 ? $page - 1 : 0;
    $next_page = $page < $total_pages ? $page + 1 : 0;

    if ( $total_pages > 1 ) {
        echo '<div class="syep-preview-nav" style="display:flex;justify-content:center;gap:12px;margin-top:16px;padding-top:12px;border-top:1px solid #e2e4e7;">';
        if ( $prev_page ) {
            echo '<button type="button" class="button syep-prev-page" data-page="' . esc_attr( $prev_page ) . '">&larr; ' . esc_html__( 'Previous', 'sk-playlist-embed' ) . '</button>';
        } else {
            echo '<button type="button" class="button" disabled>&larr; ' . esc_html__( 'Previous', 'sk-playlist-embed' ) . '</button>';
        }
        echo '<span style="align-self:center;font-size:13px;color:#50575e;">' . esc_html( $page ) . ' / ' . esc_html( $total_pages ) . '</span>';
        if ( $next_page ) {
            echo '<button type="button" class="button syep-next-page" data-page="' . esc_attr( $next_page ) . '">' . esc_html__( 'Next', 'sk-playlist-embed' ) . ' &rarr;</button>';
        } else {
            echo '<button type="button" class="button" disabled>' . esc_html__( 'Next', 'sk-playlist-embed' ) . ' &rarr;</button>';
        }
        echo '</div>';
    }

    $html = ob_get_clean();

    return new WP_REST_Response( array(
        'success' => true,
        'data'    => $html,
        'page'    => $page,
        'total_pages' => $total_pages,
    ), 200 );
}

/**
 * REST callback: Refresh cache.
 */
function syep_rest_refresh( WP_REST_Request $request ) {
    $type = sanitize_text_field( $request->get_param( 'type' ) );
    $id   = sanitize_text_field( $request->get_param( 'id' ) );

    $api = new SYEP_API();
    $api->clear_cache( $type, $id );

    return new WP_REST_Response( array(
        'success' => true,
        'message' => __( 'Cache cleared successfully.', 'sk-playlist-embed' ),
    ), 200 );
}

/**
 * Refresh all YouTube sources when a post is published.
 */
function syep_refresh_on_publish( $post_id, $post, $update ) {
    if ( $update ) {
        return;
    }

    $sources = get_option( 'syep_saved_sources', array() );
    if ( empty( $sources ) ) {
        return;
    }

    $api  = new SYEP_API();
    $max  = absint( get_option( 'syep_max_results', 12 ) );

    foreach ( $sources as $source ) {
        $type = isset( $source['type'] ) ? $source['type'] : '';
        $id   = isset( $source['id'] ) ? $source['id'] : '';

        if ( empty( $type ) || empty( $id ) ) {
            continue;
        }

        $api->clear_cache( $type, $id );

        if ( 'channel' === $type ) {
            $api->get_channel_videos( $id, $max );
        } elseif ( 'playlist' === $type ) {
            $api->get_playlist_videos( $id, $max );
        }
    }
}
add_action( 'publish_post', 'syep_refresh_on_publish', 10, 3 );
add_action( 'future_to_publish', 'syep_refresh_on_publish', 10, 3 );
