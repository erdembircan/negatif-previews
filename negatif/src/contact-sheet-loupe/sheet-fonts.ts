/** One font file the sheet's drawings use, as the page's module data lists it. */
export interface SheetFont {
	family: string;
	weight: string;
	/** The characters the file covers, as a CSS `unicode-range`; empty for all of them. */
	range: string;
	url: string;
	/** Which drawings of the sheet the font is for: the printed type of the sleeve and film, or the handwriting. */
	use: 'print' | 'hand';
}

/** A font file loaded into the page, ready to be written into a drawing's own style. */
export interface FontFace {
	family: string;
	weight: string;
	range: string;
	/** The file as a `data:` URL. */
	data: string;
}

/**
 * Checks that a value is a plain object.
 *
 * @param value - The value.
 * @return Whether it is an object that is not `null` or an array.
 */
function isRecord( value: unknown ): value is Record< string, unknown > {
	return (
		typeof value === 'object' && value !== null && ! Array.isArray( value )
	);
}

/**
 * Reads the list of fonts the theme put in the loupe script's module data.
 *
 * @param data - The module data: `{ fonts: [ { family, weight, range, url, use } ] }`.
 * @return The fonts that are complete; an empty list for data that has none.
 */
export function readFontList( data: unknown ): SheetFont[] {
	if ( ! isRecord( data ) || ! Array.isArray( data.fonts ) ) {
		return [];
	}
	const fonts: SheetFont[] = [];
	for ( const entry of data.fonts as unknown[] ) {
		if ( ! isRecord( entry ) ) {
			continue;
		}
		const { family, weight, range, url, use } = entry;
		if (
			typeof family === 'string' &&
			typeof weight === 'string' &&
			typeof range === 'string' &&
			typeof url === 'string' &&
			family !== '' &&
			weight !== '' &&
			url !== '' &&
			( use === 'print' || use === 'hand' )
		) {
			fonts.push( { family, weight, range, url, use } );
		}
	}
	return fonts;
}

/**
 * Takes the characters out of a value that could end a CSS rule or a style element.
 *
 * @param value - The value.
 * @return The value without them.
 */
function plain( value: string ): string {
	return value.replace( /[{};<>"\\]/g, '' );
}

/**
 * Takes the characters out of a `data:` URL that could end a CSS `url()` or a style element.
 *
 * @param value - The URL.
 * @return The URL without them.
 */
function plainUrl( value: string ): string {
	return value.replace( /[(){}<>"'\\\s]/g, '' );
}

/**
 * Writes `@font-face` rules for fonts that are already loaded, so a drawing that is painted as an image has them with it.
 *
 * @param faces - The fonts, with each file as a `data:` URL.
 * @return The rules, one after another; empty for no fonts.
 */
export function fontFaceCss( faces: FontFace[] ): string {
	return faces
		.map( ( face ) => {
			const range =
				face.range === ''
					? ''
					: `unicode-range:${ plain( face.range ) };`;
			return `@font-face{font-family:"${ face.family.replace(
				/["\\]/g,
				''
			) }";font-weight:${ plain(
				face.weight
			) };src:url(${ plainUrl( face.data ) }) format("woff2");${ range }}`;
		} )
		.join( '' );
}

/**
 * Puts a style into an SVG's text, first inside its root element.
 *
 * @param svg - The SVG as text.
 * @param css - The style's rules.
 * @return The SVG with a `<style>` element after its opening tag; the text unchanged when there is no style or no opening tag.
 */
export function withStyle( svg: string, css: string ): string {
	if ( css === '' ) {
		return svg;
	}
	const open = /<svg\b[^>]*>/.exec( svg );
	if ( open === null ) {
		return svg;
	}
	const end = open.index + open[ 0 ].length;
	return `${ svg.slice( 0, end ) }<style>${ css }</style>${ svg.slice( end ) }`;
}
