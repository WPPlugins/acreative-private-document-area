<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend shortcodes and form handling: [acsarea_login] [acsarea_area] [acsarea_account] [acsarea_register]
 */
class ACSAREA_Frontend {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display parameters (messages, redirect target); nothing is changed.

	public static function init() {
		add_shortcode( 'acsarea_login', array( __CLASS__, 'sc_login' ) );
		add_shortcode( 'acsarea_area', array( __CLASS__, 'sc_area' ) );
		add_shortcode( 'acsarea_account', array( __CLASS__, 'sc_account' ) );

		add_action( 'admin_post_nopriv_acsarea_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_acsarea_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_acsarea_account', array( __CLASS__, 'handle_account' ) );

		add_shortcode( 'acsarea_register', array( __CLASS__, 'sc_register' ) );
		add_action( 'admin_post_nopriv_acsarea_register', array( __CLASS__, 'handle_register' ) );
		add_action( 'admin_post_acsarea_register', array( __CLASS__, 'handle_register' ) );
	}

	/* ---------- Utilities ---------- */

	public static function is_builder() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$p = \Elementor\Plugin::$instance;
		return ( isset( $p->editor ) && $p->editor->is_edit_mode() )
			|| ( isset( $p->preview ) && $p->preview->is_preview_mode() );
	}

	private static function current_url() {
		$id = get_queried_object_id();
		return $id ? get_permalink( $id ) : home_url( '/' );
	}

	private static function messages() {
		return array(
			'login' => array( 'error', __( 'Incorrect username or password.', 'acreative-private-document-area' ) ),
			'empty' => array( 'error', __( 'Please enter your username and password.', 'acreative-private-document-area' ) ),
			'email_invalid' => array( 'error', __( 'The email address is not valid.', 'acreative-private-document-area' ) ),
			'email_used' => array( 'error', __( 'This email address is already used by another account.', 'acreative-private-document-area' ) ),
			'pwd_wrong' => array( 'error', __( 'The current password is incorrect.', 'acreative-private-document-area' ) ),
			'pwd_mismatch' => array( 'error', __( 'The two new passwords do not match.', 'acreative-private-document-area' ) ),
			'pwd_short' => array( 'error', __( 'The new password must be at least 8 characters long.', 'acreative-private-document-area' ) ),
			'generic' => array( 'error', __( 'Something went wrong. Please try again.', 'acreative-private-document-area' ) ),
			'nonce' => array( 'error', __( 'Your session has expired. Please reload the page and try again.', 'acreative-private-document-area' ) ),
			'account_ok' => array( 'success', __( 'Your details have been updated.', 'acreative-private-document-area' ) ),
			'pwd_ok' => array( 'success', __( 'Your password has been updated.', 'acreative-private-document-area' ) ),
			'loggedout' => array( 'success', __( 'You have been logged out.', 'acreative-private-document-area' ) ),
			'reg_ok' => array( 'success', __( 'Registration complete! You can now log in with your credentials.', 'acreative-private-document-area' ) ),
			'reg_closed' => array( 'error', __( 'Registration is currently not available.', 'acreative-private-document-area' ) ),
			'reg_empty' => array( 'error', __( 'Please fill in all required fields.', 'acreative-private-document-area' ) ),
			'reg_user_invalid' => array( 'error', __( 'The username is not valid: use only letters, numbers and the symbols . _ - @', 'acreative-private-document-area' ) ),
			'reg_user_used' => array( 'error', __( 'This username is already taken. Please choose another one.', 'acreative-private-document-area' ) ),
			'reg_privacy' => array( 'error', __( 'You must accept the privacy policy to register.', 'acreative-private-document-area' ) ),
			'reg_limit' => array( 'error', __( 'Too many attempts in a short time. Please try again later.', 'acreative-private-document-area' ) ),
		);
	}

	private static function notice() {
		if ( empty( $_GET['acsarea_msg'] ) ) {
			return '';
		}
		$key  = sanitize_key( wp_unslash( $_GET['acsarea_msg'] ) );
		$msgs = self::messages();
		if ( ! isset( $msgs[ $key ] ) ) {
			return '';
		}
		list( $type, $text ) = $msgs[ $key ];
		return '<div class="arp-notice arp-notice-' . esc_attr( $type ) . '" role="alert">' . esc_html( $text ) . '</div>';
	}

	private static function login_required() {
		$url  = ACSAREA_Plugin::login_url( self::current_url() );
		$html = '<div class="arp arp-gate"><div class="arp-card">';
		$html .= '<h2 class="arp-title">' . esc_html__( 'Private area', 'acreative-private-document-area' ) . '</h2>';
		$html .= '<p class="arp-sub">' . esc_html__( 'To view this content you need to log in with your credentials.', 'acreative-private-document-area' ) . '</p>';
		$html .= '<a class="arp-btn" href="' . esc_url( $url ) . '">' . esc_html__( 'Log in', 'acreative-private-document-area' ) . '</a>';
		$html .= '</div></div>';
		return $html;
	}

	private static function fmt_size( $bytes ) {
		return $bytes ? size_format( (int) $bytes, 1 ) : '';
	}

	/* ---------- [acsarea_login] ---------- */

	public static function sc_login( $atts ) {
		ACSAREA_Plugin::enqueue_assets();
		$a = shortcode_atts(
			array(
				'title'    => __( 'Log in', 'acreative-private-document-area' ),
				'subtitle' => __( 'Enter your credentials to access your private area.', 'acreative-private-document-area' ),
				'button'   => __( 'Log in', 'acreative-private-document-area' ),
				'redirect' => '',
			),
			$atts,
			'acsarea_login'
		);

		$builder = self::is_builder();

		if ( is_user_logged_in() && ! $builder ) {
			$user = wp_get_current_user();
			$area = ACSAREA_Plugin::page_url( 'area' );
			$html = '<div class="arp arp-login"><div class="arp-card">';
			$html .= '<h2 class="arp-title">' . esc_html__( 'You are already logged in', 'acreative-private-document-area' ) . '</h2>';
			/* translators: %s: user display name */
			$html .= '<p class="arp-sub">' . sprintf( wp_kses( __( 'You are logged in as <strong>%s</strong>.', 'acreative-private-document-area' ), array( 'strong' => array() ) ), esc_html( $user->display_name ) ) . '</p>';
			if ( $area ) {
				$html .= '<a class="arp-btn" href="' . esc_url( $area ) . '">' . esc_html__( 'Go to your area', 'acreative-private-document-area' ) . '</a> ';
			}
			$html .= '<a class="arp-btn arp-btn-ghost" href="' . esc_url( wp_logout_url() ) . '">' . esc_html__( 'Log out', 'acreative-private-document-area' ) . '</a>';
			$html .= '</div></div>';
			return $html;
		}

		$redirect = $a['redirect'];
		if ( ! $redirect && ! empty( $_GET['redirect_to'] ) ) {
			$redirect = esc_url_raw( wp_unslash( $_GET['redirect_to'] ) );
		}
		$redirect = wp_validate_redirect( esc_url_raw( $redirect ), '' );

		ob_start();
		?>
		<div class="arp arp-login">
			<div class="arp-card">
				<h2 class="arp-title"><?php echo esc_html( $a['title'] ); ?></h2>
				<?php if ( $a['subtitle'] ) : ?>
					<p class="arp-sub"><?php echo esc_html( $a['subtitle'] ); ?></p>
				<?php endif; ?>

				<?php echo self::notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

				<form class="arp-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="acsarea_login">
					<?php wp_nonce_field( 'acsarea_login', 'acsarea_nonce' ); ?>
					<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect ); ?>">
					<input type="hidden" name="acsarea_back" value="<?php echo esc_attr( self::current_url() ); ?>">

					<div class="arp-field">
						<label for="arp-log"><?php esc_html_e( 'Username or email', 'acreative-private-document-area' ); ?></label>
						<input type="text" id="arp-log" name="log" autocomplete="username" required>
					</div>

					<div class="arp-field">
						<label for="arp-pwd"><?php esc_html_e( 'Password', 'acreative-private-document-area' ); ?></label>
						<div class="arp-pass">
							<input type="password" id="arp-pwd" name="pwd" autocomplete="current-password" required>
							<button type="button" class="arp-eye" data-arp-toggle="arp-pwd" aria-label="<?php esc_attr_e( 'Show or hide the password', 'acreative-private-document-area' ); ?>">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
							</button>
						</div>
					</div>

					<div class="arp-row">
						<label class="arp-check"><input type="checkbox" name="rememberme" value="forever"> <?php esc_html_e( 'Remember me', 'acreative-private-document-area' ); ?></label>
						<a class="arp-link" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot your password?', 'acreative-private-document-area' ); ?></a>
					</div>

					<button type="submit" class="arp-btn arp-btn-block"><?php echo esc_html( $a['button'] ); ?></button>

					<?php $acsarea_s = ACSAREA_Plugin::settings(); ?>
					<?php if ( ! empty( $acsarea_s['register_open'] ) && ACSAREA_Plugin::page_url( 'register' ) ) : ?>
						<p style="text-align:center;margin:14px 0 0;font-size:14px;"><?php esc_html_e( 'Don\'t have an account?', 'acreative-private-document-area' ); ?> <a class="arp-link" href="<?php echo esc_url( ACSAREA_Plugin::page_url( 'register' ) ); ?>"><?php esc_html_e( 'Sign up', 'acreative-private-document-area' ); ?></a></p>
					<?php endif; ?>
				</form>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function handle_login() {
		$back = '';
		if ( ! empty( $_POST['acsarea_back'] ) ) {
			$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['acsarea_back'] ) ), '' );
		}
		if ( ! $back ) {
			$back = ACSAREA_Plugin::page_url( 'login' );
		}
		if ( ! $back ) {
			$back = home_url( '/' );
		}
		$back = remove_query_arg( array( 'acsarea_msg' ), $back );

		$nonce = isset( $_POST['acsarea_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['acsarea_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'acsarea_login' ) ) {
			wp_safe_redirect( add_query_arg( 'acsarea_msg', 'nonce', $back ) );
			exit;
		}

		$log = isset( $_POST['log'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['log'] ) ) ) : '';
		$pwd = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords must not be altered.

		$redirect_to = '';
		if ( ! empty( $_POST['redirect_to'] ) ) {
			$redirect_to = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' );
		}

		if ( '' === $log || '' === $pwd ) {
			wp_safe_redirect( add_query_arg( 'acsarea_msg', 'empty', $back ) );
			exit;
		}

		$user = wp_signon(
			array(
				'user_login'    => $log,
				'user_password' => $pwd,
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);

		if ( is_wp_error( $user ) ) {
			wp_safe_redirect( add_query_arg( 'acsarea_msg', 'login', $back ) );
			exit;
		}

		if ( ! $redirect_to ) {
			if ( user_can( $user, 'edit_posts' ) ) {
				$redirect_to = admin_url();
			} else {
				$area        = ACSAREA_Plugin::page_url( 'area' );
				$redirect_to = $area ? $area : home_url( '/' );
			}
		}

		wp_safe_redirect( $redirect_to );
		exit;
	}

	/* ---------- [acsarea_area] ---------- */

	private static function demo_items() {
		$mk = function ( $type, $name, $ext = '', $size = 0 ) {
			return (object) array(
				'id'        => 0,
				'user_id'   => 0,
				'parent_id' => 0,
				'type'      => $type,
				'name'      => $name,
				'ext'       => $ext,
				'mime'      => '',
				'size'      => $size,
				'created'   => current_time( 'mysql' ),
			);
		};

		return array(
			$mk( 'file', 'Service-agreement.pdf', 'pdf', 482000 ),
			$mk( 'file', 'Quote.docx', 'docx', 92000 ),
			$mk( 'file', 'Sales-report.xlsx', 'xlsx', 210000 ),
			$mk( 'file', 'Presentation.pptx', 'pptx', 3400000 ),
			$mk( 'file', 'Site-photo.jpg', 'jpg', 1800000 ),
			$mk( 'file', 'Archive.zip', 'zip', 9100000 ),
		);
	}

	public static function sc_area( $atts ) {
		ACSAREA_Plugin::enqueue_assets();
		$a = shortcode_atts(
			array(
				'title'   => __( 'My documents', 'acreative-private-document-area' ),
				'view'    => 'grid',
				'search'  => 'yes',
				'logout'  => 'yes',
				'account' => 'yes',
			),
			$atts,
			'acsarea_area'
		);

		$builder = self::is_builder();

		if ( ! is_user_logged_in() && ! $builder ) {
			return self::login_required();
		}

		$user = wp_get_current_user();
		$uid  = (int) $user->ID;
		$view = 'list' === $a['view'] ? 'list' : 'grid';

		$demo  = false;
		$items = $uid ? ACSAREA_DB::files( $uid ) : array();
		if ( $builder && ! $items ) {
			$items = self::demo_items();
			$demo  = true;
		}

		$account_url = ACSAREA_Plugin::page_url( 'account' );
		$view_types  = array( 'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp' );

		ob_start();
		?>
		<div class="arp arp-area" data-view="<?php echo esc_attr( $view ); ?>">

			<header class="arp-head">
				<div class="arp-head-text">
					<h2 class="arp-title"><?php echo esc_html( $a['title'] ); ?></h2>
					<p class="arp-sub">
						<?php
						/* translators: %s: user first name or display name */
						printf( wp_kses( __( 'Hello <strong>%s</strong>, here are the documents reserved for you.', 'acreative-private-document-area' ), array( 'strong' => array() ) ), esc_html( $user->first_name ? $user->first_name : $user->display_name ) );
						?>
					</p>
				</div>
				<div class="arp-head-actions">
					<?php if ( 'yes' === $a['account'] && $account_url ) : ?>
						<a class="arp-btn arp-btn-ghost arp-btn-sm" href="<?php echo esc_url( $account_url ); ?>"><?php esc_html_e( 'My account', 'acreative-private-document-area' ); ?></a>
					<?php endif; ?>
					<?php if ( 'yes' === $a['logout'] ) : ?>
						<a class="arp-btn arp-btn-ghost arp-btn-sm" href="<?php echo esc_url( wp_logout_url() ); ?>"><?php esc_html_e( 'Log out', 'acreative-private-document-area' ); ?></a>
					<?php endif; ?>
				</div>
			</header>

			<div class="arp-toolbar">
				<nav class="arp-crumbs">
					<span class="arp-current"><?php esc_html_e( 'Documents', 'acreative-private-document-area' ); ?></span>
				</nav>

				<div class="arp-tools">
					<?php if ( 'yes' === $a['search'] ) : ?>
						<div class="arp-search">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
							<input type="search" placeholder="<?php esc_attr_e( 'Search documents…', 'acreative-private-document-area' ); ?>" aria-label="<?php esc_attr_e( 'Search', 'acreative-private-document-area' ); ?>">
						</div>
					<?php endif; ?>
					<div class="arp-viewswitch" role="group" aria-label="<?php esc_attr_e( 'View', 'acreative-private-document-area' ); ?>">
						<button type="button" class="<?php echo 'grid' === $view ? 'is-active' : ''; ?>" data-arp-view="grid" aria-label="<?php esc_attr_e( 'Grid view', 'acreative-private-document-area' ); ?>">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
						</button>
						<button type="button" class="<?php echo 'list' === $view ? 'is-active' : ''; ?>" data-arp-view="list" aria-label="<?php esc_attr_e( 'List view', 'acreative-private-document-area' ); ?>">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="3" y="4" width="18" height="3" rx="1.5"/><rect x="3" y="10.5" width="18" height="3" rx="1.5"/><rect x="3" y="17" width="18" height="3" rx="1.5"/></svg>
						</button>
					</div>
				</div>
			</div>

			<?php if ( $items ) : ?>
				<div class="arp-items">
					<?php foreach ( $items as $item ) : ?>
						<?php
						$dl       = add_query_arg(
							array(
								'acsarea_dl' => (int) $item->id,
								'_wpnonce'   => wp_create_nonce( 'acsarea_dl_' . (int) $item->id ),
							),
							home_url( '/' )
						);
						$openable = in_array( strtolower( $item->ext ), $view_types, true );
						$href     = $demo ? '#' : ( $openable ? add_query_arg( 'acsarea_view', 1, $dl ) : $dl );
						$meta     = trim( self::fmt_size( $item->size ) . ' · ' . mysql2date( get_option( 'date_format' ), $item->created ), ' ·' );
						?>
						<div class="arp-item is-file" data-name="<?php echo esc_attr( mb_strtolower( $item->name ) ); ?>">
							<a class="arp-item-main" href="<?php echo esc_url( $href ); ?>"<?php echo ( ! $demo && $openable ) ? ' target="_blank" rel="noopener"' : ''; ?>>
								<span class="arp-item-icon"><?php echo ACSAREA_Icons::for_item( $item, 56 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<span class="arp-item-text">
									<span class="arp-name"><?php echo esc_html( $item->name ); ?></span>
									<span class="arp-meta"><?php echo esc_html( $meta ); ?></span>
								</span>
							</a>
								<a class="arp-item-dl" href="<?php echo esc_url( $demo ? '#' : $dl ); ?>" aria-label="<?php /* translators: %s: file name */ echo esc_attr( sprintf( __( 'Download %s', 'acreative-private-document-area' ), $item->name ) ); ?>" title="<?php esc_attr_e( 'Download', 'acreative-private-document-area' ); ?>">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
								</a>
						</div>
					<?php endforeach; ?>
				</div>
				<p class="arp-nomatch" hidden><?php esc_html_e( 'No documents match your search.', 'acreative-private-document-area' ); ?></p>
			<?php else : ?>
				<div class="arp-empty">
					<?php echo ACSAREA_Icons::file( '', 72 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p><?php esc_html_e( 'There are no documents for you yet.', 'acreative-private-document-area' ); ?></p>
				</div>
			<?php endif; ?>

		</div>
		<?php
		return ob_get_clean();
	}

	/* ---------- [acsarea_register] ---------- */

	public static function sc_register( $atts ) {
		ACSAREA_Plugin::enqueue_assets();
		$a = shortcode_atts(
			array(
				'title'    => __( 'Create your account', 'acreative-private-document-area' ),
				'subtitle' => __( 'Fill in the fields to sign up and access your private area.', 'acreative-private-document-area' ),
				'button'   => __( 'Sign up', 'acreative-private-document-area' ),
				'names'    => 'yes',
				'privacy'  => 'yes',
			),
			$atts,
			'acsarea_register'
		);

		$builder = self::is_builder();
		$s       = ACSAREA_Plugin::settings();

		if ( is_user_logged_in() && ! $builder ) {
			$user  = wp_get_current_user();
			$area  = ACSAREA_Plugin::page_url( 'area' );
			$html  = '<div class="arp arp-login arp-register"><div class="arp-card">';
			$html .= '<h2 class="arp-title">' . esc_html__( 'You are already registered', 'acreative-private-document-area' ) . '</h2>';
			/* translators: %s: user display name */
			$html .= '<p class="arp-sub">' . sprintf( wp_kses( __( 'You are logged in as <strong>%s</strong>.', 'acreative-private-document-area' ), array( 'strong' => array() ) ), esc_html( $user->display_name ) ) . '</p>';
			if ( $area ) {
				$html .= '<a class="arp-btn" href="' . esc_url( $area ) . '">' . esc_html__( 'Go to your area', 'acreative-private-document-area' ) . '</a>';
			}
			$html .= '</div></div>';
			return $html;
		}

		if ( empty( $s['register_open'] ) && ! $builder ) {
			$html  = '<div class="arp arp-login arp-register"><div class="arp-card">';
			$html .= '<h2 class="arp-title">' . esc_html__( 'Registration not available', 'acreative-private-document-area' ) . '</h2>';
			$html .= '<p class="arp-sub">' . esc_html__( 'Registration is currently closed. If you already have an account you can log in, otherwise please contact the administrator.', 'acreative-private-document-area' ) . '</p>';
			$html .= '<a class="arp-btn" href="' . esc_url( ACSAREA_Plugin::login_url() ) . '">' . esc_html__( 'Log in', 'acreative-private-document-area' ) . '</a>';
			$html .= '</div></div>';
			return $html;
		}

		$privacy_url = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';

		ob_start();
		?>
		<div class="arp arp-login arp-register">
			<div class="arp-card">
				<h2 class="arp-title"><?php echo esc_html( $a['title'] ); ?></h2>
				<?php if ( $a['subtitle'] ) : ?>
					<p class="arp-sub"><?php echo esc_html( $a['subtitle'] ); ?></p>
				<?php endif; ?>

				<?php echo self::notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

				<form class="arp-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="acsarea_register">
					<input type="hidden" name="acsarea_back" value="<?php echo esc_attr( self::current_url() ); ?>">
					<input type="hidden" name="reg_privacy_req" value="<?php echo 'yes' === $a['privacy'] ? '1' : '0'; ?>">
					<?php wp_nonce_field( 'acsarea_register', 'acsarea_nonce' ); ?>

					<div style="position:absolute;left:-9999px;" aria-hidden="true">
						<label><?php esc_html_e( 'Leave this field empty', 'acreative-private-document-area' ); ?> <input type="text" name="acsarea_website" tabindex="-1" autocomplete="off"></label>
					</div>

					<?php if ( 'yes' === $a['names'] ) : ?>
						<div class="arp-field">
							<label for="arp-reg-first"><?php esc_html_e( 'First name', 'acreative-private-document-area' ); ?></label>
							<input type="text" id="arp-reg-first" name="reg_first" autocomplete="given-name">
						</div>
						<div class="arp-field">
							<label for="arp-reg-last"><?php esc_html_e( 'Last name', 'acreative-private-document-area' ); ?></label>
							<input type="text" id="arp-reg-last" name="reg_last" autocomplete="family-name">
						</div>
					<?php endif; ?>

					<div class="arp-field">
						<label for="arp-reg-user"><?php esc_html_e( 'Username', 'acreative-private-document-area' ); ?></label>
						<input type="text" id="arp-reg-user" name="reg_user" autocomplete="username" required>
					</div>

					<div class="arp-field">
						<label for="arp-reg-email"><?php esc_html_e( 'Email', 'acreative-private-document-area' ); ?></label>
						<input type="email" id="arp-reg-email" name="reg_email" autocomplete="email" required>
					</div>

					<div class="arp-field">
						<label for="arp-reg-pwd"><?php esc_html_e( 'Password (at least 8 characters)', 'acreative-private-document-area' ); ?></label>
						<div class="arp-pass">
							<input type="password" id="arp-reg-pwd" name="reg_pass" autocomplete="new-password" minlength="8" required>
							<button type="button" class="arp-eye" data-arp-toggle="arp-reg-pwd" aria-label="<?php esc_attr_e( 'Show or hide the password', 'acreative-private-document-area' ); ?>">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
							</button>
						</div>
					</div>

					<div class="arp-field">
						<label for="arp-reg-pwd2"><?php esc_html_e( 'Repeat password', 'acreative-private-document-area' ); ?></label>
						<div class="arp-pass">
							<input type="password" id="arp-reg-pwd2" name="reg_pass2" autocomplete="new-password" minlength="8" required>
							<button type="button" class="arp-eye" data-arp-toggle="arp-reg-pwd2" aria-label="<?php esc_attr_e( 'Show or hide the password', 'acreative-private-document-area' ); ?>">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
							</button>
						</div>
					</div>

					<?php if ( 'yes' === $a['privacy'] ) : ?>
						<label class="arp-check">
							<input type="checkbox" name="reg_privacy" value="1" required>
							<?php if ( $privacy_url ) : ?>
								<?php
								printf(
									/* translators: %s: link to the privacy policy page */
									esc_html__( 'I have read and accept the %s', 'acreative-private-document-area' ),
									'<a class="arp-link" href="' . esc_url( $privacy_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'privacy policy', 'acreative-private-document-area' ) . '</a>'
								);
								?>
							<?php else : ?>
								<?php esc_html_e( 'I have read and accept the privacy policy', 'acreative-private-document-area' ); ?>
							<?php endif; ?>
						</label>
					<?php endif; ?>

					<button type="submit" class="arp-btn arp-btn-block"><?php echo esc_html( $a['button'] ); ?></button>

					<p style="text-align:center;margin:14px 0 0;font-size:14px;"><?php esc_html_e( 'Already have an account?', 'acreative-private-document-area' ); ?> <a class="arp-link" href="<?php echo esc_url( ACSAREA_Plugin::login_url() ); ?>"><?php esc_html_e( 'Log in', 'acreative-private-document-area' ); ?></a></p>
				</form>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function handle_register() {
		$back = '';
		if ( ! empty( $_POST['acsarea_back'] ) ) {
			$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['acsarea_back'] ) ), '' );
		}
		if ( ! $back ) {
			$back = ACSAREA_Plugin::page_url( 'register' );
		}
		if ( ! $back ) {
			$back = home_url( '/' );
		}
		$back = remove_query_arg( array( 'acsarea_msg' ), $back );

		$go = function ( $code ) use ( $back ) {
			wp_safe_redirect( add_query_arg( 'acsarea_msg', $code, $back ) );
			exit;
		};

		if ( is_user_logged_in() ) {
			$area = ACSAREA_Plugin::page_url( 'area' );
			wp_safe_redirect( $area ? $area : home_url( '/' ) );
			exit;
		}

		$s = ACSAREA_Plugin::settings();
		if ( empty( $s['register_open'] ) ) {
			$go( 'reg_closed' );
		}

		$nonce = isset( $_POST['acsarea_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['acsarea_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'acsarea_register' ) || ! empty( $_POST['acsarea_website'] ) ) {
			$go( 'generic' );
		}

		// Rate limit: at most 8 attempts per hour for each IP address.
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$tkey  = 'acsarea_reg_' . md5( $ip );
		$tries = (int) get_transient( $tkey );
		if ( $tries >= 8 ) {
			$go( 'reg_limit' );
		}
		set_transient( $tkey, $tries + 1, HOUR_IN_SECONDS );

		$login = isset( $_POST['reg_user'] ) ? trim( (string) wp_unslash( $_POST['reg_user'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated right below with sanitize_user() and validate_username().
		$email = isset( $_POST['reg_email'] ) ? sanitize_email( wp_unslash( $_POST['reg_email'] ) ) : '';
		$pass  = isset( $_POST['reg_pass'] ) ? (string) wp_unslash( $_POST['reg_pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords must not be altered.
		$pass2 = isset( $_POST['reg_pass2'] ) ? (string) wp_unslash( $_POST['reg_pass2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords must not be altered.
		$first = isset( $_POST['reg_first'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_first'] ) ) : '';
		$last  = isset( $_POST['reg_last'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_last'] ) ) : '';

		if ( '' === $login || '' === $email || '' === $pass ) {
			$go( 'reg_empty' );
		}
		if ( sanitize_user( $login, true ) !== $login || ! validate_username( $login ) ) {
			$go( 'reg_user_invalid' );
		}
		if ( username_exists( $login ) ) {
			$go( 'reg_user_used' );
		}
		if ( ! is_email( $email ) ) {
			$go( 'email_invalid' );
		}
		if ( email_exists( $email ) ) {
			$go( 'email_used' );
		}
		if ( strlen( $pass ) < 8 ) {
			$go( 'pwd_short' );
		}
		if ( $pass !== $pass2 ) {
			$go( 'pwd_mismatch' );
		}
		if ( ! empty( $_POST['reg_privacy_req'] ) && empty( $_POST['reg_privacy'] ) ) {
			$go( 'reg_privacy' );
		}

		$display = trim( $first . ' ' . $last );

		$uid = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $pass,
				'first_name'   => $first,
				'last_name'    => $last,
				'display_name' => '' !== $display ? $display : $login,
				'role'         => 'subscriber',
			)
		);

		if ( is_wp_error( $uid ) ) {
			$go( 'generic' );
		}

		do_action( 'acsarea_user_registered', (int) $uid );

		if ( ! empty( $s['register_notify'] ) ) {
			wp_new_user_notification( $uid, null, 'admin' );
		}

		if ( ! empty( $s['register_login'] ) ) {
			wp_set_current_user( $uid );
			wp_set_auth_cookie( $uid );
			$area = ACSAREA_Plugin::page_url( 'area' );
			wp_safe_redirect( $area ? $area : home_url( '/' ) );
			exit;
		}

		$login_page = ACSAREA_Plugin::page_url( 'login' );
		wp_safe_redirect( add_query_arg( 'acsarea_msg', 'reg_ok', $login_page ? $login_page : $back ) );
		exit;
	}

	/* ---------- [acsarea_account] ---------- */

	public static function sc_account( $atts ) {
		return self::sc_account_base( $atts );
	}

	public static function sc_account_base( $atts ) {
		ACSAREA_Plugin::enqueue_assets();
		$a = shortcode_atts(
			array(
				'title'    => __( 'My account', 'acreative-private-document-area' ),
				'subtitle' => __( 'Manage your personal details and password.', 'acreative-private-document-area' ),
			),
			$atts,
			'acsarea_account'
		);

		$builder = self::is_builder();

		if ( ! is_user_logged_in() && ! $builder ) {
			return self::login_required();
		}

		$user = wp_get_current_user();
		$area = ACSAREA_Plugin::page_url( 'area' );

		ob_start();
		?>
		<div class="arp arp-account">
			<div class="arp-card arp-card-wide">
				<div class="arp-head">
					<div class="arp-head-text">
						<h2 class="arp-title"><?php echo esc_html( $a['title'] ); ?></h2>
						<?php if ( $a['subtitle'] ) : ?>
							<p class="arp-sub"><?php echo esc_html( $a['subtitle'] ); ?></p>
						<?php endif; ?>
					</div>
					<div class="arp-head-actions">
						<?php if ( $area ) : ?>
							<a class="arp-btn arp-btn-ghost arp-btn-sm" href="<?php echo esc_url( $area ); ?>"><?php esc_html_e( 'My documents', 'acreative-private-document-area' ); ?></a>
						<?php endif; ?>
						<a class="arp-btn arp-btn-ghost arp-btn-sm" href="<?php echo esc_url( wp_logout_url() ); ?>"><?php esc_html_e( 'Log out', 'acreative-private-document-area' ); ?></a>
					</div>
				</div>

				<?php echo self::notice(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

				<form class="arp-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="acsarea_account">
					<input type="hidden" name="acsarea_back" value="<?php echo esc_attr( remove_query_arg( 'acsarea_msg', self::current_url() ) ); ?>">
					<?php wp_nonce_field( 'acsarea_account', 'acsarea_nonce' ); ?>

					<h3 class="arp-section"><?php esc_html_e( 'Personal details', 'acreative-private-document-area' ); ?></h3>

					<div class="arp-grid-2">
						<div class="arp-field">
							<label for="arp-first"><?php esc_html_e( 'First name', 'acreative-private-document-area' ); ?></label>
							<input type="text" id="arp-first" name="first_name" value="<?php echo esc_attr( $user->first_name ); ?>" autocomplete="given-name">
						</div>
						<div class="arp-field">
							<label for="arp-last"><?php esc_html_e( 'Last name', 'acreative-private-document-area' ); ?></label>
							<input type="text" id="arp-last" name="last_name" value="<?php echo esc_attr( $user->last_name ); ?>" autocomplete="family-name">
						</div>
						<div class="arp-field">
							<label for="arp-user"><?php esc_html_e( 'Username', 'acreative-private-document-area' ); ?></label>
							<input type="text" id="arp-user" value="<?php echo esc_attr( $user->user_login ); ?>" disabled>
						</div>
						<div class="arp-field">
							<label for="arp-email"><?php esc_html_e( 'Email', 'acreative-private-document-area' ); ?></label>
							<input type="email" id="arp-email" name="user_email" value="<?php echo esc_attr( $user->user_email ); ?>" autocomplete="email" required>
						</div>
					</div>

					<h3 class="arp-section"><?php esc_html_e( 'Change password', 'acreative-private-document-area' ); ?></h3>
					<p class="arp-hint"><?php esc_html_e( 'Leave these fields empty if you do not want to change your password.', 'acreative-private-document-area' ); ?></p>

					<div class="arp-grid-2">
						<div class="arp-field arp-span-2">
							<label for="arp-cur"><?php esc_html_e( 'Current password', 'acreative-private-document-area' ); ?></label>
							<input type="password" id="arp-cur" name="cur_pass" autocomplete="current-password">
						</div>
						<div class="arp-field">
							<label for="arp-new"><?php esc_html_e( 'New password', 'acreative-private-document-area' ); ?></label>
							<input type="password" id="arp-new" name="new_pass" autocomplete="new-password" minlength="8">
						</div>
						<div class="arp-field">
							<label for="arp-conf"><?php esc_html_e( 'Confirm new password', 'acreative-private-document-area' ); ?></label>
							<input type="password" id="arp-conf" name="conf_pass" autocomplete="new-password" minlength="8">
						</div>
					</div>

					<button type="submit" class="arp-btn"><?php esc_html_e( 'Save changes', 'acreative-private-document-area' ); ?></button>
				</form>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function handle_account() {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'You need to log in.', 'acreative-private-document-area' ), esc_html__( 'Access denied', 'acreative-private-document-area' ), array( 'response' => 403 ) );
		}
		check_admin_referer( 'acsarea_account', 'acsarea_nonce' );

		$back = '';
		if ( ! empty( $_POST['acsarea_back'] ) ) {
			$back = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['acsarea_back'] ) ), '' );
		}
		if ( ! $back ) {
			$back = ACSAREA_Plugin::page_url( 'account' );
		}
		if ( ! $back ) {
			$back = home_url( '/' );
		}

		$fail = function ( $code ) use ( $back ) {
			wp_safe_redirect( add_query_arg( 'acsarea_msg', $code, $back ) );
			exit;
		};

		$user  = wp_get_current_user();
		$first = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$email = isset( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';

		$cur  = isset( $_POST['cur_pass'] ) ? (string) wp_unslash( $_POST['cur_pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords must not be altered.
		$new  = isset( $_POST['new_pass'] ) ? (string) wp_unslash( $_POST['new_pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords must not be altered.
		$conf = isset( $_POST['conf_pass'] ) ? (string) wp_unslash( $_POST['conf_pass'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Passwords must not be altered.

		$data = array(
			'ID'         => $user->ID,
			'first_name' => $first,
			'last_name'  => $last,
		);

		$display = trim( $first . ' ' . $last );
		if ( '' !== $display ) {
			$data['display_name'] = $display;
		}

		if ( $email !== $user->user_email ) {
			if ( ! is_email( $email ) ) {
				$fail( 'email_invalid' );
			}
			$owner = email_exists( $email );
			if ( $owner && (int) $owner !== (int) $user->ID ) {
				$fail( 'email_used' );
			}
			$data['user_email'] = $email;
		}

		$change_pwd = ( '' !== $new || '' !== $conf );
		if ( $change_pwd ) {
			if ( ! wp_check_password( $cur, $user->user_pass, $user->ID ) ) {
				$fail( 'pwd_wrong' );
			}
			if ( $new !== $conf ) {
				$fail( 'pwd_mismatch' );
			}
			if ( strlen( $new ) < 8 ) {
				$fail( 'pwd_short' );
			}
		}

		$result = wp_update_user( $data );
		if ( is_wp_error( $result ) ) {
			$fail( 'generic' );
		}

		if ( $change_pwd ) {
			wp_set_password( $new, $user->ID );
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, true );
			$fail( 'pwd_ok' );
		}

		$fail( 'account_ok' );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}
