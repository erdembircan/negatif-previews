<?php
/**
 * The scripts of a photo's editor.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the editor plugin, with its sidebar panels, into the block editor when a photo is being edited, loads the translations of its scripts, and tells the block's script where its pictures are.
 */
final class EditorAssets {

	/**
	 * The handle of the editor plugin's script.
	 *
	 * @var string
	 */
	public const HANDLE = 'negatif-photos-editor';

	/**
	 * The name of the editor plugin's compiled file, without its extension.
	 *
	 * @var string
	 */
	private const HANDLE_FILE = 'editor';

	/**
	 * The editor stylesheet's path in the plugin's folder.
	 *
	 * @var string
	 */
	private const STYLE = 'assets/editor-sidebar.css';

	/**
	 * The picture of the loader's left frame, when the series has no photograph to show there, in the plugin's folder.
	 *
	 * @var string
	 */
	private const FRAME_BEFORE = 'assets/frame-before.webp';

	/**
	 * The picture of the loader's right frame, in the plugin's folder.
	 *
	 * @var string
	 */
	private const FRAME_AFTER = 'assets/frame-after.webp';

	/**
	 * Creates the loader.
	 *
	 * @param string $directory The plugin's folder, with a trailing slash.
	 * @param string $file      The path of the plugin's main file.
	 */
	public function __construct(
		private readonly string $directory,
		private readonly string $file
	) {}

	/**
	 * Hooks the loader into the block editor.
	 */
	public function register(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue' ) );
	}

	/**
	 * Loads the scripts for the editor screen that is open.
	 */
	public function enqueue(): void {
		$screen = get_current_screen();
		$path   = $this->directory . 'build/' . self::HANDLE_FILE . '.asset.php';
		$style  = $this->directory . self::STYLE;

		$this->enqueue_for(
			$screen instanceof \WP_Screen ? $screen->post_type : null,
			is_readable( $path ) ? include $path : null,
			is_readable( $style ) ? filemtime( $style ) : false
		);
	}

	/**
	 * Loads the editor plugin, its stylesheet and the translations of the plugin's scripts, when a photo is being edited.
	 *
	 * @param string|null $post_type The post type being edited, if any.
	 * @param mixed       $asset     What the build wrote in the script's asset file: its dependencies and version.
	 * @param int|false   $style_version When the editor stylesheet was last changed, as its version; false when the file is missing.
	 */
	public function enqueue_for( ?string $post_type, mixed $asset, int|false $style_version ): void {
		if ( ContentTypes::POST_TYPE !== $post_type || ! $this->is_asset( $asset ) ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'build/' . self::HANDLE_FILE . '.js', $this->file ),
			$asset['dependencies'],
			$asset['version'],
			true
		);

		if ( false !== $style_version ) {
			wp_enqueue_style(
				self::HANDLE,
				plugins_url( self::STYLE, $this->file ),
				array( 'wp-components' ),
				(string) $style_version
			);
		}

		$languages    = $this->directory . 'languages';
		$block_script = generate_block_asset_handle( 'negatif-photos/photo', 'editorScript' );

		wp_set_script_translations( self::HANDLE, 'negatif-photos', $languages );
		wp_set_script_translations( $block_script, 'negatif-photos', $languages );

		// The film loader's side frames are pictures of the plugin's own, so the block's script is told where they are.
		wp_add_inline_script(
			$block_script,
			'window.negatifPhotosEditor = ' . wp_json_encode(
				array(
					'frameBefore' => esc_url_raw( plugins_url( self::FRAME_BEFORE, $this->file ) ),
					'frameAfter'  => esc_url_raw( plugins_url( self::FRAME_AFTER, $this->file ) ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}

	/**
	 * Tells whether an asset file holds what a script needs: a list of script handles and a version.
	 *
	 * @param mixed $asset What the asset file returned.
	 * @return bool True when it has both.
	 *
	 * @phpstan-assert-if-true array{dependencies: list<non-empty-string>, version: string} $asset
	 */
	private function is_asset( mixed $asset ): bool {
		return is_array( $asset )
			&& isset( $asset['version'] ) && is_string( $asset['version'] )
			&& isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
			&& array_is_list( $asset['dependencies'] )
			&& array() === array_filter( $asset['dependencies'], static fn ( mixed $handle ): bool => ! is_string( $handle ) || '' === $handle );
	}
}
