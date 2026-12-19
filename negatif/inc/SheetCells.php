<?php
/**
 * The cells of a contact sheet's strips.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Lists what a sheet's film holds, left to right and top to bottom: the roll's head on the first sheet of a series, one cell for each photograph, and the roll's tail on its last.
 */
final class SheetCells {

	/**
	 * Works out the cells of one sheet.
	 *
	 * @param array<int, SheetFrame> $frames The sheet's frames.
	 * @param RollEnds               $ends   How the roll starts and ends.
	 * @param bool                   $first  Whether this is the series' first sheet, which shows the head.
	 * @param bool                   $last   Whether this is the series' last sheet, which shows the tail.
	 * @return list<SheetCell> The cells.
	 */
	public static function for( array $frames, RollEnds $ends, bool $first, bool $last ): array {
		$frames = array_values( $frames );
		$count  = count( $frames );
		$cells  = array();
		$burn   = array();

		if ( $first ) {
			if ( RollEnds::LEADER === $ends->head ) {
				$cells[] = new SheetCell( SheetCell::LEADER, '00', 1.0, -1, '', '' );
				$cells[] = new SheetCell( SheetCell::ZERO, '0', 1.0, -1, '', 'half' );
			} elseif ( RollEnds::LEAKED === $ends->head ) {
				$cells[] = new SheetCell( SheetCell::ZERO, '0', 1.0, -1, '', 'leak' );
			} elseif ( RollEnds::CLEAN === $ends->head ) {
				$cells[] = new SheetCell( SheetCell::ZERO, '0', 1.0, -1, '', 'dark' );
			} elseif ( $count > 0 ) {
				$burn[0] = 'left';
			}
		}

		// The head wins when one photograph has both ends burnt.
		if ( $last && RollEnds::FLUSH === $ends->tail && $count > 0 && ! isset( $burn[ $count - 1 ] ) ) {
			$burn[ $count - 1 ] = 'right';
		}

		foreach ( $frames as $index => $frame ) {
			$cells[] = new SheetCell( SheetCell::PHOTO, (string) $frame->number, 1.0, $index, $burn[ $index ] ?? '', '' );
		}

		if ( $last && $count > 0 ) {
			$after = (string) ( $frames[ $count - 1 ]->number + 1 );

			if ( RollEnds::BLANK === $ends->tail ) {
				$cells[] = new SheetCell( SheetCell::BLANK, $after, 1.0, -1, '', '' );
			} elseif ( RollEnds::FOGGED === $ends->tail ) {
				$cells[] = new SheetCell( SheetCell::FOG, $after, 1.0, -1, '', '' );
			} elseif ( RollEnds::SHORT === $ends->tail ) {
				$cells[] = new SheetCell( SheetCell::BLANK, $after, 0.55, -1, '', '' );
			}
		}

		return $cells;
	}
}
