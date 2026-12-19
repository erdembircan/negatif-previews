<?php
/**
 * The grease-pencil marks on a contact sheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Draws a photographer's marks on a contact sheet: rings, boxes, crop brackets and crossed-out frames, each one quick stroke of a grease pencil. A series' identity mark comes from its number and is drawn round one frame of the sheet; the rest is decoration, left to the generator. The generator decides every wobble, so a sheet is marked the same way every time. The drawings come out as SVG.
 */
final class GreaseMarks {

	/**
	 * Marks the frames of a sheet.
	 *
	 * @param SheetGeometry  $geometry  The sheet's layout.
	 * @param int            $count     How many photographs are on the sheet.
	 * @param MarkStyle|null $identity The series' identity mark, drawn on one frame; null for a series that has none yet, which is only decorated.
	 * @param Prng           $random    The sheet's generator, after its strips.
	 * @return string The marks as SVG: one group for each mark.
	 */
	public function marks( SheetGeometry $geometry, int $count, ?MarkStyle $identity, Prng $random ): string {
		if ( $count < 1 ) {
			return '';
		}

		$anchor = min( $count - 1, (int) ( $random->next() * $count ) );
		$used   = array();
		$svg    = '';

		if ( null !== $identity ) {
			$used[ $anchor ] = true;
			$svg            .= $this->mark( $geometry, $anchor, $identity, $random );
		}

		$wanted = max( 1, min( 5, (int) round( $count / 9 ) + 1 ) );
		$extras = max( 0, $wanted - ( null === $identity ? 0 : 1 ) );
		$free   = array_values( array_diff( range( 0, $count - 1 ), array_keys( $used ) ) );

		for ( $drawn = 0; $drawn < $extras && array() !== $free; $drawn++ ) {
			$pick  = min( count( $free ) - 1, (int) ( $random->next() * count( $free ) ) );
			$index = $free[ $pick ];

			array_splice( $free, $pick, 1 );

			$ink  = MarkStyle::INKS[ (int) ( $random->next() * count( MarkStyle::INKS ) ) ] ?? MarkStyle::INKS[0];
			$kind = $random->next();

			if ( $kind < 0.45 ) {
				$shape = MarkStyle::CIRCLE;
			} elseif ( $kind < 0.65 ) {
				$shape = MarkStyle::BOX;
			} elseif ( $kind < 0.85 ) {
				$shape = MarkStyle::BRACKETS;
			} else {
				$shape = MarkStyle::CROSS;
			}

			// The identity is the only mark of its shape and pencil on the sheet: a decoration that would copy it takes the next pencil, which takes no number from the generator.
			if ( null !== $identity && $shape === $identity->shape && $ink === $identity->ink ) {
				$ink = MarkStyle::INKS[ ( (int) array_search( $ink, MarkStyle::INKS, true ) + 1 ) % count( MarkStyle::INKS ) ];
			}

			$svg .= $this->mark( $geometry, $index, new MarkStyle( $shape, $ink ), $random );
		}

		return $svg;
	}

	/**
	 * Draws one mark round a frame, and keeps all of it inside the black field, under the sleeve's header band: a mark that would go over the field's edge or the band is drawn smaller, about its middle, and never clipped.
	 *
	 * @param SheetGeometry $geometry The sheet's layout.
	 * @param int           $index    The photograph's place among the sheet's frames, from 0.
	 * @param MarkStyle     $style    The mark's shape and pencil.
	 * @param Prng          $random   The generator, which sets the wobble.
	 * @return string The mark as SVG; empty when the layout has no such photograph.
	 */
	private function mark( SheetGeometry $geometry, int $index, MarkStyle $style, Prng $random ): string {
		$found = $geometry->photo( $index );

		if ( null === $found ) {
			return '';
		}

		list( $row, $frame ) = $found;

		$width = ( 7 + $random->next() * 3 ) * max( 1, $geometry->scale * 0.85 );
		$x     = $frame->x + $frame->w / 2;
		$y     = $frame->y + $frame->h / 2;
		$lines = $this->turn( $this->strokes( $style->shape, $x, $y, $frame->w, $frame->h, $random ), $row );
		$mid   = $this->turn( array( array( array( $x, $y ) ) ), $row )[0][0];
		$lines = $this->fit(
			$lines,
			$mid[0],
			$mid[1],
			array( (float) SheetLayout::FIELD_LEFT, (float) SheetLayout::MARKS_TOP, (float) SheetLayout::FIELD_RIGHT, (float) SheetLayout::FIELD_BOTTOM ),
			$width * 0.55
		);
		$svg   = '';

		foreach ( $lines as $line ) {
			$svg .= $this->stroke( $line, $style->ink, $width, $random );
		}

		return '<g class="negatif-sheet-mark">' . $svg . '</g>';
	}

	/**
	 * Draws the lines of one shape round a box.
	 *
	 * @param string $shape  One of the shape constants.
	 * @param float  $x      The middle of the box, from the left.
	 * @param float  $y      The middle of the box, from the top.
	 * @param float  $w      The box's width.
	 * @param float  $h      The box's height.
	 * @param Prng   $random The generator, which sets the wobble.
	 * @return list<list<array{float, float}>> The points of each stroke.
	 */
	private function strokes( string $shape, float $x, float $y, float $w, float $h, Prng $random ): array {
		return match ( $shape ) {
			MarkStyle::BOX      => array( $this->box( $x - $w / 2, $y - $h / 2, $w, $h, $random ) ),
			MarkStyle::BRACKETS => $this->brackets( $x - $w / 2, $y - $h / 2, $w, $h, $random ),
			MarkStyle::CROSS    => $this->cross( $x - $w / 2, $y - $h / 2, $w, $h, $random ),
			default             => array( $this->ellipse( $x, $y, $w * 0.62, $h * 0.78, $random ) ),
		};
	}

	/**
	 * Turns strokes with the strip they are on, about the strip's origin, as the strip is drawn.
	 *
	 * @param list<list<array{float, float}>> $lines The strokes.
	 * @param SheetRow                        $row   The strip.
	 * @return list<list<array{float, float}>> The strokes, turned.
	 */
	private function turn( array $lines, SheetRow $row ): array {
		$cos = cos( $row->tilt );
		$sin = sin( $row->tilt );
		$out = array();

		foreach ( $lines as $line ) {
			$turned = array();

			foreach ( $line as $point ) {
				$dx       = $point[0] - $row->origin_x;
				$dy       = $point[1] - $row->origin_y;
				$turned[] = array( $row->origin_x + $dx * $cos - $dy * $sin, $row->origin_y + $dx * $sin + $dy * $cos );
			}

			$out[] = $turned;
		}

		return $out;
	}

	/**
	 * Shrinks strokes about a point until they, and the pencil's width round them, lie inside a box. Strokes that fit already are left alone.
	 *
	 * @param list<list<array{float, float}>>   $lines  The strokes.
	 * @param float                             $x      The point to shrink about, from the left.
	 * @param float                             $y      The point to shrink about, from the top.
	 * @param array{float, float, float, float} $bounds The box: left, top, right and bottom edges.
	 * @param float                             $pad    How far the pencil reaches past a stroke's line.
	 * @return list<list<array{float, float}>> The strokes, shrunk when they had to be.
	 */
	private function fit( array $lines, float $x, float $y, array $bounds, float $pad ): array {
		$scale = 1.0;

		foreach ( $lines as $line ) {
			foreach ( $line as $point ) {
				$scale = min(
					$scale,
					$this->room( $point[0] - $x, $x - $bounds[0] - $pad, $bounds[2] - $x - $pad ),
					$this->room( $point[1] - $y, $y - $bounds[1] - $pad, $bounds[3] - $y - $pad )
				);
			}
		}

		if ( $scale >= 1.0 ) {
			return $lines;
		}

		$scale = max( 0.2, $scale );
		$out   = array();

		foreach ( $lines as $line ) {
			$smaller = array();

			foreach ( $line as $point ) {
				$smaller[] = array( $x + ( $point[0] - $x ) * $scale, $y + ( $point[1] - $y ) * $scale );
			}

			$out[] = $smaller;
		}

		return $out;
	}

	/**
	 * Says how far a point may be pulled in, along one axis, for it to lie inside the room there is on its side.
	 *
	 * @param float $offset The point's distance from the shrinking point; negative on the lower side.
	 * @param float $before The room on the lower side.
	 * @param float $after  The room on the higher side.
	 * @return float The most the offset can be scaled by: 1 or less.
	 */
	private function room( float $offset, float $before, float $after ): float {
		if ( $offset > 0 ) {
			return $offset > $after ? max( 0.0, $after ) / $offset : 1.0;
		}

		return -$offset > $before ? max( 0.0, $before ) / -$offset : 1.0;
	}

	/**
	 * Draws one stroke as a ribbon of changing width with round ends, laid on the sheet at one opacity.
	 *
	 * @param list<array{float, float}> $points The line the stroke follows.
	 * @param string                    $colour The pencil's colour, as a CSS colour.
	 * @param float                     $width  The pencil's width.
	 * @param Prng                      $random The generator, which sets how hard the pencil presses along the stroke.
	 * @return string The stroke as SVG; empty for a line of fewer than two points.
	 */
	public function stroke( array $points, string $colour, float $width, Prng $random ): string {
		$n = count( $points );

		if ( $n < 2 ) {
			return '';
		}

		$phase = $random->next() * 6.28;
		$half  = array();

		foreach ( $points as $i => $point ) {
			$t          = $i / ( $n - 1 );
			$taper      = min( 1, $t * 5 + 0.15 ) * min( 1, ( 1 - $t ) * 7 + 0.2 );
			$press      = 0.78 + 0.28 * sin( $t * 4.7 + $phase );
			$half[ $i ] = max( $width * 0.14, ( $width * $press * $taper ) / 2 );
		}

		$left  = array();
		$right = array();

		foreach ( $points as $i => $point ) {
			$before  = $points[ max( 0, $i - 1 ) ];
			$after   = $points[ min( $n - 1, $i + 1 ) ];
			$dx      = $after[0] - $before[0];
			$dy      = $after[1] - $before[1];
			$length  = hypot( $dx, $dy );
			$length  = 0.0 === $length ? 1.0 : $length;
			$nx      = -$dy / $length;
			$ny      = $dx / $length;
			$left[]  = array( $point[0] + $nx * $half[ $i ], $point[1] + $ny * $half[ $i ] );
			$right[] = array( $point[0] - $nx * $half[ $i ], $point[1] - $ny * $half[ $i ] );
		}

		$path = '';

		foreach ( $left as $i => $point ) {
			$path .= ( 0 === $i ? 'M' : 'L' ) . $this->number( $point[0] ) . ' ' . $this->number( $point[1] );
		}

		for ( $i = $n - 1; $i >= 0; $i-- ) {
			$path .= 'L' . $this->number( $right[ $i ][0] ) . ' ' . $this->number( $right[ $i ][1] );
		}

		return '<g opacity="0.9" fill="' . esc_attr( $colour ) . '"><path d="' . esc_attr( $path . 'Z' ) . '"/>'
			. '<circle cx="' . esc_attr( $this->number( $points[0][0] ) ) . '" cy="' . esc_attr( $this->number( $points[0][1] ) ) . '" r="' . esc_attr( $this->number( $half[0] ) ) . '"/>'
			. '<circle cx="' . esc_attr( $this->number( $points[ $n - 1 ][0] ) ) . '" cy="' . esc_attr( $this->number( $points[ $n - 1 ][1] ) ) . '" r="' . esc_attr( $this->number( $half[ $n - 1 ] ) ) . '"/></g>';
	}

	/**
	 * Draws a quick, gently bowed straight stroke from one point to another.
	 *
	 * @param float $x1     The start's left position.
	 * @param float $y1     The start's top position.
	 * @param float $x2     The end's left position.
	 * @param float $y2     The end's top position.
	 * @param Prng  $random The generator, which sets the bow.
	 * @return list<array{float, float}> The points of the line, 15 of them.
	 */
	public function slash( float $x1, float $y1, float $x2, float $y2, Prng $random ): array {
		$dx     = $x2 - $x1;
		$dy     = $y2 - $y1;
		$length = hypot( $dx, $dy );
		$length = 0.0 === $length ? 1.0 : $length;
		$bow    = ( $random->next() - 0.5 ) * $length * 0.09;
		$px     = -$dy / $length;
		$py     = $dx / $length;
		$points = array();

		for ( $i = 0; $i <= 14; $i++ ) {
			$t        = $i / 14;
			$b        = sin( M_PI * $t ) * $bow;
			$points[] = array( $x1 + $dx * $t + $px * $b, $y1 + $dy * $t + $py * $b );
		}

		return $points;
	}

	/**
	 * Draws a lopsided ring: a fast hand never makes a true ellipse. It turns a little more than once round while its radius shrinks, so the end curls inside the start.
	 *
	 * @param float $cx     The centre's left position.
	 * @param float $cy     The centre's top position.
	 * @param float $rx     The half width.
	 * @param float $ry     The half height.
	 * @param Prng  $random The generator, which sets the shape.
	 * @return list<array{float, float}> The points of the ring, 49 of them.
	 */
	private function ellipse( float $cx, float $cy, float $rx, float $ry, Prng $random ): array {
		$start = $random->next() * 6.28;
		$sweep = 6.28 * ( 1.03 + $random->next() * 0.1 );
		$decay = 0.1 + $random->next() * 0.1;
		$tilt  = ( $random->next() - 0.5 ) * 0.5;
		$cos   = cos( $tilt );
		$sin   = sin( $tilt );
		$harm  = array();

		foreach ( array(
			1 => array( 0.05, 0.06 ),
			2 => array( 0.03, 0.05 ),
			3 => array( 0.02, 0.04 ),
		) as $order => $range ) {
			$amplitude = $range[0] + $random->next() * $range[1];
			$phase     = $random->next() * 6.28;
			$harm[]    = array( $order, $amplitude, $phase );
		}

		$points = array();
		$walk   = 0.0;
		$steps  = 48;

		for ( $i = 0; $i <= $steps; $i++ ) {
			$t     = $i / $steps;
			$angle = $start + $t * $sweep;
			$walk  = $walk * 0.9 + ( $random->next() - 0.5 ) * 0.014;
			$f     = 1 - $decay * $t + $walk;

			foreach ( $harm as list( $order, $amplitude, $phase ) ) {
				$f += $amplitude * sin( $order * $angle + $phase );
			}

			$ex       = cos( $angle ) * $rx * $f;
			$ey       = sin( $angle ) * $ry * $f;
			$points[] = array( $cx + $ex * $cos - $ey * $sin, $cy + $ex * $sin + $ey * $cos );
		}

		return $points;
	}

	/**
	 * Draws a quick rectangle in one stroke: its corners are off, its sides bowed, and the last side stops short of the start.
	 *
	 * @param float $x      The left edge of the frame it goes round.
	 * @param float $y      The top edge.
	 * @param float $w      The frame's width.
	 * @param float $h      The frame's height.
	 * @param Prng  $random The generator, which sets the wobble.
	 * @return list<array{float, float}> The points of the box.
	 */
	private function box( float $x, float $y, float $w, float $h, Prng $random ): array {
		$o       = $w * 0.07;
		$corners = array();

		foreach ( array( array( $x - $o, $y - $o ), array( $x + $w + $o, $y - $o ), array( $x + $w + $o, $y + $h + $o ), array( $x - $o, $y + $h + $o ) ) as $corner ) {
			$jitter_x  = ( $random->next() - 0.5 ) * $w * 0.07;
			$jitter_y  = ( $random->next() - 0.5 ) * $h * 0.1;
			$corners[] = array( $corner[0] + $jitter_x, $corner[1] + $jitter_y );
		}

		$points = array();

		for ( $side = 0; $side < 4; $side++ ) {
			$from = $corners[ $side ];
			$to   = $corners[ ( $side + 1 ) % 4 ];
			$seg  = $this->slash( $from[0], $from[1], $to[0], $to[1], $random );
			$cut  = 3 === $side ? (int) floor( count( $seg ) * ( 0.72 + $random->next() * 0.16 ) ) : count( $seg );

			for ( $i = 0 === $side ? 0 : 1; $i < $cut; $i++ ) {
				$points[] = $seg[ $i ];
			}
		}

		return $points;
	}

	/**
	 * Draws four crop brackets, one at each corner of a frame.
	 *
	 * @param float $x      The left edge of the frame.
	 * @param float $y      The top edge.
	 * @param float $w      The frame's width.
	 * @param float $h      The frame's height.
	 * @param Prng  $random The generator, which sets the bows.
	 * @return list<list<array{float, float}>> The points of each bracket.
	 */
	private function brackets( float $x, float $y, float $w, float $h, Prng $random ): array {
		$len  = $w * 0.28;
		$o    = $w * 0.05;
		$legs = array(
			array( array( $x - $o, $y - $o + $len ), array( $x - $o, $y - $o ), array( $x - $o + $len, $y - $o ) ),
			array( array( $x + $w + $o - $len, $y - $o ), array( $x + $w + $o, $y - $o ), array( $x + $w + $o, $y - $o + $len ) ),
			array( array( $x + $w + $o, $y + $h + $o - $len ), array( $x + $w + $o, $y + $h + $o ), array( $x + $w + $o - $len, $y + $h + $o ) ),
			array( array( $x - $o + $len, $y + $h + $o ), array( $x - $o, $y + $h + $o ), array( $x - $o, $y + $h + $o - $len ) ),
		);
		$out  = array();

		foreach ( $legs as list( $a, $m, $b ) ) {
			$first  = $this->slash( $a[0], $a[1], $m[0], $m[1], $random );
			$second = $this->slash( $m[0], $m[1], $b[0], $b[1], $random );
			$out[]  = array_merge( $first, array_slice( $second, 1 ) );
		}

		return $out;
	}

	/**
	 * Draws two quick slashes that cross a frame out.
	 *
	 * @param float $x      The left edge of the frame.
	 * @param float $y      The top edge.
	 * @param float $w      The frame's width.
	 * @param float $h      The frame's height.
	 * @param Prng  $random The generator, which sets the overshoot and the angles.
	 * @return list<list<array{float, float}>> The points of the two slashes.
	 */
	private function cross( float $x, float $y, float $w, float $h, Prng $random ): array {
		$x1    = $x - $w * ( 0.04 + $random->next() * 0.1 );
		$y1    = $y - $h * ( 0.06 + $random->next() * 0.14 );
		$x2    = $x + $w * ( 1.02 + $random->next() * 0.14 );
		$y2    = $y + $h * ( 1.0 + $random->next() * 0.16 );
		$first = $this->slash( $x1, $y1, $x2, $y2, $random );
		$x3    = $x + $w * ( 1.0 + $random->next() * 0.12 );
		$y3    = $y - $h * ( 0.03 + $random->next() * 0.16 );
		$x4    = $x - $w * ( 0.05 + $random->next() * 0.12 );
		$y4    = $y + $h * ( 1.04 + $random->next() * 0.1 );

		return array( $first, $this->slash( $x3, $y3, $x4, $y4, $random ) );
	}

	/**
	 * Writes a number for a drawing: two decimals, with a point whatever the site's language.
	 *
	 * @param float $value The number.
	 * @return string The number as text.
	 */
	private function number( float $value ): string {
		return number_format( $value, 2, '.', '' );
	}
}
