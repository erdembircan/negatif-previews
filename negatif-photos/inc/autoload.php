<?php
/**
 * Loads the plugin's classes by PSR-4: Composer's own autoloader is for development only, so the plugin carries this small one.
 *
 * @package NegatifPhotos
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	/**
	 * Loads a class of the plugin from this folder, if the class is one of the plugin's.
	 *
	 * @param string $class_name The fully qualified name of the class being loaded.
	 */
	static function ( string $class_name ): void {
		$prefix = 'ErdemBircan\\NegatifPhotos\\';

		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$file = __DIR__ . '/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';

		if ( is_file( $file ) ) {
			require $file;
		}
	}
);
