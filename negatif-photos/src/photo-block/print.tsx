import { createElement, Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { Media } from '@wordpress/data';
import type { HTMLAttributes } from 'react';
import { cameraLine, sleeveParts } from '../lib/sleeve';

interface PrintProps {
	blockProps: HTMLAttributes< HTMLElement >;
	/** True when the photograph changed while the editor was open, so it fades up as it develops. */
	developing: boolean;
	media: Media;
	description: string;
	seriesName: string | null;
	frame: number | null;
	place: string;
	year: number | null;
}

/**
 * The print: the photograph, and its sleeve line.
 *
 * @param props - The photograph and what is printed under it.
 * @return The print.
 */
export function Print( props: PrintProps ) {
	const sleeve = sleeveParts( {
		seriesName: props.seriesName,
		frame: props.frame,
		place: props.place,
		year: props.year,
	} );
	const camera = cameraLine( props.media.media_details.image_meta ?? {} );
	const source =
		props.media.media_details.sizes?.large?.source_url ??
		props.media.source_url;

	return (
		<figure { ...props.blockProps }>
			<img
				className={
					'negatif-photos-print' +
					( props.developing ? ' is-developing' : '' )
				}
				src={ source }
				alt={ props.description }
			/>
			<figcaption>
				<p className="negatif-photos-sleeve">
					{ sleeve.missingSeries ? (
						<span className="negatif-photos-sleeve-missing">
							{ __( 'no series', 'negatif-photos' ) }
						</span>
					) : (
						sleeve.bold.map( ( part, index ) => (
							<Fragment key={ index }>
								{ index > 0 && ' · ' }
								<b>{ part }</b>
							</Fragment>
						) )
					) }
					{ sleeve.rest !== '' && ` · ${ sleeve.rest }` }
					<br />
					{ camera ?? (
						<span className="negatif-photos-sleeve-missing">
							{ __( 'No camera data', 'negatif-photos' ) }
						</span>
					) }
				</p>
			</figcaption>
		</figure>
	);
}
