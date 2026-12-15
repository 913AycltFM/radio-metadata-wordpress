<?php
/**
 * Plugin Name: Radio Metadata
 * Plugin URI: https://github.com/913AycltFM/radio-metadata-wordpress
 * Description: Receives secure now-playing updates from Radio Metadata and displays them on your WordPress site.
 * Version: 0.1.0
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

define( 'RADIO_METADATA_WP_VERSION', '0.1.0' );
define( 'RADIO_METADATA_WP_OPTION', 'radio_metadata_wp_settings' );
define( 'RADIO_METADATA_WP_TRACK_PREFIX', 'radio_metadata_wp_track_' );

final class Radio_Metadata_WordPress_Plugin {
	/**
	 * Register WordPress hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_shortcode( 'radio_metadata_now_playing', array( __CLASS__, 'render_now_playing' ) );
		add_shortcode( 'radio_metadata_artist', array( __CLASS__, 'render_field_shortcode' ) );
		add_shortcode( 'radio_metadata_title', array( __CLASS__, 'render_field_shortcode' ) );
		add_shortcode( 'radio_metadata_album', array( __CLASS__, 'render_field_shortcode' ) );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	private static function defaults() {
		return array(
			'station_slug' => 'main',
			'station_name' => 'Main Station',
			'station_key'  => '',
			'show_artwork' => 1,
		);
	}

	/**
	 * Get saved settings merged with defaults.
	 *
	 * @return array
	 */
	private static function settings() {
		$saved = get_option( RADIO_METADATA_WP_OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Create a station key on activation so the endpoint is not left unprotected.
	 */
	public static function activate() {
		$settings = self::settings();
		if ( empty( $settings['station_key'] ) ) {
			$settings['station_key'] = wp_generate_password( 48, false, false );
			update_option( RADIO_METADATA_WP_OPTION, $settings, false );
		}
	}

	/**
	 * Add the settings screen.
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'Radio Metadata', 'radio-metadata' ),
			__( 'Radio Metadata', 'radio-metadata' ),
			'manage_options',
			'radio-metadata',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register and sanitize settings.
	 */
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

	/**
	 * Sanitize the settings form.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$existing = self::settings();
		$slug     = isset( $input['station_slug'] ) ? sanitize_title( $input['station_slug'] ) : $existing['station_slug'];
		$key      = isset( $input['station_key'] ) ? trim( sanitize_text_field( $input['station_key'] ) ) : $existing['station_key'];

		if ( '' === $slug ) {
			$slug = 'main';
		}
		if ( '' === $key ) {
			$key = $existing['station_key'];
		}

		return array(
			'station_slug' => $slug,
			'station_name' => isset( $input['station_name'] ) ? sanitize_text_field( $input['station_name'] ) : $existing['station_name'],
			'station_key'  => $key,
			'show_artwork' => ! empty( $input['show_artwork'] ) ? 1 : 0,
		);
	}

	/**
	 * Register the authenticated metadata receiver.
	 */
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

	/**
	 * Receive a track update from Radio Metadata.
	 *
	 * Accepts application/x-www-form-urlencoded or JSON requests.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function receive_track( $request ) {
		$settings = self::settings();
		$station  = sanitize_title( (string) $request->get_param( 'station' ) );
		$key      = (string) $request->get_param( 'stationkey' );

		if ( empty( $settings['station_key'] ) || ! hash_equals( (string) $settings['station_key'], $key ) ) {
			return new WP_Error( 'radio_metadata_unauthorized', __( 'Invalid station credentials.', 'radio-metadata' ), array( 'status' => 403 ) );
		}
		if ( ! hash_equals( (string) $settings['station_slug'], $station ) ) {
			return new WP_Error( 'radio_metadata_station_mismatch', __( 'The station identifier is not configured on this site.', 'radio-metadata' ), array( 'status' => 403 ) );
		}

		$title    = isset( $request['title'] ) ? sanitize_text_field( $request['title'] ) : '';
		$artist   = isset( $request['artist'] ) ? sanitize_text_field( $request['artist'] ) : '';
		$album    = isset( $request['album'] ) ? sanitize_text_field( $request['album'] ) : '';
		$playout  = isset( $request['playoutid'] ) ? sanitize_text_field( $request['playoutid'] ) : '';
		$duration = isset( $request['duration'] ) ? absint( $request['duration'] ) : 0;
		$start    = isset( $request['starttime'] ) ? sanitize_text_field( $request['starttime'] ) : '';
		$artwork  = isset( $request['artwork'] ) ? esc_url_raw( $request['artwork'] ) : '';

		if ( '' === $title ) {
			return new WP_Error( 'radio_metadata_missing_title', __( 'A track title is required.', 'radio-metadata' ), array( 'status' => 400 ) );
		}
		if ( $duration < 1 || $duration > DAY_IN_SECONDS ) {
			return new WP_Error( 'radio_metadata_invalid_duration', __( 'Track duration must be between 1 and 86400 seconds.', 'radio-metadata' ), array( 'status' => 400 ) );
		}

		$timezone = wp_timezone();
		$played   = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $start, $timezone );
		$errors   = DateTimeImmutable::getLastErrors();
		if ( false === $played || ( is_array( $errors ) && ( $errors['warning_count'] || $errors['error_count'] ) ) ) {
			return new WP_Error( 'radio_metadata_invalid_starttime', __( 'Start time must use YYYY-MM-DD HH:MM:SS in the WordPress site timezone.', 'radio-metadata' ), array( 'status' => 400 ) );
		}

		$track = array(
			'station'    => $station,
			'title'      => $title,
			'artist'     => $artist,
			'album'      => $album,
			'artwork'    => $artwork,
			'playoutid'  => $playout,
			'duration'   => $duration,
			'starttime'  => $played->format( DATE_ATOM ),
			'received'   => time(),
		);

		set_transient( RADIO_METADATA_WP_TRACK_PREFIX . $station, $track, 7 * DAY_IN_SECONDS );

		return new WP_REST_Response(
			array(
				'success'  => true,
				'message'  => 'Now-playing metadata updated.',
				'station'  => $station,
				'received' => $track['received'],
			),
			200
		);
	}

	/**
	 * Retrieve the current station track.
	 *
	 * @return array
	 */
	private static function current_track() {
		$settings = self::settings();
		$track    = get_transient( RADIO_METADATA_WP_TRACK_PREFIX . $settings['station_slug'] );
		return is_array( $track ) ? $track : array();
	}

	/**
	 * Render the complete now-playing component.
	 *
	 * @param array $attributes Shortcode attributes.
	 * @return string
	 */
	public static function render_now_playing( $attributes ) {
		$attributes = shortcode_atts(
			array(
				'class'         => '',
				'show_artwork'  => '',
				'show_album'    => 'yes',
				'show_updated'  => 'no',
			),
			$attributes,
			'radio_metadata_now_playing'
		);

		$track = self::current_track();
		if ( empty( $track['title'] ) ) {
			return '<div class="radio-metadata-now-playing radio-metadata-empty">' . esc_html__( 'No track information is available right now.', 'radio-metadata' ) . '</div>';
		}

		$settings     = self::settings();
		$show_artwork = '' === $attributes['show_artwork'] ? ! empty( $settings['show_artwork'] ) : 'yes' === strtolower( $attributes['show_artwork'] );
		$classes      = 'radio-metadata-now-playing';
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
				<div class="radio-metadata-label"><?php esc_html_e( 'Now Playing', 'radio-metadata' ); ?></div>
				<div class="radio-metadata-title"><?php echo esc_html( $track['title'] ); ?></div>
				<?php if ( ! empty( $track['artist'] ) ) : ?>
					<div class="radio-metadata-artist"><?php echo esc_html( $track['artist'] ); ?></div>
				<?php endif; ?>
				<?php if ( 'yes' === strtolower( $attributes['show_album'] ) && ! empty( $track['album'] ) ) : ?>
					<div class="radio-metadata-album"><?php echo esc_html( $track['album'] ); ?></div>
				<?php endif; ?>
				<?php if ( 'yes' === strtolower( $attributes['show_updated'] ) ) : ?>
					<div class="radio-metadata-updated"><?php echo esc_html( sprintf( __( 'Updated %s', 'radio-metadata' ), human_time_diff( (int) $track['received'], time() ) . ' ' . __( 'ago', 'radio-metadata' ) ) ); ?></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return self::component_styles() . ob_get_clean();
	}

	/**
	 * Render one metadata field shortcode.
	 *
	 * @param array $attributes Shortcode attributes.
	 * @param string $content Shortcode content.
	 * @param string $tag Shortcode tag.
	 * @return string
	 */
	public static function render_field_shortcode( $attributes, $content = '', $tag = '' ) {
		$track = self::current_track();
		$field = str_replace( 'radio_metadata_', '', (string) $tag );
		if ( ! in_array( $field, array( 'artist', 'title', 'album' ), true ) || empty( $track[ $field ] ) ) {
			return '';
		}
		return '<span class="radio-metadata-' . esc_attr( $field ) . '">' . esc_html( $track[ $field ] ) . '</span>';
	}

	/**
	 * Minimal responsive styles, loaded only when a shortcode is rendered.
	 *
	 * @return string
	 */
	private static function component_styles() {
		static $printed = false;
		if ( $printed ) {
			return '';
		}
		$printed = true;
		return '<style>.radio-metadata-now-playing{display:flex;align-items:center;gap:16px;max-width:100%;padding:14px;border:1px solid #ddd;border-radius:10px;box-sizing:border-box}.radio-metadata-artwork{flex:0 0 96px}.radio-metadata-artwork img{display:block;width:96px;height:96px;object-fit:cover;border-radius:6px}.radio-metadata-details{min-width:0}.radio-metadata-label{font-size:.75em;font-weight:700;letter-spacing:.06em;text-transform:uppercase;opacity:.7}.radio-metadata-title{font-size:1.1em;font-weight:700;overflow-wrap:anywhere}.radio-metadata-artist,.radio-metadata-album,.radio-metadata-updated{font-size:.95em;opacity:.8}.radio-metadata-empty{padding:12px;border:1px solid #ddd;border-radius:8px}@media(max-width:480px){.radio-metadata-now-playing{gap:10px}.radio-metadata-artwork{flex-basis:72px}.radio-metadata-artwork img{width:72px;height:72px}}</style>';
	}

	/**
	 * Render the admin settings page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings  = self::settings();
		$endpoint  = rest_url( 'radio-metadata/v1/trackinput' );
		$option    = RADIO_METADATA_WP_OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Radio Metadata', 'radio-metadata' ); ?></h1>
			<p><?php esc_html_e( 'Connect the Radio Metadata application to this WordPress site and display your current track.', 'radio-metadata' ); ?></p>
			<h2><?php esc_html_e( 'Connection details', 'radio-metadata' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'Receiver endpoint', 'radio-metadata' ); ?></th><td><code><?php echo esc_html( $endpoint ); ?></code><p class="description"><?php esc_html_e( 'Use this URL in the Radio Metadata WordPress output profile.', 'radio-metadata' ); ?></p></td></tr>
			</table>
			<form method="post" action="options.php">
				<?php settings_fields( 'radio_metadata_wp_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="radio-metadata-station-name"><?php esc_html_e( 'Station name', 'radio-metadata' ); ?></label></th>
						<td><input id="radio-metadata-station-name" class="regular-text" name="<?php echo esc_attr( $option ); ?>[station_name]" type="text" value="<?php echo esc_attr( $settings['station_name'] ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="radio-metadata-station-slug"><?php esc_html_e( 'Station identifier', 'radio-metadata' ); ?></label></th>
						<td><input id="radio-metadata-station-slug" class="regular-text" name="<?php echo esc_attr( $option ); ?>[station_slug]" type="text" value="<?php echo esc_attr( $settings['station_slug'] ); ?>" /><p class="description"><?php esc_html_e( 'Must match the Station field in the Radio Metadata output profile (for example: main).', 'radio-metadata' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="radio-metadata-station-key"><?php esc_html_e( 'Station key', 'radio-metadata' ); ?></label></th>
						<td><input id="radio-metadata-station-key" class="large-text code" name="<?php echo esc_attr( $option ); ?>[station_key]" type="password" value="<?php echo esc_attr( $settings['station_key'] ); ?>" autocomplete="new-password" /><p class="description"><?php esc_html_e( 'Copy this key into the Station Key field in Radio Metadata. Keep it private. Saving this field empty preserves the current key.', 'radio-metadata' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Artwork', 'radio-metadata' ); ?></th>
						<td><label><input name="<?php echo esc_attr( $option ); ?>[show_artwork]" type="checkbox" value="1" <?php checked( ! empty( $settings['show_artwork'] ) ); ?> /> <?php esc_html_e( 'Show artwork when the sender provides an artwork URL', 'radio-metadata' ); ?></label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<hr />
			<h2><?php esc_html_e( 'Shortcodes', 'radio-metadata' ); ?></h2>
			<p><code>[radio_metadata_now_playing]</code> — <?php esc_html_e( 'Displays the now-playing panel.', 'radio-metadata' ); ?></p>
			<p><code>[radio_metadata_now_playing show_artwork="no" show_album="no" show_updated="yes"]</code></p>
			<p><code>[radio_metadata_artist]</code>, <code>[radio_metadata_title]</code>, <code>[radio_metadata_album]</code> — <?php esc_html_e( 'Display individual metadata fields.', 'radio-metadata' ); ?></p>
		</div>
		<?php
	}
}

register_activation_hook( __FILE__, array( 'Radio_Metadata_WordPress_Plugin', 'activate' ) );
Radio_Metadata_WordPress_Plugin::init();
