import { useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { type Media, useDispatch, useSelect } from '@wordpress/data';
import { ACCEPT, isAcceptedPhoto } from '../lib/files';

/** How the photographs are read. */
const VIEW = { context: 'view' } as const;

/** What `usePhotograph` reports about the photo's photograph. */
interface Photograph {
	/** The attachment's ID; 0 when the photo has none. */
	id: number;
	/** The attachment, once it has loaded. */
	media: Media | null;
	/** True while the attachment is being fetched. */
	loading: boolean;
}

/**
 * Reads the photo's photograph, which is the post's featured image.
 *
 * @return The photograph's ID, its attachment, and whether the attachment is still loading.
 */
export function usePhotograph(): Photograph {
	return useSelect( ( select ): Photograph => {
		const id =
			select( 'core/editor' ).getEditedPostAttribute( 'featured_media' );
		if ( ! id ) {
			return { id: 0, media: null, loading: false };
		}
		const core = select( 'core' );
		// The view context, as WordPress's own featured image panel reads it: a user who didn't upload the image may read it, but not edit it.
		const media = core.getMedia( id, VIEW ) ?? null;
		return {
			id,
			media,
			loading:
				media === null &&
				! core.hasFinishedResolution( 'getMedia', [ id, VIEW ] ),
		};
	}, [] );
}

/**
 * Tells whether the photo has a photograph yet, without waiting for the attachment to load.
 *
 * @return True once the photo has a featured image.
 */
export function useHasPhotograph(): boolean {
	return useSelect(
		( select ) =>
			Number(
				select( 'core/editor' ).getEditedPostAttribute(
					'featured_media'
				)
			) > 0,
		[]
	);
}

/** What the loader and the File panel can do to change the photograph. */
interface PhotographChooser {
	/** Makes an attachment of the Media Library the photograph. */
	choose: ( id: number ) => void;
	/** True when the user may upload files; a user who may not can still choose from the Media Library. */
	canUpload: boolean;
	/** Uploads a file and makes it the photograph. The file's type is checked first. */
	upload: ( file: File, handlers: UploadHandlers ) => void;
}

interface UploadHandlers {
	/** Called when the file starts uploading. */
	onStart?: () => void;
	/** Called with a message for the person when the file is refused or the upload fails. */
	onError: ( message: string ) => void;
	/** Called when the upload has finished, with the photo's new photograph set. */
	onDone?: () => void;
}

/** The `accept` attribute for a file input that takes a photograph. */
export const PHOTO_ACCEPT = ACCEPT;

/**
 * Gives the ways to change the photograph: choosing from the Media Library and uploading a file.
 *
 * @return The functions that change the photograph.
 */
export function usePhotographChooser(): PhotographChooser {
	const { editPost } = useDispatch( 'core/editor' );
	const mediaUpload = useSelect(
		( select ) => select( 'core/block-editor' ).getSettings().mediaUpload,
		[]
	);

	const choose = useCallback(
		( id: number ) => editPost( { featured_media: id } ),
		[ editPost ]
	);

	const upload = useCallback(
		( file: File, handlers: UploadHandlers ) => {
			if ( ! isAcceptedPhoto( file.type ) ) {
				handlers.onError(
					__(
						"This file isn't a photograph Negatif can read. Use a JPEG, PNG, WebP or AVIF file.",
						'negatif-photos'
					)
				);
				return;
			}
			if ( ! mediaUpload ) {
				return;
			}
			let finished = false;
			handlers.onStart?.();
			mediaUpload( {
				allowedTypes: [ 'image' ],
				filesList: [ file ],
				onFileChange: ( files ) => {
					const uploaded = files[ 0 ];
					// The editor first reports the file as a local preview with no ID.
					if (
						finished ||
						! uploaded?.id ||
						uploaded.url?.startsWith( 'blob:' )
					) {
						return;
					}
					finished = true;
					editPost( { featured_media: uploaded.id } );
					handlers.onDone?.();
				},
				onError: ( error ) => {
					if ( ! finished ) {
						finished = true;
						handlers.onError(
							typeof error === 'string' ? error : error.message
						);
					}
				},
			} );
		},
		[ editPost, mediaUpload ]
	);

	return { choose, canUpload: mediaUpload !== undefined, upload };
}
