<?php
/**
 * Plugin Name: Radio Metadata
 * Plugin URI: https://github.com/913AycltFM/radio-metadata-wordpress
 * Description: Receives secure now-playing updates from Radio Metadata and displays them on your WordPress site.
 * Version: 0.2.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: 91.3 Ayclt FM
 * Author URI: https://www.913aycltfm.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: radio-metadata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RADIO_METADATA_WP_VERSION', '0.2.2' );
define( 'RADIO_METADATA_WP_OPTION', 'radio_metadata_wp_settings' );
define( 'RADIO_METADATA_WP_TRACK_PREFIX', 'radio_metadata_wp_track_' );
define( 'RADIO_METADATA_WP_SCHEMA_OPTION', 'radio_metadata_wp_schema' );

final class Radio_Metadata_WordPress_Plugin {
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 1 );
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_shortcode( 'radio_metadata_now_playing', array( __CLASS__, 'render_now_playing' ) );
		add_shortcode( 'radio_metadata_artist', array( __CLASS__, 'render_field_shortcode' ) );
		add_shortcode( 'radio_metadata_title', array( __CLASS__, 'render_field_shortcode' ) );
		add_shortcode( 'radio_metadata_album', array( __CLASS__, 'render_field_shortcode' ) );
	}

	private static function defaults() {
		return array(
			'stations'     => array(),
			'show_artwork' => 1,
		);
	}

	private static function settings() {
		$saved = get_option( RADIO_METADATA_WP_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$stations = isset( $saved['stations'] ) && is_array( $saved['stations'] ) ? $saved['stations'] : array();
		if ( empty( $stations ) && ! empty( $saved['station_slug'] ) && ! empty( $saved['station_key'] ) ) {
			// Preserve a legacy single-station connection during migration.
			$stations[] = array(
				'slug' => sanitize_title( $saved['station_slug'] ),
				'name' => ! empty( $saved['station_name'] ) ? sanitize_text_field( $saved['station_name'] ) : 'Legacy Station',
				'key'  => (string) $saved['station_key'],
			);
		}
		return array(
			'stations'     => $stations,
			'show_artwork' => isset( $saved['show_artwork'] ) ? (int) ! empty( $saved['show_artwork'] ) : 1,
		);
	}

	public static function maybe_upgrade() {
		$schema = (int) get_option( RADIO_METADATA_WP_SCHEMA_OPTION, 0 );
		if ( $schema >= 3 ) {
			return;
		}
		$settings = self::settings();
		if ( $schema < 3 ) {
			$stock_names = array(
				'main' => 'Main — 91.3 Ayclt FM',
				'hd2'  => '91.3 Ayclt FM HD2',
				'hd3'  => '91.3 Ayclt FM HD3',
				'hd4'  => '91.3 Ayclt FM HD4',
			);
			$settings['stations'] = array_values( array_filter( $settings['stations'], function ( $station ) use ( $stock_names ) {
				$slug = isset( $station['slug'] ) ? sanitize_title( $station['slug'] ) : '';
				$name = isset( $station['name'] ) ? $station['name'] : '';
				return ! isset( $stock_names[ $slug ] ) || $stock_names[ $slug ] !== $name;
			} ) );
		}
		update_option( RADIO_METADATA_WP_OPTION, $settings, false );
		update_option( RADIO_METADATA_WP_SCHEMA_OPTION, 3, false );
	}

	public static function activate() {
		$settings = self::settings();
		foreach ( $settings['stations'] as &$station ) {
			if ( empty( $station['key'] ) ) {
				$station['key'] = wp_generate_password( 48, false, false );
			}
		}
		unset( $station );
		update_option( RADIO_METADATA_WP_OPTION, $settings, false );
		update_option( RADIO_METADATA_WP_SCHEMA_OPTION, 3, false );
	}

	public static function add_settings_page() {
		add_options_page(
			__( 'Radio Metadata', 'radio-metadata' ),
			__( 'Radio Metadata', 'radio-metadata' ),
			'manage_options',
			'radio-metadata',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'radio_metadata_wp_settings_group',
			RADIO_METADATA_WP_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);
	}

	public static function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$existing = self::settings();
		$old_by_slug = array();
		foreach ( $existing['stations'] as $old_station ) {
			if ( ! empty( $old_station['slug'] ) ) {
				$old_by_slug[ sanitize_title( $old_station['slug'] ) ] = $old_station;
			}
		}

		$stations = array();
		$seen = array();
		$submitted = isset( $input['stations'] ) && is_array( $input['stations'] ) ? $input['stations'] : array();
		foreach ( $submitted as $row ) {
			if ( ! is_array( $row ) || ! empty( $row['remove'] ) ) {
				continue;
			}
			$slug = isset( $row['slug'] ) ? sanitize_title( $row['slug'] ) : '';
			$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			if ( '' === $slug || '' === $name || isset( $seen[ $slug ] ) ) {
				continue;
			}
			$seen[ $slug ] = true;
			$key = isset( $row['key'] ) ? trim( sanitize_text_field( $row['key'] ) ) : '';
			if ( '' === $key && isset( $old_by_slug[ $slug ]['key'] ) ) {
				$key = $old_by_slug[ $slug ]['key'];
			}
			if ( '' === $key ) {
				$key = wp_generate_password( 48, false, false );
			}
			$stations[] = array( 'slug' => $slug, 'name' => $name, 'key' => $key );
		}

		return array(
			'stations'     => $stations,
			'show_artwork' => ! empty( $input['show_artwork'] ) ? 1 : 0,
		);
	}

	private static function station_by_slug( $slug ) {
		$slug = sanitize_title( (string) $slug );
		foreach ( self::settings()['stations'] as $station ) {
			if ( isset( $station['slug'] ) && hash_equals( (string) $station['slug'], $slug ) ) {
				return $station;
			}
		}
		return null;
	}

	public static function register_rest_routes() {
		register_rest_route(
			'radio-metadata/v1',
			'/trackinput',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'receive_track' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function receive_track( $request ) {
		// Credentials are accepted only in the POST body, never in query strings.
		$params = $request->get_body_params();
		$params = is_array( $params ) ? $params : array();

		$station_value = isset( $params['station'] ) && is_string( $params['station'] ) ? $params['station'] : '';
		$station_slug  = sanitize_title( $station_value );
		$station       = self::station_by_slug( $station_slug );
		$key           = isset( $params['stationkey'] ) && is_string( $params['stationkey'] ) ? $params['stationkey'] : '';
		if ( ! $station || empty( $station['key'] ) || '' === $key || ! hash_equals( (string) $station['key'], $key ) ) {
			return new WP_Error( 'radio_metadata_unauthorized', __( 'Invalid station identifier or credentials.', 'radio-metadata' ), array( 'status' => 403 ) );
		}

		$title_value = isset( $params['title'] ) && is_string( $params['title'] ) ? $params['title'] : '';
		$artist_value = isset( $params['artist'] ) && is_string( $params['artist'] ) ? $params['artist'] : '';
		$album_value = isset( $params['album'] ) && is_string( $params['album'] ) ? $params['album'] : '';
		$playout_value = isset( $params['playoutid'] ) && is_string( $params['playoutid'] ) ? $params['playoutid'] : '';
		$artwork_value = isset( $params['artwork'] ) && is_string( $params['artwork'] ) ? $params['artwork'] : '';
		$title   = sanitize_text_field( $title_value );
		$artist  = sanitize_text_field( $artist_value );
		$album   = sanitize_text_field( $album_value );
		$playout = sanitize_text_field( $playout_value );
		$artwork = '' === $artwork_value ? '' : esc_url_raw( $artwork_value );

		if ( '' === $title ) {
			return new WP_Error( 'radio_metadata_missing_title', __( 'A track title is required.', 'radio-metadata' ), array( 'status' => 400 ) );
		}
		if ( strlen( $title ) > 255 || strlen( $artist ) > 255 || strlen( $album ) > 255 || strlen( $playout ) > 191 ) {
			return new WP_Error( 'radio_metadata_field_too_long', __( 'Track text fields exceed the allowed length.', 'radio-metadata' ), array( 'status' => 400 ) );
		}
		if ( '' !== $artwork ) {
			$artwork_parts = wp_parse_url( $artwork );
			if ( ! is_array( $artwork_parts ) || empty( $artwork_parts['host'] ) || empty( $artwork_parts['scheme'] ) || ! in_array( strtolower( $artwork_parts['scheme'] ), array( 'http', 'https' ), true ) || strlen( $artwork ) > 2048 ) {
				return new WP_Error( 'radio_metadata_invalid_artwork', __( 'Artwork must be a valid HTTP or HTTPS image URL.', 'radio-metadata' ), array( 'status' => 400 ) );
			}
		}

		$duration_value = isset( $params['duration'] ) && is_scalar( $params['duration'] ) ? (string) $params['duration'] : '';
		if ( ! preg_match( '/^[0-9]+$/D', $duration_value ) ) {
			return new WP_Error( 'radio_metadata_invalid_duration', __( 'Track duration must be a whole number between 1 and 86400 seconds.', 'radio-metadata' ), array( 'status' => 400 ) );
		}
		$duration = (int) $duration_value;
		if ( $duration < 1 || $duration > DAY_IN_SECONDS ) {
			return new WP_Error( 'radio_metadata_invalid_duration', __( 'Track duration must be between 1 and 86400 seconds.', 'radio-metadata' ), array( 'status' => 400 ) );
		}

		$start = isset( $params['starttime'] ) && is_string( $params['starttime'] ) ? trim( $params['starttime'] ) : '';
		if ( ! preg_match( '/^\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}:\\d{2}$/D', $start ) ) {
			return new WP_Error( 'radio_metadata_invalid_starttime', __( 'Start time must use YYYY-MM-DD HH:MM:SS in the WordPress site timezone.', 'radio-metadata' ), array( 'status' => 400 ) );
		}
		$played = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $start, wp_timezone() );
		$errors = DateTimeImmutable::getLastErrors();
		if ( false === $played || ( is_array( $errors ) && ( $errors['warning_count'] || $errors['error_count'] ) ) ) {
			return new WP_Error( 'radio_metadata_invalid_starttime', __( 'Start time must be a real date and time in the WordPress site timezone.', 'radio-metadata' ), array( 'status' => 400 ) );
		}

		$track = array(
			'station'   => $station_slug,
			'title'     => $title,
			'artist'    => $artist,
			'album'     => $album,
			'artwork'   => $artwork,
			'playoutid' => $playout,
			'duration'  => $duration,
			'starttime' => $played->format( DATE_ATOM ),
			'received'  => time(),
		);
		set_transient( RADIO_METADATA_WP_TRACK_PREFIX . $station_slug, $track, 7 * DAY_IN_SECONDS );

		return new WP_REST_Response(
			array( 'success' => true, 'message' => 'Now-playing metadata updated.', 'station' => $station_slug, 'received' => $track['received'] ),
			200
		);
	}

	private static function current_track( $station_slug = 'main' ) {
		$station = self::station_by_slug( $station_slug );
		if ( ! $station ) {
			return array();
		}
		$track = get_transient( RADIO_METADATA_WP_TRACK_PREFIX . $station['slug'] );
		return is_array( $track ) ? $track : array();
	}

	public static function render_now_playing( $attributes ) {
		$attributes = shortcode_atts(
			array( 'station' => 'main', 'class' => '', 'show_artwork' => '', 'show_album' => 'yes', 'show_updated' => 'no' ),
			$attributes,
			'radio_metadata_now_playing'
		);
		$track = self::current_track( $attributes['station'] );
		if ( empty( $track['title'] ) ) {
			return '<div class="radio-metadata-now-playing radio-metadata-empty">' . esc_html__( 'No track information is available for this station right now.', 'radio-metadata' ) . '</div>';
		}
		$settings = self::settings();
		$show_artwork = '' === $attributes['show_artwork'] ? ! empty( $settings['show_artwork'] ) : 'yes' === strtolower( $attributes['show_artwork'] );
		$classes = 'radio-metadata-now-playing';
		if ( $attributes['class'] ) {
			$classes .= ' ' . sanitize_html_class( $attributes['class'] );
		}
		ob_start();
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<?php if ( $show_artwork && ! empty( $track['artwork'] ) ) : ?>
				<div class="radio-metadata-artwork"><img src="<?php echo esc_url( $track['artwork'] ); ?>" alt="<?php echo esc_attr( $track['title'] ); ?>" loading="lazy" /></div>
			<?php endif; ?>
			<div class="radio-metadata-details">
				<div class="radio-metadata-label"><?php esc_html_e( 'Now Playing', 'radio-metadata' ); ?> — <?php echo esc_html( $attributes['station'] ); ?></div>
				<div class="radio-metadata-title"><?php echo esc_html( $track['title'] ); ?></div>
				<?php if ( ! empty( $track['artist'] ) ) : ?><div class="radio-metadata-artist"><?php echo esc_html( $track['artist'] ); ?></div><?php endif; ?>
				<?php if ( 'yes' === strtolower( $attributes['show_album'] ) && ! empty( $track['album'] ) ) : ?><div class="radio-metadata-album"><?php echo esc_html( $track['album'] ); ?></div><?php endif; ?>
				<?php if ( 'yes' === strtolower( $attributes['show_updated'] ) ) : ?><div class="radio-metadata-updated"><?php echo esc_html( sprintf( __( 'Updated %s', 'radio-metadata' ), human_time_diff( (int) $track['received'], time() ) . ' ' . __( 'ago', 'radio-metadata' ) ) ); ?></div><?php endif; ?>
			</div>
		</div>
		<?php
		return self::component_styles() . ob_get_clean();
	}

	public static function render_field_shortcode( $attributes, $content = '', $tag = '' ) {
		$attributes = shortcode_atts( array( 'station' => 'main' ), $attributes, $tag );
		$track = self::current_track( $attributes['station'] );
		$field = str_replace( 'radio_metadata_', '', (string) $tag );
		if ( ! in_array( $field, array( 'artist', 'title', 'album' ), true ) || empty( $track[ $field ] ) ) {
			return '';
		}
		return '<span class="radio-metadata-' . esc_attr( $field ) . '">' . esc_html( $track[ $field ] ) . '</span>';
	}

	private static function component_styles() {
		static $printed = false;
		if ( $printed ) {
			return '';
		}
		$printed = true;
		return '<style>.radio-metadata-now-playing{display:flex;align-items:center;gap:16px;max-width:100%;padding:14px;border:1px solid #ddd;border-radius:10px;box-sizing:border-box}.radio-metadata-artwork{flex:0 0 96px}.radio-metadata-artwork img{display:block;width:96px;height:96px;object-fit:cover;border-radius:6px}.radio-metadata-details{min-width:0}.radio-metadata-label{font-size:.75em;font-weight:700;letter-spacing:.06em;text-transform:uppercase;opacity:.7}.radio-metadata-title{font-size:1.1em;font-weight:700;overflow-wrap:anywhere}.radio-metadata-artist,.radio-metadata-album,.radio-metadata-updated{font-size:.95em;opacity:.8}.radio-metadata-empty{padding:12px;border:1px solid #ddd;border-radius:8px}@media(max-width:480px){.radio-metadata-now-playing{gap:10px}.radio-metadata-artwork{flex-basis:72px}.radio-metadata-artwork img{width:72px;height:72px}}</style>';
	}

	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = self::settings();
		$endpoint = rest_url( 'radio-metadata/v1/trackinput' );
		$option = RADIO_METADATA_WP_OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Radio Metadata', 'radio-metadata' ); ?></h1>
			<p><?php esc_html_e( 'Configure a separate connection key for each station service. Use the matching station identifier and key in each Radio Metadata output profile.', 'radio-metadata' ); ?></p>
			<h2><?php esc_html_e( 'Receiver endpoint', 'radio-metadata' ); ?></h2>
			<p><code><?php echo esc_html( $endpoint ); ?></code></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'radio_metadata_wp_settings_group' ); ?>
				<h2><?php esc_html_e( 'Station connections', 'radio-metadata' ); ?></h2>
				<p><?php esc_html_e( 'No stations are preconfigured. Add a connection by entering a station name and unique identifier below. Each saved station receives its own secure key. Copy its key into the matching sender profile. Mark Remove to delete a connection.', 'radio-metadata' ); ?></p>
				<table class="widefat striped" style="max-width:1100px">
					<thead><tr><th><?php esc_html_e( 'Station name', 'radio-metadata' ); ?></th><th><?php esc_html_e( 'Station identifier', 'radio-metadata' ); ?></th><th><?php esc_html_e( 'Station key', 'radio-metadata' ); ?></th><th><?php esc_html_e( 'Remove', 'radio-metadata' ); ?></th></tr></thead>
					<tbody>
					<?php if ( empty( $settings['stations'] ) ) : ?>
						<tr><td colspan="4"><em><?php esc_html_e( 'No station connections configured yet. Add your first station below.', 'radio-metadata' ); ?></em></td></tr>
					<?php endif; ?>
					<?php foreach ( $settings['stations'] as $index => $station ) : ?>
						<tr>
							<td><input class="regular-text" name="<?php echo esc_attr( $option ); ?>[stations][<?php echo esc_attr( $index ); ?>][name]" type="text" value="<?php echo esc_attr( $station['name'] ); ?>" /></td>
							<td><input class="regular-text code" name="<?php echo esc_attr( $option ); ?>[stations][<?php echo esc_attr( $index ); ?>][slug]" type="text" value="<?php echo esc_attr( $station['slug'] ); ?>" /></td>
							<td><input class="large-text code" name="<?php echo esc_attr( $option ); ?>[stations][<?php echo esc_attr( $index ); ?>][key]" type="text" value="<?php echo esc_attr( $station['key'] ); ?>" autocomplete="off" /></td>
							<td><label><input type="checkbox" name="<?php echo esc_attr( $option ); ?>[stations][<?php echo esc_attr( $index ); ?>][remove]" value="1" /> <?php esc_html_e( 'Remove', 'radio-metadata' ); ?></label></td>
						</tr>
					<?php endforeach; ?>
						<tr>
							<td><input class="regular-text" name="<?php echo esc_attr( $option ); ?>[stations][new][name]" type="text" value="" placeholder="<?php esc_attr_e( 'New station name', 'radio-metadata' ); ?>" /></td>
							<td><input class="regular-text code" name="<?php echo esc_attr( $option ); ?>[stations][new][slug]" type="text" value="" placeholder="<?php esc_attr_e( 'example: hd5', 'radio-metadata' ); ?>" /></td>
							<td><em><?php esc_html_e( 'A secure key is generated automatically.', 'radio-metadata' ); ?></em></td><td>—</td>
						</tr>
					</tbody>
				</table>
				<h2><?php esc_html_e( 'Display options', 'radio-metadata' ); ?></h2>
				<p><label><input name="<?php echo esc_attr( $option ); ?>[show_artwork]" type="checkbox" value="1" <?php checked( ! empty( $settings['show_artwork'] ) ); ?> /> <?php esc_html_e( 'Show artwork when the sender provides an artwork URL', 'radio-metadata' ); ?></label></p>
				<?php submit_button(); ?>
			</form>
			<hr />
			<h2><?php esc_html_e( 'Shortcodes', 'radio-metadata' ); ?></h2>
			<p><code>[radio_metadata_now_playing station="main"]</code> — <?php esc_html_e( 'Displays a station now-playing panel. Set the station value to the identifier you configured above.', 'radio-metadata' ); ?></p>
			<p><code>[radio_metadata_artist station="your-station-id"]</code>, <code>[radio_metadata_title station="your-station-id"]</code>, <code>[radio_metadata_album station="your-station-id"]</code></p>
		</div>
		<?php
	}
}

register_activation_hook( __FILE__, array( 'Radio_Metadata_WordPress_Plugin', 'activate' ) );
Radio_Metadata_WordPress_Plugin::init();
