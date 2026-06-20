=== SK Playlist Embed ===
Contributors: khanalsaroj083
Tags: youtube embed, youtube playlist, video gallery, responsive, shortcode
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 2.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed YouTube playlists and channel videos in responsive grid, list, and card layouts with caching, auto-refresh, and SEO-friendly display.

== Description ==

SK Playlist Embed lets you display YouTube channel videos and playlists on your WordPress site using the YouTube Data API v3. Choose from grid or list layouts with flexible columns (1-5), frontend pagination, and a centered video modal.

**Features:**

* Display videos from any YouTube channel or playlist
* Two layout options: Grid and List
* Flexible columns (1-5) in grid layout
* Responsive design — desktop, tablet, and mobile
* Lightbox modal with autoplay
* Lazy loading for optimal performance
* Transient-based caching with configurable duration
* WP-Cron auto-refresh support
* Daily scheduled cache refresh
* REST API endpoints for admin operations
* Live preview in the admin settings
* SEO-friendly markup
* Shortcode: `[sk_youtube type="channel|playlist" id="YOUR_ID"]`

== Installation ==

1. Upload the `sk-playlist-embed` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to **SK Playlist** in your WordPress admin menu.
4. Enter your YouTube Data API v3 key in the General tab.
5. Click **Test API** to verify your key.
6. Add your channel or playlist IDs in the Sources tab.
7. Configure display settings in the Display tab.
8. Use the shortcode `[sk_youtube type="channel" id="YOUR_CHANNEL_ID"]` on any post or page.

== Obtaining a YouTube API Key ==

1. Go to the [Google Cloud Console](https://console.cloud.google.com/).
2. Create a new project or select an existing one.
3. Enable the **YouTube Data API v3**.
4. Go to Credentials and create an API key.
5. Copy the key and paste it in the plugin settings.

== Shortcode Usage ==

Basic usage:

`[sk_youtube type="channel" id="UC_CHANNEL_ID"]`

With all options:

`[sk_youtube type="playlist" id="PL_PLAYLIST_ID" layout="grid" columns="3" max="12" thumbnail="medium" title="yes" description="yes" show_count="yes" paginate="yes" per_page="12"]`

**Attributes:**

* `type` — `channel` or `playlist` (required)
* `id` — YouTube channel ID or playlist ID (required)
* `layout` — `grid` or `list` (default: from settings)
* `columns` — 1 to 5 (default: from settings)
* `max` — max videos to show, 1 to 50 (default: from settings)
* `thumbnail` — `default`, `medium`, or `high` (default: from settings)
* `title` — `yes` or `no`
* `description` — `yes` or `no`
* `show_count` — `yes` or `no`
* `paginate` — `yes` or `no`
* `per_page` — videos per page (default: 12)

== External Services ==

This plugin uses the **YouTube Data API v3** (operated by Google) to fetch video metadata from YouTube channels and playlists.

**Data sent:** When you enter a Channel ID or Playlist ID, the plugin sends that ID along with your API key to the YouTube Data API v3 to retrieve video titles, descriptions, thumbnails, and publish dates. No personal data is transmitted.

**Service links:**
* [YouTube Terms of Service](https://www.youtube.com/t/terms)
* [Google Privacy Policy](https://policies.google.com/privacy)
* [YouTube Data API v3 Documentation](https://developers.google.com/youtube/v3)

== Frequently Asked Questions ==

= Do I need a YouTube API key? =

Yes. The plugin uses the YouTube Data API v3, which requires a free API key from Google Cloud Console.

= How many videos can I display? =

You can display up to 50 videos per source. Set this in the plugin settings or via the `max` shortcode attribute.

= Does the plugin cache API requests? =

Yes. API responses are cached using WordPress transients. The default cache duration is 300 seconds (5 minutes) and is configurable in the settings.

= Can I auto-refresh the cache? =

Yes. Enable WP-Cron refresh in the Schedule tab and set your preferred interval. You can also schedule specific times for daily refresh.

= Is the plugin responsive? =

Yes. Videos are displayed in a responsive CSS grid that adapts to desktop, tablet, and mobile screens.

== Changelog ==

= 2.6.0 =
* Renamed plugin from "SK YouTube Embed" to "SK Playlist Embed"
* Changed textdomain from sk-youtube-embed to sk-playlist-embed
* Updated all @package annotations to SK_Playlist_Embed
* Removed "YouTube" trademark from plugin display name
* Added External Services section to readme.txt documenting YouTube Data API v3 usage
* Added explicit type parameter to all register_setting() calls
* Fixed Plugin URI returning 404

= 2.5.0 =
* Playlist videos now sorted newest first by actual video publish date
* Fetches up to 50 playlist items, sorts by video publish date, then limits to max_results

= 2.4.0 =
* Renamed all classes from YEP_ to SYEP_ prefix for WordPress naming standards compliance
* Fixed PHPCS class naming warnings

= 2.3.0 =
* Modal now renders via wp_footer (always in DOM, survives content filtering)
* Modal width set to 500px centered with close button
* JS rewritten to create modal dynamically if missing from DOM
* Fixed modal not opening when optimization plugins defer scripts

= 2.2.0 =
* Fixed REST preview PHPCS escaping warnings
* Fixed readme.txt stable tag and tested-up-to headers
* Updated shortcode documentation in readme
