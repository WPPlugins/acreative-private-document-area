<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin panel: users list, documents manager, settings, upgrade page.
 */
class ACSAREA_Admin {

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display parameters (page, search, pagination, notices); nothing is changed.

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'profile_link' ) );

		add_action( 'admin_post_acsarea_admin_upload', array( __CLASS__, 'do_upload' ) );
		add_action( 'admin_post_acsarea_admin_rename', array( __CLASS__, 'do_rename' ) );
		add_action( 'admin_post_acsarea_admin_delete', array( __CLASS__, 'do_delete' ) );
		add_action( 'admin_post_acsarea_prepare_pages', array( __CLASS__, 'do_prepare_pages' ) );
		add_action( 'admin_post_acsarea_create_pages', array( __CLASS__, 'do_create_pages' ) );
	}

	/* ---------- Menu and assets ---------- */

	public static function menu() {
		add_menu_page(
			__( 'Private Documents', 'acreative-private-document-area' ),
			__( 'Private Documents', 'acreative-private-document-area' ),
			'manage_options',
			'acsarea',
			array( __CLASS__, 'page_users' ),
			'dashicons-lock',
			58
		);
		add_submenu_page( 'acsarea', __( 'Users and documents', 'acreative-private-document-area' ), __( 'Users and documents', 'acreative-private-document-area' ), 'manage_options', 'acsarea', array( __CLASS__, 'page_users' ) );
		add_submenu_page( 'acsarea', __( 'Settings', 'acreative-private-document-area' ), __( 'Settings', 'acreative-private-document-area' ), 'manage_options', 'acsarea-settings', array( __CLASS__, 'page_settings' ) );
		add_submenu_page( 'acsarea', __( 'Upgrade to Pro', 'acreative-private-document-area' ), __( 'Upgrade to Pro', 'acreative-private-document-area' ), 'manage_options', 'acsarea-upgrade', array( __CLASS__, 'page_upgrade' ) );
	}

	public static function assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 0 === strpos( $page, 'acsarea' ) ) {
			wp_enqueue_style( 'acsarea-admin', ACSAREA_URL . 'assets/css/admin.css', array(), ACSAREA_VERSION );
		}
	}

	public static function profile_link( $user ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$url = self::manager_url( $user->ID );
		echo '<h2>' . esc_html__( 'Private Documents', 'acreative-private-document-area' ) . '</h2>';
		echo '<table class="form-table"><tr><th>' . esc_html__( 'Documents', 'acreative-private-document-area' ) . '</th><td>';
		echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Manage this user\'s documents', 'acreative-private-document-area' ) . '</a>';
		echo '</td></tr></table>';
	}

	/* ---------- Utilities ---------- */

	private static function manager_url( $uid, $folder = 0, $extra = array() ) {
		$args = array(
			'page'    => 'acsarea',
			'user_id' => (int) $uid,
		);
		if ( $folder ) {
			$args['folder'] = (int) $folder;
		}
		return add_query_arg( array_merge( $args, $extra ), admin_url( 'admin.php' ) );
	}

	private static function guard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'acreative-private-document-area' ), esc_html__( 'Access denied', 'acreative-private-document-area' ), array( 'response' => 403 ) );
		}
		check_admin_referer( 'acsarea_admin' );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce is verified in self::guard(), called first by every action.
	private static function posted_context() {
		$uid    = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$folder = 0; // The Lite version has no folders: every file stays at the top level.

		if ( ! $uid || ! get_userdata( $uid ) ) {
			wp_die( esc_html__( 'Invalid user.', 'acreative-private-document-area' ) );
		}

		return array( $uid, $folder );
	}

	private static function back( $uid, $folder, $notice, $extra = array() ) {
		$extra['acsarea_notice'] = $notice;
		wp_safe_redirect( self::manager_url( $uid, $folder, $extra ) );
		exit;
	}

	/* ---------- Actions ---------- */

	public static function do_upload() {
		self::guard();
		list( $uid, $folder ) = self::posted_context();

		if ( empty( $_FILES['acsarea_files'] ) || empty( $_FILES['acsarea_files']['name'][0] ) ) {
			self::back( $uid, $folder, 'err_nofile' );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		ACSAREA_DB::protect_dir();

		$files = $_FILES['acsarea_files']; // phpcs:ignore WordPress.Security
		$ok    = 0;
		$fail  = 0;
		$last  = '';

		$base_dir   = ACSAREA_DB::base_dir();
		$dir_filter = function ( $d ) use ( $uid, $base_dir ) {
			$base         = $base_dir;
			$d['path']    = $base . '/' . $uid;
			$d['url']     = '';
			$d['subdir']  = '/' . $uid;
			$d['basedir'] = $base;
			$d['baseurl'] = '';
			$d['error']   = false;
			return $d;
		};

		$random_name = function ( $dir, $name, $ext ) {
			return strtolower( wp_generate_password( 24, false, false ) ) . $ext;
		};

		$count = count( $files['name'] );

		for ( $i = 0; $i < $count; $i++ ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $files['error'][ $i ] ) {
				continue;
			}

			$file = array(
				'name'     => $files['name'][ $i ],
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);

			$mimes = apply_filters( 'acsarea_allowed_mimes', get_allowed_mime_types() );

			add_filter( 'upload_dir', $dir_filter );
			$res = wp_handle_upload(
				$file,
				array(
					'test_form'                => false,
					'unique_filename_callback' => $random_name,
					'mimes'                    => $mimes,
				)
			);
			remove_filter( 'upload_dir', $dir_filter );

			if ( isset( $res['error'] ) ) {
				$fail++;
				$last = $res['error'];
				continue;
			}

			$display = sanitize_text_field( wp_basename( $file['name'] ) );
			$ext     = strtolower( pathinfo( $display, PATHINFO_EXTENSION ) );

			ACSAREA_DB::add_file(
				$uid,
				$folder,
				$display,
				basename( $res['file'] ),
				$ext,
				isset( $res['type'] ) ? $res['type'] : '',
				filesize( $res['file'] )
			);

			$ok++;
		}

		$extra = array(
			'acsarea_ok'   => $ok,
			'acsarea_fail' => $fail,
		);
		if ( $last ) {
			$extra['acsarea_e'] = $last;
		}

		self::back( $uid, $folder, $ok ? 'upload_ok' : 'err_upload', $extra );
	}

	public static function do_rename() {
		self::guard();
		list( $uid, $folder ) = self::posted_context();

		$id   = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$item = ACSAREA_DB::get( $id );
		if ( ! $item || (int) $item->user_id !== $uid || 'file' !== $item->type ) {
			wp_die( esc_html__( 'Invalid item.', 'acreative-private-document-area' ) );
		}

		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			self::back( $uid, $folder, 'err_name' );
		}

		if ( 'file' === $item->type && '' === pathinfo( $name, PATHINFO_EXTENSION ) && $item->ext ) {
			$name .= '.' . $item->ext;
		}

		ACSAREA_DB::rename( $id, $name );
		self::back( $uid, $folder, 'rename_ok' );
	}

	public static function do_delete() {
		self::guard();
		list( $uid, $folder ) = self::posted_context();

		$id   = isset( $_POST['item_id'] ) ? absint( $_POST['item_id'] ) : 0;
		$item = ACSAREA_DB::get( $id );
		if ( ! $item || (int) $item->user_id !== $uid || 'file' !== $item->type ) {
			wp_die( esc_html__( 'Invalid item.', 'acreative-private-document-area' ) );
		}

		ACSAREA_DB::delete( $id );
		self::back( $uid, $folder, 'delete_ok' );
	}

	// phpcs:enable WordPress.Security.NonceVerification.Missing
	public static function do_create_pages() {
		self::guard();
		$n = ACSAREA_Plugin::create_missing_pages();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => 'acsarea-settings',
					'acsarea_notice' => 'pages_new',
					'acsarea_n'      => (int) $n,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function do_prepare_pages() {
		self::guard();
		ACSAREA_Elementor::prepare_pages();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => 'acsarea-settings',
					'acsarea_notice' => 'pages_ok',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/* ---------- Page: users and documents ---------- */

	public static function page_users() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap arp-a-wrap">';

		if ( ! empty( $_GET['user_id'] ) ) {
			self::render_manager( absint( $_GET['user_id'] ) );
		} else {
			self::render_user_list();
		}

		echo '</div>';
	}

	private static function render_user_list() {
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$per    = 20;

		$args = array(
			'number'  => $per,
			'paged'   => $paged,
			'orderby' => 'display_name',
			'order'   => 'ASC',
		);
		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name', 'user_nicename' );
		}

		$query = new WP_User_Query( $args );
		$users = $query->get_results();
		$total = (int) $query->get_total();
		?>
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Private Documents · Users and documents', 'acreative-private-document-area' ); ?></h1>
		<a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add user', 'acreative-private-document-area' ); ?></a>
		<hr class="wp-header-end">

		<form method="get" style="margin:14px 0;">
			<input type="hidden" name="page" value="acsarea">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by name, username or email', 'acreative-private-document-area' ); ?>">
			<button class="button"><?php esc_html_e( 'Search', 'acreative-private-document-area' ); ?></button>
		</form>

		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'User', 'acreative-private-document-area' ); ?></th>
					<th><?php esc_html_e( 'Email', 'acreative-private-document-area' ); ?></th>
					<th><?php esc_html_e( 'Role', 'acreative-private-document-area' ); ?></th>
					<th><?php esc_html_e( 'Documents', 'acreative-private-document-area' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( $users ) : ?>
				<?php foreach ( $users as $u ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $u->display_name ); ?></strong><br><span class="description"><?php echo esc_html( $u->user_login ); ?></span></td>
						<td><?php echo esc_html( $u->user_email ); ?></td>
						<td><?php echo esc_html( implode( ', ', array_map( 'translate_user_role', $u->roles ) ) ); ?></td>
						<td><?php echo (int) ACSAREA_DB::count_files( $u->ID ); ?></td>
						<td style="text-align:right;"><a class="button button-primary" href="<?php echo esc_url( self::manager_url( $u->ID ) ); ?>"><?php esc_html_e( 'Manage documents', 'acreative-private-document-area' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			<?php else : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No users found.', 'acreative-private-document-area' ); ?></td></tr>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $paged,
						'total'     => $pages,
						'prev_text' => '‹',
						'next_text' => '›',
					)
				)
			);
			echo '</div></div>';
		}
	}

	private static function admin_notice() {
		if ( empty( $_GET['acsarea_notice'] ) ) {
			return;
		}

		$n    = sanitize_key( wp_unslash( $_GET['acsarea_notice'] ) );
		$ok   = isset( $_GET['acsarea_ok'] ) ? absint( $_GET['acsarea_ok'] ) : 0;
		$fail = isset( $_GET['acsarea_fail'] ) ? absint( $_GET['acsarea_fail'] ) : 0;
		$err  = isset( $_GET['acsarea_e'] ) ? sanitize_text_field( wp_unslash( $_GET['acsarea_e'] ) ) : '';

		/* translators: %d: number of uploaded files */
		$upload_msg = sprintf( _n( '%d file uploaded', '%d files uploaded', $ok, 'acreative-private-document-area' ), $ok );
		if ( $fail ) {
			/* translators: %d: number of files that could not be uploaded */
			$upload_msg .= ' ' . sprintf( __( '(%d not uploaded)', 'acreative-private-document-area' ), $fail );
			if ( $err ) {
				$upload_msg .= ': ' . $err;
			}
		} else {
			$upload_msg .= '.';
		}

		$map = array(
			'rename_ok'  => array( 'success', __( 'Item renamed.', 'acreative-private-document-area' ) ),
			'delete_ok'  => array( 'success', __( 'Item deleted.', 'acreative-private-document-area' ) ),
			'err_name'   => array( 'error', __( 'Please enter a valid name.', 'acreative-private-document-area' ) ),
			'err_nofile' => array( 'error', __( 'Please select at least one file to upload.', 'acreative-private-document-area' ) ),
			'upload_ok'  => array( 'success', $upload_msg ),
			'err_upload' => array( 'error', __( 'Upload failed', 'acreative-private-document-area' ) . ( $err ? ': ' . $err : '.' ) ),
		);

		if ( isset( $map[ $n ] ) ) {
			printf(
				'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
				esc_attr( $map[ $n ][0] ),
				esc_html( $map[ $n ][1] )
			);
		}
	}

	private static function hidden_fields( $action, $uid, $folder ) {
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		echo '<input type="hidden" name="user_id" value="' . (int) $uid . '">';
		echo '<input type="hidden" name="folder" value="' . (int) $folder . '">';
		wp_nonce_field( 'acsarea_admin' );
	}

	private static function render_manager( $uid ) {
		$user = get_userdata( $uid );
		if ( ! $user ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'User not found.', 'acreative-private-document-area' ) . '</p></div>';
			return;
		}

		$fid      = 0;
		$items    = ACSAREA_DB::files( $uid );

		$no_file_text = __( 'No file selected', 'acreative-private-document-area' );
		/* translators: %d: number of selected files */
		$many_files_text = __( '%d files selected', 'acreative-private-document-area' );
		$action   = admin_url( 'admin-post.php' );
		$list_url = admin_url( 'admin.php?page=acsarea' );
		?>
		<h1 class="wp-heading-inline">
			<?php
			/* translators: %s: user display name */
			echo esc_html( sprintf( __( 'Documents of %s', 'acreative-private-document-area' ), $user->display_name ) );
			?>
		</h1>
		<a href="<?php echo esc_url( $list_url ); ?>" class="page-title-action"><?php esc_html_e( '← All users', 'acreative-private-document-area' ); ?></a>
		<hr class="wp-header-end">
		<p class="description">
			<?php
			echo esc_html( $user->user_email ) . ' · ';
			esc_html_e( 'username:', 'acreative-private-document-area' );
			echo ' <code>' . esc_html( $user->user_login ) . '</code>';
			?>
		</p>

		<?php self::admin_notice(); ?>

		<div class="arp-a-bar">
			<div class="arp-a-box">
				<h3><?php esc_html_e( 'Upload documents', 'acreative-private-document-area' ); ?></h3>
				<form method="post" action="<?php echo esc_url( $action ); ?>" enctype="multipart/form-data">
					<?php self::hidden_fields( 'acsarea_admin_upload', $uid, $fid ); ?>
					<label class="button" style="position:relative;display:inline-block;overflow:hidden;">
						<input type="file" name="acsarea_files[]" multiple required style="position:absolute;left:0;top:0;width:1px;height:1px;opacity:0;" data-none="<?php echo esc_attr( $no_file_text ); ?>" data-many="<?php echo esc_attr( $many_files_text ); ?>" onchange="var n=this.files.length;this.parentNode.nextElementSibling.textContent=n?(n===1?this.files[0].name:this.getAttribute('data-many').replace('%d',n)):this.getAttribute('data-none');">
						<?php esc_html_e( 'Choose files', 'acreative-private-document-area' ); ?>
					</label>
					<span class="description" style="margin:0 8px;"><?php echo esc_html( $no_file_text ); ?></span>
					<button class="button button-primary"><?php esc_html_e( 'Upload', 'acreative-private-document-area' ); ?></button>
				</form>
				<p class="arp-a-hint">
					<?php
					/* translators: %s: maximum upload size, e.g. 64 MB */
					echo esc_html( sprintf( __( 'Maximum size per file: %s. You can select several files at once.', 'acreative-private-document-area' ), size_format( wp_max_upload_size() ) ) );
					?>
				</p>
			</div>
		</div>

		<div class="arp-a-list">
			<?php if ( $items ) : ?>
				<?php foreach ( $items as $item ) : ?>
					<?php
					/* translators: 1: file size, 2: upload date */
					$meta = sprintf( __( '%1$s · uploaded on %2$s', 'acreative-private-document-area' ), size_format( (int) $item->size, 1 ), mysql2date( get_option( 'date_format' ), $item->created ) );
					?>
					<div class="arp-a-item">
						<div class="arp-a-ico"><?php echo ACSAREA_Icons::for_item( $item, 36 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						<div class="arp-a-info">
							<strong><?php echo esc_html( $item->name ); ?></strong>
							<span><?php echo esc_html( $meta ); ?></span>
						</div>
						<div class="arp-a-actions">
								<a href="<?php echo esc_url( add_query_arg( array( 'acsarea_dl' => (int) $item->id, '_wpnonce' => wp_create_nonce( 'acsarea_dl_' . (int) $item->id ) ), home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Download', 'acreative-private-document-area' ); ?></a>

							<details>
								<summary><?php esc_html_e( 'Rename', 'acreative-private-document-area' ); ?></summary>
								<form method="post" action="<?php echo esc_url( $action ); ?>">
									<?php self::hidden_fields( 'acsarea_admin_rename', $uid, $fid ); ?>
									<input type="hidden" name="item_id" value="<?php echo (int) $item->id; ?>">
									<input type="text" name="name" value="<?php echo esc_attr( $item->name ); ?>" required>
									<button class="button button-small"><?php esc_html_e( 'Save', 'acreative-private-document-area' ); ?></button>
								</form>
							</details>

							<form method="post" action="<?php echo esc_url( $action ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this file?', 'acreative-private-document-area' ) ); ?>');">
								<?php self::hidden_fields( 'acsarea_admin_delete', $uid, $fid ); ?>
								<input type="hidden" name="item_id" value="<?php echo (int) $item->id; ?>">
								<button class="button-link arp-a-del"><?php esc_html_e( 'Delete', 'acreative-private-document-area' ); ?></button>
							</form>
						</div>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="arp-a-empty"><?php esc_html_e( 'There are no documents yet. Upload some above.', 'acreative-private-document-area' ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ---------- Page: upgrade to Pro ---------- */

	public static function page_upgrade() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$rows = array(
			array( __( 'Registration, login, documents area and account pages and widgets', 'acreative-private-document-area' ), true, true ),
			array( __( 'File upload for each user, from the administrator', 'acreative-private-document-area' ), true, true ),
			array( __( 'Protected and private downloads', 'acreative-private-document-area' ), true, true ),
			array( __( 'Rename and delete files', 'acreative-private-document-area' ), true, true ),
			array( __( 'Basic Elementor widgets with some customization', 'acreative-private-document-area' ), true, true ),
			array( __( 'Folders and subfolders to organize documents', 'acreative-private-document-area' ), false, true ),
			array( __( 'Upload of whole folders with drag and drop', 'acreative-private-document-area' ), false, true ),
			array( __( 'Move files and folders with drag and drop', 'acreative-private-document-area' ), false, true ),
			array( __( 'Bulk actions (move or delete several items at once)', 'acreative-private-document-area' ), false, true ),
			array( __( 'Shared material: files that all registered users can download', 'acreative-private-document-area' ), false, true ),
			array( __( 'Automatic email to the user when you upload new documents', 'acreative-private-document-area' ), false, true ),
			array( __( 'Account deletion by the user', 'acreative-private-document-area' ), false, true ),
			array( __( 'Advanced Elementor styles (colors, fonts, borders, spacing)', 'acreative-private-document-area' ), false, true ),
			array( __( 'Updates and support', 'acreative-private-document-area' ), false, true ),
		);
		?>
		<div class="wrap arp-a-wrap">
			<h1><?php esc_html_e( 'Upgrade to ACreative Private Document Area Pro', 'acreative-private-document-area' ); ?></h1>
			<p style="max-width:760px;"><?php esc_html_e( 'The Pro version adds the tools to manage many documents and many users faster. Your documents and settings stay where they are when you switch to Pro.', 'acreative-private-document-area' ); ?></p>

			<table class="widefat striped" style="max-width:760px;margin:16px 0;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Feature', 'acreative-private-document-area' ); ?></th>
						<th style="width:90px;text-align:center;"><?php esc_html_e( 'Lite', 'acreative-private-document-area' ); ?></th>
						<th style="width:90px;text-align:center;"><?php esc_html_e( 'Pro', 'acreative-private-document-area' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td><?php echo esc_html( $r[0] ); ?></td>
							<td style="text-align:center;"><?php echo $r[1] ? '&#10003;' : '&mdash;'; ?></td>
							<td style="text-align:center;"><strong><?php echo $r[2] ? '&#10003;' : '&mdash;'; ?></strong></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p><a class="button button-primary button-hero" href="<?php echo esc_url( ACSAREA_UPGRADE_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Discover the Pro version', 'acreative-private-document-area' ); ?></a></p>
		</div>
		<?php
	}

	/* ---------- Page: settings ---------- */

	public static function register_settings() {
		register_setting(
			'acsarea_settings_group',
			'acsarea_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => ACSAREA_Plugin::defaults(),
			)
		);
	}

	public static function sanitize_settings( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$color = isset( $in['color_primary'] ) ? sanitize_hex_color( $in['color_primary'] ) : '';

		return array(
			'login_page'      => isset( $in['login_page'] ) ? absint( $in['login_page'] ) : 0,
			'area_page'       => isset( $in['area_page'] ) ? absint( $in['area_page'] ) : 0,
			'account_page'    => isset( $in['account_page'] ) ? absint( $in['account_page'] ) : 0,
			'register_page'   => isset( $in['register_page'] ) ? absint( $in['register_page'] ) : 0,
			'register_open'   => empty( $in['register_open'] ) ? 0 : 1,
			'register_login'  => empty( $in['register_login'] ) ? 0 : 1,
			'register_notify' => empty( $in['register_notify'] ) ? 0 : 1,
			'color_primary'   => $color ? $color : '#2563eb',
			'hide_admin_bar'  => empty( $in['hide_admin_bar'] ) ? 0 : 1,
			'block_admin'     => empty( $in['block_admin'] ) ? 0 : 1,
			'delete_data'     => empty( $in['delete_data'] ) ? 0 : 1,
		);
	}

	private static function page_select( $key, $value ) {
		$html = wp_dropdown_pages(
			array(
				'name'              => 'acsarea_settings[' . esc_attr( $key ) . ']',
				'selected'          => (int) $value,
				'show_option_none'  => esc_html__( '— Select a page —', 'acreative-private-document-area' ),
				'option_none_value' => 0,
				'echo'              => 0,
			)
		);
		echo wp_kses(
			$html,
			array(
				'select' => array(
					'name'  => array(),
					'id'    => array(),
					'class' => array(),
				),
				'option' => array(
					'value'    => array(),
					'class'    => array(),
					'selected' => array(),
				),
			)
		);
	}

	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = ACSAREA_Plugin::settings();
		$kses = array(
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'code'   => array(),
		);
		$notice = isset( $_GET['acsarea_notice'] ) ? sanitize_key( wp_unslash( $_GET['acsarea_notice'] ) ) : '';
		$new_n  = isset( $_GET['acsarea_n'] ) ? absint( $_GET['acsarea_n'] ) : 0;
		?>
		<div class="wrap arp-a-wrap">
			<h1><?php esc_html_e( 'Private Documents · Settings', 'acreative-private-document-area' ); ?></h1>

			<?php if ( 'pages_new' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					if ( $new_n ) {
						/* translators: %d: number of pages created */
						echo esc_html( sprintf( __( 'Pages created: %d.', 'acreative-private-document-area' ), $new_n ) );
					} else {
						esc_html_e( 'No pages to create: they are all already there.', 'acreative-private-document-area' );
					}
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( 'pages_ok' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The pages are ready: you can now open them with Elementor.', 'acreative-private-document-area' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'acsarea_settings_group' ); ?>

				<h2 class="title"><?php esc_html_e( 'Pages', 'acreative-private-document-area' ); ?></h2>
				<p><?php echo wp_kses( __( 'On first activation the plugin automatically creates the login, private area, account and registration pages. You can change here which page is used. If a page is missing, the <strong>Create missing pages</strong> button at the bottom of this screen creates it again.', 'acreative-private-document-area' ), $kses ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Login page', 'acreative-private-document-area' ); ?></th>
						<td><?php self::page_select( 'login_page', $s['login_page'] ); ?> <p class="description"><?php esc_html_e( 'Shortcode:', 'acreative-private-document-area' ); ?> <span class="arp-a-code">[acsarea_login]</span></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Private area page', 'acreative-private-document-area' ); ?></th>
						<td><?php self::page_select( 'area_page', $s['area_page'] ); ?> <p class="description"><?php esc_html_e( 'Shortcode:', 'acreative-private-document-area' ); ?> <span class="arp-a-code">[acsarea_area]</span></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'User account page', 'acreative-private-document-area' ); ?></th>
						<td><?php self::page_select( 'account_page', $s['account_page'] ); ?> <p class="description"><?php esc_html_e( 'Shortcode:', 'acreative-private-document-area' ); ?> <span class="arp-a-code">[acsarea_account]</span></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Registration page', 'acreative-private-document-area' ); ?></th>
						<td><?php self::page_select( 'register_page', $s['register_page'] ); ?> <p class="description"><?php esc_html_e( 'Shortcode:', 'acreative-private-document-area' ); ?> <span class="arp-a-code">[acsarea_register]</span> · <?php esc_html_e( 'Turn it on below, in “Registration”.', 'acreative-private-document-area' ); ?></p></td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Appearance', 'acreative-private-document-area' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Primary color', 'acreative-private-document-area' ); ?></th>
						<td>
							<input type="color" name="acsarea_settings[color_primary]" value="<?php echo esc_attr( $s['color_primary'] ); ?>">
							<p class="description"><?php esc_html_e( 'Used for buttons, links and active boxes.', 'acreative-private-document-area' ); ?></p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Behavior', 'acreative-private-document-area' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Admin bar', 'acreative-private-document-area' ); ?></th>
						<td><label><input type="checkbox" name="acsarea_settings[hide_admin_bar]" value="1" <?php checked( $s['hide_admin_bar'], 1 ); ?>> <?php esc_html_e( 'Hide the WordPress bar for users who are not editors or administrators', 'acreative-private-document-area' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Backend access', 'acreative-private-document-area' ); ?></th>
						<td><label><input type="checkbox" name="acsarea_settings[block_admin]" value="1" <?php checked( $s['block_admin'], 1 ); ?>> <?php esc_html_e( 'Prevent regular users from entering /wp-admin (they are sent back to the private area)', 'acreative-private-document-area' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Data on uninstall', 'acreative-private-document-area' ); ?></th>
						<td><label><input type="checkbox" name="acsarea_settings[delete_data]" value="1" <?php checked( ! empty( $s['delete_data'] ), true ); ?>> <?php esc_html_e( 'Delete all plugin data (documents and settings) when the plugin is deleted from the Plugins screen. This cannot be undone.', 'acreative-private-document-area' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Registration', 'acreative-private-document-area' ); ?></th>
						<td>
							<label><input type="checkbox" name="acsarea_settings[register_open]" value="1" <?php checked( ! empty( $s['register_open'] ), true ); ?>> <?php esc_html_e( 'Allow visitors to sign up by themselves (accounts with the “Subscriber” role)', 'acreative-private-document-area' ); ?></label><br>
							<label><input type="checkbox" name="acsarea_settings[register_login]" value="1" <?php checked( ! empty( $s['register_login'] ), true ); ?>> <?php esc_html_e( 'After signing up, log the user in and take them straight to their area', 'acreative-private-document-area' ); ?></label><br>
							<label><input type="checkbox" name="acsarea_settings[register_notify]" value="1" <?php checked( ! empty( $s['register_notify'] ), true ); ?>> <?php esc_html_e( 'Email me when a new user signs up', 'acreative-private-document-area' ); ?></label>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Upgrade to Pro', 'acreative-private-document-area' ); ?></h2>
			<p>
				<?php esc_html_e( 'Folders and subfolders, whole-folder uploads, shared material for all users, bulk actions, automatic emails and much more.', 'acreative-private-document-area' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=acsarea-upgrade' ) ); ?>"><?php esc_html_e( 'See what the Pro version includes', 'acreative-private-document-area' ); ?></a>.
			</p>

			<hr>
			<h2>Elementor</h2>
			<p><?php echo wp_kses( __( 'In the Elementor panel you will find the <strong>ACreative Private Document Area</strong> category with four widgets: <em>Login</em>, <em>User registration</em>, <em>Documents area</em> and <em>User account</em>. Each one has its own style settings.', 'acreative-private-document-area' ), $kses ); ?></p>
			<p><?php echo wp_kses( __( 'You can choose how to work: <strong>(1)</strong> let the plugin create ready-made pages with the widget inside, or <strong>(2)</strong> create nothing and add the widgets yourself to any page of the site, dragging them from Elementor. In the second case remember to choose above, in the “Pages” section, which pages you used.<br><br><strong>Create missing pages</strong>: creates only the pages that do not exist yet (login, area, account, registration) and leaves the others untouched.<br><strong>Prepare pages for Elementor</strong>: <strong>warning</strong>, it replaces the content of the pages selected above with the matching widget; you only need it if a page does not open with Elementor.', 'acreative-private-document-area' ), $kses ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'The content of the selected pages will be replaced with the widgets. Continue?', 'acreative-private-document-area' ) ); ?>');">
				<input type="hidden" name="action" value="acsarea_prepare_pages">
				<?php wp_nonce_field( 'acsarea_admin' ); ?>
				<button class="button"><?php esc_html_e( 'Prepare pages for Elementor', 'acreative-private-document-area' ); ?></button>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px;">
				<input type="hidden" name="action" value="acsarea_create_pages">
				<?php wp_nonce_field( 'acsarea_admin' ); ?>
				<button class="button button-primary"><?php esc_html_e( 'Create missing pages', 'acreative-private-document-area' ); ?></button>
			</form>

			<hr>
			<h2><?php esc_html_e( 'File security', 'acreative-private-document-area' ); ?></h2>
			<p><?php echo wp_kses( sprintf( /* translators: %s: server path of the private folder */ __( 'Documents are stored in %s with random names and can only be downloaded through the plugin, which checks that the file belongs to the logged-in user.', 'acreative-private-document-area' ), '<code>' . esc_html( ACSAREA_DB::base_dir() ) . '</code>' ), $kses ); ?></p>
			<p><?php echo wp_kses( __( 'If your server uses <strong>Nginx</strong> (and not Apache), ask your hosting provider to block direct access to <code>/wp-content/uploads/acsarea-private/</code>.', 'acreative-private-document-area' ), $kses ); ?></p>
		</div>
		<?php
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}
