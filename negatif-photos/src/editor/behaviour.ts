import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
	dispatch,
	select,
	subscribe,
	useDispatch,
	useSelect,
} from '@wordpress/data';
import { isIncompleteRefusal } from '../lib/refusal';
import { createPhotoTabKeeper, DOCUMENT_AREA } from '../lib/tab';
import { useHasPhotograph } from '../shared/photograph';

/** The names of the panels this plugin adds to a photo's sidebar. */
export const PANELS = [ 'description', 'series', 'place', 'file' ];

/**
 * Opens the four panels, unless they were opened before, then records that, so a panel a person closes later stays closed.
 */
function openPanelsOnce() {
	if (
		select( 'core/preferences' ).get( 'negatif-photos', 'panelsOpened' ) ===
		true
	) {
		return;
	}
	for ( const panel of PANELS ) {
		const name = `negatif-photos/${ panel }`;
		if ( ! select( 'core/editor' ).isEditorPanelOpened( name ) ) {
			dispatch( 'core/editor' ).toggleEditorPanelOpened( name );
		}
	}
	dispatch( 'core/preferences' ).set(
		'negatif-photos',
		'panelsOpened',
		true
	);
}

/**
 * Opens the four panels the first time a person edits a photo.
 *
 * The editor loads a person's saved preferences after it starts, and they replace what was set meanwhile: a person with none saved would never see the panels open. So the panels are opened again whenever the record that they were opened is missing.
 */
export function useOpenPanelsOnce() {
	useEffect( () => {
		openPanelsOnce();
		return subscribe( openPanelsOnce );
	}, [] );
}

/**
 * Takes away the panels a photo doesn't use: the featured image panel, because the photograph is the Photo block, and the series' and places' own panels, because the Series and Place panels replace them.
 */
export function useRemoveCorePanels() {
	useEffect( () => {
		dispatch( 'core/editor' ).removeEditorPanel( 'featured-image' );
		dispatch( 'core/editor' ).removeEditorPanel(
			'taxonomy-panel-negatif_series'
		);
		dispatch( 'core/editor' ).removeEditorPanel(
			'taxonomy-panel-negatif_place'
		);
	}, [] );
}

/**
 * Keeps the sidebar on the Photo tab when the Photo block is selected, which WordPress would switch to the Block tab.
 */
export function useKeepPhotoTab() {
	useEffect( () => {
		const keeper = createPhotoTabKeeper( { now: () => Date.now() } );
		return subscribe( () => {
			const show = keeper.update( {
				selectedBlockId:
					select( 'core/block-editor' ).getSelectedBlockClientId(),
				activeArea:
					select( 'core/interface' ).getActiveComplementaryArea(
						'core'
					) ?? null,
			} );
			if ( show ) {
				dispatch( 'core/interface' ).enableComplementaryArea(
					'core',
					DOCUMENT_AREA
				);
			}
		} );
	}, [] );
}

/** The name WordPress keeps this plugin's lock on saving under. */
const SAVING_LOCK = 'negatif-photos';

/**
 * Keeps Publish off while a photo that is not published yet has no photograph, which is all a photo needs to be published.
 *
 * WordPress has one lock on saving, and it switches off Save draft and Ctrl/Cmd+S together with Publish: there is no way to hold back Publish alone. So until it has a photograph, such a photo can't be saved by hand, though WordPress still autosaves its draft. A photo that is published already is never locked: the server lets it be updated without its photograph.
 */
export function usePublishLock() {
	const hasPhotograph = useHasPhotograph();
	const published = useSelect(
		( read ) => read( 'core/editor' ).isCurrentPostPublished(),
		[]
	);
	const { lockPostSaving, unlockPostSaving } = useDispatch( 'core/editor' );
	const locked = ! hasPhotograph && ! published;

	useEffect( () => {
		if ( locked ) {
			lockPostSaving( SAVING_LOCK );
		} else {
			unlockPostSaving( SAVING_LOCK );
		}
		return () => unlockPostSaving( SAVING_LOCK );
	}, [ locked, lockPostSaving, unlockPostSaving ] );
}

/** The notice that says why a photo was not published, kept under one ID so a second refusal replaces the first. */
const INCOMPLETE_NOTICE = 'negatif-photos-incomplete';

/**
 * Says why a photo was not published when the server refuses it for having no photograph, puts the post back to the status it had so it can still be saved as a draft, and takes the notice away once a save goes through.
 *
 * Publish is off while the photo has no photograph, so this notice is only the fallback for a refusal the editor didn't see coming, such as a photograph removed from the Media Library meanwhile. It has no action: with no photograph there is nothing to review, and the pre-publish panel can't be opened.
 */
export function useIncompleteNotice() {
	const refused = useSelect(
		( read ) =>
			isIncompleteRefusal(
				read( 'core' ).getLastEntitySaveError(
					'postType',
					'negatif_photo',
					read( 'core/editor' ).getCurrentPostId()
				)
			),
		[]
	);
	const { createErrorNotice, removeNotice } = useDispatch( 'core/notices' );
	const { editPost, closePublishSidebar } = useDispatch( 'core/editor' );

	useEffect( () => {
		if ( refused ) {
			// The refused request leaves the status it asked for in the edits, so every save would try to publish again and the draft could not be kept. The post goes back to the status it has.
			const saved =
				select( 'core/editor' ).getCurrentPostAttribute( 'status' );
			editPost( {
				status:
					saved === undefined || saved === 'auto-draft'
						? 'draft'
						: saved,
			} );
			// The panel has nothing to offer a photo with no photograph, so it is closed to leave the notice and the draft in view.
			closePublishSidebar();
			createErrorNotice(
				__(
					'A photo needs a photograph before it can be published.',
					'negatif-photos'
				),
				{ id: INCOMPLETE_NOTICE, isDismissible: true }
			);
		} else {
			removeNotice( INCOMPLETE_NOTICE );
		}
	}, [
		refused,
		createErrorNotice,
		removeNotice,
		editPost,
		closePublishSidebar,
	] );
}
