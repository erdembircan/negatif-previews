/**
 * Works out how many pixels wide the loupe's canvas is. A screen whose pixel ratio is not a whole number, such as 1.25, makes the diameter times the ratio fractional, and a canvas, its image data and the loops over them must all agree on one whole number.
 *
 * @param diameter   - The glass's width on the page, in CSS pixels.
 * @param pixelRatio - How many device pixels make one CSS pixel.
 * @return The glass's width and height in device pixels, a whole number of at least one.
 */
export function glassSize( diameter: number, pixelRatio: number ): number {
	return Math.max( 1, Math.round( diameter * pixelRatio ) );
}
