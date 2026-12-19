import { createElement } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, Dashicon } from '@wordpress/components';
import { PluginPrePublishPanel } from '@wordpress/editor';
import { dispatch, select, useDispatch, useSelect } from '@wordpress/data';
import { remindersFor, type Reminder } from '../lib/checks';
import { DOCUMENT_AREA } from '../lib/tab';
import { canvasDocument, focusWhenReady } from './focus';

const REMINDERS: Reminder[] = [ 'title', 'description', 'series', 'place' ];

/**
 * Opens a panel of the Photo tab and shows the tab, so the control in it can take focus.
 *
 * @param panel - The panel's name, such as `description`.
 */
function showPanel( panel: string ) {
	dispatch( 'core/interface' ).enableComplementaryArea(
		'core',
		DOCUMENT_AREA
	);
	const name = `negatif-photos/${ panel }`;
	if ( ! select( 'core/editor' ).isEditorPanelOpened( name ) ) {
		dispatch( 'core/editor' ).toggleEditorPanelOpened( name );
	}
}

/**
 * Finds the control that fills in a detail.
 *
 * @param reminder - The detail that is missing.
 * @return The control, or null when it isn't on the page.
 */
function controlFor( reminder: Reminder ): HTMLElement | null {
	switch ( reminder ) {
		case 'title':
			return canvasDocument().querySelector< HTMLElement >(
				'.editor-post-title__input'
			);
		case 'description':
			return document.querySelector< HTMLElement >(
				'.negatif-photos-description-panel textarea'
			);
		case 'place':
			return (
				document.querySelector< HTMLElement >(
					'.negatif-photos-place-panel input'
				) ??
				document.querySelector< HTMLElement >(
					'.negatif-photos-place-panel .negatif-photos-add-place'
				)
			);
		case 'series':
			return (
				document.querySelector< HTMLElement >(
					'.negatif-photos-series-panel input[type="radio"]'
				) ??
				document.querySelector< HTMLElement >(
					'.negatif-photos-series-panel .components-button.is-link'
				)
			);
	}
}

/**
 * The reminders: the details a photo has not been given yet, each with a way to add it. Publish is never held back by them: a photo needs only its photograph, and Publish stays off until it has one.
 *
 * @return The list: each missing detail with a way to add it and an info button that explains it.
 */
function Reminders() {
	const missing = useSelect( ( read ) => {
		const editor = read( 'core/editor' );
		return remindersFor( {
			title: editor.getEditedPostAttribute( 'title' ),
			description:
				editor.getEditedPostAttribute( 'meta' )
					?.negatif_photos_description ?? '',
			hasSeries:
				( editor.getEditedPostAttribute( 'negatif_series' ) ?? [] )
					.length > 0,
			hasPlace:
				( editor.getEditedPostAttribute( 'negatif_place' ) ?? [] )
					.length > 0,
		} );
	}, [] );
	const { closePublishSidebar } = useDispatch( 'core/editor' );

	const names: Record< Reminder, string > = {
		title: __( 'Title', 'negatif-photos' ),
		description: __( 'Alt text', 'negatif-photos' ),
		series: __( 'Series', 'negatif-photos' ),
		place: __( 'Place', 'negatif-photos' ),
	};
	const explanations: Record< Reminder, string > = {
		title: __(
			'The title names the photograph on its page.',
			'negatif-photos'
		),
		description: __(
			'Alt text lets screen readers describe the photograph.',
			'negatif-photos'
		),
		series: __(
			'A series gives the photograph a frame number and neighbours.',
			'negatif-photos'
		),
		place: __(
			'The place shows under the photograph, before the year.',
			'negatif-photos'
		),
	};
	const fixes: Record< Reminder, string > = {
		title: __( 'Add a title', 'negatif-photos' ),
		description: __( 'Add alt text', 'negatif-photos' ),
		series: __( 'Choose a series', 'negatif-photos' ),
		place: __( 'Add a place', 'negatif-photos' ),
	};

	/**
	 * Closes the publish panel and moves focus to the control that fills in a detail.
	 *
	 * @param reminder - The detail that is missing.
	 */
	function fix( reminder: Reminder ) {
		closePublishSidebar();
		if ( reminder !== 'title' ) {
			showPanel( reminder );
		}
		focusWhenReady( () => controlFor( reminder ) );
	}

	return (
		<ul className="negatif-photos-checks">
			{ REMINDERS.map( ( reminder ) =>
				missing.includes( reminder ) ? (
					<li key={ reminder } className="is-missing">
						<Button
							className="negatif-photos-checks-info"
							icon="info-outline"
							label={ explanations[ reminder ] }
							showTooltip
							size="small"
						/>
						<Button
							variant="link"
							onClick={ () => fix( reminder ) }
						>
							{ fixes[ reminder ] }
						</Button>
					</li>
				) : (
					<li key={ reminder } className="is-met">
						<Dashicon icon="yes-alt" aria-hidden="true" />
						<span>{ names[ reminder ] }</span>
					</li>
				)
			) }
		</ul>
	);
}

/**
 * The pre-publish panel: reminders of the details a photo can still be given before it goes live.
 *
 * @return The panel.
 */
export function PrePublishPanel() {
	return (
		<PluginPrePublishPanel
			title={ __( 'Before publishing', 'negatif-photos' ) }
			initialOpen
		>
			<Reminders />
		</PluginPrePublishPanel>
	);
}
