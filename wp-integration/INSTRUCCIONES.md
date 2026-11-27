# Integrar el Juguetico v2 en el tema MuTex (WordPress)

## Estado: COMPLETADO

La integracion se hizo con un solo archivo que lleva CSS y JS inline,
sin necesidad de editar `enqueue.php` ni subir archivos separados.

### Archivo modificado

| Archivo local          | Destino remoto en el tema                              |
|------------------------|--------------------------------------------------------|
| `tejido-digital.php`   | `template-parts/layout/tejido-digital.php`             |

El contenido se pego via el editor de temas de WordPress
(`wp-admin/theme-editor.php`). No se requirio FTP ni acceso SSH.

### Que hace

- La barra "Tejido digital" actua como boton (`role="button"`, `tabindex="0"`).
- Al pulsarla, monta un `<div>` con un `<iframe>` que apunta a Vercel:
  `https://museo-textil-antigua.vercel.app/mockup/juguetico-v2.html?embedded=1`
- El iframe se abre como overlay parcial a la izquierda (desktop) o
  de ancho completo desde abajo (movil, 640px).
- Cierre: boton X dentro del Juguetico, tecla Escape, o postMessage
  `juguetico:close-requested`.
- Scroll del sitio se pausa al abrir y se reanuda al cerrar
  (eventos `mutex:panel-abierto` / `mutex:panel-cerrado` que
  escucha `movimiento.js`).

### Archivos de referencia (ya no se usan en produccion)

Los archivos `tejido-digital.js` y `tejido-digital-panel.css` quedan
en este directorio como referencia, pero su contenido ya esta inline
dentro de `tejido-digital.php`.

### Nota de seguridad

`postToHost()` en juguetico-v2.html envia a dos origenes:
- `https://museotextildeantigua.com`
- `https://1318869.us31.myftpupload.com` (URL provisional)

Quitar la URL provisional cuando el dominio final apunte al WP.
