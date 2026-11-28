<?php
/**
 * Plugin Name: ACreative Private Document Area
 * Description: Private areas for each user, with documents that only their owner can download. Registration, login, documents and account pages ready to be customized with Elementor.
 * Version: 1.0.0
 * Author: A-Creative Studio
 * Author URI: https://a-creativestudio.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: acreative-private-document-area
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'ACSAREA_VERSION' ) || class_exists( 'ACSAREA_Plugin', false ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p>' . wp_kses(
				__( '<strong>ACreative Private Document Area</strong> was not loaded because another version of the plugin (ACreative Private Document Area Pro) is already active. Please deactivate one of them.', 'acreative-private-document-area' ),
				array( 'strong' => array() )
			) . '</p></div>';
		}
	);
	return;
}

define( 'ACSAREA_LITE', true );
define( 'ACSAREA_VERSION', '1.0.0' );
define( 'ACSAREA_FILE', __FILE__ );
define( 'ACSAREA_PATH', plugin_dir_path( __FILE__ ) );
define( 'ACSAREA_URL', plugin_dir_url( __FILE__ ) );
define( 'ACSAREA_UPGRADE_URL', 'https://a-creativestudio.com/area-riservata-pro/' );

require_once ACSAREA_PATH . 'includes/class-acsarea-db.php';
require_once ACSAREA_PATH . 'includes/class-acsarea-icons.php';
require_once ACSAREA_PATH . 'includes/class-acsarea-download.php';
require_once ACSAREA_PATH . 'includes/class-acsarea-frontend.php';
require_once ACSAREA_PATH . 'includes/class-acsarea-admin.php';
require_once ACSAREA_PATH . 'includes/class-acsarea-elementor.php';

if ( ! class_exists( 'ACSAREA_Plugin', false ) ) {

class ACSAREA_Plugin {

	public static function init() {
		load_plugin_textdomain( 'acreative-private-document-area', false, dirname( plugin_basename( ACSAREA_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Bundled Italian translation.

		if ( get_option( 'acsarea_db_version' ) !== ACSAREA_VERSION ) {
			ACSAREA_DB::install();
			ACSAREA_DB::protect_dir();
		}

		ACSAREA_Frontend::init();
		ACSAREA_Download::init();
		ACSAREA_Elementor::init();

		if ( is_admin() ) {
			ACSAREA_Admin::init();
		}

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'no_cache_private_pages' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'noindex_private_pages' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'maybe_hide_admin_bar' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_block_admin' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_filter( 'logout_redirect', array( __CLASS__, 'logout_redirect' ), 10, 3 );
		add_action( 'delete_user', array( 'ACSAREA_DB', 'delete_user_data' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ACSAREA_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/* ---------- Plugins list links ---------- */

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=acsarea-settings' ) ) . '">' . esc_html__( 'Settings', 'acreative-private-document-area' ) . '</a>' );
		$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=acsarea-upgrade' ) ) . '" style="font-weight:600;">' . esc_html__( 'Upgrade to Pro', 'acreative-private-document-area' ) . '</a>';
		return $links;
	}

	/* ---------- Settings ---------- */

	public static function defaults() {
		return array(
			'login_page'      => 0,
			'area_page'       => 0,
			'account_page'    => 0,
			'register_page'   => 0,
			'register_open'   => 0,
			'register_login'  => 0,
			'register_notify' => 1,
			'color_primary'   => '#2563eb',
			'hide_admin_bar'  => 1,
			'block_admin'     => 1,
			'delete_data'     => 0,
		);
	}

	public static function settings() {
		$saved = get_option( 'acsarea_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	public static function page_url( $key ) {
		$s  = self::settings();
		$id = (int) $s[ $key . '_page' ];
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return get_permalink( $id );
		}
		return '';
	}

	public static function login_url( $redirect = '' ) {
		$url = self::page_url( 'login' );
		if ( ! $url ) {
			return wp_login_url( $redirect );
		}
		if ( $redirect ) {
			$url = add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url );
		}
		return $url;
	}

	private static function is_private_page() {
		if ( ! is_singular() ) {
			return false;
		}
		$s  = self::settings();
		$id = get_queried_object_id();
		return $id && in_array( $id, array( (int) $s['login_page'], (int) $s['area_page'], (int) $s['account_page'], (int) $s['register_page'] ), true );
	}

	/* ---------- Pages ---------- */

	/**
	 * Pages the plugin can create: title, shortcode, slug.
	 * Titles and slugs are translatable.
	 */
	private static function pages_map() {
		return array(
			'login'    => array(
				__( 'Log in', 'acreative-private-document-area' ),
				'[acsarea_login]',
				_x( 'login', 'page slug', 'acreative-private-document-area' ),
			),
			'area'     => array(
				__( 'Private Area', 'acreative-private-document-area' ),
				'[acsarea_area]',
				_x( 'private-area', 'page slug', 'acreative-private-document-area' ),
			),
			'account'  => array(
				__( 'My account', 'acreative-private-document-area' ),
				'[acsarea_account]',
				_x( 'my-account', 'page slug', 'acreative-private-document-area' ),
			),
			'register' => array(
				__( 'Sign up', 'acreative-private-document-area' ),
				'[acsarea_register]',
				_x( 'sign-up', 'page slug', 'acreative-private-document-area' ),
			),
		);
	}

	/**
	 * Creates only the missing pages (login, area, account, registration).
	 * Existing pages are left untouched. Returns how many pages were created.
	 */
	public static function create_missing_pages() {
		return self::create_pages( array( 'login', 'area', 'account', 'register' ) );
	}

	private static function create_pages( $keys ) {
		$s   = self::settings();
		$map = self::pages_map();
		$n   = 0;

		foreach ( $keys as $key ) {
			if ( ! isset( $map[ $key ] ) ) {
				continue;
			}
			$page = $map[ $key ];
			$id   = (int) $s[ $key . '_page' ];
			if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
				continue;
			}
			$new = wp_insert_post(
				array(
					'post_title'   => $page[0],
					'post_content' => $page[1],
					'post_name'    => $page[2],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( $new && ! is_wp_error( $new ) ) {
				$s[ $key . '_page' ] = $new;
				ACSAREA_Elementor::prepare_page( $new, $key );
				$n++;
			}
		}

		update_option( 'acsarea_settings', $s );
		return $n;
	}

	/* ---------- Activation ---------- */

	public static function activate() {
		load_plugin_textdomain( 'acreative-private-document-area', false, dirname( plugin_basename( ACSAREA_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Bundled Italian translation.

		ACSAREA_DB::install();
		ACSAREA_DB::protect_dir();

		// The registration page is created too, but it shows a "not available" message until registration is turned on in the settings.
		self::create_pages( array( 'login', 'area', 'account', 'register' ) );
	}

	/* ---------- Frontend ---------- */

	/** Loads styles and scripts only on pages that use the plugin (the widgets and shortcodes also load them on their own). */
	public static function maybe_enqueue_assets() {
		if ( ! is_singular() ) {
			return;
		}
		$id = get_queried_object_id();
		if ( ! $id ) {
			return;
		}

		$s     = self::settings();
		$pages = array( (int) $s['login_page'], (int) $s['area_page'], (int) $s['account_page'], (int) $s['register_page'] );
		$use   = in_array( (int) $id, $pages, true );

		if ( ! $use ) {
			$post = get_post( $id );
			if ( $post ) {
				foreach ( array( 'acsarea_login', 'acsarea_area', 'acsarea_account', 'acsarea_register' ) as $code ) {
					if ( has_shortcode( $post->post_content, $code ) ) {
						$use = true;
						break;
					}
				}
			}
		}
		if ( ! $use ) {
			$data = get_post_meta( $id, '_elementor_data', true );
			$use  = is_string( $data ) && false !== strpos( $data, 'acsarea_' );
		}

		if ( $use ) {
			self::enqueue_assets();
		}
	}

	public static function enqueue_assets() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;
		$s = self::settings();
		wp_enqueue_style( 'acsarea-frontend', ACSAREA_URL . 'assets/css/frontend.css', array(), ACSAREA_VERSION );
		$color = sanitize_hex_color( $s['color_primary'] );
		if ( $color ) {
			wp_add_inline_style( 'acsarea-frontend', '.arp{--arp-primary:' . $color . ';}' );
		}
		wp_enqueue_script( 'acsarea-frontend', ACSAREA_URL . 'assets/js/frontend.js', array(), ACSAREA_VERSION, true );
	}

	public static function no_cache_private_pages() {
		if ( self::is_private_page() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard constant recognized by caching plugins.
			}
			nocache_headers();
		}
	}

	public static function noindex_private_pages( $robots ) {
		if ( self::is_private_page() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	public static function maybe_hide_admin_bar( $show ) {
		$s = self::settings();
		if ( ! empty( $s['hide_admin_bar'] ) && is_user_logged_in() && ! current_user_can( 'edit_posts' ) ) {
			return false;
		}
		return $show;
	}

	public static function maybe_block_admin() {
		global $pagenow;
		$s = self::settings();
		if ( empty( $s['block_admin'] ) || ! is_user_logged_in() ) {
			return;
		}
		if ( wp_doing_ajax() || 'admin-post.php' === $pagenow || current_user_can( 'edit_posts' ) ) {
			return;
		}
		$target = self::page_url( 'area' );
		wp_safe_redirect( $target ? $target : home_url( '/' ) );
		exit;
	}

	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( $user instanceof WP_User && ! user_can( $user, 'edit_posts' ) ) {
			$target = self::page_url( 'area' );
			if ( $target ) {
				return $target;
			}
		}
		return $redirect_to;
	}

	public static function logout_redirect( $redirect_to, $requested, $user ) {
		$login = self::page_url( 'login' );
		if ( $login && empty( $requested ) ) {
			return add_query_arg( 'acsarea_msg', 'loggedout', $login );
		}
		return $redirect_to;
	}
}

} // end if class_exists

register_activation_hook( __FILE__, array( 'ACSAREA_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'ACSAREA_Plugin', 'init' ) );
