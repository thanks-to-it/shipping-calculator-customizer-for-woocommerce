<?php
/**
 * Shipping Calculator Customizer for WooCommerce - Main Class
 *
 * @version 2.1.0
 * @since   1.0.0
 *
 * @author Algoritmika Ltd.
 *
 * @package Algoritmika\WC_Shipping_Calculator_Customizer
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_SCC' ) ) :

	/**
	 * Alg_WC_SCC main class.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	final class Alg_WC_SCC {

		/**
		 * Plugin version.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 *
		 * @var string
		 */
		public $version = ALG_WC_SCC_VERSION;

		/**
		 * Core.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var Alg_WC_SCC_Core
		 */
		public $core;

		/**
		 * The single instance of the class.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @var Alg_WC_SCC
		 */
		protected static $instance = null;

		/**
		 * Main Alg_WC_SCC Instance.
		 *
		 * Ensures only one instance of Alg_WC_SCC is loaded or can be loaded.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @static
		 *
		 * @return Alg_WC_SCC
		 */
		public static function instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Alg_WC_SCC Constructor.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @access public
		 */
		public function __construct() {
			// Check for active WooCommerce plugin.
			if ( ! function_exists( 'WC' ) ) {
				return;
			}

			// Set up localization.
			add_action( 'init', array( $this, 'localize' ) );

			// Declare compatibility with custom order tables for WooCommerce.
			add_action( 'before_woocommerce_init', array( $this, 'wc_declare_compatibility' ) );

			// Pro.
			if ( 'shipping-calculator-customizer-for-woocommerce-pro.php' === basename( ALG_WC_SCC_FILE ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'pro/class-alg-wc-scc-pro.php';
			}

			// Include required files.
			$this->includes();

			// Admin.
			if ( is_admin() ) {
				$this->admin();
			}
		}

		/**
		 * Localize.
		 *
		 * @version 1.2.0
		 * @since   1.2.0
		 */
		public function localize() {
			load_plugin_textdomain(
				'shipping-calculator-customizer-for-woocommerce',
				false,
				dirname( plugin_basename( ALG_WC_SCC_FILE ) ) . '/langs/'
			);
		}

		/**
		 * WC declare compatibility.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @see https://developer.woocommerce.com/docs/features/orders/high-performance-order-storage/recipe-book/
		 */
		public function wc_declare_compatibility() {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				$files = (
					defined( 'ALG_WC_SCC_FILE_FREE' ) ?
					array( ALG_WC_SCC_FILE, ALG_WC_SCC_FILE_FREE ) :
					array( ALG_WC_SCC_FILE )
				);
				foreach ( $files as $file ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
						'custom_order_tables',
						$file,
						true
					);
				}
			}
		}

		/**
		 * Include required core files used in admin and on the frontend.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function includes() {
			// Core.
			$this->core = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-scc-core.php';
		}

		/**
		 * Admin.
		 *
		 * @version 1.2.0
		 * @since   1.1.0
		 */
		public function admin() {
			// Action links.
			add_filter( 'plugin_action_links_' . plugin_basename( ALG_WC_SCC_FILE ), array( $this, 'action_links' ) );

			// Settings.
			add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_woocommerce_settings_tab' ) );

			// Version update.
			if ( get_option( 'alg_wc_shipping_calculator_version', '' ) !== $this->version ) {
				add_action( 'admin_init', array( $this, 'version_updated' ) );
			}
		}

		/**
		 * Show action links on the plugin screen.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 *
		 * @param mixed $links Plugin action links.
		 *
		 * @return array Modified plugin action links.
		 */
		public function action_links( $links ) {
			$custom_links = array();

			$custom_links[] = '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=alg_wc_shipping_calculator_customizer' ) . '">' .
				__( 'Settings', 'shipping-calculator-customizer-for-woocommerce' ) .
			'</a>';

			return array_merge( $custom_links, $links );
		}

		/**
		 * Add Shipping Calculator Customizer settings tab to WooCommerce settings.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param array $settings WooCommerce settings pages.
		 *
		 * @return array Modified WooCommerce settings pages.
		 */
		public function add_woocommerce_settings_tab( $settings ) {
			$settings[] = require_once plugin_dir_path( __FILE__ ) . 'settings/class-alg-wc-scc-settings.php';
			return $settings;
		}

		/**
		 * Version updated.
		 *
		 * @version 1.1.0
		 * @since   1.1.0
		 */
		public function version_updated() {
			update_option( 'alg_wc_shipping_calculator_version', $this->version );
		}

		/**
		 * Get the plugin url.
		 *
		 * @version 1.2.0
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_url() {
			return untrailingslashit( plugin_dir_url( ALG_WC_SCC_FILE ) );
		}

		/**
		 * Get the plugin path.
		 *
		 * @version 1.2.0
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_path() {
			return untrailingslashit( plugin_dir_path( ALG_WC_SCC_FILE ) );
		}
	}

endif;
