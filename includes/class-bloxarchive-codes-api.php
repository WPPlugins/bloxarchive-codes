<?php
/**
 * Talks to bloxarchive.com. Only for a game an editor put on a page, and for the game search in the
 * editor. Answers are kept on this site, so a visitor's page view does not wait for us.
 *
 * @package BloxArchiveCodes
 */

defined( 'ABSPATH' ) || exit;

/**
 * Requests, the kept copies and their refresh.
 */
class Bloxarchive_Codes_Api {

	const BASE    = 'https://bloxarchive.com';
	const REFRESH = 'bloxarchive_codes_refresh';
	const STATUS  = 'bloxarchive_codes_status';

	/** An older copy is still shown this long while a new one is fetched in the background. */
	const STALE_FOR = 12 * HOUR_IN_SECONDS;

	/** A copy is thrown away after this: codes this old are more likely wrong than right. */
	const KEEP_FOR = 3 * DAY_IN_SECONDS;

	/** Hooks. */
	public static function init() {
		add_action( self::REFRESH, array( __CLASS__, 'refresh' ), 10, 2 );
	}

	/**
	 * The service's address. A constant can point it at a test server.
	 *
	 * @return string
	 */
	private static function base() {
		return defined( 'BLOXARCHIVE_CODES_BASE' ) ? untrailingslashit( (string) BLOXARCHIVE_CODES_BASE ) : self::BASE;
	}

	/**
	 * The name a game's copy is kept under. With and without a key are different answers.
	 *
	 * @param string $slug   Game slug.
	 * @param string $locale Language.
	 * @param string $key    API key or ''.
	 * @return string
	 */
	private static function cache_name( $slug, $locale, $key ) {
		return 'bloxarchive_' . md5( $slug . '|' . $locale . '|' . $key );
	}

	/**
	 * One game with its codes.
	 *
	 * @param string $slug   Game slug.
	 * @param string $locale Language.
	 * @return array|WP_Error
	 */
	public static function game( $slug, $locale ) {
		$options = Bloxarchive_Codes_Options::get();
		$name    = self::cache_name( $slug, $locale, $options['api_key'] );
		$kept    = get_transient( $name );
		$kept    = is_array( $kept ) && isset( $kept['data'], $kept['at'] ) ? $kept : null;

		if ( $kept ) {
			$age   = time() - (int) $kept['at'];
			$fresh = $options['api_key'] ? HOUR_IN_SECONDS : 2 * HOUR_IN_SECONDS;
			if ( $age < $fresh ) {
				return $kept['data'];
			}
			if ( $age < self::STALE_FOR ) {
				if ( ! wp_next_scheduled( self::REFRESH, array( $slug, $locale ) ) ) {
					wp_schedule_single_event( time(), self::REFRESH, array( $slug, $locale ) );
				}
				return $kept['data'];
			}
		}

		$got = self::refresh( $slug, $locale );
		// The service did not answer: an old copy is better than nothing, and says when it is from.
		return is_wp_error( $got ) && $kept && 'not_found' !== $got->get_error_code() ? $kept['data'] : $got;
	}

	/**
	 * Fetches a game and keeps it. After a failure it is not asked for again for a few minutes.
	 *
	 * @param string $slug   Game slug.
	 * @param string $locale Language.
	 * @return array|WP_Error
	 */
	public static function refresh( $slug, $locale ) {
		$options = Bloxarchive_Codes_Options::get();
		$name    = self::cache_name( $slug, $locale, $options['api_key'] );
		$failed  = get_transient( $name . '_e' );
		if ( is_array( $failed ) && isset( $failed['code'], $failed['message'] ) ) {
			return new WP_Error( $failed['code'], $failed['message'] );
		}

		$got = null;
		if ( $options['api_key'] ) {
			$got = self::request( '/api/partner/v1/games/' . rawurlencode( $slug ), array( 'locale' => $locale ), $options['api_key'] );
			if ( is_wp_error( $got ) ) {
				self::note( $got->get_error_code(), $got->get_error_message() );
				// A key that is wrong or turned off: the page keeps working within the limits without a key.
				if ( in_array( $got->get_error_code(), array( 'invalid_key', 'key_revoked', 'key_required' ), true ) ) {
					$got = null;
				}
			} else {
				self::note( empty( $got['notice']['message'] ) ? 'ok' : 'warned', empty( $got['notice']['message'] ) ? '' : $got['notice']['message'] );
			}
		}
		if ( null === $got ) {
			$got = self::request(
				'/api/plugin/v1/games/' . rawurlencode( $slug ),
				array(
					'locale' => $locale,
					'site'   => home_url( '/' ),
					'v'      => BLOXARCHIVE_CODES_VERSION,
				)
			);
		}

		if ( is_wp_error( $got ) ) {
			set_transient(
				$name . '_e',
				array(
					'code'    => $got->get_error_code(),
					'message' => $got->get_error_message(),
				),
				'rate_limit' === $got->get_error_code() ? MINUTE_IN_SECONDS : 10 * MINUTE_IN_SECONDS
			);
			return $got;
		}
		if ( ! isset( $got['game']['name'], $got['game']['url'], $got['codes'] ) || ! is_array( $got['codes'] ) ) {
			return new WP_Error( 'bad_answer', __( 'bloxarchive.com sent an answer the plugin could not read.', 'bloxarchive-codes' ) );
		}
		set_transient(
			$name,
			array(
				'data' => $got,
				'at'   => time(),
			),
			self::KEEP_FOR
		);
		return $got;
	}

	/**
	 * Games for the editor's search.
	 *
	 * @param string $query  What was typed.
	 * @param string $locale Language of the names.
	 * @return array|WP_Error List of slug and label.
	 */
	public static function search( $query, $locale ) {
		$name = 'bloxarchive_s_' . md5( $query . '|' . $locale );
		$kept = get_transient( $name );
		if ( is_array( $kept ) ) {
			return $kept;
		}
		$got = self::request(
			'/api/embed/v1/games',
			array(
				'q'      => $query,
				'locale' => $locale,
			)
		);
		if ( is_wp_error( $got ) ) {
			return $got;
		}
		$out = array();
		foreach ( isset( $got['games'] ) && is_array( $got['games'] ) ? $got['games'] : array() as $game ) {
			if ( isset( $game['slug'], $game['label'] ) ) {
				$out[] = array(
					'slug'  => Bloxarchive_Codes_Options::slug( $game['slug'] ),
					'label' => sanitize_text_field( $game['label'] ),
				);
			}
		}
		set_transient( $name, $out, HOUR_IN_SECONDS );
		return $out;
	}

	/**
	 * One GET request.
	 *
	 * @param string $path  Path on the service.
	 * @param array  $query Query values.
	 * @param string $key   API key or ''.
	 * @return array|WP_Error
	 */
	private static function request( $path, $query, $key = '' ) {
		$headers = array( 'Accept' => 'application/json' );
		if ( $key ) {
			$headers['X-API-Key'] = $key;
		}
		$response = wp_remote_get(
			add_query_arg( array_map( 'rawurlencode', $query ), self::base() . $path ),
			array(
				'timeout'    => 6,
				'headers'    => $headers,
				'user-agent' => 'BloxArchive-Codes/' . BLOXARCHIVE_CODES_VERSION . '; ' . home_url( '/' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'unreachable', __( 'bloxarchive.com could not be reached.', 'bloxarchive-codes' ) );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 === $status && is_array( $body ) ) {
			return $body;
		}
		$code    = is_array( $body ) && isset( $body['error'] ) ? sanitize_key( $body['error'] ) : 'http_' . $status;
		if ( 'invalid_key' === $code ) {
			return new WP_Error( $code, __( 'BloxArchive does not know this API key. Pages use the limits without a key until you enter a valid one.', 'bloxarchive-codes' ) );
		}
		$message = is_array( $body ) && ! empty( $body['message'] )
			? sanitize_text_field( $body['message'] )
			/* translators: %d: HTTP status code. */
			: sprintf( __( 'bloxarchive.com answered with an error (%d).', 'bloxarchive-codes' ), $status );
		return new WP_Error( $code, $message );
	}

	/**
	 * Remembers what the service last said about the key, for the settings page.
	 *
	 * @param string $code    'ok', 'warned' or an error code.
	 * @param string $message Its text.
	 */
	private static function note( $code, $message ) {
		$was = get_option( self::STATUS );
		if ( ! is_array( $was ) || ! isset( $was['code'], $was['message'] ) || $was['code'] !== $code || $was['message'] !== $message ) {
			update_option(
				self::STATUS,
				array(
					'code'    => $code,
					'message' => $message,
				),
				false
			);
		}
	}
}
