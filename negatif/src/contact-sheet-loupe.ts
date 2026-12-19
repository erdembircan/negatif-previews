import { barrelSample } from './contact-sheet-loupe/barrel-sample';
import { coverCrop } from './contact-sheet-loupe/cover-crop';
import { glassSize } from './contact-sheet-loupe/glass-size';
import {
	parseNumber,
	parseSheetBox,
} from './contact-sheet-loupe/parse-sheet-box';
import { ringSources } from './contact-sheet-loupe/ring-sources';
import {
	fontFaceCss,
	readFontList,
	withStyle,
	type FontFace,
	type SheetFont,
} from './contact-sheet-loupe/sheet-fonts';
import { snapshotScale } from './contact-sheet-loupe/snapshot-scale';

/** The glass's width on the screen, in CSS pixels. */
const DIAMETER = 90;
/** How much the glass magnifies at its centre. */
const ZOOM = 2.6;
/** How strongly the glass bends the sheet toward its rim. */
const STRENGTH = 1.9;
/** The width of the glass's solid light rim, in CSS pixels. */
const RIM_WIDTH = 5;
/** How many rings the glass is drawn in when the sheet's pixels can't be read. */
const RINGS = 96;
/** The size of a contact sheet, in sheet units. */
const SHEET_WIDTH = 1230;
const SHEET_HEIGHT = 1538;
/** The black print area of a sheet, in sheet units. */
const FIELD = { x: 20, y: 18, w: 1183, h: 1466 };
/** The id of the element WordPress prints the script module's data in. */
const DATA_ID = 'wp-script-module-data-negatif-contact-sheet-loupe';
const PIXEL_RATIO = Math.min( 2, window.devicePixelRatio || 1 );
/** The glass's canvas width and height in device pixels: one whole number for the canvas, its image data and every loop over them. */
const GLASS_SIZE = glassSize( DIAMETER, PIXEL_RATIO );
/** Device pixels per CSS pixel on the glass, after the size was made whole. */
const GLASS_RATIO = GLASS_SIZE / DIAMETER;

/** A sheet painted into one canvas, so the glass can look through it. */
interface Snapshot {
	canvas: HTMLCanvasElement;
	/** The sheet's width on the page when it was painted. */
	width: number;
}

/** What the glass is over right now. */
interface Target {
	card: HTMLElement;
	front: HTMLElement;
}

/**
 * Loads an image from this site. An image from another site is never requested: asking for it so that the canvas may be read would be a cross-origin request, which a site that doesn't allow it answers with an error in the console.
 *
 * @param url - The image's address.
 * @return The image once it has loaded, or `null` when it is from another site or could not be loaded.
 */
function loadImage( url: string ): Promise< HTMLImageElement | null > {
	return new Promise( ( resolve ) => {
		try {
			if (
				new URL( url, window.location.href ).origin !==
				window.location.origin
			) {
				resolve( null );
				return;
			}
		} catch {
			resolve( null );
			return;
		}
		const image = new Image();
		image.onload = () => resolve( image );
		image.onerror = () => resolve( null );
		image.src = url;
	} );
}

/**
 * Waits for an image on the page to be ready to draw.
 *
 * @param image - The image.
 * @return The image, or `null` when it never loads.
 */
async function decoded(
	image: HTMLImageElement
): Promise< HTMLImageElement | null > {
	try {
		await image.decode();
		return image;
	} catch {
		return null;
	}
}

/**
 * Finds the photograph of a frame to paint: the larger one the markup points to, else the small one on the page. When the larger one comes from another site, or can't be loaded, the page's own image is used, which taints the snapshot and so makes the glass draw in rings.
 *
 * @param frame - The frame's element.
 * @return The photograph, or `null` for an unexposed frame or one that never loads.
 */
async function photographOf(
	frame: HTMLElement
): Promise< HTMLImageElement | null > {
	const onPage = frame.querySelector( 'img' );
	const url = frame.dataset.loupeSrc ?? onPage?.currentSrc ?? '';
	if ( url !== '' ) {
		const loaded = await loadImage( url );
		if ( loaded !== null ) {
			return loaded;
		}
	}
	return onPage === null ? null : await decoded( onPage );
}

/**
 * Reads the list of fonts the theme put in the script's module data.
 *
 * @return The fonts; none when the page has no data or it can't be read.
 */
function listedFonts(): SheetFont[] {
	let data: unknown = {};
	try {
		data = JSON.parse(
			document.getElementById( DATA_ID )?.textContent ?? '{}'
		);
	} catch {
		data = {};
	}
	return readFontList( data );
}

/**
 * Loads a font file as a `data:` URL, so a drawing painted as an image carries it.
 *
 * @param url - The font file's address.
 * @return The file as a URL, or `null` when it could not be loaded.
 */
async function fontData( url: string ): Promise< string | null > {
	try {
		const response = await fetch( url );
		if ( ! response.ok ) {
			return null;
		}
		const blob = await response.blob();
		const data = await new Promise< string | null >( ( resolve ) => {
			const reader = new FileReader();
			reader.onload = () =>
				resolve(
					typeof reader.result === 'string' ? reader.result : null
				);
			reader.onerror = () => resolve( null );
			reader.readAsDataURL( blob );
		} );
		return data === null
			? null
			: data.replace( /^data:[^;,]*/, 'data:font/woff2' );
	} catch {
		return null;
	}
}

/** The styles that give a drawing its fonts: one for the printed type, one for the handwriting. */
interface SheetStyles {
	print: string;
	hand: string;
}

let styles: Promise< SheetStyles > | null = null;

/**
 * Loads the sheet's fonts, once for the page, and writes the styles that carry them.
 *
 * @return The styles; empty ones when no font could be loaded.
 */
function sheetStyles(): Promise< SheetStyles > {
	styles ??= ( async () => {
		const fonts = listedFonts();
		const files = await Promise.all(
			fonts.map( ( font ) => fontData( font.url ) )
		);
		const faces = { print: [] as FontFace[], hand: [] as FontFace[] };
		fonts.forEach( ( font, index ) => {
			const data = files[ index ] ?? null;
			if ( data !== null ) {
				faces[ font.use ].push( {
					family: font.family,
					weight: font.weight,
					range: font.range,
					data,
				} );
			}
		} );
		return {
			print: fontFaceCss( faces.print ),
			hand: fontFaceCss( faces.hand ),
		};
	} )();
	return styles;
}

/**
 * Loads one of the sheet's drawings, an SVG over its film or under it, as an image, with the fonts it uses.
 *
 * @param svg - The drawing's SVG.
 * @param css - The `@font-face` rules for the fonts it uses.
 * @return The image, or `null` when there is no drawing or it could not be made.
 */
async function svgImage(
	svg: SVGSVGElement | null,
	css: string
): Promise< HTMLImageElement | null > {
	if ( svg === null ) {
		return null;
	}
	const copy = svg.cloneNode( true ) as SVGSVGElement;
	copy.setAttribute( 'width', String( SHEET_WIDTH ) );
	copy.setAttribute( 'height', String( SHEET_HEIGHT ) );
	let text = new XMLSerializer().serializeToString( copy );
	if ( ! text.includes( 'xmlns=' ) ) {
		text = text.replace(
			'<svg',
			'<svg xmlns="http://www.w3.org/2000/svg"'
		);
	}
	text = withStyle( text, css );
	const image = new Image();
	const loaded = new Promise< HTMLImageElement | null >( ( resolve ) => {
		image.onload = () => resolve( image );
		image.onerror = () => resolve( null );
	} );
	image.src = `data:image/svg+xml;charset=utf-8,${ encodeURIComponent( text ) }`;
	return await loaded;
}

/**
 * Paints a sheet once into a canvas, in sheet units scaled up to the zoom: the paper and the sleeve, each strip's film with its sprocket holes cut out, its frames with their photographs, and the print on the film and the marks over them.
 *
 * @param front - The sheet's element.
 * @param width - The sheet's width on the page.
 * @return The painted sheet, or `null` when the browser gave no canvas.
 */
async function paintSheet(
	front: HTMLElement,
	width: number
): Promise< Snapshot | null > {
	const scale = snapshotScale( width, ZOOM, PIXEL_RATIO );
	const canvas = document.createElement( 'canvas' );
	canvas.width = Math.round( SHEET_WIDTH * scale );
	canvas.height = Math.round( SHEET_HEIGHT * scale );
	const context = canvas.getContext( '2d' );
	if ( context === null ) {
		return null;
	}

	const rows = Array.from(
		front.querySelectorAll< HTMLElement >( '.negatif-sheet-row' )
	);
	const frames = rows.map( ( row ) =>
		Array.from(
			row.querySelectorAll< HTMLElement >( '.negatif-sheet-frame' )
		)
	);
	const css = await sheetStyles();
	const [ photographs, print, edge, marks ] = await Promise.all( [
		Promise.all( frames.flat().map( photographOf ) ),
		svgImage(
			front.querySelector< SVGSVGElement >( 'svg.negatif-sheet-print' ),
			css.print
		),
		svgImage(
			front.querySelector< SVGSVGElement >( 'svg.negatif-sheet-edge' ),
			css.print
		),
		svgImage(
			front.querySelector< SVGSVGElement >( 'svg.negatif-sheet-marks' ),
			css.hand
		),
	] );

	context.scale( scale, scale );
	if ( print !== null ) {
		context.drawImage( print, 0, 0, SHEET_WIDTH, SHEET_HEIGHT );
	} else {
		context.fillStyle = '#e7e4da';
		context.fillRect( 0, 0, SHEET_WIDTH, SHEET_HEIGHT );
		context.fillStyle = '#0b0705';
		context.fillRect( FIELD.x, FIELD.y, FIELD.w, FIELD.h );
	}

	let next = 0;
	rows.forEach( ( row, rowIndex ) => {
		const x = parseNumber( row.dataset.x );
		const y = parseNumber( row.dataset.y );
		const tilt = parseNumber( row.dataset.tilt );
		const strip = row.querySelector< HTMLElement >(
			'.negatif-sheet-strip'
		);
		const box = strip === null ? null : parseSheetBox( strip.dataset );
		const inRow = frames[ rowIndex ] ?? [];
		if ( x === null || y === null || tilt === null ) {
			next += inRow.length;
			return;
		}
		context.save();
		context.translate( x, y );
		context.rotate( tilt );
		context.translate( -x, -y );
		const path = row.querySelector( '.negatif-sheet-film path' );
		context.fillStyle = path?.getAttribute( 'fill' ) ?? '#22120b';
		const outline = path?.getAttribute( 'd' ) ?? '';
		if ( outline.trim() !== '' ) {
			// The film with its sprocket holes cut out, from the one path the page draws, so the field shows through the holes.
			context.fill( new Path2D( outline ), 'evenodd' );
		} else if ( box !== null ) {
			context.fillRect( box.x, box.y, box.w, box.h );
		}
		for ( const frame of inRow ) {
			const place = parseSheetBox( frame.dataset );
			const photograph = photographs[ next++ ] ?? null;
			if ( place === null ) {
				continue;
			}
			context.fillStyle = '#1c100b';
			context.fillRect( place.x, place.y, place.w, place.h );
			if ( photograph !== null && photograph.naturalWidth > 0 ) {
				const crop = coverCrop(
					photograph.naturalWidth,
					photograph.naturalHeight,
					place.w,
					place.h
				);
				// The colour-print look the page gives the small image.
				const image = frame.querySelector( 'img' );
				if ( image !== null ) {
					context.filter = getComputedStyle( image ).filter;
				}
				context.drawImage(
					photograph,
					crop.x,
					crop.y,
					crop.w,
					crop.h,
					place.x,
					place.y,
					place.w,
					place.h
				);
				context.filter = 'none';
			}
		}
		context.restore();
	} );

	if ( edge !== null ) {
		context.drawImage( edge, 0, 0, SHEET_WIDTH, SHEET_HEIGHT );
	}
	if ( marks !== null ) {
		context.drawImage( marks, 0, 0, SHEET_WIDTH, SHEET_HEIGHT );
	}

	return { canvas, width };
}

/**
 * Draws the glass: the sheet seen through a fisheye lens, then the lens's rim.
 *
 * @param context  - The glass's drawing context.
 * @param snapshot - The painted sheet.
 * @param pixels   - The sheet's pixels, or `null` when they can't be read.
 * @param centre   - The point of the snapshot under the glass's centre, in snapshot pixels.
 * @param centre.x - Its distance from the snapshot's left edge.
 * @param centre.y - Its distance from the snapshot's top edge.
 * @param base     - How many snapshot pixels one glass pixel covers at the centre.
 */
function drawGlass(
	context: CanvasRenderingContext2D,
	snapshot: HTMLCanvasElement,
	pixels: ImageData | null,
	centre: { x: number; y: number },
	base: number
) {
	const size = GLASS_SIZE;
	const radius = size / 2;
	context.clearRect( 0, 0, size, size );

	if ( pixels === null ) {
		drawRings( context, snapshot, centre, base, radius );
	} else {
		const out = context.createImageData( size, size );
		for ( let y = 0; y < size; y++ ) {
			for ( let x = 0; x < size; x++ ) {
				const offset = barrelSample(
					x - radius,
					y - radius,
					radius,
					base,
					STRENGTH
				);
				if ( offset === null ) {
					continue;
				}
				const o = ( y * size + x ) * 4;
				const u = centre.x + offset.x;
				const v = centre.y + offset.y;
				out.data[ o + 3 ] = 255;
				if (
					u < 0 ||
					v < 0 ||
					u >= pixels.width ||
					v >= pixels.height
				) {
					continue;
				}
				const s =
					( Math.floor( v ) * pixels.width + Math.floor( u ) ) * 4;
				out.data[ o ] = pixels.data[ s ] ?? 0;
				out.data[ o + 1 ] = pixels.data[ s + 1 ] ?? 0;
				out.data[ o + 2 ] = pixels.data[ s + 2 ] ?? 0;
			}
		}
		context.putImageData( out, 0, 0 );
	}

	context.save();
	context.beginPath();
	context.arc( radius, radius, radius - 1, 0, Math.PI * 2 );
	context.clip();
	const vignette = context.createRadialGradient(
		radius,
		radius,
		radius * 0.55,
		radius,
		radius,
		radius
	);
	vignette.addColorStop( 0, 'rgba(0,0,0,0)' );
	vignette.addColorStop( 0.85, 'rgba(0,0,0,.18)' );
	vignette.addColorStop( 1, 'rgba(0,0,0,.55)' );
	context.fillStyle = vignette;
	context.fillRect( 0, 0, size, size );
	context.restore();
	context.strokeStyle = 'rgb(220,220,214)';
	context.lineWidth = RIM_WIDTH * GLASS_RATIO;
	context.beginPath();
	context.arc(
		radius,
		radius,
		radius - ( RIM_WIDTH * GLASS_RATIO ) / 2,
		0,
		Math.PI * 2
	);
	context.stroke();
}

/**
 * Draws the sheet through the glass without reading its pixels, by drawing it in rings: each ring is a disc of the sheet, a little larger toward the rim, painted from the rim inward, which bends the sheet the way the pixel-by-pixel glass does. This works when the snapshot is tainted by a photograph from a site that doesn't allow it to be read.
 *
 * @param context  - The glass's drawing context.
 * @param snapshot - The painted sheet.
 * @param centre   - The point of the snapshot under the glass's centre.
 * @param centre.x - Its distance from the snapshot's left edge.
 * @param centre.y - Its distance from the snapshot's top edge.
 * @param base     - How many snapshot pixels one glass pixel covers at the centre.
 * @param radius   - The glass's radius, in glass pixels.
 */
function drawRings(
	context: CanvasRenderingContext2D,
	snapshot: HTMLCanvasElement,
	centre: { x: number; y: number },
	base: number,
	radius: number
) {
	context.fillStyle = '#000';
	context.beginPath();
	context.arc( radius, radius, radius, 0, Math.PI * 2 );
	context.fill();
	// From the rim inward, each ring a whole disc: the next one in paints over the middle of this one, so the edge between them blends with nearly the same picture and shows no seam.
	for ( const ring of ringSources(
		radius,
		base,
		STRENGTH,
		RINGS
	).reverse() ) {
		const reach = radius * ring.scale;
		context.save();
		context.beginPath();
		context.arc( radius, radius, ring.outer, 0, Math.PI * 2 );
		context.clip();
		context.drawImage(
			snapshot,
			centre.x - reach,
			centre.y - reach,
			reach * 2,
			reach * 2,
			0,
			0,
			radius * 2,
			radius * 2
		);
		context.restore();
	}
}

/**
 * Gives the contact sheets a loupe: a fisheye glass that follows a mouse over a sheet and magnifies the photographs on it.
 */
function init() {
	const cards = Array.from(
		document.querySelectorAll< HTMLElement >( '.negatif-sheet-card' )
	);
	if ( cards.length === 0 ) {
		return;
	}

	const glass = document.createElement( 'canvas' );
	glass.id = 'negatif-loupe';
	glass.setAttribute( 'aria-hidden', 'true' );
	glass.width = GLASS_SIZE;
	glass.height = GLASS_SIZE;
	document.body.append( glass );
	const context = glass.getContext( '2d' );
	if ( context === null ) {
		return;
	}

	const snapshots = new WeakMap< HTMLElement, Promise< Snapshot | null > >();
	const widths = new WeakMap< HTMLElement, number >();
	let pixelsOf: { snapshot: Snapshot; pixels: ImageData | null } | null =
		null;
	let target: Target | null = null;
	let pointer = { x: 0, y: 0 };
	let frame = 0;

	/**
	 * Gets the painted sheet, painting it the first time, and again when the sheet's width has changed.
	 *
	 * @param front - The sheet's element.
	 * @param width - The sheet's width on the page now.
	 * @return The painted sheet.
	 */
	const snapshotOf = ( front: HTMLElement, width: number ) => {
		const known = snapshots.get( front );
		const wasWidth = widths.get( front );
		if (
			known !== undefined &&
			wasWidth !== undefined &&
			Math.abs( wasWidth - width ) < 1
		) {
			return known;
		}
		const painting = paintSheet( front, width );
		snapshots.set( front, painting );
		widths.set( front, width );
		return painting;
	};

	/**
	 * Hides the glass and lets the pointer show again.
	 */
	const hide = () => {
		cancelAnimationFrame( frame );
		glass.style.display = 'none';
		target?.card.classList.remove( 'has-loupe' );
		target = null;
	};

	/**
	 * Draws the glass for where the pointer is now, once the sheet has been painted.
	 */
	const draw = async () => {
		const current = target;
		if ( current === null ) {
			return;
		}
		const rect = current.front.getBoundingClientRect();
		const snapshot = await snapshotOf( current.front, rect.width );
		if ( snapshot === null || target !== current ) {
			return;
		}
		if ( pixelsOf?.snapshot !== snapshot ) {
			let pixels: ImageData | null = null;
			try {
				pixels =
					snapshot.canvas
						.getContext( '2d' )
						?.getImageData(
							0,
							0,
							snapshot.canvas.width,
							snapshot.canvas.height
						) ?? null;
			} catch {
				// A photograph from a site that doesn't allow it to be read taints the canvas.
				pixels = null;
			}
			pixelsOf = { snapshot, pixels };
		}
		const across = snapshot.canvas.width / rect.width;
		drawGlass(
			context,
			snapshot.canvas,
			pixelsOf.pixels,
			{
				x: ( pointer.x - rect.left ) * across,
				y:
					( pointer.y - rect.top ) *
					( snapshot.canvas.height / rect.height ),
			},
			across / ( ZOOM * GLASS_RATIO )
		);
	};

	for ( const card of cards ) {
		const front = card.querySelector< HTMLElement >(
			'.negatif-sheet-front'
		);
		if ( front === null ) {
			continue;
		}
		card.addEventListener( 'mousemove', ( event ) => {
			if ( window.matchMedia( '(pointer: coarse)' ).matches ) {
				return;
			}
			const rect = front.getBoundingClientRect();
			if (
				event.clientX < rect.left ||
				event.clientX > rect.right ||
				event.clientY < rect.top ||
				event.clientY > rect.bottom
			) {
				hide();
				return;
			}
			if ( target?.front !== front ) {
				pixelsOf = null;
				target = { card, front };
			}
			pointer = { x: event.clientX, y: event.clientY };
			glass.style.display = 'block';
			glass.style.left = `${ event.clientX - DIAMETER / 2 }px`;
			glass.style.top = `${ event.clientY - DIAMETER / 2 }px`;
			card.classList.add( 'has-loupe' );
			cancelAnimationFrame( frame );
			frame = requestAnimationFrame( () => {
				void draw();
			} );
		} );
		card.addEventListener( 'mouseleave', hide );
	}
}

init();
