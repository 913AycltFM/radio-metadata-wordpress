# Radio Metadata for WordPress

**Radio Metadata** is a WordPress plugin by 91.3 Ayclt FM. It receives now-playing updates from the Radio Metadata application and makes the current track available through WordPress shortcodes.

Repository: https://github.com/913AycltFM/radio-metadata-wordpress  
Plugin version: 0.2.2  
License: GPL-2.0-or-later

## Features in 0.2.2

- Authenticated WordPress REST API receiver.
- Multiple station connections, each with its own identifier and high-entropy shared key.
- No station connections are preconfigured; administrators create only the stations they need.
- Per-station now-playing storage, so updates from one service do not overwrite another service's track.
- Supports the form-encoded fields sent by the Radio Metadata `wordpress_plugin` output profile: `station`, `stationkey`, `title`, `artist`, `playoutid`, `duration`, and `starttime`.
- Optional album and artwork fields for compatible senders.
- Responsive now-playing shortcode and individual artist, title, and album shortcodes.
- Strict form-body credential handling (credentials in query strings are rejected).
- Strict duration and local start-time validation, field-length limits, and HTTP/HTTPS-only artwork URLs.
- Input sanitization, escaped output, capability checks, and constant-time key comparison.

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
6. Add a station name and unique identifier for each service you want to connect. No stations are created automatically.
7. Copy each station's displayed key into the matching Radio Metadata output profile. The keys are visible only to WordPress administrators who can manage plugin settings.

The plugin generates a separate random key when each station connection is saved. To rotate a key, replace the value in that station's key field with a new high-entropy value and update the matching sender profile at the same time. Keep keys private.

## Configure the Radio Metadata application

Create one General Output Systems destination for each station service, using the **MetaRadio WordPress Plugin / WordPress** profile (profile ID: `wordpress_plugin`). For each destination, configure:

| Field | Value |
| --- | --- |
| URL / Endpoint | Receiver endpoint shown under **Settings → Radio Metadata** |
| Station | The matching station identifier (for example, `main`, `hd2`, `hd3`, or `hd4`) |
| Station Key | The key shown for that station in WordPress |
| Timezone | The WordPress site's timezone (for example, `America/Chicago`) |

The current Radio Metadata sender posts URL-encoded form data. The plugin accepts that format and validates station credentials, title, duration, and local start time before saving the latest track for that station.

**Important:** Each station identifier and key must match exactly. Do not publish keys in a page, shortcode, public repository, or support request.

## Shortcodes

Add these shortcodes to a page, post, widget, or supported page-builder shortcode block.

### Full now-playing panel

Use the `station` attribute to select which station to display:

```text
[radio_metadata_now_playing station="main"]
[radio_metadata_now_playing station="hd2"]
[radio_metadata_now_playing station="hd3"]
[radio_metadata_now_playing station="hd4"]
```

If `station` is omitted, the shortcode uses `main`.

Attributes:

- `show_artwork="no"` hides artwork.
- `show_album="no"` hides the album line.
- `show_updated="yes"` displays how recently the update arrived.
- `class="your-css-class"` adds one CSS class to the component.

Example:

```text
[radio_metadata_now_playing station="hd2" show_artwork="no" show_album="no" show_updated="yes"]
```

### Individual fields

Individual field shortcodes accept the same `station` attribute:

```text
[radio_metadata_artist station="main"]
[radio_metadata_title station="hd2"]
[radio_metadata_album station="hd3"]
```

They return an empty string until the selected station has the corresponding metadata.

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

A successful request returns HTTP 200 with a JSON success response. Invalid station credentials return HTTP 403; invalid metadata returns HTTP 400.

## Security and privacy

- The receiver is publicly routable but rejects requests unless the station identifier and key match a configured station.
- Every station has an independent shared key.
- Use HTTPS to protect shared keys in transit.
- The plugin does not expose a public REST route for reading stored tracks.
- Each station's latest track is stored in its own WordPress transient and expires after seven days without an update.
- Only users with the `manage_options` capability can view or change plugin settings.
- Track text is sanitized on receipt and escaped when displayed.

## Compatibility notes

This release implements the receiver contract documented for the Radio Metadata `wordpress_plugin` sender. The sender currently transmits title, artist, playout ID, duration, and start time. Album and artwork display are supported when those fields are supplied by a compatible sender; they are not fabricated when absent.

This plugin is independent of the Radio Metadata application. It does not install, update, or modify that application.

## Development status

Version 0.2.1 removes preconfigured station entries. Version 0.2.0 introduced multi-station receiver and shortcode support. PHP syntax is checked in GitHub Actions; validate the plugin on a staging WordPress site and send a test update from every configured station before production use.
