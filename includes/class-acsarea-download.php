<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Protected download: files are never reachable through a direct URL.
 * They go through here, where we check that the user is the owner.
 */
class ACSAREA_Download {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_download' ), 20 );
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The download link carries a nonce (checked below) and the owner of the file is verified.
	public static function maybe_download() {
		if ( empty( $_GET['acsarea_dl'] ) ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			$here = home_url( add_query_arg( null, null ) );
			wp_safe_redirect( ACSAREA_Plugin::login_url( $here ) );
			exit;
		}

		$item_id = absint( $_GET['acsarea_dl'] );
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'acsarea_dl_' . $item_id ) ) {
			wp_die( esc_html__( 'This download link has expired. Please go back, reload the page and try again.', 'acreative-private-document-area' ), esc_html__( 'Link expired', 'acreative-private-document-area' ), array( 'response' => 403 ) );
		}

		$item = ACSAREA_DB::get( $item_id );

		if ( ! $item || 'file' !== $item->type ) {
			wp_die( esc_html__( 'File not found.', 'acreative-private-document-area' ), esc_html__( 'Not found', 'acreative-private-document-area' ), array( 'response' => 404 ) );
		}

		$is_owner = (int) $item->user_id === get_current_user_id();
		if ( ! $is_owner && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this file.', 'acreative-private-document-area' ), esc_html__( 'Access denied', 'acreative-private-document-area' ), array( 'response' => 403 ) );
		}

		$path = ACSAREA_DB::file_path( $item );
		$real = realpath( $path );
		$base = realpath( ACSAREA_DB::base_dir() );

		if ( ! $real || ! $base || 0 !== strpos( $real, $base . DIRECTORY_SEPARATOR ) || ! is_file( $real ) ) {
			wp_die( esc_html__( 'File not available.', 'acreative-private-document-area' ), esc_html__( 'Not found', 'acreative-private-document-area' ), array( 'response' => 404 ) );
		}

		$inline_ok = array( 'application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );
		$mime      = $item->mime ? $item->mime : 'application/octet-stream';
		$inline    = ! empty( $_GET['acsarea_view'] ) && in_array( $mime, $inline_ok, true );
		$filename  = str_replace( array( '"', "\r", "\n" ), '', $item->name );

		nocache_headers();
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: ' . $mime );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . filesize( $real ) );
		header(
			'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) .
			'; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode( $item->name )
		);

		readfile( $real ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streams a private file to the browser.
		exit;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
}
