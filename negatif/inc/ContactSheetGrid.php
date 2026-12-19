<?php
/**
 * The grid of contact sheets on the front page.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Fills the front page template's `negatif-sheets` group with one card for each series. The template holds an empty group, and this prints the cards inside it, so the cards come from the plugin's data and the group keeps the layout and classes WordPress gave it.
 */
final class ContactSheetGrid {

	/**
	 * The class of the group that holds the cards.
	 *
	 * @var string
	 */
	public const BLOCK_CLASS = 'negatif-sheets';

	/**
	 * Creates the grid.
	 *
	 * @param SheetSource        $source Where the contact sheets come from.
	 * @param ContactSheetMarkup $markup Prints one card.
	 */
	public function __construct(
		private readonly SheetSource $source,
		private readonly ContactSheetMarkup $markup = new ContactSheetMarkup()
	) {}

	/**
	 * Hooks the grid into the group block.
	 */
	public function register(): void {
		add_filter( 'render_block_core/group', array( $this, 'filter' ), 10, 2 );
	}

	/**
	 * Filters a group block's output, filling the front page's group with cards.
	 *
	 * @param string       $content The block's output.
	 * @param array<mixed> $block   The block as it was parsed.
	 * @return string The output, with the cards inside it when the block is the front page's group and there are contact sheets; else as it was.
	 */
	public function filter( string $content, array $block ): string {
		$attributes = $block['attrs'] ?? null;
		$class_name = is_array( $attributes ) ? ( $attributes['className'] ?? '' ) : '';

		if ( ! is_string( $class_name ) || ! $this->is_grid_block( $class_name ) ) {
			return $content;
		}

		$sheets = $this->source->sheets();

		if ( array() === $sheets || 1 !== preg_match( '/^\s*(<([a-z][a-z0-9]*)\b[^>]*>)/i', $content, $opening ) ) {
			return $content;
		}

		$this->prime_images( $sheets );

		$cards = '';

		foreach ( $sheets as $sheet ) {
			$cards .= $this->markup->card( $sheet );
		}

		return $opening[1] . '<ul class="negatif-sheets-list">' . $cards . '</ul></' . $opening[2] . '>';
	}

	/**
	 * Loads the photographs of every frame about to be printed in one go, so printing each frame's images doesn't ask the database again and again.
	 *
	 * @param array<int, ContactSheet> $sheets The sheets about to be printed.
	 */
	private function prime_images( array $sheets ): void {
		$ids = array();

		foreach ( $sheets as $sheet ) {
			foreach ( $sheet->frames as $frame ) {
				if ( $frame->image > 0 ) {
					$ids[ $frame->image ] = $frame->image;
				}
			}
		}

		if ( array() !== $ids ) {
			_prime_post_caches( array_values( $ids ), false, true );
		}
	}

	/**
	 * Tells whether a block's classes make it the grid's group.
	 *
	 * @param string $class_name The block's additional CSS classes, as the editor stores them.
	 * @return bool True when one of the classes is exactly negatif-sheets.
	 */
	public function is_grid_block( string $class_name ): bool {
		$classes = preg_split( '/\s+/', trim( $class_name ) );

		return is_array( $classes ) && in_array( self::BLOCK_CLASS, $classes, true );
	}
}
