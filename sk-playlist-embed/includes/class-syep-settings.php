<?php
/**
 * Admin settings registration.
 *
 * @package SK_Playlist_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers and manages all plugin options.
 */
class SYEP_Settings {

    /**
     * Option keys used by the plugin.
     *
     * @var array
     */
    private $options = array(
        'syep_api_key',
        'syep_cache_duration',
        'syep_refresh_enabled',
        'syep_refresh_interval',
        'syep_daily_refresh_enabled',
        'syep_daily_refresh_times',
        'syep_default_columns',
        'syep_thumbnail_size',
        'syep_max_results',
        'syep_saved_sources',
    );

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Register all plugin settings.
     */
    public function register_settings() {
        $types = array(
            'syep_api_key'             => 'string',
            'syep_cache_duration'      => 'integer',
            'syep_refresh_enabled'     => 'string',
            'syep_refresh_interval'    => 'integer',
            'syep_daily_refresh_enabled' => 'string',
            'syep_daily_refresh_times' => 'array',
            'syep_default_columns'     => 'integer',
            'syep_thumbnail_size'      => 'string',
            'syep_max_results'         => 'integer',
            'syep_saved_sources'       => 'array',
        );

        foreach ( $this->options as $option ) {
            $args = array(
                'sanitize_callback' => array( $this, 'sanitize_' . str_replace( 'syep_', '', $option ) ),
                'default'           => $this->get_default( $option ),
                'type'              => isset( $types[ $option ] ) ? $types[ $option ] : 'string',
            );

            register_setting( 'syep_settings_group', $option, $args );
        }
    }

    /**
     * Get default value for an option.
     *
     * @param string $key Option key.
     * @return mixed
     */
    public function get_default( $key ) {
        $defaults = array(
            'syep_api_key'             => '',
            'syep_cache_duration'      => 300,
            'syep_refresh_enabled'     => 'no',
            'syep_refresh_interval'    => 60,
            'syep_daily_refresh_enabled' => 'no',
            'syep_daily_refresh_times' => array(),
            'syep_default_columns'     => 5,
            'syep_thumbnail_size'      => 'medium',
            'syep_max_results'         => 12,
            'syep_saved_sources'       => array(),
        );

        return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
    }

    /**
     * Sanitize api_key.
     *
     * @param string $value Input value.
     * @return string
     */
    public function sanitize_api_key( $value ) {
        return sanitize_text_field( $value );
    }

    /**
     * Sanitize cache_duration.
     *
     * @param int $value Input value.
     * @return int
     */
    public function sanitize_cache_duration( $value ) {
        return absint( $value );
    }

    /**
     * Sanitize refresh_enabled.
     *
     * @param string $value Input value.
     * @return string
     */
    public function sanitize_refresh_enabled( $value ) {
        return in_array( $value, array( 'yes', 'no' ), true ) ? $value : 'no';
    }

    /**
     * Sanitize refresh_interval.
     *
     * @param int $value Input value.
     * @return int
     */
    public function sanitize_refresh_interval( $value ) {
        return absint( $value );
    }

    /**
     * Sanitize daily_refresh_enabled.
     *
     * @param string $value Input value.
     * @return string
     */
    public function sanitize_daily_refresh_enabled( $value ) {
        return in_array( $value, array( 'yes', 'no' ), true ) ? $value : 'no';
    }

    /**
     * Sanitize daily_refresh_times.
     *
     * @param array $value Input value.
     * @return array
     */
    public function sanitize_daily_refresh_times( $value ) {
        if ( ! is_array( $value ) ) {
            return array();
        }
        return array_map( 'sanitize_text_field', $value );
    }

    /**
     * Sanitize default_columns.
     *
     * @param int $value Input value.
     * @return int
     */
    public function sanitize_default_columns( $value ) {
        $value = absint( $value );
        return min( max( $value, 1 ), 5 );
    }

    /**
     * Sanitize thumbnail_size.
     *
     * @param string $value Input value.
     * @return string
     */
    public function sanitize_thumbnail_size( $value ) {
        $allowed = array( 'default', 'medium', 'high' );
        return in_array( $value, $allowed, true ) ? $value : 'medium';
    }

    /**
     * Sanitize max_results.
     *
     * @param int $value Input value.
     * @return int
     */
    public function sanitize_max_results( $value ) {
        $value = absint( $value );
        return min( max( $value, 1 ), 50 );
    }

    /**
     * Sanitize saved_sources.
     *
     * @param array $value Input value.
     * @return array
     */
    public function sanitize_saved_sources( $value ) {
        if ( ! is_array( $value ) ) {
            return array();
        }

        $sources = array();
        foreach ( $value as $source ) {
            if ( ! isset( $source['type'], $source['id'], $source['name'] ) ) {
                continue;
            }
            $sources[] = array(
                'type' => sanitize_text_field( $source['type'] ),
                'id'   => sanitize_text_field( $source['id'] ),
                'name' => sanitize_text_field( $source['name'] ),
            );
        }

        return $sources;
    }
}
