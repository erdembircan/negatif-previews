import { createElement, Fragment, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { MediaUpload } from '@wordpress/block-editor';
import {
	Button,
	ComboboxControl,
	Notice,
	RadioControl,
	TextControl,
	TextareaControl,
} from '@wordpress/components';
import {
	PluginDocumentSettingPanel,
	PluginPostStatusInfo,
} from '@wordpress/editor';
import { decodeEntities } from '@wordpress/html-entities';
import {
	type Place,
	type RestError,
	type Series,
	useDispatch,
	useSelect,
} from '@wordpress/data';
import { fileName, fileSummary } from '../lib/files';
import { findPlace } from '../lib/places';
import {
	PHOTO_ACCEPT,
	useHasPhotograph,
	usePhotograph,
	usePhotographChooser,
} from '../shared/photograph';
import { usePlace } from '../shared/place';
import { usePhotoDetails } from '../shared/series';

/**
 * Reads a REST failure's code and data, whatever was thrown.
 *
 * @param error - What the failed request threw.
 * @return The failure, or an empty one when it isn't an object.
 */
function restError( error: unknown ): RestError {
	return typeof error === 'object' && error !== null ? error : {};
}

/**
 * The Alt text panel: what the photograph shows, which becomes the image's alternative text. It shows only once the photo has a photograph.
 *
 * @return The panel, or nothing while the photo has no photograph.
 */
export function DescriptionPanel() {
	const { meta } = usePhotoDetails();
	const { editPost } = useDispatch( 'core/editor' );
	const hasPhotograph = useHasPhotograph();

	if ( ! hasPhotograph ) {
		return null;
	}

	return (
		<PluginDocumentSettingPanel
			name="description"
			title={ __( 'Alt text', 'negatif-photos' ) }
			className="negatif-photos-description-panel"
		>
			<TextareaControl
				label={ __( 'Alt text', 'negatif-photos' ) }
				hideLabelFromVision
				help={ __(
					"Describes the photograph for people who can't see it. Screen readers read it aloud; it isn't shown on the page.",
					'negatif-photos'
				) }
				placeholder={ __(
					'What the photograph shows',
					'negatif-photos'
				) }
				rows={ 3 }
				value={ meta.negatif_photos_description ?? '' }
				onChange={ ( value ) =>
					editPost( { meta: { negatif_photos_description: value } } )
				}
			/>
		</PluginDocumentSettingPanel>
	);
}

/**
 * The Series panel: the series the photo belongs to, and a way to add one. It shows only once the photo has a photograph.
 *
 * @return The panel, or nothing while the photo has no photograph.
 */
export function SeriesPanel() {
	const { terms, selected, canCreate } = useSelect( ( select ) => {
		const core = select( 'core' );
		return {
			terms:
				core.getEntityRecords< Series >( 'taxonomy', 'negatif_series', {
					per_page: -1,
					context: 'view',
				} ) ?? [],
			selected:
				select( 'core/editor' ).getEditedPostAttribute(
					'negatif_series'
				)?.[ 0 ] ?? null,
			canCreate:
				core.canUser( 'create', {
					kind: 'taxonomy',
					name: 'negatif_series',
				} ) === true,
		};
	}, [] );
	const { editPost } = useDispatch( 'core/editor' );
	const { saveEntityRecord } = useDispatch( 'core' );
	const [ adding, setAdding ] = useState( false );
	const [ name, setName ] = useState( '' );
	const [ failed, setFailed ] = useState( false );
	const hasPhotograph = useHasPhotograph();

	/**
	 * Makes a series photo's own.
	 *
	 * @param id - The series' term ID.
	 */
	function choose( id: number ) {
		editPost( { negatif_series: [ id ] } );
		setName( '' );
		setAdding( false );
		setFailed( false );
	}

	/**
	 * Saves the new series and selects it. A series that exists already is selected instead.
	 */
	async function add() {
		const trimmed = name.trim();
		if ( trimmed === '' ) {
			return;
		}
		try {
			const term = await saveEntityRecord< Series >(
				'taxonomy',
				'negatif_series',
				{ name: trimmed },
				{ throwOnError: true }
			);
			choose( term.id );
		} catch ( error ) {
			const { code, data } = restError( error );
			if ( code === 'term_exists' && data?.term_id ) {
				choose( data.term_id );
			} else {
				setFailed( true );
			}
		}
	}

	if ( ! hasPhotograph ) {
		return null;
	}

	return (
		<PluginDocumentSettingPanel
			name="series"
			title={ __( 'Series', 'negatif-photos' ) }
			className="negatif-photos-series-panel"
		>
			{ terms.length === 0 ? (
				<p>{ __( 'No series yet.', 'negatif-photos' ) }</p>
			) : (
				<RadioControl
					label={ __( 'Series', 'negatif-photos' ) }
					hideLabelFromVision
					selected={ selected === null ? null : String( selected ) }
					options={ terms.map( ( term ) => ( {
						label: decodeEntities( term.name ),
						value: String( term.id ),
					} ) ) }
					onChange={ ( value ) => choose( Number( value ) ) }
				/>
			) }
			{ canCreate && ! adding && (
				<Button
					variant="link"
					className="negatif-photos-add-series"
					onClick={ () => setAdding( true ) }
				>
					{ __( 'Add a series', 'negatif-photos' ) }
				</Button>
			) }
			{ canCreate && adding && (
				<>
					<TextControl
						label={ __( 'New series', 'negatif-photos' ) }
						value={ name }
						onChange={ setName }
					/>
					<Button variant="secondary" onClick={ () => void add() }>
						{ __( 'Add', 'negatif-photos' ) }
					</Button>
				</>
			) }
			{ failed && (
				<Notice status="error" isDismissible={ false }>
					{ __( "The series couldn't be added.", 'negatif-photos' ) }
				</Notice>
			) }
		</PluginDocumentSettingPanel>
	);
}

/**
 * The Place panel: where the photograph was taken, picked from the places used before or added as a new one. It shows only once the photo has a photograph.
 *
 * @return The panel, or nothing while the photo has no photograph.
 */
export function PlacePanel() {
	const { places, loaded, id } = usePlace();
	const canCreate = useSelect(
		( select ) =>
			select( 'core' ).canUser( 'create', {
				kind: 'taxonomy',
				name: 'negatif_place',
			} ) === true,
		[]
	);
	const { editPost } = useDispatch( 'core/editor' );
	const { saveEntityRecord } = useDispatch( 'core' );
	const [ adding, setAdding ] = useState( false );
	const [ name, setName ] = useState( '' );
	const [ failed, setFailed ] = useState( false );
	const hasPhotograph = useHasPhotograph();

	/**
	 * Makes a place the photo's own.
	 *
	 * @param placeId - The place's term ID.
	 */
	function choose( placeId: number ) {
		editPost( { negatif_place: [ placeId ] } );
		setName( '' );
		setAdding( false );
		setFailed( false );
	}

	/**
	 * Takes the place away from the photo.
	 */
	function clear() {
		editPost( { negatif_place: [] } );
	}

	/**
	 * Chooses the new place. A place that exists already, whatever its case, is chosen instead of being saved again.
	 */
	async function add() {
		const trimmed = name.trim();
		if ( trimmed === '' ) {
			return;
		}
		const known = findPlace( places, trimmed );
		if ( known ) {
			choose( known.id );
			return;
		}
		try {
			const term = await saveEntityRecord< Place >(
				'taxonomy',
				'negatif_place',
				{ name: trimmed },
				{ throwOnError: true }
			);
			choose( term.id );
		} catch ( error ) {
			const { code, data } = restError( error );
			if ( code === 'term_exists' && data?.term_id ) {
				choose( data.term_id );
			} else {
				setFailed( true );
			}
		}
	}

	if ( ! hasPhotograph ) {
		return null;
	}

	return (
		<PluginDocumentSettingPanel
			name="place"
			title={ __( 'Place', 'negatif-photos' ) }
			className="negatif-photos-place-panel"
		>
			{ loaded && places.length === 0 && (
				<p>{ __( 'No places yet.', 'negatif-photos' ) }</p>
			) }
			{ places.length > 0 && (
				<ComboboxControl
					label={ __( 'Place', 'negatif-photos' ) }
					hideLabelFromVision
					placeholder={ __( 'Where it was taken', 'negatif-photos' ) }
					allowReset
					__next40pxDefaultSize
					value={ id === null ? null : String( id ) }
					options={ places.map( ( place ) => ( {
						label: place.name,
						value: String( place.id ),
					} ) ) }
					onChange={ ( value ) =>
						value ? choose( Number( value ) ) : clear()
					}
				/>
			) }
			{ canCreate && ! adding && (
				<Button
					variant="link"
					className="negatif-photos-add-place"
					onClick={ () => setAdding( true ) }
				>
					{ __( 'Add a place', 'negatif-photos' ) }
				</Button>
			) }
			{ canCreate && adding && (
				<>
					<TextControl
						label={ __( 'New place', 'negatif-photos' ) }
						value={ name }
						onChange={ setName }
					/>
					<Button variant="secondary" onClick={ () => void add() }>
						{ __( 'Add', 'negatif-photos' ) }
					</Button>
				</>
			) }
			{ failed && (
				<Notice status="error" isDismissible={ false }>
					{ __( "The place couldn't be added.", 'negatif-photos' ) }
				</Notice>
			) }
		</PluginDocumentSettingPanel>
	);
}

/**
 * The File panel: the photograph's file, and ways to replace it. It shows only once the photo has a photograph.
 *
 * @return The panel, or nothing while the photo has no photograph.
 */
export function FilePanel() {
	const { media } = usePhotograph();
	const { choose, canUpload, upload } = usePhotographChooser();
	const { createErrorNotice } = useDispatch( 'core/notices' );
	const input = useRef< HTMLInputElement | null >( null );

	if ( media === null ) {
		return null;
	}

	return (
		<PluginDocumentSettingPanel
			name="file"
			title={ __( 'File', 'negatif-photos' ) }
			className="negatif-photos-file-panel"
		>
			<div className="negatif-photos-file">
				<dl>
					<dt>{ __( 'Name', 'negatif-photos' ) }</dt>
					<dd>{ fileName( media.source_url ) }</dd>
					<dt>{ __( 'Size', 'negatif-photos' ) }</dt>
					<dd>
						{ fileSummary(
							media.media_details.width,
							media.media_details.height,
							media.media_details.filesize
						) }
					</dd>
				</dl>
				{ canUpload && (
					<div className="negatif-photos-file-actions">
						<Button
							variant="secondary"
							onClick={ () => input.current?.click() }
						>
							{ __( 'Replace', 'negatif-photos' ) }
						</Button>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							title={ __(
								'Choose a photograph',
								'negatif-photos'
							) }
							value={ media.id }
							onSelect={ ( chosen ) => choose( chosen.id ) }
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ __( 'Media Library', 'negatif-photos' ) }
								</Button>
							) }
						/>
					</div>
				) }
				{ canUpload && (
					<input
						ref={ input }
						type="file"
						hidden
						accept={ PHOTO_ACCEPT }
						onChange={ ( event ) => {
							const file = event.target.files?.[ 0 ];
							event.target.value = '';
							if ( file ) {
								upload( file, {
									onError: ( message ) =>
										createErrorNotice( message, {
											type: 'snackbar',
										} ),
								} );
							}
						} }
					/>
				) }
			</div>
		</PluginDocumentSettingPanel>
	);
}

/**
 * What the Photo tab says while the photo has no photograph, in place of the panels that need one.
 *
 * @return A paragraph in the tab, or nothing once the photo has a photograph.
 */
export function WaitingForPhotograph() {
	const hasPhotograph = useHasPhotograph();
	const { canUpload } = usePhotographChooser();

	if ( hasPhotograph ) {
		return null;
	}

	return (
		<PluginPostStatusInfo className="negatif-photos-waiting">
			<p>
				{ canUpload
					? __(
							'Load a photograph into the frame first. Its alt text, series and place go here.',
							'negatif-photos'
						)
					: __(
							'Once an editor or an administrator adds the photograph, its alt text, series and place go here.',
							'negatif-photos'
						) }
			</p>
		</PluginPostStatusInfo>
	);
}
