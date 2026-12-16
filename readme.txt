=== Radio Metadata ===
Contributors: 913aycltfm
Tags: radio, now playing, metadata, shortcode, streaming
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Receives authenticated now-playing updates from the Radio Metadata application and displays them on your WordPress site.

== Description ==

Radio Metadata is a WordPress plugin by 91.3 Ayclt FM. It provides a secure REST receiver for the Radio Metadata application's WordPress output and shortcodes for displaying current tracks from multiple station services.

Features:
* Credentials are read from POST form data only, not query strings.
* Strict whole-second duration and local start-time validation.
* Field length limits and HTTP/HTTPS-only artwork URLs.
* Authenticated REST API receiver.
* Separate station identifier and shared key for each station.
* No station connections are preconfigured; administrators add only the services they use.
* Separate latest-track storage for every station.
* Now-playing display shortcode with a station selector.
* Individual artist, title, and album shortcodes.
* Optional artwork and responsive layout.
* Input sanitization and escaped front-end output.

== Installation ==

1. Upload the plugin ZIP through Plugins > Add New Plugin > Upload Plugin, or copy the plugin folder into /wp-content/plugins/.
2. Activate Radio Metadata.
3. Open Settings > Radio Metadata.
4. Add each station name and unique identifier you want to connect. A separate key is generated for each station.
5. Configure one Radio Metadata WordPress output destination per station, using the matching station identifier and key.
6. Add [radio_metadata_now_playing station="main"] to a page or widget. Change the station attribute to hd2, hd3, or hd4 for another service.

== Shortcodes ==

[radio_metadata_now_playing station="main"]
[radio_metadata_now_playing station="hd2"]
[radio_metadata_now_playing station="hd3"]
[radio_metadata_now_playing station="hd4"]

[radio_metadata_artist station="main"]
[radio_metadata_title station="hd2"]
[radio_metadata_album station="hd3"]

== Frequently Asked Questions ==

= What endpoint should I configure in Radio Metadata? =

Use the Receiver endpoint displayed under Settings > Radio Metadata. The endpoint ends with /wp-json/radio-metadata/v1/trackinput.

= Can I connect multiple stations? =

Yes. Each station has its own identifier, key, and now-playing storage. No station connections are preconfigured. Add only the stations you want in the settings screen.

= Does the plugin need a station key? =

Yes. The receiver rejects requests unless the station identifier and station key match a configured station.

= Does the plugin display artwork and album information? =

The display supports both fields when the sender supplies them. The current Radio Metadata WordPress output sends title, artist, playout ID, duration, and start time.

== Changelog ==

= 0.2.2 =
* Reject station credentials supplied in query strings.
* Validate whole-number durations and exact local start-time format.
* Limit text field lengths and validate artwork URLs.


= 0.2.1 =
* Removed preconfigured station connections; station list starts empty.
* Existing stock Main, HD2, HD3, and HD4 entries are removed during upgrade.

= 0.2.0 =
* Added multiple station connections and independent shared keys.
* Added per-station now-playing storage.
* Added station selection to display shortcodes.
* Added legacy single-station settings migration.

= 0.1.0 =
* Initial receiver, settings screen, and shortcode implementation.
