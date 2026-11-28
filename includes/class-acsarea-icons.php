<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SVG icons generated on the fly: one per file extension, plus the folder.
 */
class ACSAREA_Icons {

	private static function colors() {
		return array(
			'pdf'  => '#e5252a',
			'doc'  => '#2b579a',
			'docx' => '#2b579a',
			'odt'  => '#2b579a',
			'rtf'  => '#2b579a',
			'xls'  => '#217346',
			'xlsx' => '#217346',
			'csv'  => '#217346',
			'ods'  => '#217346',
			'ppt'  => '#d24726',
			'pptx' => '#d24726',
			'odp'  => '#d24726',
			'zip'  => '#7e57c2',
			'rar'  => '#7e57c2',
			'7z'   => '#7e57c2',
			'jpg'  => '#0e9aa7',
			'jpeg' => '#0e9aa7',
			'png'  => '#0e9aa7',
			'gif'  => '#0e9aa7',
			'webp' => '#0e9aa7',
			'svg'  => '#0e9aa7',
			'mp4'  => '#c2185b',
			'mov'  => '#c2185b',
			'avi'  => '#c2185b',
			'mp3'  => '#f59e0b',
			'wav'  => '#f59e0b',
			'txt'  => '#6b7280',
			'xml'  => '#475569',
			'dwg'  => '#0f766e',
			'dxf'  => '#0f766e',
		);
	}

	public static function file( $ext, $size = 56 ) {
		$ext    = strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $ext ) );
		$colors = self::colors();
		$color  = isset( $colors[ $ext ] ) ? $colors[ $ext ] : '#64748b';
		$label  = '' === $ext ? 'FILE' : strtoupper( substr( $ext, 0, 4 ) );
		$fsize  = strlen( $label ) > 3 ? '7.5' : '8.5';
		$size   = (int) $size;

		$svg  = '<svg class="arp-ico arp-ico-file" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">';
		$svg .= '<path d="M11 3h18l10 10v30a2 2 0 0 1-2 2H11a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" fill="#ffffff" stroke="' . $color . '" stroke-width="2" stroke-linejoin="round"/>';
		$svg .= '<path d="M29 3v8a2 2 0 0 0 2 2h8" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linejoin="round"/>';
		$svg .= '<rect x="4" y="26" width="32" height="13" rx="3" fill="' . $color . '"/>';
		$svg .= '<text x="20" y="35.5" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="' . $fsize . '" font-weight="700" fill="#ffffff">' . esc_html( $label ) . '</text>';
		$svg .= '</svg>';

		return $svg;
	}

	public static function folder( $size = 56 ) {
		$size = (int) $size;

		$svg  = '<svg class="arp-ico arp-ico-folder" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">';
		$svg .= '<path d="M4 11a3 3 0 0 1 3-3h11l4 5h19a3 3 0 0 1 3 3v22a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3z" fill="#f2a93b"/>';
		$svg .= '<path d="M4 19a3 3 0 0 1 3-3h34a3 3 0 0 1 3 3v18a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3z" fill="#fbc85a"/>';
		$svg .= '</svg>';

		return $svg;
	}

	public static function for_item( $item, $size = 56 ) {
		return 'folder' === $item->type ? self::folder( $size ) : self::file( $item->ext, $size );
	}
}
