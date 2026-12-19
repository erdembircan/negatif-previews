/** The parts of an element that tell whether it takes typing. */
export interface ElementShape {
	tagName: string;
	isContentEditable?: boolean;
}

/**
 * Tells whether an element is one the visitor types into, where the arrow keys move the cursor and must be left alone.
 *
 * @param element - The element that has focus, if any.
 * @return True for a text field, a select box and anything editable.
 */
export function isEditable( element: ElementShape | null ): boolean {
	if ( element === null ) {
		return false;
	}
	return (
		element.isContentEditable === true ||
		[ 'INPUT', 'TEXTAREA', 'SELECT' ].includes(
			element.tagName.toUpperCase()
		)
	);
}
