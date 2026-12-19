/** A photo of a series, as the frame order sees it. Dates are Unix timestamps in seconds. */
export interface FrameMember {
	id: number;
	taken: number;
	date: number;
}

/**
 * Reads a date the REST API gives in GMT. It has no time zone suffix, so it is read as UTC and not as the browser's local time.
 *
 * @param dateGmt - For example `2025-03-14T07:12:00`.
 * @return Seconds since the Unix epoch, or null when the date is empty or invalid.
 */
export function gmtSeconds(
	dateGmt: string | null | undefined
): number | null {
	if ( ! dateGmt ) {
		return null;
	}
	const text = /(?:Z|[+-]\d\d:\d\d)$/.test( dateGmt )
		? dateGmt
		: `${ dateGmt }Z`;
	const milliseconds = Date.parse( text );
	return Number.isNaN( milliseconds ) ? null : milliseconds / 1000;
}

/**
 * Places a photo in its series: its frame number and how many frames the series has. Frames run in the order the pictures were taken, then by post date, then by ID. The photo counts once, whatever the other members say about it.
 *
 * @param members - The published photos of the series.
 * @param current - The photo being edited, with its own values.
 * @return The photo's frame, from 1, and the length of the series.
 */
export function frameOf(
	members: FrameMember[],
	current: FrameMember
): { frame: number; total: number } {
	const order = sorted( [
		...members.filter( ( member ) => member.id !== current.id ),
		current,
	] );
	return {
		frame: order.findIndex( ( member ) => member.id === current.id ) + 1,
		total: order.length,
	};
}

/**
 * Sorts photos into frame order: when the picture was taken, then the post date, then the ID.
 *
 * @param members - The photos.
 * @return A sorted copy.
 */
function sorted( members: FrameMember[] ): FrameMember[] {
	return [ ...members ].sort(
		( a, b ) => a.taken - b.taken || a.date - b.date || a.id - b.id
	);
}

/**
 * Finds the last frame of a series, apart from one photo.
 *
 * @param members - The published photos of the series.
 * @param exclude - The ID of a photo to leave out, such as the one being edited.
 * @return The last photo in frame order, or null when the series has no other photo.
 */
export function lastMember(
	members: FrameMember[],
	exclude: number
): FrameMember | null {
	const order = sorted(
		members.filter( ( member ) => member.id !== exclude )
	);
	return order[ order.length - 1 ] ?? null;
}
