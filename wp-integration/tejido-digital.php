<?php
/**
 * Barra "Tejido digital" + panel del Juguetico.
 *
 * La franja negra con los motivos y el rótulo girado actúa como botón.
 * Al pulsarla se monta un iframe con el Juguetico v2 (servido desde
 * Vercel con ?embedded=1) como overlay parcial a la izquierda.
 *
 * El iframe se comunica con este host vía postMessage:
 *   - juguetico:ready           → el juego cargó
 *   - juguetico:close-requested → el visitante cerró dentro del juego
 *
 * @package MuTex
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mutex_motivos = array(
	'motivo-animal-1.svg',
	'motivo-animal-2.svg',
	'motivo-animal-3.svg',
	'motivo-animal-4.svg',
);
?>

<style>
/* Panel del Juguetico (iframe overlay) */
.mutex-juguetico {
	position: fixed;
	top: 0;
	bottom: 0;
	left: var(--mutex-barra-ancho, 28px);
	width: min(72vw, calc(100vh + 32px));
	z-index: 200;
	opacity: 0;
	transform: translateX(-100%);
	transition:
		opacity 0.45s cubic-bezier(0.16, 1, 0.3, 1),
		transform 0.45s cubic-bezier(0.16, 1, 0.3, 1);
	pointer-events: none;
}
.mutex-juguetico--visible {
	opacity: 1;
	transform: translateX(0);
	pointer-events: auto;
}
.mutex-juguetico__iframe {
	width: 100%;
	height: 100%;
	border: none;
	background: #2D2520;
}
.mutex-juguetico::after {
	content: '';
	position: absolute;
	top: 0;
	bottom: 0;
	left: 100%;
	width: 15vw;
	background: linear-gradient(to right, rgba(0, 0, 0, 0.9), transparent);
	pointer-events: none;
}
/* Capa oscura detrás del panel */
.mutex-juguetico-fondo {
	position: fixed;
	inset: 0;
	z-index: 199;
	background: rgba(0, 0, 0, 0.55);
	-webkit-backdrop-filter: blur(6px);
	backdrop-filter: blur(6px);
	opacity: 0;
	transition: opacity 0.4s ease;
	pointer-events: none;
}
.mutex-juguetico-fondo--visible {
	opacity: 1;
	pointer-events: auto;
}
@media (max-width: 640px) {
	.mutex-juguetico {
		left: 0;
		right: 0;
		width: auto;
		transform: translateY(100%);
	}
	.mutex-juguetico--visible {
		transform: translateY(0);
	}
	.mutex-juguetico::after {
		display: none;
	}
}
</style>

<?php
/*
 * data-lenis-prevent: esta barra, y el panel del Juguetico que irá
 * dentro, se desplazan por su cuenta. Sin esto, el scroll suave del
 * sitio se traga la rueda del ratón encima de ella.
 *
 * Cuando el panel se abra, además hay que detener el scroll de la
 * página: disparar 'mutex:panel-abierto' en el documento al abrir y
 * 'mutex:panel-cerrado' al cerrar. Lo escucha assets/js/movimiento.js.
 */
?>
<aside class="mutex-barra mutex-oscuro" data-lenis-prevent>

	<div class="mutex-barra__motivos">
		<?php foreach ( $mutex_motivos as $mutex_motivo ) : ?>
			<img src="<?php echo esc_url( MUTEX_URI . '/assets/img/' . $mutex_motivo ); ?>" alt="">
		<?php endforeach; ?>
	</div>

	<p class="mutex-barra__rotulo">
		<?php esc_html_e( 'Tejido digital', 'mutex' ); ?>
		<img src="<?php echo esc_url( MUTEX_URI . '/assets/img/chevron.svg' ); ?>" alt="">
	</p>

	<div class="mutex-barra__motivos">
		<?php foreach ( array_reverse( $mutex_motivos ) as $mutex_motivo ) : ?>
			<img src="<?php echo esc_url( MUTEX_URI . '/assets/img/' . $mutex_motivo ); ?>" alt="">
		<?php endforeach; ?>
	</div>

</aside>

<script>
(function () {
	'use strict';

	var JUGUETICO_URL = 'https://museo-textil-antigua.vercel.app/mockup/juguetico-v2.html?embedded=1';
	var ORIGENES_VALIDOS = [
		'https://museo-textil-antigua.vercel.app',
		'https://museotextildeantigua.com'
	];

	var barra = document.querySelector('.mutex-barra');
	var iframe = null;
	var envoltorio = null;
	var fondo = null;
	var abierto = false;

	if (!barra) return;

	barra.setAttribute('role', 'button');
	barra.setAttribute('tabindex', '0');
	barra.setAttribute('aria-label', 'Abrir tejido digital');
	barra.style.cursor = 'pointer';
	barra.style.zIndex = '201';

	function abrir() {
		if (abierto) return;
		abierto = true;

		if (!envoltorio) {
			fondo = document.createElement('div');
			fondo.className = 'mutex-juguetico-fondo';
			fondo.addEventListener('click', cerrar);
			document.body.appendChild(fondo);

			envoltorio = document.createElement('div');
			envoltorio.className = 'mutex-juguetico';
			envoltorio.setAttribute('data-lenis-prevent', '');

			iframe = document.createElement('iframe');
			iframe.src = JUGUETICO_URL;
			iframe.className = 'mutex-juguetico__iframe';
			iframe.setAttribute('title', 'Tejido digital');
			iframe.setAttribute('allow', 'clipboard-write');
			iframe.setAttribute('loading', 'lazy');

			envoltorio.appendChild(iframe);
			document.body.appendChild(envoltorio);
		}

		envoltorio.hidden = false;
		envoltorio.setAttribute('aria-hidden', 'false');
		barra.setAttribute('aria-expanded', 'true');

		if (iframe && iframe.contentWindow) {
			iframe.contentWindow.postMessage({ type: 'juguetico:open' }, ORIGENES_VALIDOS[0]);
		}

		document.dispatchEvent(new CustomEvent('mutex:panel-abierto'));

		requestAnimationFrame(function () {
			envoltorio.classList.add('mutex-juguetico--visible');
			fondo.classList.add('mutex-juguetico-fondo--visible');
		});
	}

	function cerrar() {
		if (!abierto || !envoltorio) return;
		abierto = false;

		envoltorio.classList.remove('mutex-juguetico--visible');
		if (fondo) fondo.classList.remove('mutex-juguetico-fondo--visible');
		barra.setAttribute('aria-expanded', 'false');

		document.dispatchEvent(new CustomEvent('mutex:panel-cerrado'));

		envoltorio.addEventListener('transitionend', function una() {
			envoltorio.removeEventListener('transitionend', una);
			if (!abierto) {
				envoltorio.hidden = true;
				envoltorio.setAttribute('aria-hidden', 'true');
			}
		});
	}

	barra.addEventListener('click', abrir);
	barra.addEventListener('keydown', function (e) {
		if (e.key === 'Enter' || e.key === ' ') {
			e.preventDefault();
			abrir();
		}
	});

	window.addEventListener('message', function (e) {
		if (ORIGENES_VALIDOS.indexOf(e.origin) === -1) return;
		if (!e.data || !e.data.type) return;

		if (e.data.type === 'juguetico:close-requested') {
			cerrar();
		}
	});

	window.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && abierto) {
			cerrar();
		}
	});
})();
</script>
