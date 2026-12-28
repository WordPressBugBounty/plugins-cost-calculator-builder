<?php

namespace cBuilder\Helpers;

/**
 * CCB Clean Helper
 */
class CCBCleanHelper {

	/**
	 * @param array $data
	 * @return array|null[]
	 */
	public static function cleanData( array $data ) {

		foreach ( $data as $key => $value ) {
			if ( 'object' === gettype( $value ) || 'array' === gettype( $value ) ) {
				$data[ $key ] = self::cleanData( (array) $value );
			} elseif ( 'null' === $value ) {
				$data[ $key ] = null;
			} else {
				$data[ $key ] = sanitize_text_field( $value );
			}
		}

		return $data;
	}

	public static function calculator_fields( $fields ) {
		if ( ! is_array( $fields ) ) {
			return array();
		}
		array_walk_recursive(
			$fields,
			static function ( &$value, $key ) {
				if ( 'htmlContent' === $key ) {
					$value = is_string( $value ) ? wp_kses_post( $value ) : '';
				}
			}
		);
		return $fields;
	}

	public static function prepare_upload( $file ) {
		if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return false;
		}
		$path = $file['tmp_name'];
		$info = wp_check_filetype_and_ext( $path, $file['name'] );
		if ( ! in_array( strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ), array( 'svg', 'svgz' ), true )
			&& 'image/svg+xml' !== $info['type'] && 'image/svg+xml' !== mime_content_type( $path ) ) {
			return true;
		}

		try {
			$sanitizer = new \enshrined\svgSanitize\Sanitizer();
			$sanitizer->removeRemoteReferences( true );
			$clean = $sanitizer->sanitize( file_get_contents( $path ) );
			$saved = is_string( $clean ) && '' !== trim( $clean ) && strlen( $clean ) === file_put_contents( $path, $clean );
		} catch ( \Throwable $error ) {
			$saved = false;
		}
		if ( $saved ) {
			return true;
		}
		wp_delete_file( $path );
		return false;
	}

	protected static function custom_sanitize_json( string $json ) {
		return json_decode( stripslashes( $json ), true );
	}
}
