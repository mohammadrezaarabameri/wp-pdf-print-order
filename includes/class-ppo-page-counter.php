<?php
/**
 * Page count detection for uploaded documents.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detects the number of pages of a PDF or Word document without external binaries.
 */
class PPO_Page_Counter {

	/**
	 * Counts the pages of a file, returning 0 when detection is not possible.
	 *
	 * @param string $path      Absolute file path.
	 * @param string $extension Lowercase file extension.
	 * @return int
	 */
	public static function count( $path, $extension ) {
		if ( ! is_readable( $path ) ) {
			return 0;
		}

		switch ( $extension ) {
			case 'pdf':
				return self::count_pdf( $path );
			case 'docx':
				return self::count_docx( $path );
			default:
				return 0;
		}
	}

	/**
	 * Counts PDF pages using the page tree count first and page objects as a fallback.
	 *
	 * @param string $path Absolute file path.
	 * @return int
	 */
	private static function count_pdf( $path ) {
		$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $content ) {
			return 0;
		}

		$tree_count = 0;
		if ( preg_match_all( '/\/Type\s*\/Pages\b[^>]*?\/Count\s+(\d+)/s', $content, $matches ) ) {
			$tree_count = max( array_map( 'intval', $matches[1] ) );
		}
		if ( ! $tree_count && preg_match_all( '/\/Count\s+(\d+)/', $content, $matches ) ) {
			$tree_count = max( array_map( 'intval', $matches[1] ) );
		}

		$object_count = preg_match_all( '/\/Type\s*\/Page(?![sR\w])/', $content, $ignored );

		if ( $object_count > 0 && $tree_count > 0 ) {
			return min( $object_count, $tree_count );
		}

		return max( $object_count, $tree_count );
	}

	/**
	 * Reads the page count that Word stores in the docx metadata.
	 *
	 * @param string $path Absolute file path.
	 * @return int
	 */
	private static function count_docx( $path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return 0;
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return 0;
		}

		$pages = 0;
		$xml   = $zip->getFromName( 'docProps/app.xml' );
		if ( is_string( $xml ) && preg_match( '/<Pages>(\d+)<\/Pages>/', $xml, $matches ) ) {
			$pages = (int) $matches[1];
		}
		$zip->close();

		return $pages;
	}
}
