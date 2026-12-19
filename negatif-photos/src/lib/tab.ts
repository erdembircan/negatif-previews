/** The sidebar area that holds the post's own panels. */
export const DOCUMENT_AREA = 'edit-post/document';

/** The sidebar area that holds the selected block's settings. */
export const BLOCK_AREA = 'edit-post/block';

interface TabKeeperOptions {
	/** Reads the current time in milliseconds. */
	now: () => number;
	/** How long after a new selection the sidebar may be switched back, in milliseconds. */
	windowMs?: number;
}

interface EditorState {
	selectedBlockId: string | null;
	activeArea: string | null;
}

/**
 * Keeps the sidebar on the Photo tab when the photo's block is selected. WordPress switches the sidebar to the Block tab whenever a block is selected. The keeper arms a short window when a new block is selected, and in that window asks once for the document area to be shown again. A Block tab chosen by hand after the window stays.
 *
 * @param options - The clock, and how long the window lasts (one second by default).
 * @return An object whose `update` takes the editor's state each time it changes, and says whether to show the document area now.
 */
export function createPhotoTabKeeper( options: TabKeeperOptions ): {
	update: ( state: EditorState ) => boolean;
} {
	const windowMs = options.windowMs ?? 1000;
	let selected: string | null = null;
	let armedAt: number | null = null;

	return {
		update( state ) {
			const time = options.now();
			if ( state.selectedBlockId !== selected ) {
				selected = state.selectedBlockId;
				armedAt = selected === null ? null : time;
			}
			if ( armedAt === null ) {
				return false;
			}
			if ( time - armedAt > windowMs ) {
				armedAt = null;
				return false;
			}
			if ( state.activeArea === BLOCK_AREA ) {
				armedAt = null;
				return true;
			}
			return false;
		},
	};
}
