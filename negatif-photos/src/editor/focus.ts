/**
 * Finds the document the editor's canvas is drawn in. The canvas is an iframe, so the title and the block live in it and the sidebar does not.
 *
 * @return The canvas's document, or the page's own when the canvas is not framed.
 */
export function canvasDocument(): Document {
	const frame = document.querySelector< HTMLIFrameElement >(
		'iframe[name="editor-canvas"]'
	);
	return frame?.contentDocument ?? document;
}

/** Stops the focus move that is still trying, if there is one. */
let stopMoving: ( () => void ) | null = null;

/**
 * Moves focus to an element once it is there, and keeps it there for a moment. The element may take a moment to render, and WordPress returns focus to the button that opened the publish panel as the panel closes, so the move is tried again until the element has held focus for a short while, or about two seconds have passed.
 *
 * The move gives way to the person using the editor: it stops when they press a key or the pointer anywhere in the editor, and when another move starts. Otherwise a second reminder's move and the first one's retries pulled focus back and forth, and what was typed in between was lost.
 *
 * @param find - Looks the element up, and gives null when it isn't there yet.
 */
export function focusWhenReady( find: () => HTMLElement | null ) {
	stopMoving?.();

	const documents = new Set( [ document, canvasDocument() ] );
	const events = [ 'pointerdown', 'keydown' ];
	let attempts = 0;
	let held = 0;
	let timer = 0;

	const stop = () => {
		window.clearTimeout( timer );
		for ( const target of documents ) {
			for ( const event of events ) {
				target.removeEventListener( event, stop, true );
			}
		}
		if ( stopMoving === stop ) {
			stopMoving = null;
		}
	};

	const tick = () => {
		const element = find();
		attempts++;
		if ( element ) {
			if ( element.ownerDocument.activeElement === element ) {
				held++;
			} else {
				held = 0;
				element.focus();
			}
		}
		if ( held < 3 && attempts < 40 ) {
			timer = window.setTimeout( tick, 50 );
		} else {
			stop();
		}
	};

	for ( const target of documents ) {
		for ( const event of events ) {
			target.addEventListener( event, stop, true );
		}
	}
	stopMoving = stop;
	tick();
}
