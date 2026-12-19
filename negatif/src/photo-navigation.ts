import { isEditable } from './photo-navigation/is-editable';
import { keyAction } from './photo-navigation/key-action';
import { swipeDirection } from './photo-navigation/swipe-direction';

type Step = 'next' | 'previous';

/**
 * Reads where a link of the photo page leads.
 *
 * @param root     - The photo page's main element.
 * @param selector - Picks the link's wrapper, such as `.negatif-photo-next`.
 * @return The link's address, or `null` when the page has no such link, as at the end of a series without a loop or for a photo with no series.
 */
function addressOf( root: Element, selector: string ): string | null {
	const link = root.querySelector< HTMLAnchorElement >(
		`${ selector } a[href]`
	);
	return link === null ? null : link.href;
}

/**
 * Goes to a page, if there is one to go to.
 *
 * @param address - The page's address, or `null` for none.
 */
function go( address: string | null ) {
	if ( address !== null ) {
		window.location.assign( address );
	}
}

/**
 * Makes one of the invisible buttons that lie over the print: a click on the left third goes to the previous photo and on the right to the next.
 *
 * @param step - Which way the button goes.
 * @param goTo - Called with the step when the button is clicked.
 * @return The button.
 */
function makeZone(
	step: Step,
	goTo: ( step: Step ) => void
): HTMLButtonElement {
	const zone = document.createElement( 'button' );
	zone.type = 'button';
	zone.tabIndex = -1;
	zone.setAttribute( 'aria-hidden', 'true' );
	zone.className = `negatif-photo-zone negatif-photo-zone-${ step }`;
	zone.addEventListener( 'click', () => goTo( step ) );
	return zone;
}

/**
 * Lets a visitor step through a series by clicking beside the print, pressing the arrow keys or swiping.
 */
function init() {
	const root = document.querySelector( '.negatif-photo' );
	if ( root === null ) {
		return;
	}

	const addresses = {
		previous: addressOf( root, '.negatif-photo-previous' ),
		next: addressOf( root, '.negatif-photo-next' ),
		back: addressOf( root, '.negatif-photo-back' ),
	};
	if ( addresses.previous === null && addresses.next === null ) {
		return;
	}

	const step = ( direction: Step ) => go( addresses[ direction ] );
	const stage = root.querySelector( '.negatif-photo-stage' );

	if ( stage !== null ) {
		stage.append( makeZone( 'previous', step ), makeZone( 'next', step ) );

		let start: { x: number; y: number } | null = null;
		stage.addEventListener( 'pointerdown', ( event ) => {
			const { pointerType, clientX, clientY } = event as PointerEvent;
			start = pointerType === 'mouse' ? null : { x: clientX, y: clientY };
		} );
		stage.addEventListener( 'pointerup', ( event ) => {
			const { clientX, clientY } = event as PointerEvent;
			if ( start !== null ) {
				const direction = swipeDirection(
					clientX - start.x,
					clientY - start.y
				);
				if ( direction !== null ) {
					step( direction );
				}
			}
			start = null;
		} );
		stage.addEventListener( 'pointercancel', () => {
			start = null;
		} );
	}

	root.classList.add( 'has-navigation' );

	document.addEventListener( 'keydown', ( event ) => {
		if ( event.defaultPrevented ) {
			return;
		}
		const focused = event.target;
		const action = keyAction(
			event.key,
			{
				alt: event.altKey,
				ctrl: event.ctrlKey,
				meta: event.metaKey,
				shift: event.shiftKey,
			},
			isEditable( focused instanceof HTMLElement ? focused : null )
		);
		if ( action === 'back' ) {
			go( addresses.back );
		} else if ( action !== null ) {
			step( action );
		}
	} );
}

init();
