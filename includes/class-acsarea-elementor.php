<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor integration: category, widgets and page preparation.
 * This file does NOT use Elementor classes directly, so it is safe
 * even if Elementor is not installed.
 */
class ACSAREA_Elementor {

	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
	}

	public static function register_category( $manager ) {
		$manager->add_category(
			'acsarea',
			array(
				'title' => __( 'ACreative Private Document Area', 'acreative-private-document-area' ),
				'icon'  => 'eicon-lock-user',
			)
		);
	}

	public static function register_widgets( $widgets_manager ) {
		$dir     = ACSAREA_PATH . 'includes/widgets/';
		$widgets = array(
			'class-acsarea-widget-login.php'    => 'ACSAREA_Widget_Login',
			'class-acsarea-widget-area.php'     => 'ACSAREA_Widget_Area',
			'class-acsarea-widget-account.php'  => 'ACSAREA_Widget_Account',
			'class-acsarea-widget-register.php' => 'ACSAREA_Widget_Register',
		);

		// Each widget is loaded only if its file exists, so a missing file can never break the site.
		foreach ( $widgets as $file => $class ) {
			if ( file_exists( $dir . $file ) ) {
				require_once $dir . $file;
			}
			if ( class_exists( $class, false ) ) {
				$widgets_manager->register( new $class() );
			}
		}
	}

	/* ---------- Page preparation ---------- */

	private static function uid() {
		return substr( md5( uniqid( '', true ) ), 0, 7 );
	}

	private static function map() {
		return array(
			'login'    => array( 'acsarea_login', '[acsarea_login]' ),
			'area'     => array( 'acsarea_area', '[acsarea_area]' ),
			'account'  => array( 'acsarea_account', '[acsarea_account]' ),
			'register' => array( 'acsarea_register', '[acsarea_register]' ),
		);
	}

	/**
	 * Makes a page editable with Elementor, with the widget already inserted.
	 * The classic content (shortcode) stays as a fallback if Elementor is deactivated.
	 */
	public static function prepare_page( $post_id, $key ) {
		$map = self::map();
		if ( ! $post_id || ! isset( $map[ $key ] ) || ! get_post( $post_id ) ) {
			return false;
		}

		list( $widget, $shortcode ) = $map[ $key ];

		$data = array(
			array(
				'id'       => self::uid(),
				'elType'   => 'section',
				'settings' => array(),
				'elements' => array(
					array(
						'id'       => self::uid(),
						'elType'   => 'column',
						'settings' => array( '_column_size' => 100 ),
						'elements' => array(
							array(
								'id'         => self::uid(),
								'elType'     => 'widget',
								'settings'   => array(),
								'elements'   => array(),
								'widgetType' => $widget,
							),
						),
						'isInner'  => false,
					),
				),
				'isInner'  => false,
			),
		);

		wp_update_post(
			array(
				'ID'           => (int) $post_id,
				'post_content' => $shortcode,
			)
		);

		update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $post_id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.25.0' );
		update_post_meta( $post_id, '_wp_page_template', 'elementor_header_footer' );

		return true;
	}

	public static function prepare_pages() {
		$s = ACSAREA_Plugin::settings();

		foreach ( array_keys( self::map() ) as $key ) {
			self::prepare_page( (int) $s[ $key . '_page' ], $key );
		}

		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}
}
