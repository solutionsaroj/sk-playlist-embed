<?php
/**
 * WP-Cron auto-refresh handler.
 *
 * @package SK_Playlist_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Manages scheduled cache refresh events.
 */
class SYEP_Cron {

    /**
     * Constructor.
     */
    public function __construct() {
        add_filter( 'cron_schedules', array( $this, 'add_custom_schedule' ) );
        add_action( 'syep_cron_refresh', array( $this, 'do_refresh' ) );
        add_action( 'syep_daily_refresh_check', array( $this, 'check_daily_refresh' ) );
    }

    /**
     * Add custom cron schedule.
     *
     * @param array $schedules Existing schedules.
     * @return array
     */
    public function add_custom_schedule( $schedules ) {
        $interval = absint( get_option( 'syep_refresh_interval', 60 ) );

        $schedules['syep_custom'] = array(
            'interval' => $interval * MINUTE_IN_SECONDS,
            'display'  => sprintf(
                /* translators: %d: minutes interval */
                esc_html__( 'Every %d minutes', 'sk-playlist-embed' ),
                $interval
            ),
        );

        return $schedules;
    }

    /**
     * Schedule main refresh events.
     */
    public function schedule_events() {
        if ( ! wp_next_scheduled( 'syep_cron_refresh' ) ) {
            wp_schedule_event( time(), 'syep_custom', 'syep_cron_refresh' );
        }

        if ( ! wp_next_scheduled( 'syep_daily_refresh_check' ) ) {
            wp_schedule_event( time(), 'hourly', 'syep_daily_refresh_check' );
        }
    }

    /**
     * Clear all scheduled events.
     */
    public function clear_events() {
        $timestamp = wp_next_scheduled( 'syep_cron_refresh' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'syep_cron_refresh' );
        }

        $timestamp = wp_next_scheduled( 'syep_daily_refresh_check' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'syep_daily_refresh_check' );
        }
    }

    /**
     * Execute cache refresh.
     */
    public function do_refresh() {
        $enabled = get_option( 'syep_refresh_enabled', 'no' );
        if ( 'yes' !== $enabled ) {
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

    /**
     * Check and execute daily scheduled refresh times.
     */
    public function check_daily_refresh() {
        $enabled = get_option( 'syep_daily_refresh_enabled', 'no' );
        if ( 'yes' !== $enabled ) {
            return;
        }

        $times = get_option( 'syep_daily_refresh_times', array() );
        if ( empty( $times ) ) {
            return;
        }

        $current_time = current_time( 'H:i' );
        $current_ts   = strtotime( $current_time );

        foreach ( $times as $time_slot ) {
            $slot_ts = strtotime( sanitize_text_field( $time_slot ) );
            if ( false === $slot_ts ) {
                continue;
            }

            if ( abs( $current_ts - $slot_ts ) <= 300 ) {
                $this->do_refresh();
                break;
            }
        }
    }
}
