import { gmtSeconds } from './frame';

interface SleeveInput {
	seriesName: string | null;
	frame: number | null;
	place: string;
	year: number | null;
}

/** The camera data WordPress keeps for an image; every value is a string, or a number for the timestamp. */
export interface ImageMeta {
	camera?: string;
	lens?: string;
	aperture?: string;
	shutter_speed?: string;
	iso?: string;
	created_timestamp?: number | string;
}

/**
 * Writes a frame number with two digits at least.
 *
 * @param frame - The frame number.
 * @return For example `07`, or `123`.
 */
export function twoDigits( frame: number ): string {
	return String( frame ).padStart( 2, '0' );
}

/**
 * Splits the sleeve line into what is set in bold, what follows it, and whether the series is missing.
 *
 * @param input - The photo's series, frame, place and year.
 * @return The bold parts (series and frame), the rest (place and year), and whether the photo has no series.
 */
export function sleeveParts( input: SleeveInput ): {
	bold: string[];
	rest: string;
	missingSeries: boolean;
} {
	const missingSeries = input.seriesName === null || input.seriesName === '';
	const bold: string[] = [];
	if ( ! missingSeries && input.seriesName !== null ) {
		bold.push( input.seriesName );
		if ( input.frame !== null ) {
			bold.push( twoDigits( input.frame ) );
		}
	}
	const rest = [
		input.place.trim(),
		input.year !== null && input.year > 0 ? String( input.year ) : '',
	]
		.filter( ( part ) => part !== '' )
		.join( ', ' );
	return { bold, rest, missingSeries };
}

/**
 * Writes a number with one decimal at most, dropping a trailing `.0`.
 *
 * @param value - The number.
 * @return For example `5.6`, or `8` for 8.0.
 */
function trimmed( value: number ): string {
	return value.toFixed( 1 ).replace( /\.0$/, '' );
}

/**
 * Writes a shutter speed. Under a second it is a fraction when one over the speed is within one percent of a whole number of two or more, and also whenever it is shorter than a tenth of a second; else it is the seconds with at most one decimal.
 *
 * @param seconds - The shutter speed, above zero.
 * @return For example `1/250`, `1/33`, `0.4s` or `2s`.
 */
function shutter( seconds: number ): string {
	const inverse = 1 / seconds;
	const denominator = Math.round( inverse );
	return denominator >= 2 &&
		( Math.abs( inverse - denominator ) <= 0.01 * denominator ||
			seconds < 0.1 )
		? `1/${ denominator }`
		: `${ trimmed( Math.floor( seconds * 10 + 0.5 ) / 10 ) }s`;
}

/**
 * Reads a positive number out of a value WordPress keeps as text, where it writes `0` for a missing one.
 *
 * @param value - The value.
 * @return The number, or null when it is missing or not above zero.
 */
function positive( value: string | undefined ): number | null {
	const number = Number( value );
	return value !== undefined && number > 0 ? number : null;
}

/**
 * Writes the camera line of a photograph: the camera, the lens, then the exposure.
 *
 * @param meta - The image's camera data.
 * @return For example `FUJIFILM X100VI · 23mm F2 · f/5.6 · 1/250 · ISO 400`, or null when the file has none of it.
 */
export function cameraLine( meta: ImageMeta ): string | null {
	const aperture = positive( meta.aperture );
	const seconds = positive( meta.shutter_speed );
	const iso = positive( meta.iso );
	const parts = [
		meta.camera ?? '',
		meta.lens ?? '',
		aperture === null ? '' : `f/${ trimmed( aperture ) }`,
		seconds === null ? '' : shutter( seconds ),
		iso === null ? '' : `ISO ${ Math.round( iso ) }`,
	].filter( ( part ) => part !== '' );
	return parts.length === 0 ? null : parts.join( ' · ' );
}

/**
 * Finds the year a picture was taken: from its camera data, else from the photo's GMT date, else from the time given.
 *
 * @param createdTimestamp - The image's `created_timestamp`, in seconds; 0 or missing when unknown.
 * @param postDateGmt      - The photo's GMT date as the REST API gives it.
 * @param now              - The current time in seconds, for a draft with neither.
 * @return The year in UTC, or null when none of them is known.
 */
export function yearOf(
	createdTimestamp: number | string | undefined,
	postDateGmt: string | null | undefined,
	now?: number
): number | null {
	const created = Number( createdTimestamp );
	const seconds =
		created > 0 ? created : ( gmtSeconds( postDateGmt ) ?? now ?? null );
	return seconds === null
		? null
		: new Date( seconds * 1000 ).getUTCFullYear();
}
