<?php
/**
 * YouTube Data API v3 handler with transient caching.
 *
 * @package SK_Playlist_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles all YouTube API communication and caching.
 */
class SYEP_API {

    /**
     * Get configured API key.
     *
     * @return string
     */
    public function get_api_key() {
        return get_option( 'syep_api_key', '' );
    }

    /**
     * Get channel videos.
     *
     * @param string $channel_id    YouTube channel ID.
     * @param int    $max_results   Max videos to fetch.
     * @return array
     */
    public function get_channel_videos( $channel_id, $max_results = 12 ) {
        $cache_key = 'syep_channel_' . $channel_id . '_' . $max_results;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $channel_id = sanitize_text_field( $channel_id );
        $max_results = absint( $max_results );
        $api_key    = $this->get_api_key();

        if ( empty( $api_key ) || empty( $channel_id ) ) {
            return array();
        }

        $url = add_query_arg(
            array(
                'part'       => 'snippet',
                'channelId'  => $channel_id,
                'maxResults' => min( $max_results, 50 ),
                'order'      => 'date',
                'key'        => $api_key,
            ),
            'https://www.googleapis.com/youtube/v3/search'
        );

        $data = $this->make_request( $url );

        if ( empty( $data ) || ! isset( $data['items'] ) ) {
            return array();
        }

        $videos = $this->parse_video_items( $data['items'] );

        $duration = absint( get_option( 'syep_cache_duration', 300 ) );
        set_transient( $cache_key, $videos, $duration );

        return $videos;
    }

    /**
     * Get playlist videos.
     *
     * @param string $playlist_id  YouTube playlist ID.
     * @param int    $max_results  Max videos to fetch.
     * @return array
     */
    public function get_playlist_videos( $playlist_id, $max_results = 12 ) {
        $cache_key = 'syep_pl_v2_' . $playlist_id . '_' . $max_results;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $playlist_id = sanitize_text_field( $playlist_id );
        $max_results  = absint( $max_results );
        $api_key     = $this->get_api_key();

        if ( empty( $api_key ) || empty( $playlist_id ) ) {
            return array();
        }

        $url = add_query_arg(
            array(
                'part'       => 'snippet,contentDetails',
                'playlistId' => $playlist_id,
                'maxResults' => 50,
                'key'        => $api_key,
            ),
            'https://www.googleapis.com/youtube/v3/playlistItems'
        );

        $data = $this->make_request( $url );

        if ( empty( $data ) || ! isset( $data['items'] ) ) {
            return array();
        }

        $videos = $this->parse_playlist_items( $data['items'] );

        usort( $videos, function ( $a, $b ) {
            $ta = isset( $a['published_at'] ) ? strtotime( $a['published_at'] ) : 0;
            $tb = isset( $b['published_at'] ) ? strtotime( $b['published_at'] ) : 0;
            return $tb - $ta;
        } );

        $videos = array_slice( $videos, 0, $max_results );

        $duration = absint( get_option( 'syep_cache_duration', 300 ) );
        set_transient( $cache_key, $videos, $duration );

        return $videos;
    }

    /**
     * Clear cache for a specific source type.
     *
     * @param string $type 'channel' or 'playlist'.
     * @param string $id   Source ID.
     */
    public function clear_cache( $type, $id = '' ) {
        if ( 'all' === $type || empty( $id ) ) {
            global $wpdb;
            // phpcs:disable WordPress.DB.DirectDatabaseQuery
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
                    '_transient_syep_channel_%',
                    '_transient_syep_playlist_%',
                    '_transient_syep_pl_v2_%'
                )
            );
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
                    '_transient_timeout_syep_channel_%',
                    '_transient_timeout_syep_playlist_%',
                    '_transient_timeout_syep_pl_v2_%'
                )
            );
            // phpcs:enable
            return;
        }

        if ( 'channel' === $type ) {
            delete_transient( 'syep_channel_' . $id . '_' . get_option( 'syep_max_results', 12 ) );
        } elseif ( 'playlist' === $type ) {
            delete_transient( 'syep_playlist_' . $id . '_' . get_option( 'syep_max_results', 12 ) );
            delete_transient( 'syep_pl_v2_' . $id . '_' . get_option( 'syep_max_results', 12 ) );
        }
    }

    /**
     * Make HTTP request to YouTube API.
     *
     * @param string $url Request URL.
     * @return array|null
     */
    public function make_request( $url ) {
        $response = wp_remote_get( $url, array(
            'timeout' => 15,
            'headers' => array(
                'Accept' => 'application/json',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return null;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $code ) {
            return null;
        }

        $body = wp_remote_retrieve_body( $response );
        return json_decode( $body, true );
    }

    /**
     * Parse search result items into standardized video array.
     *
     * @param array $items YouTube API items.
     * @return array
     */
    private function parse_video_items( $items ) {
        $videos = array();

        foreach ( $items as $item ) {
            if ( ! isset( $item['id']['videoId'] ) ) {
                continue;
            }

            $video_id   = sanitize_text_field( $item['id']['videoId'] );
            $snippet    = isset( $item['snippet'] ) ? $item['snippet'] : array();
            $thumbnails = isset( $snippet['thumbnails'] ) ? $snippet['thumbnails'] : array();

            $videos[] = array(
                'id'          => $video_id,
                'title'       => isset( $snippet['title'] ) ? sanitize_text_field( $snippet['title'] ) : '',
                'description' => isset( $snippet['description'] ) ? sanitize_textarea_field( $snippet['description'] ) : '',
                'url'         => 'https://www.youtube.com/watch?v=' . $video_id,
                'embed_url'   => 'https://www.youtube.com/embed/' . $video_id,
                'thumbnail'   => array(
                    'default'  => isset( $thumbnails['default']['url'] ) ? esc_url_raw( $thumbnails['default']['url'] ) : '',
                    'medium'   => isset( $thumbnails['medium']['url'] ) ? esc_url_raw( $thumbnails['medium']['url'] ) : '',
                    'high'     => isset( $thumbnails['high']['url'] ) ? esc_url_raw( $thumbnails['high']['url'] ) : '',
                ),
                'channel_title' => isset( $snippet['channelTitle'] ) ? sanitize_text_field( $snippet['channelTitle'] ) : '',
                'published_at'  => isset( $snippet['publishedAt'] ) ? sanitize_text_field( $snippet['publishedAt'] ) : '',
            );
        }

        return $videos;
    }

    /**
     * Parse playlist items into standardized video array.
     *
     * @param array $items YouTube API items.
     * @return array
     */
    private function parse_playlist_items( $items ) {
        $videos = array();

        foreach ( $items as $item ) {
            $snippet       = isset( $item['snippet'] ) ? $item['snippet'] : array();
            $content_det   = isset( $item['contentDetails'] ) ? $item['contentDetails'] : array();
            $resource_id   = isset( $snippet['resourceId'] ) ? $snippet['resourceId'] : array();
            $video_id      = isset( $resource_id['videoId'] ) ? $resource_id['videoId'] : '';

            if ( empty( $video_id ) ) {
                continue;
            }

            $thumbnails = isset( $snippet['thumbnails'] ) ? $snippet['thumbnails'] : array();

            $videos[] = array(
                'id'          => sanitize_text_field( $video_id ),
                'title'       => isset( $snippet['title'] ) ? sanitize_text_field( $snippet['title'] ) : '',
                'description' => isset( $snippet['description'] ) ? sanitize_textarea_field( $snippet['description'] ) : '',
                'url'         => 'https://www.youtube.com/watch?v=' . $video_id,
                'embed_url'   => 'https://www.youtube.com/embed/' . $video_id,
                'thumbnail'   => array(
                    'default'  => isset( $thumbnails['default']['url'] ) ? esc_url_raw( $thumbnails['default']['url'] ) : '',
                    'medium'   => isset( $thumbnails['medium']['url'] ) ? esc_url_raw( $thumbnails['medium']['url'] ) : '',
                    'high'     => isset( $thumbnails['high']['url'] ) ? esc_url_raw( $thumbnails['high']['url'] ) : '',
                ),
                'channel_title' => isset( $snippet['channelTitle'] ) ? sanitize_text_field( $snippet['channelTitle'] ) : '',
                'published_at'  => isset( $content_det['videoPublishedAt'] ) ? sanitize_text_field( $content_det['videoPublishedAt'] ) : '',
            );
        }

        return $videos;
    }
}
