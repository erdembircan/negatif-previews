/** What the pre-publish panel reminds a person of. None of them is needed to publish a photo. */
export type Reminder = 'title' | 'description' | 'series' | 'place';

interface PhotoState {
	title: string;
	description: string;
	hasSeries: boolean;
	hasPlace: boolean;
}

/**
 * Lists the details a photo has not been given yet, for the pre-publish panel to remind a person of.
 *
 * @param photo - What the photo has so far.
 * @return The details still missing, in the order the panel shows them.
 */
export function remindersFor( photo: PhotoState ): Reminder[] {
	const missing: Reminder[] = [];
	if ( photo.title.trim() === '' ) {
		missing.push( 'title' );
	}
	if ( photo.description.trim() === '' ) {
		missing.push( 'description' );
	}
	if ( ! photo.hasSeries ) {
		missing.push( 'series' );
	}
	if ( ! photo.hasPlace ) {
		missing.push( 'place' );
	}
	return missing;
}
