/**
 * Tejido digital — panel del Juguetico.
 *
 * Monta un iframe con el Juguetico v2 cuando el visitante pulsa la
 * barra "Tejido digital". El iframe apunta a Vercel con ?embedded=1
 * para que el Juguetico oculte sus propios controles de fondo y
 * bookmark.
 *
 * @package MuTex
 */
( function () {
	'use strict';

	var JUGUETICO_URL = 'https://museo-textil-antigua.vercel.app/mockup/juguetico-v2.html?embedded=1';
	var ORIGENES_VALIDOS = [
		'https://museo-textil-antigua.vercel.app',
		'https://museotextildeantigua.com'
	];

	var barra   = document.querySelector( '.mutex-barra' );
	var iframe   = null;
	var envoltorio = null;
	var abierto  = false;

	if ( ! barra ) {
		return;
	}

	barra.setAttribute( 'role', 'button' );
	barra.setAttribute( 'tabindex', '0' );
	barra.setAttribute( 'aria-label', 'Abrir tejido digital' );
	barra.removeAttribute( 'aria-hidden' );
	barra.style.cursor = 'pointer';

	function abrir() {
		if ( abierto ) {
			return;
		}
		abierto = true;

		if ( ! envoltorio ) {
			envoltorio = document.createElement( 'div' );
			envoltorio.className = 'mutex-juguetico';
			envoltorio.setAttribute( 'data-lenis-prevent', '' );

			iframe = document.createElement( 'iframe' );
			iframe.src = JUGUETICO_URL;
			iframe.className = 'mutex-juguetico__iframe';
			iframe.setAttribute( 'title', 'Tejido digital' );
			iframe.setAttribute( 'allow', 'clipboard-write' );
			iframe.setAttribute( 'loading', 'lazy' );

			envoltorio.appendChild( iframe );
			document.body.appendChild( envoltorio );
		}

		envoltorio.hidden = false;
		envoltorio.setAttribute( 'aria-hidden', 'false' );
		barra.setAttribute( 'aria-expanded', 'true' );

		document.dispatchEvent( new CustomEvent( 'mutex:panel-abierto' ) );

		requestAnimationFrame( function () {
			envoltorio.classList.add( 'mutex-juguetico--visible' );
		} );
	}

	function cerrar() {
		if ( ! abierto || ! envoltorio ) {
			return;
		}
		abierto = false;

		envoltorio.classList.remove( 'mutex-juguetico--visible' );
		barra.setAttribute( 'aria-expanded', 'false' );

		document.dispatchEvent( new CustomEvent( 'mutex:panel-cerrado' ) );

		envoltorio.addEventListener( 'transitionend', function una() {
			envoltorio.removeEventListener( 'transitionend', una );
			if ( ! abierto ) {
				envoltorio.hidden = true;
				envoltorio.setAttribute( 'aria-hidden', 'true' );
			}
		} );
	}

	barra.addEventListener( 'click', abrir );
	barra.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' || e.key === ' ' ) {
			e.preventDefault();
			abrir();
		}
	} );

	window.addEventListener( 'message', function ( e ) {
		var origenValido = ORIGENES_VALIDOS.indexOf( e.origin ) !== -1;
		if ( ! origenValido || ! e.data || ! e.data.type ) {
			return;
		}

		if ( e.data.type === 'juguetico:close-requested' ) {
			cerrar();
		}
	} );

	window.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && abierto ) {
			cerrar();
		}
	} );
} )();
