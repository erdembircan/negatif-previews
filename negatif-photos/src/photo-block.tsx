import '@wordpress/core-data';
import { registerBlockType } from '@wordpress/blocks';
import { Edit } from './photo-block/edit';

// The block's name, title and settings come from its block.json, which WordPress registers on the server.
registerBlockType( 'negatif-photos/photo', {
	edit: Edit,
	save: () => null,
} );
