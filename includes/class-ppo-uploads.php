<?php
/**
 * Upload handling and protected storage for customer documents.
 *
 * @package pdf-print-order
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores uploaded documents outside the media library and hands out short lived tokens.
 */
class PPO_Uploads {

	const DIR            = 'ppo-uploads';
	const TOKEN_PREFIX   = 'ppo_file_';
	const TOKEN_LIFETIME = DAY_IN_SECONDS;

	/**
	 * Allowed extensions mapped to their mime types.
	 *
	 * @return array
	 */
	public static function allowed_types() {
		return array(
			'pdf'  => 'application/pdf',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		);
	}

	/**
	 * Absolute path of the private upload directory.
	 *
	 * @return string
	 */
	public static function dir() {
		$uploads = wp_get_upload_dir();

		return trailingslashit( $uploads['basedir'] ) . self::DIR;
	}

	/**
	 * Creates the upload directory and blocks direct listing/serving where possible.
	 *
	 * @return bool True when the directory exists and is writable.
	 */
	public static function ensure_dir() {
		$dir = self::dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}

		$htaccess = trailingslashit( $dir ) . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			file_put_contents( $htaccess, "Options -Indexes\n<FilesMatch \"\\.(pdf|doc|docx)$\">\n\tRequire all denied\n</FilesMatch>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		$index = trailingslashit( $dir ) . 'index.html';
		if ( ! file_exists( $index ) ) {
			file_put_contents( $index, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		return wp_is_writable( $dir );
	}

	/**
	 * Validates and stores an uploaded file.
	 *
	 * @param array $file Entry of $_FILES.
	 * @return array|WP_Error File data on success.
	 */
	public static function handle( $file ) {
		if ( ! is_array( $file ) || ! isset( $file['name'], $file['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new WP_Error( 'ppo_upload', __( 'بارگذاری فایل انجام نشد. دوباره تلاش کنید.', 'pdf-print-order' ) );
		}

		$extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		$allowed   = self::allowed_types();
		if ( ! isset( $allowed[ $extension ] ) ) {
			return new WP_Error( 'ppo_type', __( 'فقط فایل‌های PDF، DOC و DOCX پذیرفته می‌شوند.', 'pdf-print-order' ) );
		}

		$max_bytes = (int) PPO_Settings::get( 'max_upload_mb', 20 ) * MB_IN_BYTES;
		if ( (int) $file['size'] > $max_bytes ) {
			return new WP_Error(
				'ppo_size',
				sprintf(
					/* translators: %s: maximum size in megabytes. */
					__( 'حجم فایل بیشتر از حد مجاز (%s مگابایت) است.', 'pdf-print-order' ),
					number_format_i18n( (int) PPO_Settings::get( 'max_upload_mb', 20 ) )
				)
			);
		}

		$checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed );
		if ( empty( $checked['ext'] ) ) {
			return new WP_Error( 'ppo_type', __( 'محتوای فایل با پسوند آن هم‌خوانی ندارد.', 'pdf-print-order' ) );
		}

		if ( ! self::ensure_dir() ) {
			return new WP_Error( 'ppo_dir', __( 'پوشه بارگذاری قابل نوشتن نیست.', 'pdf-print-order' ) );
		}

		$subdir = gmdate( 'Y-m' );
		$target_dir = trailingslashit( self::dir() ) . $subdir;
		if ( ! wp_mkdir_p( $target_dir ) ) {
			return new WP_Error( 'ppo_dir', __( 'پوشه بارگذاری ساخته نشد.', 'pdf-print-order' ) );
		}

		$basename  = sanitize_file_name( wp_basename( $file['name'], '.' . $extension ) );
		$basename  = '' === $basename ? 'document' : $basename;
		$stored    = $basename . '-' . wp_generate_password( 20, false, false ) . '.' . $extension;
		$path      = trailingslashit( $target_dir ) . $stored;

		if ( ! self::move( $file['tmp_name'], $path ) ) {
			return new WP_Error( 'ppo_move', __( 'ذخیره فایل روی سرور انجام نشد.', 'pdf-print-order' ) );
		}

		$pages = PPO_Page_Counter::count( $path, $extension );
		$token = wp_generate_password( 32, false, false );

		$data = array(
			'token'     => $token,
			'path'      => $path,
			'name'      => $file['name'],
			'extension' => $extension,
			'size'      => (int) $file['size'],
			'pages'     => $pages,
		);

		set_transient( self::TOKEN_PREFIX . $token, $data, self::TOKEN_LIFETIME );

		return $data;
	}

	/**
	 * Moves the uploaded temp file into the storage directory.
	 *
	 * @param string $from Temporary path.
	 * @param string $to   Destination path.
	 * @return bool
	 */
	private static function move( $from, $to ) {
		if ( is_uploaded_file( $from ) && move_uploaded_file( $from, $to ) ) {
			return true;
		}

		// Fallback for programmatic calls such as unit tests.
		return (bool) @rename( $from, $to ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename
	}

	/**
	 * Resolves a token into its stored file data.
	 *
	 * @param string $token Upload token.
	 * @return array|null
	 */
	public static function get( $token ) {
		if ( ! is_string( $token ) || '' === $token ) {
			return null;
		}

		$data = get_transient( self::TOKEN_PREFIX . sanitize_text_field( $token ) );
		if ( ! is_array( $data ) || empty( $data['path'] ) || ! file_exists( $data['path'] ) ) {
			return null;
		}

		return $data;
	}

	/**
	 * Builds the admin download URL of a stored file.
	 *
	 * @param string $path Absolute file path.
	 * @return string
	 */
	public static function download_url( $path ) {
		$relative = str_replace( trailingslashit( self::dir() ), '', $path );

		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'ppo_download',
					'file'   => rawurlencode( $relative ),
				),
				admin_url( 'admin-post.php' )
			),
			'ppo_download_' . $relative
		);
	}

	/**
	 * Streams a stored file to shop managers.
	 */
	public static function serve() {
		if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی لازم را ندارید.', 'pdf-print-order' ), '', array( 'response' => 403 ) );
		}

		$relative = isset( $_GET['file'] ) ? wp_unslash( rawurldecode( (string) $_GET['file'] ) ) : '';
		check_admin_referer( 'ppo_download_' . $relative );

		$path = realpath( trailingslashit( self::dir() ) . $relative );
		$base = realpath( self::dir() );
		if ( ! $path || ! $base || 0 !== strpos( $path, $base ) || ! is_file( $path ) ) {
			wp_die( esc_html__( 'فایل پیدا نشد.', 'pdf-print-order' ), '', array( 'response' => 404 ) );
		}

		$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		$types     = self::allowed_types();
		if ( ! isset( $types[ $extension ] ) ) {
			wp_die( esc_html__( 'فایل پیدا نشد.', 'pdf-print-order' ), '', array( 'response' => 404 ) );
		}

		nocache_headers();
		header( 'Content-Type: ' . $types[ $extension ] );
		header( 'Content-Disposition: attachment; filename="' . wp_basename( $path ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}
}
