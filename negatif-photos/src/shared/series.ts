import { useRef } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import {
	type PhotoMeta,
	type Series,
	type SeriesPhoto,
	useSelect,
} from '@wordpress/data';
import { type FrameMember, gmtSeconds } from '../lib/frame';

/** The photo's series, and the published photos that are in it. */
interface SeriesInfo {
	/** The series' term ID, or null when the photo has none. */
	id: number | null;
	/** The series' name, or null when the photo has none or it hasn't loaded. */
	name: string | null;
	/** The published photos of the series, for working out frame numbers. */
	members: SeriesPhoto[];
}

/** What the editor knows of the photo's own details. */
interface PhotoDetails {
	meta: PhotoMeta;
	dateGmt: string | null;
	postId: number;
}

/**
 * Reads the photo's series and the published photos in it.
 *
 * @return The series' ID and name, and its published photos.
 */
export function useSeriesInfo(): SeriesInfo {
	return useSelect( ( select ): SeriesInfo => {
		const id =
			select( 'core/editor' ).getEditedPostAttribute(
				'negatif_series'
			)?.[ 0 ] ?? null;
		if ( id === null ) {
			return { id: null, name: null, members: [] };
		}
		const core = select( 'core' );
		const terms = core.getEntityRecords< Series >(
			'taxonomy',
			'negatif_series',
			{
				per_page: -1,
				context: 'view',
			}
		);
		const members = core.getEntityRecords< SeriesPhoto >(
			'postType',
			'negatif_photo',
			{
				negatif_series: id,
				status: 'publish',
				per_page: -1,
				context: 'view',
				_fields: 'id,date_gmt,featured_media,negatif_photos_taken',
			}
		);
		const name = terms?.find( ( term ) => term.id === id )?.name;
		return {
			id,
			name: name === undefined ? null : decodeEntities( name ),
			members: members ?? [],
		};
	}, [] );
}

/**
 * Reads the photo's own meta, GMT date and ID.
 *
 * @return The meta, the date and the post's ID.
 */
export function usePhotoDetails(): PhotoDetails {
	return useSelect( ( select ): PhotoDetails => {
		const editor = select( 'core/editor' );
		return {
			meta: editor.getEditedPostAttribute( 'meta' ) ?? {},
			dateGmt: editor.getEditedPostAttribute( 'date_gmt' ) ?? null,
			postId: editor.getCurrentPostId(),
		};
	}, [] );
}

/**
 * Turns the REST view of a series' photos into what the frame order works on.
 *
 * @param members - The published photos of the series.
 * @return The photos as frame members.
 */
export function frameMembers( members: SeriesPhoto[] ): FrameMember[] {
	return members.map( ( member ) => ( {
		id: member.id,
		taken: member.negatif_photos_taken,
		date: gmtSeconds( member.date_gmt ) ?? 0,
	} ) );
}

/**
 * Reads the time once, when the editor opens, so a new draft keeps one place in its series while it is edited.
 *
 * @return The time in seconds.
 */
export function useOpenedAt(): number {
	const opened = useRef< number | null >( null );
	if ( opened.current === null ) {
		opened.current = Math.floor( Date.now() / 1000 );
	}
	return opened.current;
}
