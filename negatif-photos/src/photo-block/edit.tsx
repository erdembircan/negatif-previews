import { createElement, useRef } from '@wordpress/element';
import { Spinner } from '@wordpress/components';
import { useBlockProps } from '@wordpress/block-editor';
import { frameOf, gmtSeconds, lastMember } from '../lib/frame';
import { yearOf } from '../lib/sleeve';
import { usePhotograph } from '../shared/photograph';
import { usePlace } from '../shared/place';
import {
	frameMembers,
	useOpenedAt,
	usePhotoDetails,
	useSeriesInfo,
} from '../shared/series';
import { Loader } from './loader';
import { Print } from './print';

/**
 * The Photo block in the editor: the film loader while the photo has no photograph, and the print once it has one.
 *
 * @return The block's editing view.
 */
export function Edit() {
	const blockProps = useBlockProps();
	const photograph = usePhotograph();
	const series = useSeriesInfo();
	const place = usePlace();
	const details = usePhotoDetails();
	const openedAt = useOpenedAt();
	// The photograph that was there when the editor opened is not "developed" again.
	const opened = useRef( photograph.id );

	const members = frameMembers( series.members );
	const created = Number(
		photograph.media?.media_details.image_meta?.created_timestamp ?? 0
	);
	const taken =
		created > 0 ? created : ( gmtSeconds( details.dateGmt ) ?? openedAt );
	const current = {
		id: details.postId,
		taken,
		date: gmtSeconds( details.dateGmt ) ?? openedAt,
	};

	if ( photograph.loading ) {
		return (
			<div { ...blockProps }>
				<Spinner />
			</div>
		);
	}

	if ( photograph.media === null ) {
		const others = members.filter( ( member ) => member.id !== current.id );
		const last = lastMember( members, current.id );
		const neighbour = series.members.find(
			( member ) => member.id === last?.id
		);
		return (
			<div { ...blockProps }>
				<Loader
					frame={ series.id === null ? 1 : others.length + 1 }
					neighbourMedia={ neighbour?.featured_media ?? 0 }
				/>
			</div>
		);
	}

	return (
		<Print
			media={ photograph.media }
			blockProps={ blockProps }
			developing={ photograph.id !== opened.current }
			description={ details.meta.negatif_photos_description ?? '' }
			seriesName={ series.name }
			frame={
				series.id === null ? null : frameOf( members, current ).frame
			}
			place={ place.name }
			year={ yearOf(
				photograph.media.media_details.image_meta?.created_timestamp,
				details.dateGmt,
				openedAt
			) }
		/>
	);
}
