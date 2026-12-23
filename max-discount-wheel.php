<?php
/**
 * Plugin Name:       Max Discount Wheel
 * Description:       گردونه شانس تخفیف برای ووکامرس. ایمیل بازدیدکننده را می‌گیرد و برای برنده‌ها کوپن واقعی ووکامرس می‌سازد.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Max Discount Wheel
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       max-discount-wheel
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to: 11.3.1
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

define( 'MDWheel_VERSION', '1.0.0' );
define( 'MDWheel_DB_VERSION', '1.0.0' );
define( 'MDWheel_FILE', __FILE__ );
define( 'MDWheel_PATH', plugin_dir_path( __FILE__ ) );
define( 'MDWheel_URL', plugin_dir_url( __FILE__ ) );

require_once MDWheel_PATH . 'includes/class-mdw-activator.php';
require_once MDWheel_PATH . 'includes/class-mdw-settings.php';
require_once MDWheel_PATH . 'includes/class-mdw-entries.php';
require_once MDWheel_PATH . 'includes/class-mdw-privacy.php';
require_once MDWheel_PATH . 'includes/class-mdw-coupon.php';
require_once MDWheel_PATH . 'includes/class-mdw-mailer.php';
require_once MDWheel_PATH . 'includes/class-mdw-ajax.php';
require_once MDWheel_PATH . 'includes/class-mdw-frontend.php';
require_once MDWheel_PATH . 'includes/class-mdw-admin.php';
require_once MDWheel_PATH . 'includes/class-mdw-plugin.php';

register_activation_hook( __FILE__, array( 'MDWheel_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MDWheel_Activator', 'deactivate' ) );

/**
 * Main plugin instance.
 *
 * @return MDWheel_Plugin
 */
function mdwheel() {
	return MDWheel_Plugin::instance();
}

mdwheel();
