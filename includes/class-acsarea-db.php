<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data access: files of each user (custom table).
 */
class ACSAREA_DB {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'acsarea_items';
	}

	/* ---------- Private storage ---------- */

	public static function base_dir() {
		if ( defined( 'ACSAREA_PRIVATE_DIR' ) && ACSAREA_PRIVATE_DIR ) {
			return untrailingslashit( ACSAREA_PRIVATE_DIR );
		}
		$u = wp_upload_dir();
		return $u['basedir'] . '/acsarea-private';
	}

	public static function protect_dir() {
		$dir = self::base_dir();
		wp_mkdir_p( $dir );

		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			$rules  = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n";
			$rules .= "<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";
			file_put_contents( $htaccess, $rules );
		}

		$index = $dir . '/index.php';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}
	}

	public static function file_path( $item ) {
		return self::base_dir() . '/' . (int) $item->user_id . '/' . basename( $item->file_name );
	}

	/* ---------- Installation ---------- */

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$table   = self::table();

		$sql = "CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
			type varchar(10) NOT NULL DEFAULT 'file',
			name varchar(255) NOT NULL,
			file_name varchar(255) NOT NULL DEFAULT '',
			ext varchar(20) NOT NULL DEFAULT '',
			mime varchar(100) NOT NULL DEFAULT '',
			size bigint(20) unsigned NOT NULL DEFAULT 0,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_parent (user_id,parent_id)
		) $charset;";

		dbDelta( $sql );
		update_option( 'acsarea_db_version', ACSAREA_VERSION );
	}

	/* ---------- Reading ---------- */

	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table of the plugin.
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), (int) $id )
		);
	}

	/**
	 * All the files of a user, sorted by name.
	 * The Lite version has no folders: every file of the user is listed.
	 */
	public static function files( $user_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table of the plugin.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE user_id = %d AND type = 'file' ORDER BY name ASC",
				self::table(),
				(int) $user_id
			)
		);
	}

	public static function count_files( $user_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table of the plugin.
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE user_id = %d AND type = 'file'", self::table(), (int) $user_id )
		);
	}

	/* ---------- Writing ---------- */

	private static function clean_name( $name ) {
		$name = sanitize_text_field( $name );
		return mb_substr( $name, 0, 200 );
	}

	public static function add_file( $user_id, $parent_id, $name, $file_name, $ext, $mime, $size ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table of the plugin.
		$wpdb->insert(
			self::table(),
			array(
				'user_id'   => (int) $user_id,
				'parent_id' => (int) $parent_id,
				'type'      => 'file',
				'name'      => self::clean_name( $name ),
				'file_name' => $file_name,
				'ext'       => mb_substr( strtolower( $ext ), 0, 20 ),
				'mime'      => mb_substr( $mime, 0, 100 ),
				'size'      => (int) $size,
				'created'   => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	public static function rename( $id, $name ) {
		global $wpdb;
		$name = self::clean_name( $name );
		if ( '' === $name ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table of the plugin.
		return false !== $wpdb->update( self::table(), array( 'name' => $name ), array( 'id' => (int) $id ), array( '%s' ), array( '%d' ) );
	}

	public static function delete( $id ) {
		global $wpdb;
		$item = self::get( $id );
		if ( ! $item ) {
			return;
		}

		if ( 'file' === $item->type ) {
			$path = self::file_path( $item );
			if ( is_file( $path ) ) {
				wp_delete_file( $path );
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table of the plugin.
		$wpdb->delete( self::table(), array( 'id' => (int) $item->id ), array( '%d' ) );
	}

	public static function delete_user_data( $user_id ) {
		global $wpdb;
		$user_id = (int) $user_id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table of the plugin.
		$wpdb->delete( self::table(), array( 'user_id' => $user_id ), array( '%d' ) );
		self::rrmdir( self::base_dir() . '/' . $user_id );
	}

	private static function rrmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;
		if ( $wp_filesystem ) {
			$wp_filesystem->delete( $dir, true );
		}
	}
}
