/** The pictures the plugin's own folder gives the film loader's side frames. */
export interface SidePictures {
	/** The picture of the frame before, shown while the series has no photograph to show there; empty when unknown. */
	before: string;
	/** The picture of the frame after; empty when unknown. */
	after: string;
}

/**
 * Reads what the server told the editor about the side pictures. The data comes from outside this script, so it is checked, and anything that isn't an address gives an empty one.
 *
 * @param data - What the server put in the page, if anything.
 * @return The two pictures' addresses.
 */
export function sidePictures( data: unknown ): SidePictures {
	const read = ( key: string ): string => {
		const value: unknown =
			typeof data === 'object' && data !== null
				? Reflect.get( data, key )
				: undefined;
		return typeof value === 'string' ? value : '';
	};
	return { before: read( 'frameBefore' ), after: read( 'frameAfter' ) };
}
