/** A rectangle, in pixels. */
export interface Crop {
	x: number;
	y: number;
	w: number;
	h: number;
}

/**
 * Finds the part of a photograph that fills a frame the way CSS `object-fit: cover` does: the photograph is scaled until it covers the frame, and what spills over is cut off evenly on both sides.
 *
 * @param srcW - The photograph's width.
 * @param srcH - The photograph's height.
 * @param dstW - The frame's width.
 * @param dstH - The frame's height.
 * @return The part of the photograph to draw into the frame, in the photograph's pixels; the whole photograph when a size is not usable.
 */
export function coverCrop(
	srcW: number,
	srcH: number,
	dstW: number,
	dstH: number
): Crop {
	if ( ! ( srcW > 0 && srcH > 0 && dstW > 0 && dstH > 0 ) ) {
		return { x: 0, y: 0, w: Math.max( 0, srcW ), h: Math.max( 0, srcH ) };
	}
	const photoRatio = srcW / srcH;
	const frameRatio = dstW / dstH;
	if ( photoRatio > frameRatio ) {
		const w = srcH * frameRatio;
		return { x: ( srcW - w ) / 2, y: 0, w, h: srcH };
	}
	const h = srcW / frameRatio;
	return { x: 0, y: ( srcH - h ) / 2, w: srcW, h };
}
