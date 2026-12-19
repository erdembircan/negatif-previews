import { createElement, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { MediaUpload } from '@wordpress/block-editor';
import { type Media, useSelect } from '@wordpress/data';
import { sidePictures } from '../lib/pictures';
import { twoDigits } from '../lib/sleeve';
import { PHOTO_ACCEPT, usePhotographChooser } from '../shared/photograph';

interface LoaderProps {
	/** The frame this photo will be in its series. */
	frame: number;
	/** The attachment ID of the series' last photo, to show beside the empty frame; 0 shows the plugin's own picture instead. */
	neighbourMedia: number;
}

/**
 * Picks the small image of an attachment for the film strip.
 *
 * @param media - The attachment.
 * @return The image's address.
 */
function stripImage( media: Media ): string {
	const sizes = media.media_details.sizes;
	return (
		sizes?.medium?.source_url ??
		sizes?.thumbnail?.source_url ??
		media.source_url
	);
}

/**
 * The film loader: an empty frame in a strip cut from the roll, where a photograph is dropped, uploaded or chosen from the Media Library.
 *
 * @param props - The frame this photo will be, and the photograph of the frame before it.
 * @return The loader.
 */
export function Loader( props: LoaderProps ) {
	const { frame, neighbourMedia } = props;
	const { choose, canUpload, upload } = usePhotographChooser();
	const input = useRef< HTMLInputElement | null >( null );
	const [ isOver, setIsOver ] = useState( false );
	const [ uploading, setUploading ] = useState< string | null >( null );
	const [ error, setError ] = useState( '' );
	const neighbour = useSelect(
		( select ) =>
			neighbourMedia > 0
				? ( select( 'core' ).getMedia( neighbourMedia, {
						context: 'view',
					} ) ?? null )
				: null,
		[ neighbourMedia ]
	);

	/**
	 * Uploads the file that was dropped or chosen, and shows its progress or its problem in the frame.
	 *
	 * @param file - The file.
	 */
	function take( file: File ) {
		setError( '' );
		upload( file, {
			onStart: () => setUploading( file.name ),
			onError: ( message ) => {
				setUploading( null );
				setError( message );
			},
			onDone: () => setUploading( null ),
		} );
	}

	const pictures = sidePictures(
		Reflect.get( window, 'negatifPhotosEditor' )
	);
	const beforePicture = neighbour ? stripImage( neighbour ) : pictures.before;
	const previous = frame > 1 ? twoDigits( frame - 1 ) : '';

	return (
		<div
			className={ 'negatif-photos-loader' + ( isOver ? ' is-over' : '' ) }
			onDragEnter={ ( event ) => {
				event.preventDefault();
				setIsOver( canUpload );
			} }
			onDragOver={ ( event ) => {
				event.preventDefault();
				setIsOver( canUpload );
			} }
			onDragLeave={ ( event ) => {
				if (
					! event.currentTarget.contains(
						event.relatedTarget as Node | null
					)
				) {
					setIsOver( false );
				}
			} }
			onDrop={ ( event ) => {
				event.preventDefault();
				event.stopPropagation();
				setIsOver( false );
				const file = event.dataTransfer.files[ 0 ];
				// A user who cannot upload has nothing to drop a file on.
				if ( file && canUpload ) {
					take( file );
				}
			} }
		>
			<div className="negatif-photos-loader-row">
				<div
					className="negatif-photos-loader-neighbour is-before"
					aria-hidden="true"
				>
					<span className="negatif-photos-loader-number">
						{ previous }
					</span>
					{ beforePicture !== '' && (
						<img src={ beforePicture } alt="" />
					) }
				</div>
				<div className="negatif-photos-loader-frame">
					<span
						className="negatif-photos-loader-number"
						aria-hidden="true"
					>
						{ twoDigits( frame ) }
					</span>
					{ uploading === null ? (
						<div className="negatif-photos-loader-idle">
							<p className="negatif-photos-loader-title">
								{ __( 'Load a negative', 'negatif-photos' ) }
							</p>
							{ error !== '' && (
								<p
									className="negatif-photos-loader-error"
									role="alert"
								>
									{ error }
								</p>
							) }
							<p className="negatif-photos-loader-help">
								{ canUpload
									? __(
											'Drop a photograph here.',
											'negatif-photos'
										)
									: __(
											"Your account can't add photographs. Ask an editor or an administrator to add one.",
											'negatif-photos'
										) }
							</p>
							{ canUpload && (
								<div className="negatif-photos-loader-actions">
									<button
										type="button"
										className="negatif-photos-loader-button is-solid"
										onClick={ () => input.current?.click() }
									>
										{ __( 'Upload', 'negatif-photos' ) }
									</button>
									<MediaUpload
										allowedTypes={ [ 'image' ] }
										title={ __(
											'Choose a photograph',
											'negatif-photos'
										) }
										onSelect={ ( media ) =>
											choose( media.id )
										}
										render={ ( { open } ) => (
											<button
												type="button"
												className="negatif-photos-loader-button"
												onClick={ open }
											>
												{ __(
													'Media library',
													'negatif-photos'
												) }
											</button>
										) }
									/>
								</div>
							) }
						</div>
					) : (
						<div
							className="negatif-photos-loader-progress"
							role="status"
						>
							<p className="negatif-photos-loader-stage">
								{ __( 'Uploading', 'negatif-photos' ) }
							</p>
							<p className="negatif-photos-loader-file">
								{ uploading }
							</p>
							<div className="negatif-photos-loader-track">
								<i />
							</div>
						</div>
					) }
				</div>
				<div
					className="negatif-photos-loader-neighbour is-after"
					aria-hidden="true"
				>
					<span className="negatif-photos-loader-number">
						{ twoDigits( frame + 1 ) }
					</span>
					{ pictures.after !== '' && (
						<img src={ pictures.after } alt="" />
					) }
				</div>
			</div>
			<div className="negatif-photos-loader-rebate" aria-hidden="true">
				<span>
					{ sprintf(
						/* translators: %s: the frame number, two digits. */
						__( 'Negatif ▸ %s ▸ empty', 'negatif-photos' ),
						twoDigits( frame )
					) }
				</span>
				<span>
					{ __( 'JPEG · PNG · WebP · AVIF', 'negatif-photos' ) }
				</span>
			</div>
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
							take( file );
						}
					} }
				/>
			) }
		</div>
	);
}
