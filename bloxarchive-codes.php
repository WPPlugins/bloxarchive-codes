<?php
/**
 * Plugin Name:       BloxArchive: Game Codes for Roblox
 * Plugin URI:        https://bloxarchive.com/developers
 * Description:       Show working promo codes and rewards for Roblox games on your site. The list keeps itself up to date.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            BloxArchive
 * Author URI:        https://bloxarchive.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bloxarchive-codes
 *
 * @package BloxArchiveCodes
 */

defined( 'ABSPATH' ) || exit;

define( 'BLOXARCHIVE_CODES_VERSION', '1.0.0' );
define( 'BLOXARCHIVE_CODES_FILE', __FILE__ );
define( 'BLOXARCHIVE_CODES_DIR', plugin_dir_path( __FILE__ ) );

require_once BLOXARCHIVE_CODES_DIR . 'includes/class-bloxarchive-codes-options.php';
require_once BLOXARCHIVE_CODES_DIR . 'includes/class-bloxarchive-codes-api.php';
require_once BLOXARCHIVE_CODES_DIR . 'includes/class-bloxarchive-codes-render.php';
require_once BLOXARCHIVE_CODES_DIR . 'includes/class-bloxarchive-codes-admin.php';

Bloxarchive_Codes_Api::init();
Bloxarchive_Codes_Render::init();
Bloxarchive_Codes_Admin::init();
