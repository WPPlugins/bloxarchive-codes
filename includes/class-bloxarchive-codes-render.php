<?php
/**
 * The block, the shortcode and the HTML of a code list. Everything is in the page's own HTML: no
 * script or style is loaded from another site.
 *
 * @package BloxArchiveCodes
 */

defined( 'ABSPATH' ) || exit;

/**
 * Draws a code list.
 */
class Bloxarchive_Codes_Render {

	/** Hooks. */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/** Registers the files, the block and the shortcode. */
	public static function register() {
		wp_register_style( 'bloxarchive-codes', plugins_url( 'assets/codes.css', BLOXARCHIVE_CODES_FILE ), array(), BLOXARCHIVE_CODES_VERSION );
		wp_register_script(
			'bloxarchive-codes',
			plugins_url( 'assets/codes.js', BLOXARCHIVE_CODES_FILE ),
			array(),
			BLOXARCHIVE_CODES_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_script(
			'bloxarchive-codes-editor',
			plugins_url( 'block/editor.js', BLOXARCHIVE_CODES_FILE ),
			array( 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render', 'wp-url' ),
			BLOXARCHIVE_CODES_VERSION,
			true
		);
		$languages = array();
		foreach ( Bloxarchive_Codes_Options::languages() as $value => $label ) {
			$languages[] = array(
				'value' => $value,
				'label' => $label,
			);
		}
		wp_add_inline_script( 'bloxarchive-codes-editor', 'window.bloxarchiveCodesLanguages = ' . wp_json_encode( $languages ) . ';', 'before' );
		register_block_type( BLOXARCHIVE_CODES_DIR . 'block', array( 'render_callback' => array( __CLASS__, 'block' ) ) );
		add_shortcode( 'bloxarchive_codes', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The block's HTML.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		$html = self::html(
			array(
				'game'   => isset( $attributes['game'] ) ? $attributes['game'] : '',
				'max'    => isset( $attributes['max'] ) ? $attributes['max'] : 10,
				'locale' => isset( $attributes['locale'] ) ? $attributes['locale'] : '',
				'theme'  => isset( $attributes['theme'] ) ? $attributes['theme'] : '',
			)
		);
		return $html ? '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>' : '';
	}

	/**
	 * [bloxarchive_codes game="fisch-codes" max="10" locale="en" theme="light"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		return self::html(
			shortcode_atts(
				array(
					'game'   => '',
					'max'    => 10,
					'locale' => '',
					'theme'  => '',
				),
				$atts,
				'bloxarchive_codes'
			)
		);
	}

	/**
	 * Something is wrong: people who can edit the site are told, visitors see nothing.
	 *
	 * @param string $message Plain text.
	 * @return string
	 */
	private static function problem( $message ) {
		return current_user_can( 'edit_posts' )
			? '<p class="bloxarchive-codes-problem"><strong>BloxArchive:</strong> ' . esc_html( $message ) . ' ' . esc_html__( 'Only editors see this note.', 'bloxarchive-codes' ) . '</p>'
			: '';
	}

	/**
	 * A code list.
	 *
	 * @param array $args game, max, locale, theme.
	 * @return string
	 */
	private static function html( $args ) {
		$slug = Bloxarchive_Codes_Options::slug( $args['game'] );
		if ( ! $slug ) {
			return self::problem( __( 'Choose a game to show its codes.', 'bloxarchive-codes' ) );
		}
		$options = Bloxarchive_Codes_Options::get();
		$locale  = Bloxarchive_Codes_Options::locale( $args['locale'] );
		$locale  = $locale ? $locale : ( $options['locale'] ? $options['locale'] : Bloxarchive_Codes_Options::site_locale() );
		$theme   = $args['theme'] ? Bloxarchive_Codes_Options::theme( $args['theme'] ) : $options['theme'];
		$max     = min( 100, max( 1, (int) $args['max'] ) );

		$data = Bloxarchive_Codes_Api::game( $slug, $locale );
		if ( is_wp_error( $data ) ) {
			return self::problem( $data->get_error_message() );
		}
		wp_enqueue_style( 'bloxarchive-codes' );

		$labels = wp_parse_args(
			isset( $data['labels'] ) && is_array( $data['labels'] ) ? $data['labels'] : array(),
			array(
				'copy'         => __( 'Copy', 'bloxarchive-codes' ),
				'copied'       => __( 'Copied', 'bloxarchive-codes' ),
				'active'       => __( 'Active', 'bloxarchive-codes' ),
				'new'          => __( 'New', 'bloxarchive-codes' ),
				'none'         => __( 'No codes right now', 'bloxarchive-codes' ),
				'checked'      => __( 'Last checked', 'bloxarchive-codes' ),
				'free_title'   => __( 'Free rewards', 'bloxarchive-codes' ),
				'free_reward'  => __( 'Reward', 'bloxarchive-codes' ),
				'free_unknown' => __( 'A free reward', 'bloxarchive-codes' ),
				'steps'        => array(),
			)
		);
		$codes  = array();
		foreach ( array(
			'active'  => 'active',
			'pending' => 'new',
		) as $list => $state ) {
			foreach ( isset( $data['codes'][ $list ] ) && is_array( $data['codes'][ $list ] ) ? $data['codes'][ $list ] : array() as $code ) {
				if ( isset( $code['code'] ) && is_string( $code['code'] ) && '' !== $code['code'] ) {
					$codes[] = array(
						'code'   => $code['code'],
						'reward' => isset( $code['reward'] ) && is_string( $code['reward'] ) ? $code['reward'] : '',
						'state'  => $state,
					);
				}
			}
		}
		$total = max( count( $codes ), isset( $data['limits']['codes_total'] ) ? (int) $data['limits']['codes_total'] : 0 );
		$shown = array_slice( $codes, 0, $max );
		$free  = ! $codes && ! empty( $data['free_rewards']['items'] ) && is_array( $data['free_rewards']['items'] ) ? $data['free_rewards'] : null;
		$title = $free ? $labels['free_title'] : ( isset( $data['game']['title'] ) ? $data['game']['title'] : $data['game']['name'] );
		$lang  = 'pt-br' === $locale ? 'pt-BR' : $locale;

		ob_start();
		?>
		<div class="bloxarchive-codes" data-theme="<?php echo esc_attr( $theme ); ?>" lang="<?php echo esc_attr( $lang ); ?>">
			<div class="bloxarchive-codes__head">
				<span class="bloxarchive-codes__title"><?php echo esc_html( $title ); ?></span>
				<?php if ( count( $shown ) < $total ) : ?>
					<span class="bloxarchive-codes__count"><?php echo esc_html( count( $shown ) . ' / ' . $total ); ?></span>
				<?php endif; ?>
			</div>
			<?php
			if ( $shown ) {
				wp_enqueue_script( 'bloxarchive-codes' );
				self::codes( $shown, $labels );
			} elseif ( $free ) {
				self::rewards( $free, $labels );
			} else {
				echo '<p class="bloxarchive-codes__none">' . esc_html( $labels['none'] ) . '</p>';
			}
			self::foot( $data, $labels, $options );
			?>
		</div>
		<?php
		// One line: wpautop() would put <p> and <br> between the tags of a shortcode's HTML.
		return trim( preg_replace( '/>\s+</', '><', (string) ob_get_clean() ) );
	}

	/**
	 * The list of codes.
	 *
	 * @param array $codes  Codes with reward and state.
	 * @param array $labels Words in the list's language.
	 */
	private static function codes( $codes, $labels ) {
		echo '<ul class="bloxarchive-codes__list">';
		foreach ( $codes as $code ) {
			echo '<li><div class="bloxarchive-codes__text"><code class="bloxarchive-codes__code">' . esc_html( $code['code'] ) . '</code>';
			if ( $code['reward'] ) {
				echo '<span class="bloxarchive-codes__reward">' . esc_html( $code['reward'] ) . '</span>';
			}
			echo '<span class="bloxarchive-codes__state is-' . esc_attr( $code['state'] ) . '">' . esc_html( $labels[ $code['state'] ] ) . '</span></div>';
			// Hidden until the script runs: without it the button would do nothing.
			echo '<button type="button" class="bloxarchive-codes__copy" hidden data-code="' . esc_attr( $code['code'] ) . '" data-copied="' . esc_attr( $labels['copied'] ) . '" aria-label="' . esc_attr( $labels['copy'] . ': ' . $code['code'] ) . '">' . esc_html( $labels['copy'] ) . '</button></li>';
		}
		echo '</ul>';
	}

	/**
	 * Rewards the game gives without a code. Never called codes.
	 *
	 * @param array $free   Rewards.
	 * @param array $labels Words in the list's language.
	 */
	private static function rewards( $free, $labels ) {
		$steps = is_array( $labels['steps'] ) ? $labels['steps'] : array();
		echo '<ul class="bloxarchive-codes__list">';
		foreach ( $free['items'] as $item ) {
			$todo = array();
			foreach ( isset( $item['steps'] ) && is_array( $item['steps'] ) ? $item['steps'] : array() as $step ) {
				$todo[] = is_string( $step ) && isset( $steps[ $step ] ) ? $steps[ $step ] : '';
			}
			$reward = ! empty( $item['reward'] ) && is_string( $item['reward'] ) ? $item['reward'] : $labels['free_unknown'];
			echo '<li><div class="bloxarchive-codes__text"><strong>' . esc_html( implode( ' + ', array_filter( $todo ) ) ) . '</strong>';
			echo '<span class="bloxarchive-codes__reward">' . esc_html( $labels['free_reward'] . ': ' . $reward ) . '</span></div></li>';
		}
		echo '</ul>';
	}

	/**
	 * When the codes were checked and, only when the site owner turned it on, the link to the source.
	 *
	 * @param array $data    The game.
	 * @param array $labels  Words in the list's language.
	 * @param array $options Settings.
	 */
	private static function foot( $data, $labels, $options ) {
		$checked = isset( $data['game']['codes_checked_at'] ) ? strtotime( (string) $data['game']['codes_checked_at'] ) : false;
		if ( ! $checked && ! $options['link'] ) {
			return;
		}
		echo '<div class="bloxarchive-codes__foot">';
		if ( $checked ) {
			echo '<span>' . esc_html( $labels['checked'] ) . ': <time datetime="' . esc_attr( gmdate( 'c', $checked ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $checked ) ) . '</time></span>';
		}
		if ( $options['link'] ) {
			$title = isset( $data['game']['title'] ) ? $data['game']['title'] : $data['game']['name'];
			echo '<a href="' . esc_url( $data['game']['url'] ) . '"' . ( $options['nofollow'] ? ' rel="nofollow"' : '' ) . '>' . esc_html( $title . ' · BloxArchive' ) . '</a>';
		}
		echo '</div>';
	}
}
