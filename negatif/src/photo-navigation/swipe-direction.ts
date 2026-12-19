/** The shortest sideways distance, in pixels, that counts as a swipe. */
const MIN_DISTANCE = 48;

/** How many times longer than its height a swipe must be, so a scroll is not taken for a swipe. */
const MIN_RATIO = 1.5;

/**
 * Tells which way a finger's movement steps through a series.
 *
 * @param dx - How far the finger moved sideways, in pixels; negative is leftward.
 * @param dy - How far the finger moved up or down, in pixels.
 * @return `next` for a leftward swipe, `previous` for a rightward one, and `null` when the movement is too short or too steep to be a swipe.
 */
export function swipeDirection(
	dx: number,
	dy: number
): 'next' | 'previous' | null {
	const across = Math.abs( dx );
	if ( across < MIN_DISTANCE || across < MIN_RATIO * Math.abs( dy ) ) {
		return null;
	}
	return dx < 0 ? 'next' : 'previous';
}
