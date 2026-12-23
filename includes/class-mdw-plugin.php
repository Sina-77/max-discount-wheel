<?php
/**
 * Main plugin controller.
 *
 * @package MaxDiscountWheel
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin parts together.
 */
final class MDWheel_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var MDWheel_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Admin controller.
	 *
	 * @var MDWheel_Admin|null
	 */
	private $admin = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @return MDWheel_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/**
	 * Boots the plugin.
	 *
	 * @return void
	 */
	public function init() {
		MDWheel_Activator::maybe_upgrade();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );

		$this->admin = new MDWheel_Admin();
		$this->admin->hooks();

		$privacy = new MDWheel_Privacy();
		$privacy->hooks();

		if ( ! self::woocommerce_active() ) {
			return;
		}

		$ajax = new MDWheel_Ajax();
		$ajax->hooks();

		$frontend = new MDWheel_Frontend();
		$frontend->hooks();

		add_action( 'woocommerce_checkout_order_processed', array( $this, 'mark_order_coupons_redeemed' ), 10, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'mark_order_coupons_redeemed' ), 10, 1 );
	}

	/**
	 * Loads translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Kept for self-hosted copies that ship the bundled translation files.
		load_plugin_textdomain( 'max-discount-wheel', false, dirname( plugin_basename( MDWheel_FILE ) ) . '/languages' );
	}

	/**
	 * Declares compatibility with WooCommerce High-Performance Order Storage.
	 *
	 * @return void
	 */
	public function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MDWheel_FILE, true );
		}
	}

	/**
	 * Warns the administrator when WooCommerce is missing.
	 *
	 * @return void
	 */
	public function woocommerce_missing_notice() {
		if ( self::woocommerce_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'گردونه تخفیف مکس برای کار به ووکامرس نصب‌شده و فعال نیاز دارد. تا فعال شدن ووکامرس، گردونه تخفیف نمایش داده نمی‌شود.', 'max-discount-wheel' );
		echo '</p></div>';
	}

	/**
	 * Marks wheel coupons as redeemed when an order uses them.
	 *
	 * @param int|WC_Order $order Order id or order object.
	 * @return void
	 */
	public function mark_order_coupons_redeemed( $order ) {
		if ( is_numeric( $order ) ) {
			$order = wc_get_order( (int) $order );
		}

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$codes = $order->get_coupon_codes();
		if ( empty( $codes ) || ! is_array( $codes ) ) {
			return;
		}

		foreach ( array_unique( $codes ) as $code ) {
			MDWheel_Entries::mark_redeemed( $code );
		}
	}
}
