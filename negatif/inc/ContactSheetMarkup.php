<?php
/**
 * The markup of one series' contact sheet on the front page.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Prints one series as a card: a printed 8 by 10 contact sheet of its photographs, a colour negative roll in crooked film strips filed in an archival sleeve whose header is filled in by hand and marked in grease pencil, with the series' name and details under it. A series of more than 36 photographs has its extra sheets stacked behind the first. Every number on a sheet is in sheet units, a 1230 by 1538 coordinate system, which the stylesheet turns into percentages, so a sheet scales to any width. Nothing here is printed unescaped.
 */
final class ContactSheetMarkup {

	/**
	 * The font of the sleeve's handwriting and the notes in the margin.
	 *
	 * @var string
	 */
	private const HAND_FONT = "'Covered By Your Grace', 'Marker Felt', 'Bradley Hand', cursive";

	/**
	 * The font of what is printed on the sleeve and along the film's edge.
	 *
	 * @var string
	 */
	private const PRINT_FONT = "'Barlow Condensed', 'Arial Narrow', sans-serif";

	/**
	 * The lowercase roman numerals of the months.
	 *
	 * @var list<string>
	 */
	private const MONTHS = array( 'i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x', 'xi', 'xii' );

	/**
	 * Creates the markup.
	 *
	 * @param GreaseMarks    $marks      Draws the grease-pencil marks on a sheet.
	 * @param MarkSignatures $signatures Works out the identity marks of a series from its number.
	 */
	public function __construct(
		private readonly GreaseMarks $marks = new GreaseMarks(),
		private readonly MarkSignatures $signatures = new MarkSignatures()
	) {}

	/**
	 * Prints a series' card.
	 *
	 * @param ContactSheet $sheet The series.
	 * @return string The card, a list item holding one link to the series' archive.
	 */
	public function card( ContactSheet $sheet ): string {
		$total  = count( $sheet->frames );
		$sheets = max( 1, (int) ceil( $total / SheetLayout::FRAMES_PER_SHEET ) );
		$stack  = '';

		// The sheets behind come first, so the first sheet lies on top of them.
		for ( $number = $sheets; $number >= 1; $number-- ) {
			$stack .= $this->sheet( $sheet, $number, $sheets );
		}

		return '<li class="negatif-sheet-card"><a class="negatif-sheet-link" href="' . esc_url( $sheet->url ) . '">'
			. '<div class="negatif-sheet-stack">' . $stack . '</div>'
			. '<h2 class="negatif-sheet-title">' . esc_html( $sheet->name ) . '</h2>'
			. '<p class="negatif-sheet-meta">' . $this->meta( $sheet, $total, $sheets ) . '</p>'
			. '<span class="negatif-sheet-open">' . esc_html__( 'open contact sheet', 'negatif' ) . '<span aria-hidden="true"> →</span></span>'
			. '</a></li>';
	}

	/**
	 * Prints the line of details under a sheet.
	 *
	 * @param ContactSheet $sheet  The series.
	 * @param int          $total  How many frames the series has.
	 * @param int          $sheets How many sheets it takes.
	 * @return string The line, escaped, with the amendment in its own span when the series gained photos lately.
	 */
	private function meta( ContactSheet $sheet, int $total, int $sheets ): string {
		$years = $sheet->first_year === $sheet->last_year ? (string) $sheet->last_year : $sheet->first_year . ' – ' . $sheet->last_year;
		$parts = array(
			$years,
			sprintf(
				/* translators: %d: the number of frames in the series. */
				_n( '%d frame', '%d frames', $total, 'negatif' ),
				$total
			),
		);

		if ( $sheets > 1 ) {
			$parts[] = sprintf(
				/* translators: %d: the number of sheets the series takes. */
				_n( '%d sheet', '%d sheets', $sheets, 'negatif' ),
				$sheets
			);
		}

		$line = esc_html( implode( ' · ', $parts ) );

		if ( $sheet->added > 0 ) {
			$line .= " ·\u{00A0}" . '<span class="negatif-sheet-updated">' . esc_html(
				sprintf(
					/* translators: %s: month and year, such as "Jul 2026". */
					__( 'updated %s', 'negatif' ),
					wp_date( 'M Y', $sheet->added_at )
				)
			) . '</span>';
		}

		return $line;
	}

	/**
	 * Draws how the series' roll starts and ends: once for the whole series, from the generator its first sheet is seeded with, so a roll keeps its ends when it grows another sheet.
	 *
	 * @param ContactSheet $sheet  The series.
	 * @param Prng         $random The generator of the sheet being printed; the three numbers the ends take are drawn from it too, so everything after them is the same as before.
	 * @return RollEnds The ends.
	 */
	private function ends( ContactSheet $sheet, Prng $random ): RollEnds {
		RollEnds::draw( $random );

		return RollEnds::draw( new Prng( Hash32::mix( $sheet->id ) ) );
	}

	/**
	 * Prints one sheet.
	 *
	 * @param ContactSheet $sheet  The series.
	 * @param int          $number The sheet's number, from 1.
	 * @param int          $sheets How many sheets the series takes.
	 * @return string The sheet.
	 */
	private function sheet( ContactSheet $sheet, int $number, int $sheets ): string {
		$frames   = array_slice( $sheet->frames, ( $number - 1 ) * SheetLayout::FRAMES_PER_SHEET, SheetLayout::FRAMES_PER_SHEET );
		$random   = new Prng( Hash32::mix( $sheet->id ) + ( $number - 1 ) * 131 );
		$ends     = $this->ends( $sheet, $random );
		$cells    = SheetCells::for( $frames, $ends, 1 === $number, $number === $sheets );
		$geometry = SheetLayout::for( $cells, $sheets, $random );
		$marks    = $this->marks->marks( $geometry, count( $frames ), $this->signatures->of( $sheet->number ), $random );
		$prefix   = 'negatif-sheet-' . $sheet->id . '-' . $number . '-';
		$slots    = $this->slots();

		// Every decorative number is drawn after the marks, in the order the layers are printed.
		$print = $this->print_layer( $geometry, $slots, $prefix, $random );
		$rows  = '';

		foreach ( $geometry->rows as $row ) {
			$rows .= $this->row( $row, $frames, $random );
		}

		$edge = $this->edge_layer( $geometry, $ends, $prefix, $random );
		$top  = $this->marks_layer( $sheet, $number, $sheets, $slots, $marks, $prefix, $random );

		return '<div class="negatif-sheet ' . ( 1 === $number ? 'negatif-sheet-front' : 'negatif-sheet-back' ) . '">'
			. $print . $rows . $edge . $top
			. '</div>';
	}

	/**
	 * Works out the four fields printed on the sleeve: where each one lies and where its handwritten value begins.
	 *
	 * @return list<array{x: float, w: float, label: string, rule: float, value: float}> The date, roll number, subject and exposures fields, left to right. A field's rule runs from its `rule` position to the end of the field, and its value is written from `value`.
	 */
	private function slots(): array {
		$fields = array(
			array( 44.0, 225.0, _x( 'DATE', 'a field printed on the sleeve of a contact sheet', 'negatif' ) ),
			array( 302.0, 198.0, _x( 'ROLL NO.', 'a field printed on the sleeve of a contact sheet', 'negatif' ) ),
			array( 533.0, 472.0, _x( 'SUBJECT', 'a field printed on the sleeve of a contact sheet', 'negatif' ) ),
			array( 1038.0, 138.0, _x( 'EXP.', 'a field on the sleeve of a contact sheet, short for exposures', 'negatif' ) ),
		);
		$slots  = array();

		foreach ( $fields as $field ) {
			$estimate = $this->length( $field[2] ) * 10.02;
			$rule     = $field[0] + min( $estimate, 0.45 * $field[1] ) + 10.5;
			$slots[]  = array(
				'x'     => $field[0],
				'w'     => $field[1],
				'label' => $field[2],
				'rule'  => $rule,
				'value' => $rule + 6,
			);
		}

		return $slots;
	}

	/**
	 * Counts the characters of a text.
	 *
	 * @param string $text The text.
	 * @return int How many characters it has, counting a multibyte one once.
	 */
	private function length( string $text ): int {
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );

		return false === $chars ? strlen( $text ) : count( $chars );
	}

	/**
	 * Prints the layer under the film: the paper, the black field, the pockets of the sleeve and its header.
	 *
	 * @param SheetGeometry                                                                   $geometry The sheet's layout.
	 * @param array<int, array{x: float, w: float, label: string, rule: float, value: float}> $slots The sleeve's fields.
	 * @param string                                                                          $prefix   The start of every ID in this sheet.
	 * @param Prng                                                                            $random   The sheet's generator.
	 * @return string The layer, as SVG.
	 */
	private function print_layer( SheetGeometry $geometry, array $slots, string $prefix, Prng $random ): string {
		$width  = SheetLayout::WIDTH;
		$height = SheetLayout::HEIGHT;
		$left   = SheetLayout::FIELD_LEFT;
		$top    = SheetLayout::FIELD_TOP;
		$span   = SheetLayout::FIELD_RIGHT - SheetLayout::FIELD_LEFT;
		$depth  = SheetLayout::FIELD_BOTTOM - SheetLayout::FIELD_TOP;
		$defs   = $this->gradient(
			'linear',
			$prefix . 'paper',
			array(
				'x1' => '0',
				'y1' => '0',
				'x2' => '0',
				'y2' => '1',
			),
			array( array( 0, '#ebe8de', 1 ), array( 1, '#dedad0', 1 ) )
		)
			. $this->gradient(
				'radial',
				$prefix . 'sheen',
				array(
					'cx' => '.30',
					'cy' => '.20',
					'r'  => '.6',
				),
				array( array( 0, '#ffffff', 0.5 ), array( 1, '#ffffff', 0 ) )
			)
			. $this->gradient(
				'radial',
				$prefix . 'glow',
				array(
					'cx' => '.47',
					'cy' => '.44',
					'r'  => '.65',
				),
				array( array( 0, '#2e180e', 0.55 ), array( 0.7, '#2e180e', 0 ) )
			)
			. $this->gradient(
				'linear',
				$prefix . 'band',
				array(
					'x1' => '0',
					'y1' => '0',
					'x2' => '0',
					'y2' => '1',
				),
				array( array( 0, '#5c1913', 1 ), array( 0.7, '#4a120e', 1 ), array( 1, '#3a0d0a', 1 ) )
			);
		$svg    = $this->rect( 0, 0, $width, $height, 'url(#' . $prefix . 'paper)' )
			. $this->rect( 0, 0, $width, $height, 'url(#' . $prefix . 'sheen)' )
			. $this->rect( $left, $top, $span, $depth, '#0b0705', array( 'class' => 'negatif-sheet-field' ) )
			. $this->rect( $left, $top, $span, $depth, 'url(#' . $prefix . 'glow)' )
			. $this->rect( 22.5, $top, 2, $depth, 'rgba(120,60,30,.18)' )
			. $this->rect( 1191, $top, 3, $depth, 'rgba(120,60,30,.14)' );

		for ( $y = SheetLayout::FIRST_ROW_TOP - 4.5; $y < SheetLayout::FIELD_BOTTOM; $y += $geometry->pitch ) {
			$jitter = ( $random->next() - 0.5 ) * 1.8;
			$alpha  = 0.05 + $random->next() * 0.03;
			$svg   .= $this->rect( $left, $y + $jitter, $span, 2.1, 'rgba(255,214,190,' . $this->short( $alpha ) . ')' )
				. $this->rect( $left, $y + 2.1, $span, 1.5, 'rgba(0,0,0,.5)' );
		}

		$svg .= $this->rect( 23, 27, 1177, 117, 'url(#' . $prefix . 'band)' )
			. $this->rect( 23, 144, 1177, 1.5, 'rgba(255,190,150,.25)' )
			. $this->printed(
				44,
				50,
				15,
				3.6,
				'rgba(255,236,226,.92)',
				esc_html( _x( 'NEGATIF ARCHIVAL · NEGATIVE PRESERVER', 'printed on the sleeve that holds a contact sheet', 'negatif' ) )
			)
			. $this->printed(
				1176,
				50,
				13.5,
				2.7,
				'rgba(255,236,226,.7)',
				esc_html( _x( '35 MM · EMULSION SIDE DOWN', 'printed on the sleeve that holds a contact sheet', 'negatif' ) ),
				array( 'text-anchor' => 'end' )
			)
			. $this->element(
				'line',
				array(
					'x1'           => '38',
					'x2'           => '1185',
					'y1'           => '58.5',
					'y2'           => '58.5',
					'stroke'       => 'rgba(255,230,220,.55)',
					'stroke-width' => '1.5',
				)
			);

		foreach ( $slots as $slot ) {
			$svg .= $this->printed( $slot['x'], 126, 16.5, 2.1, 'rgba(255,240,232,.95)', esc_html( $slot['label'] ), $this->label_length( $slot ) )
				. $this->element(
					'line',
					array(
						'x1'           => $this->drawn( $slot['rule'] ),
						'x2'           => $this->drawn( $slot['x'] + $slot['w'] ),
						'y1'           => '135',
						'y2'           => '135',
						'stroke'       => 'rgba(255,236,226,.7)',
						'stroke-width' => '1.5',
					)
				);
		}

		return $this->layer( 'negatif-sheet-print', $defs, $svg );
	}

	/**
	 * Squeezes a field's label when its words would run longer than their share of the field.
	 *
	 * @param array{x: float, w: float, label: string, rule: float, value: float} $slot The field.
	 * @return array<string, string> The attributes that set the label's length; none when it fits.
	 */
	private function label_length( array $slot ): array {
		$cap = 0.45 * $slot['w'];

		if ( $this->length( $slot['label'] ) * 10.02 <= $cap ) {
			return array();
		}

		return array(
			'textLength'   => $this->drawn( $cap ),
			'lengthAdjust' => 'spacingAndGlyphs',
		);
	}

	/**
	 * Prints a strip's film base and photographs, turned about the strip's origin.
	 *
	 * @param SheetRow               $row    The strip.
	 * @param array<int, SheetFrame> $frames The sheet's photos.
	 * @param Prng                   $random The sheet's generator.
	 * @return string The strip as a layer over the whole sheet.
	 */
	private function row( SheetRow $row, array $frames, Prng $random ): string {
		$strip = $row->strip;
		$html  = $this->film_base( $row ) . '<span class="negatif-sheet-strip" ' . $this->box_data( $strip ) . ' style="' . esc_attr( $this->box_style( $strip ) ) . '"></span>';

		foreach ( $row->cells as $index => $cell ) {
			$rect = $row->frames[ $index ] ?? null;
			$shot = $frames[ $cell->photo ] ?? null;

			if ( SheetCell::PHOTO !== $cell->kind || null === $rect || null === $shot ) {
				continue;
			}

			$exposure = 0.9 + $random->next() * 0.16;
			$source   = $shot->image > 0 ? wp_get_attachment_image_url( $shot->image, 'large' ) : false;
			$html    .= '<span class="negatif-sheet-frame" ' . $this->box_data( $rect )
				. ( is_string( $source ) && '' !== $source ? ' data-loupe-src="' . esc_url( $source ) . '"' : '' )
				. ' style="' . esc_attr( $this->box_style( $rect ) . ';--negatif-exposure:' . number_format( $exposure, 3, '.', '' ) ) . '">' . $this->image( $shot->image ) . '</span>';
		}

		return '<div class="negatif-sheet-row" data-x="' . esc_attr( $this->units( $row->origin_x ) ) . '" data-y="' . esc_attr( $this->units( $row->origin_y ) ) . '" data-tilt="' . esc_attr( number_format( $row->tilt, 6, '.', '' ) ) . '"'
			. ' style="' . esc_attr( 'transform-origin:' . $this->x( $row->origin_x ) . ' ' . $this->y( $row->origin_y ) . ';transform:rotate(' . number_format( $row->tilt, 6, '.', '' ) . 'rad)' ) . '">'
			. $html . '</div>';
	}

	/**
	 * Works out a strip's film base as a path: the strip with its sprocket holes cut out of it, so what lies under a hole, the black field, shows through it. The loupe script paints the same path, so the holes are worked out here and nowhere else.
	 *
	 * @param SheetRow $row The strip.
	 * @return string The path's data: the strip's outline, then each top hole followed by its bottom hole.
	 */
	private function film_path( SheetRow $row ): string {
		$strip = $row->strip;
		$path  = $this->outline( $strip->x, $strip->y, $strip->x + $strip->w, $strip->y + $strip->h );

		foreach ( $row->sprockets as $hole ) {
			// A hole never reaches past the film's edge; where it would, the film's edge is its edge.
			$left   = max( $hole->x, $strip->x );
			$top    = max( $hole->y, $strip->y );
			$right  = min( $hole->x + $hole->w, $strip->x + $strip->w );
			$bottom = min( $hole->y + $hole->h, $strip->y + $strip->h );

			if ( $right > $left && $bottom > $top ) {
				$path .= $this->outline( $left, $top, $right, $bottom );
			}
		}

		return $path;
	}

	/**
	 * Prints a strip's film base: the one path of its SVG, filled even-odd.
	 *
	 * @param SheetRow $row The strip.
	 * @return string The film base, as SVG laid over the whole sheet and turned with the strip.
	 */
	private function film_base( SheetRow $row ): string {
		return $this->layer(
			'negatif-sheet-film',
			'',
			$this->element(
				'path',
				array(
					'fill'      => '#22120b',
					'fill-rule' => 'evenodd',
					'd'         => $this->film_path( $row ),
				)
			)
		);
	}

	/**
	 * Writes a rectangle as a closed outline for a path.
	 *
	 * @param float $left   The left edge.
	 * @param float $top    The top edge.
	 * @param float $right  The right edge.
	 * @param float $bottom The bottom edge.
	 * @return string The outline, from its top left corner clockwise.
	 */
	private function outline( float $left, float $top, float $right, float $bottom ): string {
		$l = $this->drawn( $left );
		$t = $this->drawn( $top );
		$r = $this->drawn( $right );
		$b = $this->drawn( $bottom );

		return "M{$l} {$t}L{$r} {$t}L{$r} {$b}L{$l} {$b}Z";
	}

	/**
	 * Prints a photograph as the small image on a frame. The image is decoration: the card's link has its own words.
	 *
	 * @param int $attachment The photograph's attachment ID; 0 for a frame with none.
	 * @return string The image, or nothing for an unexposed frame.
	 */
	private function image( int $attachment ): string {
		if ( $attachment < 1 ) {
			return '';
		}

		return wp_get_attachment_image(
			$attachment,
			'medium',
			false,
			array(
				'alt'      => '',
				'class'    => 'negatif-sheet-image',
				'loading'  => 'lazy',
				'decoding' => 'async',
				'sizes'    => '(max-width: 720px) 30vw, 140px',
			)
		);
	}

	/**
	 * Prints what is printed on the film and burnt into it: the edge print, the DX ticks, the fog, the light leaks and the shading of the rebate, each strip's turned with it and clipped to the film.
	 *
	 * @param SheetGeometry $geometry The sheet's layout.
	 * @param RollEnds      $ends     How the roll starts and ends.
	 * @param string        $prefix   The start of every ID in this sheet.
	 * @param Prng          $random   The sheet's generator.
	 * @return string The layer, as SVG laid over the film.
	 */
	private function edge_layer( SheetGeometry $geometry, RollEnds $ends, string $prefix, Prng $random ): string {
		$defs  = array();
		$clips = '';
		$body  = '';
		$index = 0;

		foreach ( $geometry->rows as $number => $row ) {
			$clip   = $prefix . 'r' . $number . '-film';
			$clips .= '<clipPath id="' . esc_attr( $clip ) . '" clipPathUnits="userSpaceOnUse">' . $this->element(
				'path',
				array(
					'clip-rule' => 'evenodd',
					'd'         => $this->film_path( $row ),
				)
			) . '</clipPath>';
			$body  .= $this->element(
				'g',
				array( 'transform' => 'rotate(' . number_format( rad2deg( $row->tilt ), 6, '.', '' ) . ' ' . $this->units( $row->origin_x ) . ' ' . $this->units( $row->origin_y ) . ')' ),
				$this->element( 'g', array( 'clip-path' => 'url(#' . $clip . ')' ), $this->strip_detail( $row, $geometry->mm, $index, $ends, $prefix, $defs, $random ) )
			);
			$index += count( $row->cells );
		}

		return $this->layer( 'negatif-sheet-edge', implode( '', $defs ) . $clips, $body );
	}

	/**
	 * Prints what is on one strip of film, in the strip's own coordinates.
	 *
	 * @param SheetRow             $row    The strip.
	 * @param float                $mm     How many sheet units a millimetre of film is.
	 * @param int                  $first  The strip's first cell's place among all the cells of the sheet, from 0.
	 * @param RollEnds             $ends   How the roll starts and ends.
	 * @param string               $prefix The start of every ID in this sheet.
	 * @param array<string,string> $defs   The gradients defined so far, by ID; the ones this strip needs are added.
	 * @param Prng                 $random The sheet's generator.
	 * @return string The drawing, as SVG.
	 */
	private function strip_detail( SheetRow $row, float $mm, int $first, RollEnds $ends, string $prefix, array &$defs, Prng $random ): string {
		$strip = $row->strip;
		$defs += array(
			$prefix . 'rebate' => $this->gradient(
				'linear',
				$prefix . 'rebate',
				array(
					'x1' => '0',
					'y1' => '0',
					'x2' => '0',
					'y2' => '1',
				),
				array( array( 0, '#46200f', 0.28 ), array( 0.16, '#46200f', 0 ), array( 0.84, '#46200f', 0 ), array( 1, '#46200f', 0.24 ) )
			),
		);
		$svg   = $this->rect( $strip->x, $strip->y, $strip->w, $strip->h, 'url(#' . $prefix . 'rebate)' );

		foreach ( $row->cells as $at => $cell ) {
			$box    = $row->boxes[ $at ];
			$window = $row->frames[ $at ];

			if ( SheetCell::PHOTO === $cell->kind ) {
				$defs += array(
					$prefix . 'vignette' => $this->gradient(
						'radial',
						$prefix . 'vignette',
						array(
							'cx' => '.5',
							'cy' => '.5',
							'r'  => '.78',
						),
						array( array( 0.55, '#140600', 0 ), array( 1, '#140600', 0.42 ) )
					),
				);
				$svg  .= $this->rect( $window->x, $window->y, $window->w, $window->h, 'url(#' . $prefix . 'vignette)' );

				if ( 0 === ( $first + $at ) % 6 || $random->next() < 0.08 ) {
					$from  = $random->next() < 0.5 ? 'l' : 'r';
					$alpha = 0.18 + $random->next() * 0.2;
					$defs += array(
						$prefix . 'flare-' . $from => $this->gradient(
							'linear',
							$prefix . 'flare-' . $from,
							'l' === $from ? array() : array(
								'x1' => '1',
								'x2' => '0',
							),
							array( array( 0, '#ff963c', 1 ), array( 0.35, '#ff963c', 0 ) )
						),
					);
					$svg  .= $this->rect( $window->x, $window->y, $window->w, $window->h, 'url(#' . $prefix . 'flare-' . $from . ')', array( 'fill-opacity' => $this->short( $alpha ) ) );
				}

				if ( 'left' === $cell->burn ) {
					$defs += array(
						$prefix . 'burn-left' => $this->gradient(
							'linear',
							$prefix . 'burn-left',
							array(),
							array( array( 0, '#fff3dc', 0.96 ), array( 0.09, '#ffc478', 0.82 ), array( 0.22, '#f08034', 0.55 ), array( 0.34, '#963412', 0.22 ), array( 0.46, '#963412', 0 ) )
						),
					);
					$svg  .= $this->rect( $box->x, $box->y, $box->w, $box->h, 'url(#' . $prefix . 'burn-left)' );
				} elseif ( 'right' === $cell->burn ) {
					$defs += array(
						$prefix . 'burn-right' => $this->gradient(
							'linear',
							$prefix . 'burn-right',
							array(
								'x1' => '1',
								'x2' => '0',
							),
							array( array( 0, '#ffe2b4', 0.85 ), array( 0.06, '#f69440', 0.5 ), array( 0.13, '#963412', 0.18 ), array( 0.19, '#963412', 0 ) )
						),
					);
					$svg  .= $this->rect( $box->x, $box->y, $box->w, $box->h, 'url(#' . $prefix . 'burn-right)' );
				}
			} elseif ( SheetCell::LEADER === $cell->kind || SheetCell::FOG === $cell->kind ) {
				$id    = $prefix . ( SheetCell::LEADER === $cell->kind ? 'leader' : 'fog' );
				$at_x  = SheetCell::LEADER === $cell->kind ? '.18' : '.84';
				$defs += array(
					$id => $this->gradient(
						'radial',
						$id,
						array(
							'cx'                => $at_x,
							'cy'                => '.5',
							'r'                 => '.9',
							'gradientTransform' => 'translate(' . $at_x . ' .5) scale(1 1.3333) translate(-' . $at_x . ' -.5)',
						),
						array( array( 0, '#fffaf0', 1 ), array( 0.3, '#ffe3ad', 1 ), array( 0.62, '#f6a04a', 1 ), array( 0.86, '#b2481a', 1 ), array( 1, '#501808', 0.2 ) )
					),
				);
				$svg  .= $this->rect( $box->x, $box->y, $box->w, $box->h, 'url(#' . $id . ')' );
			} elseif ( SheetCell::ZERO === $cell->kind ) {
				$svg .= $this->zero( $cell, $box, $window, $ends, $prefix, $defs );
			}
		}

		$print = '';
		$stock = esc_html( _x( 'NEGATIF NC 400', 'the name of the film, printed along its edge', 'negatif' ) );

		foreach ( $row->cells as $at => $cell ) {
			$box   = $row->boxes[ $at ];
			$place = $first + $at;
			$base  = $box->y + 1.97 * $mm;

			if ( SheetCell::LEADER !== $cell->kind ) {
				$jitter = ( $random->next() - 0.5 ) * 0.58 * $mm;
				$print .= $this->element(
					'text',
					array(
						'x'         => $this->drawn( $box->x + 1.47 * $mm + $jitter ),
						'y'         => $this->drawn( $base ),
						'font-size' => $this->drawn( 1.94 * $mm ),
					),
					esc_html( $cell->label )
				);
			}

			$name = 0 === $place % 2 ? $stock : ( 1 === $place % 4 ? '5207' : '' );

			if ( '' !== $name ) {
				$jitter = ( $random->next() - 0.5 ) * 1.18 * $mm;
				$print .= $this->element(
					'text',
					array(
						'x'              => $this->drawn( $box->x + 8.82 * $mm + $jitter ),
						'y'              => $this->drawn( $box->y + 1.88 * $mm ),
						'font-size'      => $this->drawn( 1.71 * $mm ),
						'letter-spacing' => $this->drawn( 0.15 * $mm ),
						'opacity'        => '0.9',
					),
					esc_html( $name )
				);
			}

			if ( SheetCell::LEADER !== $cell->kind ) {
				$x      = $box->x + 30.3 * $mm;
				$print .= $this->element(
					'path',
					array( 'd' => 'M' . $this->drawn( $x ) . ' ' . $this->drawn( $base - 1.3 * $mm ) . 'L' . $this->drawn( $x + 0.9 * $mm ) . ' ' . $this->drawn( $base - 0.75 * $mm ) . 'L' . $this->drawn( $x ) . ' ' . $this->drawn( $base - 0.2 * $mm ) . 'Z' )
				) . $this->element(
					'text',
					array(
						'x'         => $this->drawn( $x + 1.1 * $mm ),
						'y'         => $this->drawn( $base ),
						'font-size' => $this->drawn( 1.82 * $mm ),
					),
					esc_html( $cell->label . 'A' )
				);
			}
		}

		$svg .= $this->element(
			'g',
			array(
				'class'       => 'negatif-sheet-printed',
				'fill'        => '#ea9a3e',
				'font-family' => self::PRINT_FONT,
				'font-weight' => '700',
			),
			$print
		);

		foreach ( $row->boxes as $box ) {
			foreach ( array( 2.35, 21.18 ) as $offset ) {
				$bar    = ( 0.29 + $random->next() * 0.24 ) * $mm;
				$period = ( 0.76 + $random->next() * 0.35 ) * $mm;
				$y      = $this->drawn( $box->y + 33.91 * $mm );
				$svg   .= $this->element(
					'line',
					array(
						'x1'               => $this->drawn( $box->x + $offset * $mm ),
						'x2'               => $this->drawn( $box->x + ( $offset + 13.53 ) * $mm ),
						'y1'               => $y,
						'y2'               => $y,
						'stroke'           => 'rgba(240,160,60,.92)',
						'stroke-width'     => $this->drawn( 1.24 * $mm ),
						'stroke-dasharray' => $this->drawn( $bar ) . ' ' . $this->drawn( $period - $bar ),
					)
				);
			}
		}

		return $svg;
	}

	/**
	 * Prints frame 0, the frame before the first photograph.
	 *
	 * @param SheetCell            $cell   The cell, of kind zero.
	 * @param SheetRect            $box    The cell's box.
	 * @param SheetRect            $window The cell's image window.
	 * @param RollEnds             $ends   How the roll starts and ends; its leak says where the light enters.
	 * @param string               $prefix The start of every ID in this sheet.
	 * @param array<string,string> $defs   The gradients defined so far, by ID; the ones this frame needs are added.
	 * @return string The drawing, as SVG.
	 */
	private function zero( SheetCell $cell, SheetRect $box, SheetRect $window, RollEnds $ends, string $prefix, array &$defs ): string {
		if ( 'half' === $cell->zero ) {
			$defs += array(
				$prefix . 'zero-half' => $this->gradient(
					'linear',
					$prefix . 'zero-half',
					array(),
					array( array( 0, '#ffd696', 0.95 ), array( 0.14, '#e88034', 0.85 ), array( 0.34, '#6e260e', 0.6 ), array( 0.6, '#1a0a06', 0.2 ), array( 1, '#1a0a06', 0 ) )
				),
			);

			return $this->rect( $window->x, $window->y, $window->w, $window->h, 'url(#' . $prefix . 'zero-half)' );
		}

		$dark = $this->rect( $window->x, $window->y, $window->w, $window->h, '#140805' );

		if ( 'dark' === $cell->zero ) {
			$defs += array(
				$prefix . 'zero-dark' => $this->gradient(
					'linear',
					$prefix . 'zero-dark',
					array(),
					array( array( 0, '#f6a04a', 0.42 ), array( 0.09, '#782c10', 0.22 ), array( 0.26, '#140804', 0.9 ), array( 1, '#140805', 1 ) )
				),
			);

			return $dark . $this->rect( $window->x, $window->y, $window->w, $window->h, 'url(#' . $prefix . 'zero-dark)' );
		}

		$at    = $this->short( $ends->leak_at );
		$defs += array(
			$prefix . 'leak' => $this->gradient(
				'radial',
				$prefix . 'leak',
				array(
					'cx'                => $at,
					'cy'                => '-.06',
					'r'                 => '.78',
					'gradientTransform' => 'translate(' . $at . ' -.06) scale(.3333 1) translate(-' . $at . ' .06)',
				),
				array( array( 0, '#ffecc4', 0.95 ), array( 0.22, '#ffa854', 0.78 ), array( 0.52, '#d65c1e', 0.42 ), array( 0.8, '#d65c1e', 0 ) )
			),
		);

		return $dark . $this->rect( $box->x, $box->y, $box->w, $box->h, 'url(#' . $prefix . 'leak)' );
	}

	/**
	 * Prints the layer over everything: the vignette of the print, dust, the sleeve's handwriting, the grease marks and the notes in the margin.
	 *
	 * @param ContactSheet                                                                    $sheet  The series.
	 * @param int                                                                             $number The sheet's number.
	 * @param int                                                                             $sheets How many sheets the series takes.
	 * @param array<int, array{x: float, w: float, label: string, rule: float, value: float}> $slots The sleeve's fields.
	 * @param string                                                                          $marks  The grease marks, as SVG.
	 * @param string                                                                          $prefix The start of every ID in this sheet.
	 * @param Prng                                                                            $random The sheet's generator, after the strips and their detail.
	 * @return string The layer, as SVG.
	 */
	private function marks_layer( ContactSheet $sheet, int $number, int $sheets, array $slots, string $marks, string $prefix, Prng $random ): string {
		$span  = SheetLayout::FIELD_RIGHT - SheetLayout::FIELD_LEFT;
		$depth = SheetLayout::FIELD_BOTTOM - SheetLayout::FIELD_TOP;
		$defs  = $this->gradient(
			'radial',
			$prefix . 'print',
			array(
				'cx' => '.5',
				'cy' => '.5',
				'r'  => '.75',
			),
			array( array( 0.6, '#000000', 0 ), array( 1, '#000000', 0.28 ) )
		);
		$svg   = $this->rect( SheetLayout::FIELD_LEFT, SheetLayout::FIELD_TOP, $span, $depth, 'url(#' . $prefix . 'print)' );

		for ( $speck = 0; $speck < 26; $speck++ ) {
			$x   = SheetLayout::FIELD_LEFT + $random->next() * $span;
			$y   = SheetLayout::FIELD_TOP + $random->next() * $depth;
			$big = $random->next() < 0.15;

			if ( $big ) {
				$shape = array(
					'cx'        => $this->drawn( $x ),
					'cy'        => $this->drawn( $y ),
					'rx'        => $this->drawn( 1.5 + $random->next() * 1.5 ),
					'ry'        => $this->drawn( 0.75 + $random->next() * 4.5 ),
					'transform' => 'rotate(' . $this->drawn( $random->next() * 180 ) . ' ' . $this->drawn( $x ) . ' ' . $this->drawn( $y ) . ')',
				);
			} else {
				$shape = array(
					'cx' => $this->drawn( $x ),
					'cy' => $this->drawn( $y ),
					'r'  => $this->drawn( 0.6 + $random->next() * 0.75 ),
				);
			}

			$shape['fill'] = 'rgba(255,248,236,' . $this->short( 0.35 + $random->next() * 0.5 ) . ')';
			$svg          .= $this->element( $big ? 'ellipse' : 'circle', $shape );
		}

		$values = array(
			$this->date_of( $sheet ),
			sprintf( '%03d', $sheet->number > 0 ? $sheet->number : $sheet->id % 1000 ),
			$this->capitals( $sheet->name ),
			(string) count( $sheet->frames ),
		);

		foreach ( $slots as $at => $slot ) {
			$size = 2 === $at ? 48.0 : 46.1;
			$svg .= $this->hand( $values[ $at ], $slot['value'], 124, $size, '', '#f4b63c', $random, $slot['x'] + $slot['w'] - $slot['value'] - 4, true );
		}

		$svg .= $marks . $this->amendment( $sheet, $number, $random );

		if ( $sheets > 1 ) {
			$svg .= $this->hand(
				sprintf(
					/* translators: 1: this sheet's number, 2: the number of sheets. */
					__( 'sheet %1$d / %2$d', 'negatif' ),
					$number,
					$sheets
				),
				1196,
				1517,
				28.0,
				'end',
				'#3c3c38'
			);
		}

		return $this->layer( 'negatif-sheet-marks', $defs, $svg );
	}

	/**
	 * Writes a name in capitals, the way the site's language does: in Turkish and Azerbaijani the dotted i becomes İ and the dotless ı becomes I. Done here rather than by a style, so the page and the loupe read the same letters whatever language the visitor's browser is in. It uses mbstring when the host has it, which is optional; without it only the ASCII letters become capitals, and the others stay as they were.
	 *
	 * @param string $text The name.
	 * @return string The name in capitals.
	 */
	private function capitals( string $text ): string {
		$locale = get_locale();

		if ( str_starts_with( $locale, 'tr' ) || str_starts_with( $locale, 'az' ) ) {
			$text = strtr(
				$text,
				array(
					'i' => 'İ',
					'ı' => 'I',
				)
			);
		}

		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $text, 'UTF-8' ) : strtoupper( $text );
	}

	/**
	 * Writes the date on the sleeve: the day the last frame was taken, else the last year.
	 *
	 * @param ContactSheet $sheet The series.
	 * @return string The date.
	 */
	private function date_of( ContactSheet $sheet ): string {
		$date = $sheet->last_taken > 0
			? wp_date( _x( 'j/n/y', 'the date written on the sleeve of a contact sheet, as a PHP date format', 'negatif' ), $sheet->last_taken )
			: false;

		return is_string( $date ) ? $date : (string) $sheet->last_year;
	}

	/**
	 * Prints the red note that says a series gained photos lately, with the quick flick under it.
	 *
	 * @param ContactSheet $sheet  The series.
	 * @param int          $number The sheet's number; only the first sheet is amended.
	 * @param Prng         $random The sheet's generator, after everything else on the sheet.
	 * @return string The note and its flick, as SVG; nothing when the series gained none or the sheet is not the first.
	 */
	private function amendment( ContactSheet $sheet, int $number, Prng $random ): string {
		if ( 1 !== $number || $sheet->added < 1 ) {
			return '';
		}

		$month = (int) wp_date( 'n', $sheet->added_at );
		$text  = sprintf( '+%1$d · %2$s.%3$s', $sheet->added, self::MONTHS[ max( 1, min( 12, $month ) ) - 1 ], wp_date( 'Y', $sheet->added_at ) );

		return $this->hand( $text, 615, 1517, 32.6, 'middle', 'rgba(166,61,47,.92)', $random )
			. $this->marks->stroke( $this->marks->slash( 515, 1527, 725, 1522, $random ), 'rgba(166,61,47,.85)', 4, $random );
	}

	/**
	 * Prints one handwritten note, each letter a little off.
	 *
	 * @param string    $text   The words.
	 * @param float     $x      The anchor's left position, in sheet units.
	 * @param float     $y      The baseline's top position.
	 * @param float     $size   The size of the letters.
	 * @param string    $anchor Which end of the words sits at $x: start, middle or end; empty for start.
	 * @param string    $fill   The pen's colour.
	 * @param Prng|null $random The generator, which sets how each letter sits; none for a note whose letters sit straight.
	 * @param float     $room   How wide the words may be before they are squeezed; 0 for no limit.
	 * @param bool      $turn   Whether the whole line is turned a little about its start.
	 * @return string The note, as SVG.
	 */
	private function hand( string $text, float $x, float $y, float $size, string $anchor, string $fill, ?Prng $random = null, float $room = 0.0, bool $turn = false ): string {
		$count   = $this->length( $text );
		$rotates = array();
		$drops   = array();

		for ( $i = 0; null !== $random && $i < $count; $i++ ) {
			$rotates[] = number_format( ( $random->next() * 2 - 1 ) * 4.5, 1, '.', '' );
		}

		for ( $i = 0; null !== $random && $i < $count; $i++ ) {
			$drops[] = number_format( ( $random->next() * 2 - 1 ) * 0.8, 2, '.', '' );
		}

		$attributes = array(
			'class'       => 'negatif-sheet-hand',
			'x'           => $this->drawn( $x ),
			'y'           => $this->drawn( $y ),
			'font-size'   => $this->drawn( $size ),
			'font-family' => self::HAND_FONT,
			'fill'        => $fill,
		);

		if ( null !== $random ) {
			$attributes['letter-spacing'] = '0.75';
			$attributes['rotate']         = implode( ' ', $rotates );
			$attributes['dy']             = implode( ' ', $drops );
		}

		if ( '' !== $anchor ) {
			$attributes['text-anchor'] = $anchor;
		}

		if ( $turn && null !== $random ) {
			$attributes['transform'] = 'rotate(' . $this->drawn( ( $random->next() * 2 - 1 ) * 1.6 ) . ' ' . $this->drawn( $x ) . ' ' . $this->drawn( $y ) . ')';
		}

		if ( $room > 0 && HandWidths::width( $text, $size, 0.75 ) > $room ) {
			$attributes['textLength']   = $this->drawn( $room );
			$attributes['lengthAdjust'] = 'spacingAndGlyphs';
		}

		return $this->element( 'text', $attributes, esc_html( $text ) );
	}

	/**
	 * Prints a line printed on the sleeve or on the film in the sheet's printing type.
	 *
	 * @param float                $x       The anchor's left position.
	 * @param float                $y       The baseline's top position.
	 * @param float                $size    The size of the letters.
	 * @param float                $spacing The room between letters.
	 * @param string               $fill    The ink's colour.
	 * @param string               $text    The words, already escaped.
	 * @param array<string,string> $more    More attributes to set.
	 * @return string The text, as SVG.
	 */
	private function printed( float $x, float $y, float $size, float $spacing, string $fill, string $text, array $more = array() ): string {
		return $this->element(
			'text',
			array_merge(
				array(
					'class'          => 'negatif-sheet-printed',
					'x'              => $this->drawn( $x ),
					'y'              => $this->drawn( $y ),
					'font-family'    => self::PRINT_FONT,
					'font-weight'    => '700',
					'font-size'      => $this->short( $size ),
					'letter-spacing' => $this->short( $spacing ),
					'fill'           => $fill,
				),
				$more
			),
			$text
		);
	}

	/**
	 * Prints one of a sheet's drawing layers: an SVG over the whole sheet that assistive technology skips and that carries its own definitions, because the loupe paints each layer as an image of its own.
	 *
	 * @param string $name    The layer's class.
	 * @param string $defs    What goes in its definitions: gradients and clip paths, as SVG.
	 * @param string $content What it draws, as SVG.
	 * @return string The layer.
	 */
	private function layer( string $name, string $defs, string $content ): string {
		return $this->element(
			'svg',
			array(
				'class'               => $name,
				'viewBox'             => '0 0 ' . SheetLayout::WIDTH . ' ' . SheetLayout::HEIGHT,
				'preserveAspectRatio' => 'none',
				'aria-hidden'         => 'true',
				'focusable'           => 'false',
			),
			( '' === $defs ? '' : '<defs>' . $defs . '</defs>' ) . $content
		);
	}

	/**
	 * Prints a gradient.
	 *
	 * @param string                                             $kind       'linear' or 'radial'.
	 * @param string                                             $id         The gradient's ID.
	 * @param array<string,string>                               $attributes Its other attributes.
	 * @param list<array{0: float|int, 1: string, 2: float|int}> $stops     Each stop's offset, colour and opacity.
	 * @return string The gradient, as SVG.
	 */
	private function gradient( string $kind, string $id, array $attributes, array $stops ): string {
		$inner = '';

		foreach ( $stops as $stop ) {
			$inner .= $this->element(
				'stop',
				array(
					'offset'       => $this->short( (float) $stop[0] ),
					'stop-color'   => $stop[1],
					'stop-opacity' => $this->short( (float) $stop[2] ),
				)
			);
		}

		return $this->element( $kind . 'Gradient', array_merge( array( 'id' => $id ), $attributes ), $inner );
	}

	/**
	 * Prints a rectangle.
	 *
	 * @param float                $x      The left edge.
	 * @param float                $y      The top edge.
	 * @param float                $w      The width.
	 * @param float                $h      The height.
	 * @param string               $fill   The fill.
	 * @param array<string,string> $more   More attributes to set.
	 * @return string The rectangle, as SVG.
	 */
	private function rect( float $x, float $y, float $w, float $h, string $fill, array $more = array() ): string {
		return $this->element(
			'rect',
			array_merge(
				$more,
				array(
					'x'      => $this->drawn( $x ),
					'y'      => $this->drawn( $y ),
					'width'  => $this->drawn( $w ),
					'height' => $this->drawn( $h ),
					'fill'   => $fill,
				)
			)
		);
	}

	/**
	 * Prints an element with its attributes escaped.
	 *
	 * @param string               $name       The element's name.
	 * @param array<string,string> $attributes The attributes, by name; the values are escaped here.
	 * @param string|null          $content    What goes inside, already escaped; null for an element that is closed at once.
	 * @return string The element.
	 */
	private function element( string $name, array $attributes, ?string $content = null ): string {
		$tag = '<' . $name;

		foreach ( $attributes as $key => $value ) {
			$tag .= ' ' . $key . '="' . esc_attr( $value ) . '"';
		}

		return null === $content ? $tag . '/>' : $tag . '>' . $content . '</' . $name . '>';
	}

	/**
	 * Writes a small number without trailing zeros, for gradients and opacities.
	 *
	 * @param float $value The number.
	 * @return string The number, with up to three decimals and a point.
	 */
	private function short( float $value ): string {
		$text = rtrim( rtrim( number_format( $value, 3, '.', '' ), '0' ), '.' );

		return '' === $text ? '0' : $text;
	}

	/**
	 * Writes a rectangle's place as data attributes, in sheet units.
	 *
	 * @param SheetRect $rect The rectangle.
	 * @return string The attributes.
	 */
	private function box_data( SheetRect $rect ): string {
		return 'data-x="' . esc_attr( $this->units( $rect->x ) ) . '" data-y="' . esc_attr( $this->units( $rect->y ) ) . '" data-w="' . esc_attr( $this->units( $rect->w ) ) . '" data-h="' . esc_attr( $this->units( $rect->h ) ) . '"';
	}

	/**
	 * Writes a rectangle's place as the value of a style attribute, in percentages of the sheet.
	 *
	 * @param SheetRect $rect The rectangle.
	 * @return string The declarations.
	 */
	private function box_style( SheetRect $rect ): string {
		return 'left:' . $this->x( $rect->x ) . ';top:' . $this->y( $rect->y ) . ';width:' . $this->x( $rect->w ) . ';height:' . $this->y( $rect->h );
	}

	/**
	 * Writes a length across the sheet as a percentage of its width.
	 *
	 * @param float $value The length, in sheet units.
	 * @return string The percentage, with four decimals and a point.
	 */
	private function x( float $value ): string {
		return number_format( $value / SheetLayout::WIDTH * 100, 4, '.', '' ) . '%';
	}

	/**
	 * Writes a length down the sheet as a percentage of its height.
	 *
	 * @param float $value The length, in sheet units.
	 * @return string The percentage, with four decimals and a point.
	 */
	private function y( float $value ): string {
		return number_format( $value / SheetLayout::HEIGHT * 100, 4, '.', '' ) . '%';
	}

	/**
	 * Writes a length in sheet units for a data attribute.
	 *
	 * @param float $value The length.
	 * @return string The number, with four decimals and a point.
	 */
	private function units( float $value ): string {
		return number_format( $value, 4, '.', '' );
	}

	/**
	 * Writes a length in sheet units for a drawing.
	 *
	 * @param float $value The length.
	 * @return string The number, with two decimals and a point.
	 */
	private function drawn( float $value ): string {
		return number_format( $value, 2, '.', '' );
	}
}
