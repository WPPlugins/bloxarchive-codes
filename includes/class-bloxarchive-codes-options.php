<?php
/**
 * The plugin's settings: one option, always complete and clean.
 *
 * @package BloxArchiveCodes
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and cleans the settings.
 */
class Bloxarchive_Codes_Options {

	const OPTION = 'bloxarchive_codes';

	/**
	 * The languages bloxarchive.com gives names, rewards and labels in.
	 *
	 * @return array<string,string> Code => name in that language.
	 */
	public static function languages() {
		return array(
			'en'    => 'English',
			'tr'    => 'Türkçe',
			'es'    => 'Español',
			'pt-br' => 'Português (Brasil)',
			'id'    => 'Bahasa Indonesia',
			'de'    => 'Deutsch',
			'fr'    => 'Français',
			'ru'    => 'Русский',
			'pl'    => 'Polski',
			'vi'    => 'Tiếng Việt',
			'th'    => 'ไทย',
			'it'    => 'Italiano',
			'ja'    => '日本語',
			'ko'    => '한국어',
		);
	}

	/**
	 * The settings with their defaults. The link is off until the site owner turns it on.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION );
		return self::clean( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Cleans posted or stored settings.
	 *
	 * @param mixed $in Raw values.
	 * @return array
	 */
	public static function clean( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$key = isset( $in['api_key'] ) && is_string( $in['api_key'] ) ? trim( $in['api_key'] ) : '';
		return array(
			'api_key'  => preg_match( '/^ba_[0-9a-f]{40}$/', $key ) ? $key : '',
			'locale'   => self::locale( isset( $in['locale'] ) ? $in['locale'] : '' ),
			'theme'    => self::theme( isset( $in['theme'] ) ? $in['theme'] : '' ),
			'link'     => ! empty( $in['link'] ),
			'nofollow' => ! empty( $in['nofollow'] ),
		);
	}

	/**
	 * A known language code, or '' for the site's own language.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function locale( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return array_key_exists( $value, self::languages() ) ? $value : '';
	}

	/**
	 * A known theme.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function theme( $value ) {
		return in_array( $value, array( 'light', 'dark', 'auto' ), true ) ? $value : 'light';
	}

	/**
	 * The language to ask for when none is chosen: the page's own, when we have it, or English.
	 *
	 * @return string
	 */
	public static function site_locale() {
		$wp = strtolower( str_replace( '_', '-', determine_locale() ) );
		if ( 0 === strpos( $wp, 'pt' ) ) {
			return 'pt-br';
		}
		$short = substr( $wp, 0, 2 );
		return array_key_exists( $short, self::languages() ) ? $short : 'en';
	}

	/**
	 * A game's slug from what was typed: the slug, or the address of its page on bloxarchive.com.
	 *
	 * @param mixed $value Raw value.
	 * @return string '' when it is neither.
	 */
	public static function slug( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		if ( false !== strpos( $value, '/' ) ) {
			$path  = (string) wp_parse_url( $value, PHP_URL_PATH );
			$value = basename( untrailingslashit( $path ) );
		}
		return preg_match( '/^[a-z0-9-]{1,140}$/', $value ) ? $value : '';
	}
}
