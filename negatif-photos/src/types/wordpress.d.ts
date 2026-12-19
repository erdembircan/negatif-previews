declare module '@wordpress/element' {
	export {
		createElement,
		Fragment,
		useState,
		useEffect,
		useRef,
		useMemo,
		useCallback,
	} from 'react';
}

declare module '@wordpress/i18n' {
	export function __( text: string, domain?: string ): string;
	export function _x(
		text: string,
		context: string,
		domain?: string
	): string;
	export function sprintf(
		format: string,
		...args: Array< string | number >
	): string;
}

/** The parts of WordPress's data stores that Negatif Photos reads and writes. */
declare module '@wordpress/data' {
	/** One image size of an attachment. */
	interface MediaSize {
		source_url: string;
	}

	/** An attachment, as the REST API shows it in the editing context. */
	export interface Media {
		id: number;
		source_url: string;
		media_details: {
			width?: number;
			height?: number;
			filesize?: number;
			sizes?: Record< string, MediaSize | undefined >;
			image_meta?: {
				camera?: string;
				lens?: string;
				aperture?: string;
				shutter_speed?: string;
				iso?: string;
				created_timestamp?: number | string;
			};
		};
	}

	/** A series, as the REST API shows it. */
	export interface Series {
		id: number;
		name: string;
	}

	/** A place, as the REST API shows it. */
	export interface Place {
		id: number;
		name: string;
	}

	/** A photo of a series, as the frame query asks for it. */
	export interface SeriesPhoto {
		id: number;
		date_gmt: string | null;
		featured_media: number;
		negatif_photos_taken: number;
	}

	/** The post meta of a photo that the editor reads and writes. */
	export interface PhotoMeta {
		negatif_photos_description?: string;
	}

	/** What `getEditedPostAttribute` gives, by attribute. */
	interface PostAttributes {
		featured_media: number;
		title: string;
		meta: PhotoMeta | undefined;
		negatif_series: number[] | undefined;
		negatif_place: number[] | undefined;
		date_gmt: string | null;
	}

	/** What a REST failure carries. */
	export interface RestError {
		code?: string;
		message?: string;
		data?: { term_id?: number };
	}

	interface CoreSelectors {
		getMedia: (
			id: number,
			query?: { context: 'view' }
		) => Media | undefined;
		getEntityRecords: < T >(
			kind: string,
			name: string,
			query?: Record< string, unknown >
		) => T[] | null;
		canUser: (
			action: 'create',
			resource: { kind: string; name: string }
		) => boolean | undefined;
		getLastEntitySaveError: (
			kind: string,
			name: string,
			recordId: number
		) => unknown;
		hasFinishedResolution: (
			selector: string,
			args?: unknown[]
		) => boolean;
	}

	interface EditorSelectors {
		getEditedPostAttribute: < K extends keyof PostAttributes >(
			name: K
		) => PostAttributes[ K ];
		getCurrentPostId: () => number;
		isCurrentPostPublished: () => boolean;
		getCurrentPostAttribute: ( name: 'status' ) => string | undefined;
		isEditorPanelOpened: ( name: string ) => boolean;
	}

	interface BlockEditorSelectors {
		getSelectedBlockClientId: () => string | null;
		getSettings: () => { mediaUpload?: MediaUploadFunction };
	}

	interface PreferencesSelectors {
		get: ( scope: string, name: string ) => unknown;
	}

	interface InterfaceSelectors {
		getActiveComplementaryArea: (
			scope: string
		) => string | null | undefined;
	}

	/** Reads from a store. */
	export interface Select {
		( store: 'core' ): CoreSelectors;
		( store: 'core/editor' ): EditorSelectors;
		( store: 'core/block-editor' ): BlockEditorSelectors;
		( store: 'core/preferences' ): PreferencesSelectors;
		( store: 'core/interface' ): InterfaceSelectors;
	}

	interface CoreActions {
		saveEntityRecord: < T >(
			kind: string,
			name: string,
			record: Record< string, unknown >,
			options: { throwOnError: true }
		) => Promise< T >;
	}

	interface EditorActions {
		editPost: ( edits: {
			status?: string;
			featured_media?: number;
			meta?: PhotoMeta;
			negatif_series?: number[];
			negatif_place?: number[];
		} ) => void;
		removeEditorPanel: ( name: string ) => void;
		toggleEditorPanelOpened: ( name: string ) => void;
		closePublishSidebar: () => void;
		lockPostSaving: ( name: string ) => void;
		unlockPostSaving: ( name: string ) => void;
	}

	interface PreferencesActions {
		set: ( scope: string, name: string, value: unknown ) => void;
	}

	interface InterfaceActions {
		enableComplementaryArea: ( scope: string, area: string ) => void;
	}

	interface NoticesActions {
		createErrorNotice: (
			message: string,
			options?: {
				id?: string;
				type?: 'snackbar';
				isDismissible?: boolean;
				actions?: { label: string; onClick: () => void }[];
			}
		) => void;
		removeNotice: ( id: string ) => void;
	}

	/** Gets the actions of a store. */
	export interface Dispatch {
		( store: 'core' ): CoreActions;
		( store: 'core/editor' ): EditorActions;
		( store: 'core/preferences' ): PreferencesActions;
		( store: 'core/interface' ): InterfaceActions;
		( store: 'core/notices' ): NoticesActions;
	}

	export const useSelect: < T >(
		mapSelect: ( select: Select ) => T,
		deps?: readonly unknown[]
	) => T;
	export const useDispatch: Dispatch;
	export const select: Select;
	export const dispatch: Dispatch;
	export const subscribe: ( listener: () => void ) => () => void;

	/** What a file upload reports while it runs and when it is done. */
	export interface UploadedFile {
		id?: number;
		url?: string;
	}

	/** The function the editor gives for uploading files to the Media Library. */
	export type MediaUploadFunction = ( options: {
		allowedTypes: string[];
		filesList: File[];
		onFileChange: ( files: UploadedFile[] ) => void;
		onError: ( error: string | { message: string } ) => void;
	} ) => void;
}

declare module '@wordpress/html-entities' {
	export function decodeEntities( text: string ): string;
}

declare module '@wordpress/core-data' {
	export const store: unknown;
}

declare module '@wordpress/components' {
	import type { ComponentType, ReactNode } from 'react';

	export const Button: ComponentType< {
		variant?: 'primary' | 'secondary' | 'tertiary' | 'link';
		size?: 'small' | 'compact' | 'default';
		icon?: string;
		label?: string;
		showTooltip?: boolean;
		className?: string;
		disabled?: boolean;
		onClick?: () => void;
		children?: ReactNode;
	} >;

	export const Dashicon: ComponentType< {
		icon: string;
		'aria-hidden'?: 'true';
	} >;

	export const Spinner: ComponentType< Record< string, never > >;

	export const Notice: ComponentType< {
		status: 'error';
		isDismissible: false;
		children?: ReactNode;
	} >;

	export const TextControl: ComponentType< {
		label: string;
		hideLabelFromVision?: boolean;
		placeholder?: string;
		className?: string;
		value: string;
		onChange: ( value: string ) => void;
		__next40pxDefaultSize?: boolean;
	} >;

	export const TextareaControl: ComponentType< {
		label: string;
		hideLabelFromVision?: boolean;
		help?: string;
		placeholder?: string;
		className?: string;
		rows?: number;
		value: string;
		onChange: ( value: string ) => void;
	} >;

	export const ComboboxControl: ComponentType< {
		label: string;
		hideLabelFromVision?: boolean;
		placeholder?: string;
		className?: string;
		value: string | null;
		options: Array< { label: string; value: string } >;
		onChange: ( value: string | null | undefined ) => void;
		allowReset?: boolean;
		__next40pxDefaultSize?: boolean;
	} >;

	export const RadioControl: ComponentType< {
		label: string;
		hideLabelFromVision?: boolean;
		className?: string;
		selected: string | null;
		options: Array< { label: string; value: string } >;
		onChange: ( value: string ) => void;
	} >;
}

declare module '@wordpress/block-editor' {
	import type { ComponentType, HTMLAttributes, ReactNode } from 'react';

	/** The image a Media Library choice gives. */
	export interface ChosenMedia {
		id: number;
	}

	export function useBlockProps(): HTMLAttributes< HTMLElement >;

	export const MediaUpload: ComponentType< {
		allowedTypes: string[];
		title: string;
		value?: number;
		onSelect: ( media: ChosenMedia ) => void;
		render: ( props: { open: () => void } ) => ReactNode;
	} >;
}

declare module '@wordpress/blocks' {
	import type { ComponentType } from 'react';

	export function registerBlockType(
		name: string,
		settings: {
			edit: ComponentType< Record< string, never > >;
			save: () => null;
		}
	): void;
}

declare module '@wordpress/editor' {
	import type { ComponentType, ReactNode } from 'react';

	export const PluginDocumentSettingPanel: ComponentType< {
		name: string;
		title: string;
		className?: string;
		children?: ReactNode;
	} >;

	export const PluginPostStatusInfo: ComponentType< {
		className?: string;
		children?: ReactNode;
	} >;

	export const PluginPrePublishPanel: ComponentType< {
		title: string;
		initialOpen?: boolean;
		children?: ReactNode;
	} >;
}

declare module '@wordpress/plugins' {
	import type { ComponentType } from 'react';

	export function registerPlugin(
		name: string,
		settings: { icon?: string; render: ComponentType }
	): void;
}
