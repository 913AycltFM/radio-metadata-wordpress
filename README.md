# Radio Metadata for WordPress

**Radio Metadata** is a WordPress plugin by 91.3 Ayclt FM. It receives now-playing updates from the Radio Metadata application and makes the current track available through WordPress shortcodes.

Repository: https://github.com/913AycltFM/radio-metadata-wordpress  
Plugin version: 0.1.0  
License: GPL-2.0-or-later

## Features in 0.1.0

- Authenticated WordPress REST API receiver.
- Per-site station identifier and shared station key.
- Receives the form-encoded fields sent by the Radio Metadata `wordpress_plugin` output profile: `station`, `stationkey`, `title`, `artist`, `playoutid`, `duration`, and `starttime`.
- Optional album and artwork fields for senders that provide them.
- Stores the latest track for display without requiring a public metadata endpoint.
- Responsive now-playing shortcode and individual artist, title, and album shortcodes.
- WordPress capability checks, input sanitization, escaped output, and constant-time key comparison.

## Requirements

- WordPress 6.2 or later.
- PHP 7.4 or later.
- HTTPS is strongly recommended and should be used for the receiver endpoint.

## Installation

1. Download the repository as a ZIP, or package the plugin directory as `radio-metadata-wordpress`.
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**.
3. Upload the ZIP and activate **Radio Metadata**.
4. Open **Settings → Radio Metadata**.
5. Copy the displayed **Receiver endpoint**.
6. Set a station name and station identifier. The identifier must match the Station field configured in the Radio Metadata application's WordPress output.
7. Copy the generated **Station key**. Treat it like a password.

The plugin creates a random station key during activation. If the key is lost, replace it in the settings page with a new high-entropy value and update the sender to match.

## Configure the Radio Metadata application

Create a General Output Systems destination using the **MetaRadio WordPress Plugin / WordPress** profile (profile ID: `wordpress_plugin`) and configure:

| Field | Value |
| --- | --- |
| URL / Endpoint | Receiver endpoint shown under **Settings → Radio Metadata** |
| Station | Same station identifier configured in the plugin |
| Station Key | Station key shown in the plugin settings |
| Timezone | The WordPress site's timezone (for example, `America/Chicago`) |

The current Radio Metadata sender posts URL-encoded form data. The plugin accepts that format and validates the station credentials, title, duration, and local start time before saving the latest track.

**Important:** The station identifier and key must match exactly. Do not publish the key in a page, shortcode, public repository, or support request.

## Shortcodes

Add these shortcodes to a page, post, widget, or supported page-builder shortcode block.

### Full now-playing panel

```text
[radio_metadata_now_playing]
```

Attributes:

- `show_artwork="no"` hides artwork.
- `show_album="no"` hides the album line.
- `show_updated="yes"` displays how recently the update arrived.
- `class="your-css-class"` adds one CSS class to the component.

Example:

```text
[radio_metadata_now_playing show_artwork="no" show_album="no" show_updated="yes"]
```

### Individual fields

```text
[radio_metadata_artist]
[radio_metadata_title]
[radio_metadata_album]
```

Individual field shortcodes return an empty string until the corresponding metadata is available.

## REST receiver

The plugin registers:

```
POST /wp-json/radio-metadata/v1/trackinput
```

Required form fields:

- `station`
- `stationkey`
- `title`
- `duration` (1–86400 seconds)
- `starttime` (`YYYY-MM-DD HH:MM:SS`, in the WordPress site's configured timezone)

Optional fields:

- `artist`
- `album`
- `artwork` (HTTP or HTTPS image URL)
- `playoutid`

A successful request returns HTTP 200 with a JSON success response. Invalid credentials return HTTP 403; invalid metadata returns HTTP 400.

## Security and privacy

- The receiver is publicly routable but rejects requests without the configured station key.
- Use HTTPS to protect the shared key in transit.
- The plugin does not expose a public REST route for reading the stored track.
- The latest track is stored in a WordPress transient and automatically expires after seven days without an update.
- Only users with the `manage_options` capability can view or change plugin settings.
- Track text is sanitized on receipt and escaped when displayed.

## Compatibility notes

This release implements the receiver contract used by the existing Radio Metadata `wordpress_plugin` sender. The sender currently transmits title, artist, playout ID, duration, and start time. Album and artwork display are supported when those fields are supplied by a compatible sender; they are not fabricated when absent.

This plugin is independent of the Radio Metadata application. It does not install, update, or modify that application.

## Development status

Version 0.1.0 is the initial integration foundation. Validate it on a staging WordPress site and send a test update from Radio Metadata before using it on a production website.
