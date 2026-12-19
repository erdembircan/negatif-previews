/**
 * Finds the place a name already belongs to, ignoring the case of the letters and the spaces around the name.
 *
 * @param places - The places to look in, with their names decoded.
 * @param name   - The name to look for.
 * @return The first place with that name, or undefined when there is none or the name is empty.
 */
export function findPlace< T extends { name: string } >(
	places: T[],
	name: string
): T | undefined {
	const wanted = name.trim().toLocaleLowerCase();
	if ( wanted === '' ) {
		return undefined;
	}
	return places.find(
		( place ) => place.name.trim().toLocaleLowerCase() === wanted
	);
}
