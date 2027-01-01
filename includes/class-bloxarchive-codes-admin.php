<?php
/**
 * The settings page and the editor's game search.
 *
 * @package BloxArchiveCodes
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin side.
 */
class Bloxarchive_Codes_Admin {

	const PAGE = 'bloxarchive-codes';

	/** Hooks. */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'settings' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BLOXARCHIVE_CODES_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/** Settings > BloxArchive Codes. */
	public static function menu() {
		add_options_page( __( 'BloxArchive Codes', 'bloxarchive-codes' ), __( 'BloxArchive Codes', 'bloxarchive-codes' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * The Settings link in the list of plugins.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'bloxarchive-codes' ) . '</a>' );
		return $links;
	}

	/** Registers the option. */
	public static function settings() {
		register_setting(
			self::PAGE,
			Bloxarchive_Codes_Options::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'save' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Cleans the posted settings. The key field is empty on the page: empty keeps the stored key.
	 *
	 * @param mixed $in Posted values.
	 * @return array
	 */
	public static function save( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$typed = isset( $in['api_key'] ) && is_string( $in['api_key'] ) ? trim( $in['api_key'] ) : '';
		$old   = Bloxarchive_Codes_Options::get();
		$new   = Bloxarchive_Codes_Options::clean( $in );
		if ( ! empty( $in['remove_key'] ) ) {
			$new['api_key'] = '';
		} elseif ( '' === $typed ) {
			$new['api_key'] = $old['api_key'];
		} elseif ( '' === $new['api_key'] ) {
			$new['api_key'] = $old['api_key'];
			add_settings_error( Bloxarchive_Codes_Options::OPTION, 'bad_key', __( 'That is not a BloxArchive API key. A key starts with ba_ and has 43 characters.', 'bloxarchive-codes' ) );
		}
		if ( $new['api_key'] !== $old['api_key'] ) {
			delete_option( Bloxarchive_Codes_Api::STATUS );
		}
		return $new;
	}

	/** The game search for the block, for people who can edit posts. */
	public static function rest() {
		register_rest_route(
			'bloxarchive-codes/v1',
			'/games',
			array(
				'methods'             => 'GET',
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					$options = Bloxarchive_Codes_Options::get();
					$found   = Bloxarchive_Codes_Api::search( substr( (string) $request['q'], 0, 100 ), $options['locale'] ? $options['locale'] : Bloxarchive_Codes_Options::site_locale() );
					if ( is_wp_error( $found ) ) {
						$found->add_data( array( 'status' => 502 ) );
					}
					return $found;
				},
			)
		);
	}

	/** What the service last said about the key. */
	private static function key_status() {
		$status = get_option( Bloxarchive_Codes_Api::STATUS );
		$code   = is_array( $status ) && isset( $status['code'] ) ? $status['code'] : '';
		if ( 'ok' === $code ) {
			echo '<p><strong>' . esc_html__( 'The key works.', 'bloxarchive-codes' ) . '</strong></p>';
		} elseif ( $code ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( isset( $status['message'] ) ? $status['message'] : '' ) . '</p></div>';
		} else {
			echo '<p>' . esc_html__( 'The key is checked the next time a page with codes is opened.', 'bloxarchive-codes' ) . '</p>';
		}
	}

	/** The settings page. */
	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = Bloxarchive_Codes_Options::get();
		$name    = Bloxarchive_Codes_Options::OPTION;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'BloxArchive Codes', 'bloxarchive-codes' ); ?></h1>
			<p>
				<?php esc_html_e( 'Add the "Roblox Game Codes" block to a post, or use the shortcode:', 'bloxarchive-codes' ); ?>
				<code>[bloxarchive_codes game="blox-fruits-codes"]</code>
			</p>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ba-locale"><?php esc_html_e( 'Language of the codes', 'bloxarchive-codes' ); ?></label></th>
						<td>
							<select id="ba-locale" name="<?php echo esc_attr( $name ); ?>[locale]">
								<option value=""><?php esc_html_e( 'Same as the site', 'bloxarchive-codes' ); ?></option>
								<?php foreach ( Bloxarchive_Codes_Options::languages() as $code => $label ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $options['locale'], $code ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ba-theme"><?php esc_html_e( 'Colors', 'bloxarchive-codes' ); ?></label></th>
						<td>
							<select id="ba-theme" name="<?php echo esc_attr( $name ); ?>[theme]">
								<option value="light" <?php selected( $options['theme'], 'light' ); ?>><?php esc_html_e( 'Light', 'bloxarchive-codes' ); ?></option>
								<option value="dark" <?php selected( $options['theme'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'bloxarchive-codes' ); ?></option>
								<option value="auto" <?php selected( $options['theme'], 'auto' ); ?>><?php esc_html_e( 'Follow the visitor\'s device', 'bloxarchive-codes' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Source link', 'bloxarchive-codes' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Source link', 'bloxarchive-codes' ); ?></legend>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[link]" value="1" <?php checked( $options['link'] ); ?>> <?php esc_html_e( 'Show a link to the game\'s page on BloxArchive under each code list', 'bloxarchive-codes' ); ?></label><br>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[nofollow]" value="1" <?php checked( $options['nofollow'] ); ?>> <?php esc_html_e( 'Mark the link as nofollow', 'bloxarchive-codes' ); ?></label>
								<p class="description"><?php esc_html_e( 'Optional and off by default. The plugin works without it.', 'bloxarchive-codes' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ba-key"><?php esc_html_e( 'API key', 'bloxarchive-codes' ); ?></label></th>
						<td>
							<input id="ba-key" type="password" class="regular-text" autocomplete="off" name="<?php echo esc_attr( $name ); ?>[api_key]" value="" placeholder="<?php echo esc_attr( $options['api_key'] ? substr( $options['api_key'], 0, 7 ) . '…' : 'ba_…' ); ?>">
							<?php if ( $options['api_key'] ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[remove_key]" value="1"> <?php esc_html_e( 'Remove the key', 'bloxarchive-codes' ); ?></label>
								<?php self::key_status(); ?>
							<?php endif; ?>
							<p class="description"><?php esc_html_e( 'Optional and free. Without a key, BloxArchive sends the first few codes of a game, for a few different games a day. With a key it sends every code, for many more games.', 'bloxarchive-codes' ); ?></p>
							<ol>
								<li><?php esc_html_e( 'BloxArchive gives keys to sites that link to it: turn on the source link above and save.', 'bloxarchive-codes' ); ?></li>
								<li><?php esc_html_e( 'Publish a page with a code list and copy its address.', 'bloxarchive-codes' ); ?></li>
								<li>
									<?php
									printf(
										/* translators: %s: link to the developer page. */
										esc_html__( 'Enter that address on %s and paste the key you get here.', 'bloxarchive-codes' ),
										'<a href="https://bloxarchive.com/developers#api" target="_blank" rel="noopener">bloxarchive.com/developers</a>'
									);
									?>
								</li>
							</ol>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
