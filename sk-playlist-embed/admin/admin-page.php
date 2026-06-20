<?php
/**
 * Admin settings page with live preview.
 *
 * @package SK_Playlist_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- template file included from function scope
$syep_sources    = get_option( 'syep_saved_sources', array() );
$syep_api_key    = get_option( 'syep_api_key', '' );
$syep_cache_dur  = get_option( 'syep_cache_duration', 300 );
$syep_refresh_enabled = get_option( 'syep_refresh_enabled', 'no' );
$syep_refresh_interval = get_option( 'syep_refresh_interval', 60 );
$syep_daily_enabled    = get_option( 'syep_daily_refresh_enabled', 'no' );
$syep_daily_times      = get_option( 'syep_daily_refresh_times', array() );
$syep_default_columns  = get_option( 'syep_default_columns', 3 );
$syep_thumbnail_size   = get_option( 'syep_thumbnail_size', 'medium' );
$syep_max_results      = get_option( 'syep_max_results', 12 );
?>
<div class="wrap syep-wrap">
    <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

    <div class="syep-admin-layout">
        <div class="syep-left-panel">
            <div class="syep-tabs">
                <button class="syep-tab active" data-tab="general"><?php esc_html_e( 'General', 'sk-playlist-embed' ); ?></button>
                <button class="syep-tab" data-tab="sources"><?php esc_html_e( 'Sources', 'sk-playlist-embed' ); ?></button>
                <button class="syep-tab" data-tab="display"><?php esc_html_e( 'Display', 'sk-playlist-embed' ); ?></button>
                <button class="syep-tab" data-tab="schedule"><?php esc_html_e( 'Schedule', 'sk-playlist-embed' ); ?></button>
                <button class="syep-tab" data-tab="cache"><?php esc_html_e( 'Cache', 'sk-playlist-embed' ); ?></button>
            </div>

            <form method="post" action="options.php" class="syep-settings-form">
                <?php settings_fields( 'syep_settings_group' ); ?>

                <!-- General Tab -->
                <div class="syep-tab-content active" id="syep-tab-general">
                    <div class="syep-card">
                        <h2><?php esc_html_e( 'YouTube API Configuration', 'sk-playlist-embed' ); ?></h2>
                        <p class="description"><?php esc_html_e( 'Enter your YouTube Data API v3 key. Get one from the Google Cloud Console.', 'sk-playlist-embed' ); ?></p>

                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="syep_api_key"><?php esc_html_e( 'API Key', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="syep_api_key" name="syep_api_key"
                                           value="<?php echo esc_attr( $syep_api_key ); ?>" class="regular-text" />
                                    <button type="button" class="button syep-test-api" id="syep-test-api-btn">
                                        <?php esc_html_e( 'Test API', 'sk-playlist-embed' ); ?>
                                    </button>
                                    <span id="syep-api-test-result"></span>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="syep-card">
                        <h2><?php esc_html_e( 'How to Use', 'sk-playlist-embed' ); ?></h2>
                        <ol style="margin:0;padding-left:18px;line-height:2;">
                            <li><strong><?php esc_html_e( 'Add Sources', 'sk-playlist-embed' ); ?></strong> — <?php esc_html_e( 'Go to the Sources tab, enter a Channel or Playlist ID with a name, and click Add Source.', 'sk-playlist-embed' ); ?></li>
                            <li><strong><?php esc_html_e( 'Display Videos', 'sk-playlist-embed' ); ?></strong> — <?php esc_html_e( 'Use the shortcode in any post/page:', 'sk-playlist-embed' ); ?>
                                <br><code>[sk_youtube source="My Channel"]</code>
                                <br><code>[sk_youtube source="My Playlist" layout="list" columns="2"]</code>
                            </li>
                            <li><strong><?php esc_html_e( 'Multiple Playlists on the Same Page', 'sk-playlist-embed' ); ?></strong> — <?php esc_html_e( 'Just use multiple shortcodes with different source names:', 'sk-playlist-embed' ); ?>
                                <br><code>[sk_youtube source="Playlist 1" max="6"]</code>
                                <br><code>[sk_youtube source="Playlist 2" max="6"]</code>
                                <br><?php esc_html_e( 'Each shortcode can have its own layout, columns, style, and max videos.', 'sk-playlist-embed' ); ?>
                            </li>
                            <li><strong><?php esc_html_e( 'Manual Shortcode (without saved sources)', 'sk-playlist-embed' ); ?></strong>
                                <br><code>[sk_youtube type="channel" id="UC_xxxxx"]</code>
                                <br><code>[sk_youtube type="playlist" id="PL_xxxxx" layout="cards" columns="3" max="12"]</code>
                            </li>
                        </ol>
                    </div>

                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Maximum Results', 'sk-playlist-embed' ); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="syep_max_results"><?php esc_html_e( 'Videos per Source', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="syep_max_results" name="syep_max_results"
                                           value="<?php echo esc_attr( $syep_max_results ); ?>" min="1" max="50" />
                                    <p class="description"><?php esc_html_e( 'Maximum 50 videos per request.', 'sk-playlist-embed' ); ?></p>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Sources Tab -->
                <div class="syep-tab-content" id="syep-tab-sources">
                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Add Source', 'sk-playlist-embed' ); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="syep-source-type"><?php esc_html_e( 'Type', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <select id="syep-source-type">
                                        <option value="channel"><?php esc_html_e( 'Channel', 'sk-playlist-embed' ); ?></option>
                                        <option value="playlist"><?php esc_html_e( 'Playlist', 'sk-playlist-embed' ); ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="syep-source-id"><?php esc_html_e( 'ID', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="syep-source-id" class="regular-text"
                                           placeholder="<?php esc_attr_e( 'Channel ID or Playlist ID', 'sk-playlist-embed' ); ?>" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="syep-source-name"><?php esc_html_e( 'Name', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="syep-source-name" class="regular-text"
                                           placeholder="<?php esc_attr_e( 'My Channel', 'sk-playlist-embed' ); ?>" />
                                </td>
                            </tr>
                        </table>
                                <button type="button" class="button button-primary" id="syep-add-source">
                            <?php esc_html_e( 'Add Source', 'sk-playlist-embed' ); ?>
                        </button>
                        <button type="button" class="button" id="syep-refresh-all" style="margin-left:8px;">
                            <span class="dashicons dashicons-update" style="text-decoration:none;"></span>
                            <?php esc_html_e( 'Refresh All Sources', 'sk-playlist-embed' ); ?>
                        </button>
                        <span id="syep-refresh-all-result" style="margin-left:8px;font-weight:500;"></span>
                    </div>

                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Saved Sources', 'sk-playlist-embed' ); ?></h2>
                        <?php if ( empty( $syep_sources ) ) : ?>
                            <p class="description"><?php esc_html_e( 'No sources added yet.', 'sk-playlist-embed' ); ?></p>
                        <?php else : ?>
                            <div style="margin-bottom:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                <label><input type="checkbox" id="syep-select-all" /> <?php esc_html_e( 'Select All', 'sk-playlist-embed' ); ?></label>
                                <button type="button" class="button" id="syep-bulk-delete" disabled><?php esc_html_e( 'Delete Selected', 'sk-playlist-embed' ); ?></button>
                                <button type="button" class="button" id="syep-bulk-refresh" disabled><?php esc_html_e( 'Refresh Selected', 'sk-playlist-embed' ); ?></button>
                            </div>
                            <table class="widefat syep-sources-table">
                                <thead>
                                    <tr>
                                        <th style="width:32px;"><input type="checkbox" class="syep-row-checkbox" disabled style="visibility:hidden;" /></th>
                                        <th><?php esc_html_e( 'Type', 'sk-playlist-embed' ); ?></th>
                                        <th><?php esc_html_e( 'Name', 'sk-playlist-embed' ); ?></th>
                                        <th><?php esc_html_e( 'ID', 'sk-playlist-embed' ); ?></th>
                                        <th><?php esc_html_e( 'Actions', 'sk-playlist-embed' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $syep_sources as $index => $source ) : ?>
                                        <tr data-index="<?php echo esc_attr( $index ); ?>">
                                            <td><input type="checkbox" class="syep-row-checkbox" value="<?php echo esc_attr( $index ); ?>" /></td>
                                            <td><?php echo esc_html( ucfirst( $source['type'] ) ); ?></td>
                                            <td><?php echo esc_html( $source['name'] ); ?></td>
                                            <td><code><?php echo esc_html( $source['id'] ); ?></code></td>
                                            <td>
                                                <button type="button" class="button syep-edit-source" data-index="<?php echo esc_attr( $index ); ?>" data-type="<?php echo esc_attr( $source['type'] ); ?>" data-name="<?php echo esc_attr( $source['name'] ); ?>" data-id="<?php echo esc_attr( $source['id'] ); ?>">
                                                    <?php esc_html_e( 'Edit', 'sk-playlist-embed' ); ?>
                                                </button>
                                                <button type="button" class="button syep-refresh-source" data-type="<?php echo esc_attr( $source['type'] ); ?>" data-id="<?php echo esc_attr( $source['id'] ); ?>">
                                                    <?php esc_html_e( 'Refresh', 'sk-playlist-embed' ); ?>
                                                </button>
                                                <button type="button" class="button syep-delete-source" data-index="<?php echo esc_attr( $index ); ?>">
                                                    <?php esc_html_e( 'Delete', 'sk-playlist-embed' ); ?>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                        <div id="syep-source-fields">
                            <?php foreach ( $syep_sources as $index => $source ) : ?>
                                <input type="hidden" name="syep_saved_sources[<?php echo esc_attr( $index ); ?>][type]" value="<?php echo esc_attr( $source['type'] ); ?>" />
                                <input type="hidden" name="syep_saved_sources[<?php echo esc_attr( $index ); ?>][id]" value="<?php echo esc_attr( $source['id'] ); ?>" />
                                <input type="hidden" name="syep_saved_sources[<?php echo esc_attr( $index ); ?>][name]" value="<?php echo esc_attr( $source['name'] ); ?>" />
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Display Tab -->
                <div class="syep-tab-content" id="syep-tab-display">
                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Layout Settings', 'sk-playlist-embed' ); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="syep_default_columns"><?php esc_html_e( 'Columns', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <div class="syep-column-selector">
                                        <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                                            <label class="syep-column-option <?php echo (int) $syep_default_columns === $i ? 'active' : ''; ?>">
                                                <input type="radio" name="syep_default_columns" value="<?php echo esc_attr( $i ); ?>"
                                                    <?php checked( $syep_default_columns, $i ); ?> />
                                                <span><?php echo esc_html( $i ); ?></span>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="syep_thumbnail_size"><?php esc_html_e( 'Thumbnail Size', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <select id="syep_thumbnail_size" name="syep_thumbnail_size">
                                        <option value="default" <?php selected( $syep_thumbnail_size, 'default' ); ?>><?php esc_html_e( 'Default (120x90)', 'sk-playlist-embed' ); ?></option>
                                        <option value="medium" <?php selected( $syep_thumbnail_size, 'medium' ); ?>><?php esc_html_e( 'Medium (320x180)', 'sk-playlist-embed' ); ?></option>
                                        <option value="high" <?php selected( $syep_thumbnail_size, 'high' ); ?>><?php esc_html_e( 'High (480x360)', 'sk-playlist-embed' ); ?></option>
                                    </select>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Shortcode Generator', 'sk-playlist-embed' ); ?></h2>
                        <p class="description"><?php esc_html_e( 'Select a source and options below, then copy the generated shortcode.', 'sk-playlist-embed' ); ?></p>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="syep_sc_source"><?php esc_html_e( 'Source', 'sk-playlist-embed' ); ?></label></th>
                                <td>
                                    <select id="syep_sc_source" style="min-width:250px;">
                                        <option value=""><?php esc_html_e( 'Select a saved source', 'sk-playlist-embed' ); ?></option>
                                        <?php foreach ( $syep_sources as $source ) : ?>
                                            <option value="<?php echo esc_attr( $source['type'] . '|' . $source['id'] ); ?>" data-name="<?php echo esc_attr( $source['name'] ); ?>">
                                                <?php echo esc_html( $source['name'] . ' (' . ucfirst( $source['type'] ) . ')' ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="syep_sc_layout"><?php esc_html_e( 'Layout', 'sk-playlist-embed' ); ?></label></th>
                                <td>
                                    <select id="syep_sc_layout">
                                        <option value="grid"><?php esc_html_e( 'Grid', 'sk-playlist-embed' ); ?></option>
                                        <option value="list"><?php esc_html_e( 'List', 'sk-playlist-embed' ); ?></option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="syep_sc_columns"><?php esc_html_e( 'Columns', 'sk-playlist-embed' ); ?></label></th>
                                <td>
                                    <select id="syep_sc_columns">
                                        <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                                            <option value="<?php echo esc_attr( $i ); ?>" <?php selected( $syep_default_columns, $i ); ?>><?php echo esc_html( $i ); ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="syep_sc_max"><?php esc_html_e( 'Max Videos', 'sk-playlist-embed' ); ?></label></th>
                                <td>
                                    <input type="number" id="syep_sc_max" value="<?php echo esc_attr( $syep_max_results ); ?>" min="1" max="50" style="width:80px;" />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e( 'Show Count', 'sk-playlist-embed' ); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="syep_sc_show_count" checked />
                                        <?php esc_html_e( 'Show video number before title', 'sk-playlist-embed' ); ?>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php esc_html_e( 'Pagination', 'sk-playlist-embed' ); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="syep_sc_paginate" />
                                        <?php esc_html_e( 'Enable Previous/Next pagination', 'sk-playlist-embed' ); ?>
                                    </label>
                                    <label style="margin-left:16px;">
                                        <?php esc_html_e( 'Per page:', 'sk-playlist-embed' ); ?>
                                        <input type="number" id="syep_sc_per_page" value="12" min="1" max="50" style="width:60px;" />
                                    </label>
                                </td>
                            </tr>
                        </table>
                        <div style="margin-top:16px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <button type="button" class="button button-primary" id="syep-generate-shortcode">
                                <?php esc_html_e( 'Generate Shortcode', 'sk-playlist-embed' ); ?>
                            </button>
                            <span id="syep-sc-result" style="font-weight:500;"></span>
                        </div>
                        <div id="syep-sc-output" style="display:none;margin-top:12px;">
                            <code id="syep-sc-code" style="display:block;padding:12px;background:#f0f6fc;border:1px solid #c5d9ed;border-radius:4px;font-size:13px;word-break:break-all;"></code>
                            <button type="button" class="button" id="syep-sc-copy" style="margin-top:8px;">
                                <?php esc_html_e( 'Copy to Clipboard', 'sk-playlist-embed' ); ?>
                            </button>
                        </div>
                        <div id="syep-sc-preview" style="display:none;margin-top:16px;border:1px solid #e2e4e7;border-radius:6px;padding:16px;background:#f8f9fa;overflow-x:auto;"></div>
                    </div>
                </div>

                <!-- Schedule Tab -->
                <div class="syep-tab-content" id="syep-tab-schedule">
                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Auto-Refresh Settings', 'sk-playlist-embed' ); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="syep_refresh_enabled"><?php esc_html_e( 'Enable Cron Refresh', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <label class="syep-toggle">
                                        <input type="checkbox" id="syep_refresh_enabled" name="syep_refresh_enabled"
                                            value="yes" <?php checked( $syep_refresh_enabled, 'yes' ); ?> />
                                        <span class="syep-toggle__slider"></span>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="syep_refresh_interval"><?php esc_html_e( 'Refresh Interval (minutes)', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="syep_refresh_interval" name="syep_refresh_interval"
                                           value="<?php echo esc_attr( $syep_refresh_interval ); ?>" min="5" max="1440" />
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Daily Scheduled Refresh', 'sk-playlist-embed' ); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="syep_daily_refresh_enabled"><?php esc_html_e( 'Enable Daily Refresh', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <label class="syep-toggle">
                                        <input type="checkbox" id="syep_daily_refresh_enabled" name="syep_daily_refresh_enabled"
                                            value="yes" <?php checked( $syep_daily_enabled, 'yes' ); ?> />
                                        <span class="syep-toggle__slider"></span>
                                    </label>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label><?php esc_html_e( 'Refresh Times', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <div id="syep-daily-times">
                                        <?php if ( ! empty( $syep_daily_times ) ) : ?>
                                            <?php foreach ( $syep_daily_times as $time ) : ?>
                                                <div class="syep-time-slot">
                                                    <input type="time" name="syep_daily_refresh_times[]"
                                                           value="<?php echo esc_attr( $time ); ?>" />
                                                    <button type="button" class="button syep-remove-time">&times;</button>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" class="button" id="syep-add-time">
                                        <?php esc_html_e( 'Add Time', 'sk-playlist-embed' ); ?>
                                    </button>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Cache Tab -->
                <div class="syep-tab-content" id="syep-tab-cache">
                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Cache Settings', 'sk-playlist-embed' ); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="syep_cache_duration"><?php esc_html_e( 'Cache Duration (seconds)', 'sk-playlist-embed' ); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="syep_cache_duration" name="syep_cache_duration"
                                           value="<?php echo esc_attr( $syep_cache_dur ); ?>" min="60" max="86400" step="1" />
                                    <p class="description">
                                        <?php esc_html_e( 'Default: 300 seconds (5 minutes). Min: 60, Max: 86400 (24 hours).', 'sk-playlist-embed' ); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="syep-card">
                        <h2><?php esc_html_e( 'Cache Status', 'sk-playlist-embed' ); ?></h2>
                        <?php
                        global $wpdb;
                        // phpcs:disable WordPress.DB.DirectDatabaseQuery
                        $cache_count = $wpdb->get_var(
                            $wpdb->prepare(
                                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
                                '_transient_syep_channel_%',
                                '_transient_syep_playlist_%',
                                '_transient_syep_pl_v2_%'
                            )
                        );
                        // phpcs:enable
                        ?>
                        <p>
                            <strong><?php esc_html_e( 'Active Cache Entries:', 'sk-playlist-embed' ); ?></strong>
                            <span id="syep-cache-count"><?php echo absint( $cache_count ); ?></span>
                        </p>
                        <button type="button" class="button" id="syep-clear-all-cache">
                            <?php esc_html_e( 'Clear All Cache', 'sk-playlist-embed' ); ?>
                        </button>
                        <span id="syep-cache-result"></span>
                    </div>
                </div>

                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php esc_html_e( 'Save Settings', 'sk-playlist-embed' ); ?>
                    </button>
                </p>
            </form>
    </div>
</div>
<?php
