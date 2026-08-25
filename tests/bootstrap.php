<?php
/**
 * Minimal WordPress stubs so the pure calculation classes can run standalone.
 *
 * @package pdf-print-order
 */

define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MB_IN_BYTES', 1048576 );

$GLOBALS['ppo_option'] = null;

/**
 * Stub of get_option().
 *
 * @param string $key     Option name.
 * @param mixed  $default Default value.
 * @return mixed
 */
function get_option( $key, $default = false ) {
	return null === $GLOBALS['ppo_option'] ? $default : $GLOBALS['ppo_option'];
}

/**
 * Stub of update_option().
 *
 * @param string $key   Option name.
 * @param mixed  $value Value.
 * @return bool
 */
function update_option( $key, $value ) {
	$GLOBALS['ppo_option'] = $value;

	return true;
}

/**
 * Stub of the translation function.
 *
 * @param string $text   Text.
 * @param string $domain Text domain.
 * @return string
 */
function __( $text, $domain = null ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName
	return $text;
}

/**
 * Stub of absint().
 *
 * @param mixed $value Value.
 * @return int
 */
function absint( $value ) {
	return abs( (int) $value );
}

/**
 * Stub of sanitize_key().
 *
 * @param mixed $value Value.
 * @return string
 */
function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

/**
 * Stub of sanitize_text_field().
 *
 * @param mixed $value Value.
 * @return string
 */
function sanitize_text_field( $value ) {
	return trim( strip_tags( (string) $value ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
}

/**
 * Stub of sanitize_textarea_field().
 *
 * @param mixed $value Value.
 * @return string
 */
function sanitize_textarea_field( $value ) {
	return sanitize_text_field( $value );
}

/**
 * Stub of wp_unslash().
 *
 * @param mixed $value Value.
 * @return mixed
 */
function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

/**
 * Stub of wp_list_pluck().
 *
 * @param array  $list  Rows.
 * @param string $field Field name.
 * @return array
 */
function wp_list_pluck( $list, $field ) {
	return array_map(
		static function ( $row ) use ( $field ) {
			return $row[ $field ];
		},
		$list
	);
}

/**
 * Stub of WP_Error.
 */
class WP_Error {

	/**
	 * Error message.
	 *
	 * @var string
	 */
	private $message;

	/**
	 * Constructor.
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 */
	public function __construct( $code = '', $message = '' ) {
		$this->message = $message;
	}

	/**
	 * Returns the error message.
	 *
	 * @return string
	 */
	public function get_error_message() {
		return $this->message;
	}
}

require dirname( __DIR__ ) . '/includes/class-ppo-settings.php';
require dirname( __DIR__ ) . '/includes/class-ppo-pricing.php';
require dirname( __DIR__ ) . '/includes/class-ppo-page-counter.php';
