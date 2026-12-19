/** Where a pixel of the glass looks on the sheet, as a distance from the point under the glass's centre. */
export interface SourceOffset {
	x: number;
	y: number;
}

/**
 * Works out how much farther than at the centre the glass looks at a distance from its centre. A fisheye glass magnifies less and less toward its rim, so the sheet seems to curve away.
 *
 * @param rim      - The squared distance from the centre as a share of the squared radius: 0 at the centre, 1 at the rim.
 * @param strength - How strongly the glass bends toward the rim.
 * @return The factor the centre's step across the sheet grows by at that distance.
 */
export function barrelWarp( rim: number, strength: number ): number {
	return 1 + strength * rim * rim;
}

/**
 * Finds where on the sheet one pixel of the glass looks.
 *
 * @param dx       - The pixel's distance right of the glass's centre, in glass pixels.
 * @param dy       - The pixel's distance below the glass's centre, in glass pixels.
 * @param radius   - The glass's radius, in glass pixels.
 * @param base     - How many sheet pixels one glass pixel covers at the centre.
 * @param strength - How strongly the glass bends toward the rim.
 * @return The place to look, as an offset in sheet pixels from the point under the glass's centre, or `null` for a pixel outside the glass.
 */
export function barrelSample(
	dx: number,
	dy: number,
	radius: number,
	base: number,
	strength: number
): SourceOffset | null {
	const rim = ( dx * dx + dy * dy ) / ( radius * radius );
	if ( rim > 1 ) {
		return null;
	}
	const step = base * barrelWarp( rim, strength );
	return { x: dx * step, y: dy * step };
}
