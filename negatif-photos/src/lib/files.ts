const ACCEPTED_TYPES = [
	'image/jpeg',
	'image/png',
	'image/webp',
	'image/avif',
];

/** The file types a photograph may be, as the `accept` attribute of a file input lists them. */
export const ACCEPT = ACCEPTED_TYPES.join( ',' );

/**
 * Tells whether a file's type is one Negatif can read a photograph from.
 *
 * @param mimeType - The file's MIME type.
 * @return True for JPEG, PNG, WebP and AVIF.
 */
export function isAcceptedPhoto( mimeType: string ): boolean {
	return ACCEPTED_TYPES.includes( mimeType );
}

/**
 * Writes a file's size in decimal units: whole kilobytes below a megabyte, megabytes with one decimal from there.
 *
 * @param bytes - The size in bytes.
 * @return For example `14 KB` or `8.4 MB`.
 */
export function fileSize( bytes: number ): string {
	const kilobytes = Math.max( 1, Math.round( bytes / 1000 ) );
	if ( kilobytes < 1000 ) {
		return `${ kilobytes } KB`;
	}
	return `${ ( bytes / 1_000_000 ).toFixed( 1 ) } MB`;
}

/**
 * Reads the file name out of a file's address.
 *
 * @param url - The file's address.
 * @return The name, such as `photo-exif.webp`, with percent-encoding undone.
 */
export function fileName( url: string ): string {
	const last = url.split( /[?#]/ )[ 0 ]?.split( '/' ).pop() ?? '';
	try {
		return decodeURIComponent( last );
	} catch {
		return last;
	}
}

/**
 * Describes a photograph's file: its size in pixels and its weight.
 *
 * @param width  - The width in pixels, when known.
 * @param height - The height in pixels, when known.
 * @param bytes  - The file's size in bytes, when known.
 * @return For example `1800 × 1200 · 14 KB`; parts that are unknown are left out.
 */
export function fileSummary(
	width: number | undefined,
	height: number | undefined,
	bytes: number | undefined
): string {
	return [
		width && height ? `${ width } × ${ height }` : '',
		bytes ? fileSize( bytes ) : '',
	]
		.filter( ( part ) => part !== '' )
		.join( ' · ' );
}
