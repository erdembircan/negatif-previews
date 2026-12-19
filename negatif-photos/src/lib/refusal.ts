/** The error code the server refuses to publish an incomplete photo with. */
export const INCOMPLETE_CODE = 'negatif_photos_incomplete';

/**
 * Tells whether a failed save was the server refusing to publish a photo that lacks something it needs.
 *
 * @param error - What the failed save threw, or whatever the store kept of it.
 * @return True when its code says the photo is incomplete.
 */
export function isIncompleteRefusal( error: unknown ): boolean {
	return (
		typeof error === 'object' &&
		error !== null &&
		Reflect.get( error, 'code' ) === INCOMPLETE_CODE
	);
}
