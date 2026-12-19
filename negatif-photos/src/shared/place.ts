import { useMemo } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { type Place, useSelect } from '@wordpress/data';

/** The query for every place, the same one wherever places are read. */
const QUERY = { per_page: -1, context: 'view' } as const;

/** The places there are, and the photo's own. */
interface PlaceInfo {
	/** Every place, with its name decoded. */
	places: Place[];
	/** Whether the places have loaded. */
	loaded: boolean;
	/** The photo's place's term ID, or null when it has none. */
	id: number | null;
	/** The photo's place's name, or '' when it has none or the places haven't loaded. */
	name: string;
}

/**
 * Reads the places used before and the photo's own place.
 *
 * @return Every place, whether they have loaded, and the photo's place's ID and name.
 */
export function usePlace(): PlaceInfo {
	const { terms, loaded, id } = useSelect( ( select ) => {
		const core = select( 'core' );
		return {
			terms: core.getEntityRecords< Place >(
				'taxonomy',
				'negatif_place',
				QUERY
			),
			loaded: core.hasFinishedResolution( 'getEntityRecords', [
				'taxonomy',
				'negatif_place',
				QUERY,
			] ),
			id:
				select( 'core/editor' ).getEditedPostAttribute(
					'negatif_place'
				)?.[ 0 ] ?? null,
		};
	}, [] );
	const places = useMemo(
		() =>
			( terms ?? [] ).map( ( term ) => ( {
				id: term.id,
				name: decodeEntities( term.name ),
			} ) ),
		[ terms ]
	);

	return {
		places,
		loaded,
		id,
		name: places.find( ( place ) => place.id === id )?.name ?? '',
	};
}
