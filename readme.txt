=== Radio Metadata ===
Contributors: 913aycltfm
Tags: radio, now playing, metadata, shortcode, streaming
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Receives authenticated now-playing updates from the Radio Metadata application and displays them on your WordPress site.

== Description ==

Radio Metadata is a WordPress plugin by 91.3 Ayclt FM. It provides a secure REST receiver for the Radio Metadata application's WordPress output and shortcodes for displaying the current track.

Features:
* Authenticated REST API receiver.
* Configurable station identifier and shared key.
* Now-playing display shortcode.
* Individual artist, title, and album shortcodes.
* Optional artwork and responsive layout.
* Input sanitization and escaped front-end output.

== Installation ==

1. Upload the plugin ZIP through Plugins > Add New Plugin > Upload Plugin, or copy the plugin folder into /wp-content/plugins/.
2. Activate Radio Metadata.
3. Open Settings > Radio Metadata.
4. Copy the receiver endpoint, station identifier, and generated station key into the matching Radio Metadata output profile.
5. Add [radio_metadata_now_playing] to a page or widget.

== Shortcodes ==

[radio_metadata_now_playing]

[radio_metadata_now_playing show_artwork="no" show_album="no" show_updated="yes"]

[radio_metadata_artist]
[radio_metadata_title]
[radio_metadata_album]

== Frequently Asked Questions ==

= What endpoint should I configure in Radio Metadata? =

Use the Receiver endpoint displayed under Settings > Radio Metadata. The endpoint ends with /wp-json/radio-metadata/v1/trackinput.

= Does the plugin need a station key? =

Yes. The receiver rejects requests unless the station identifier and station key match the values configured in WordPress.

= Does the plugin display artwork and album information? =

The display supports both fields when the sender supplies them. The current Radio Metadata WordPress output sends title, artist, playout ID, duration, and start time.

== Changelog ==

= 0.1.0 =
* Initial receiver, settings screen, and shortcode implementation.
