import { barrelWarp } from './barrel-sample';

/** One ring of the glass, for a glass drawn as rings. */
export interface Ring {
	/** The ring's inner radius in the glass, in glass pixels. */
	inner: number;
	/** The ring's outer radius in the glass, in glass pixels. */
	outer: number;
	/** How many sheet pixels one glass pixel covers in this ring. */
	scale: number;
}

/**
 * Cuts the glass into rings, innermost first, and says how far each one looks. A glass that cannot read the sheet's pixels bends the sheet by drawing it once for each ring, a little larger toward the rim, instead of pixel by pixel. Each ring looks as far as the pixel-by-pixel glass looks at the ring's middle.
 *
 * @param radius   - The glass's radius, in glass pixels.
 * @param base     - How many sheet pixels one glass pixel covers at the centre.
 * @param strength - How strongly the glass bends toward the rim.
 * @param rings    - How many rings to cut the glass into.
 * @return The rings, from the centre outward.
 */
export function ringSources(
	radius: number,
	base: number,
	strength: number,
	rings: number
): Ring[] {
	const result: Ring[] = [];
	for ( let index = 0; index < rings; index++ ) {
		const inner = ( radius * index ) / rings;
		const outer = ( radius * ( index + 1 ) ) / rings;
		const middle = ( inner + outer ) / 2;
		const rim = ( middle * middle ) / ( radius * radius );
		result.push( {
			inner,
			outer,
			scale: base * barrelWarp( rim, strength ),
		} );
	}
	return result;
}
