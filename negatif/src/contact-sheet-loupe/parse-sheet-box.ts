import type { Crop } from './cover-crop';

/** The `data-*` values of an element, as the DOM holds them: text, or nothing. */
export type Dataset = Readonly< Record< string, string | undefined > >;

/**
 * Reads a number the markup wrote.
 *
 * @param value - The attribute's text, or `undefined` for an attribute that is not there.
 * @return The number, or `null` when the text is missing, empty or not a finite number.
 */
export function parseNumber( value: string | undefined ): number | null {
	if ( value === undefined || value.trim() === '' ) {
		return null;
	}
	const number = Number( value );
	return Number.isFinite( number ) ? number : null;
}

/**
 * Reads where a strip or a frame lies on its sheet, from the `data-x`, `data-y`, `data-w` and `data-h` the markup wrote, in sheet units.
 *
 * @param values - The element's dataset.
 * @return The rectangle, or `null` when any of the four is missing or not a number.
 */
export function parseSheetBox( values: Dataset ): Crop | null {
	const x = parseNumber( values.x );
	const y = parseNumber( values.y );
	const w = parseNumber( values.w );
	const h = parseNumber( values.h );
	if ( x === null || y === null || w === null || h === null ) {
		return null;
	}
	return { x, y, w, h };
}
