import { createElement, Fragment } from '@wordpress/element';
import { registerPlugin } from '@wordpress/plugins';
import { PrePublishPanel } from './editor/prepublish';
import {
	useIncompleteNotice,
	useKeepPhotoTab,
	useOpenPanelsOnce,
	usePublishLock,
	useRemoveCorePanels,
} from './editor/behaviour';
import {
	DescriptionPanel,
	FilePanel,
	PlacePanel,
	SeriesPanel,
	WaitingForPhotograph,
} from './editor/panels';

/**
 * The photo editor's plugin: the four sidebar panels, held back until the photo has a photograph, Publish held off until then too, the reminders before publishing, and the behaviour that keeps them in view.
 *
 * @return The plugin's panels.
 */
function PhotoEditor() {
	useOpenPanelsOnce();
	useRemoveCorePanels();
	useKeepPhotoTab();
	usePublishLock();
	useIncompleteNotice();

	return (
		<>
			<WaitingForPhotograph />
			<DescriptionPanel />
			<SeriesPanel />
			<PlacePanel />
			<FilePanel />
			<PrePublishPanel />
		</>
	);
}

registerPlugin( 'negatif-photos', { icon: 'camera', render: PhotoEditor } );
