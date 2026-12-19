/** The widest a sheet's snapshot may be, in pixels. */
const MAX_WIDTH = 3200;

/** The width of a contact sheet, in sheet units. */
const SHEET_WIDTH = 1230;

/**
 * Works out how much to scale a sheet when it is painted for the loupe: enough that the glass, which magnifies the sheet, still has a pixel for every pixel of the screen, and no more than a large sheet needs.
 *
 * @param renderedWidth - The sheet's width on the page, in CSS pixels.
 * @param zoom          - How much the glass magnifies at its centre.
 * @param pixelRatio    - How many device pixels make one CSS pixel.
 * @return Device pixels per sheet unit: the zoomed width over the sheet's width, but at most the largest snapshot allows.
 */
export function snapshotScale(
	renderedWidth: number,
	zoom: number,
	pixelRatio: number
): number {
	return Math.min(
		MAX_WIDTH / SHEET_WIDTH,
		( renderedWidth * zoom * pixelRatio ) / SHEET_WIDTH
	);
}
