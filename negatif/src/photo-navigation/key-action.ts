/** Which modifier keys are held down. */
export interface Modifiers {
	alt: boolean;
	ctrl: boolean;
	meta: boolean;
	shift: boolean;
}

/**
 * Tells what a key press does on a photo page.
 *
 * @param key       - The key's name, as a keyboard event gives it.
 * @param modifiers - Which modifier keys are held down.
 * @param editable  - Whether focus is in something the visitor types into.
 * @return `next` for the right arrow, `previous` for the left arrow, `back` for Escape, and `null` for any other key, with a modifier held, or while typing.
 */
export function keyAction(
	key: string,
	modifiers: Modifiers,
	editable: boolean
): 'next' | 'previous' | 'back' | null {
	if (
		editable ||
		modifiers.alt ||
		modifiers.ctrl ||
		modifiers.meta ||
		modifiers.shift
	) {
		return null;
	}
	switch ( key ) {
		case 'ArrowRight':
			return 'next';
		case 'ArrowLeft':
			return 'previous';
		case 'Escape':
			return 'back';
		default:
			return null;
	}
}
