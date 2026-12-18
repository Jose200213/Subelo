import 'easymde/dist/easymde.min.css';
import EasyMDE from 'easymde';

// Convierte cada <textarea data-markdown-editor="propiedad"> en un editor Markdown
// y sincroniza su texto con esa propiedad del componente Livewire que lo contiene
// (por ejemplo "form.content" en SendPost y EditPost). Sirve para crear y editar.
// Componente Livewire que contiene un elemento. Los modales se teletransportan a <body>
// (x-teleport), así que al subir por el DOM hay que saltar del clon a su <template> de origen.
function closestWireRoot(element) {
    let node = element;

    while (node) {
        if (node.hasAttribute?.('wire:id')) {
            return node;
        }
        node = node._x_teleportBack ?? node.parentElement;
    }

    return null;
}

function initMarkdownEditor(textarea) {
    if (textarea.dataset.editorReady) {
        return;
    }
    textarea.dataset.editorReady = 'true';

    const property = textarea.dataset.markdownEditor;
    const root = closestWireRoot(textarea);
    // Livewire.find() devuelve directamente el $wire del componente
    const wire = root ? Livewire.find(root.getAttribute('wire:id')) : null;

    const editor = new EasyMDE({
        element: textarea,
        spellChecker: false,
        nativeSpellcheck: true,
        autoDownloadFontAwesome: false,
        maxHeight: "200px",
        status: false,
        inputStyle: "contenteditable",
        toolbar: [{
            name: "bold",
            action: EasyMDE.toggleBold,
            className: "fa fa-bold",
            title: "Negrita"
        },
        {
            name: "italic",
            action: EasyMDE.toggleItalic,
            className: "fa fa-italic",
            title: "Cursiva"
        },
        {
            name: "strikethrough",
            action: EasyMDE.toggleStrikethrough,
            className: "fa fa-strikethrough",
            title: "Tachado"
        },
        {
            name: "heading",
            action: EasyMDE.toggleHeadingSmaller,
            className: "fa fa-header",
            title: "Encabezado"
        },
            "|",
        {
            name: "hyperlink",
            action: EasyMDE.drawLink,
            className: "fa fa-link",
            title: "Enlace"
        },
        {
            name: "image",
            action: EasyMDE.drawImage,
            className: "fa fa-image",
            title: "Imagen (pega la URL de la imagen)"
        },
        {
            name: "unordened-list",
            action: EasyMDE.toggleUnorderedList,
            className: "fa fa-list-ul",
            title: "Lista de viñetas"
        },
        {
            name: "ordened-list",
            action: EasyMDE.toggleOrderedList,
            className: "fa fa-list-ol",
            title: "Lista con números"
        },
        {
            name: "table",
            action: EasyMDE.drawTable,
            className: "fa fa-table",
            title: "Insertar tabla"
        },
        {
            name: "blockquote",
            action: EasyMDE.toggleBlockquote,
            className: "fa fa-quote-left",
            title: "Cita"
        },
            "|",
        {

            name: "fullscreen",
            action: EasyMDE.toggleFullScreen,
            className: "fa fa-expand",
            title: "Pantalla completa"
        },
        {

            name: "preview",
            action: EasyMDE.toggleSideBySide,
            className: "fa fa-eye",
            title: "Previsualización"
        },
        {
            name: "guide",
            action: "https://www.markdownguide.org/basic-syntax/",
            className: "fa fa-question-circle",
            title: "Ayuda de Markdown"
        }
        ]
    });

    // Sin petición al servidor en cada tecla: se envía junto con el formulario
    editor.codemirror.on('change', (cm, change) => {
        wire?.$set(property, editor.value(), false);

        // La persona ya está editando el borrador del ayudante: fuera la etiqueta
        if (change?.origin !== 'setValue') {
            quitarEtiquetaIA(textarea);
        }
    });

    if (textarea.id) {
        editores.set(textarea.id, { editor, textarea });
    }
}

// Editores por id del textarea, para que el ayudante de crónica sepa dónde dejar el borrador
const editores = new Map();

/* ── Ayudante de crónica ─────────────────────────────────────────────────────
   AyudanteBorrador (Livewire) lanza «ayudante-borrador» con { borrador, editor }. El borrador
   se trata como texto no fiable: entra con editor.value() (texto plano, nunca HTML) y lo que se
   pinte después pasa, como todo, por App\Support\Markdown en el servidor. Si el editor ya tiene
   texto, se pregunta antes (Reemplazar / Añadir al final) con un panel dentro del propio
   formulario: el formulario de publicar ya es un modal y no se abre otro encima. */

// Contenedor del editor (el div wire:ignore): ahí van la etiqueta y el panel, a salvo de Livewire
function contenedorDe(textarea) {
    return textarea.closest('[wire\\:ignore]') ?? textarea.parentElement;
}

function quitarEtiquetaIA(textarea) {
    contenedorDe(textarea)?.querySelector('.ayudante-etiqueta')?.remove();
}

function ponerEtiquetaIA(textarea, conTitulo = false) {
    const contenedor = contenedorDe(textarea);
    quitarEtiquetaIA(textarea);

    const etiqueta = document.createElement('p');
    etiqueta.className = 'ayudante-etiqueta';
    etiqueta.setAttribute('role', 'status');

    const icono = document.createElement('i');
    icono.className = 'fa-solid fa-wand-magic-sparkles';
    icono.setAttribute('aria-hidden', 'true');

    etiqueta.append(icono, document.createTextNode(conTitulo
        ? ' Borrador y título generados con IA: revísalos antes de publicar.'
        : ' Borrador generado con IA: revísalo antes de publicar.'));
    contenedor.prepend(etiqueta);
}

// Título sugerido: SOLO si el campo está vacío (nunca pisa lo escrito) y ajustado a su máximo.
// Se escribe como texto y se avisa a wire:model con un evento input. Devuelve si lo ha puesto.
const TITULO_MAX = 255;

function sugerirTitulo(titulo) {
    const campo = document.getElementById('postTitle');

    if (!campo || typeof titulo !== 'string' || titulo.trim() === '' || campo.value.trim() !== '') {
        return false;
    }

    const maximo = campo.maxLength > 0 ? campo.maxLength : TITULO_MAX;
    campo.value = titulo.trim().slice(0, maximo);
    campo.dispatchEvent(new Event('input', { bubbles: true }));

    return true;
}

// paquete = { borrador, titulo, editor } tal como llega de AyudanteBorrador
function aplicarBorrador({ editor, textarea }, paquete, modo) {
    const { borrador } = paquete;
    const actual = editor.value();
    editor.value(modo === 'anadir' && actual.trim() !== '' ? `${actual.trimEnd()}\n\n${borrador}` : borrador);

    ponerEtiquetaIA(textarea, sugerirTitulo(paquete.titulo));

    // Insertado: el ayudante deja de guardarlo como pendiente
    limpiarPendiente();

    // Foco al editor, con el cursor al principio de lo nuevo
    const cm = editor.codemirror;
    cm.focus();
    if (modo === 'anadir' && actual.trim() !== '') {
        cm.setCursor(cm.lineCount() - 1, 0);
        cm.scrollIntoView(null, 80);
    } else {
        cm.setCursor(0, 0);
    }
}

function cerrarConfirmacion(contenedor) {
    contenedor.querySelector('.ayudante-confirmar')?.remove();
}

// Panel accesible (role="alertdialog") dentro del formulario: foco al primer botón. «Cancelar» y
// Esc no tiran el borrador: vuelve al ayudante («Insertar el borrador»), que se lleva el foco.
function preguntarQueHacer(destino, paquete) {
    const contenedor = contenedorDe(destino.textarea);
    cerrarConfirmacion(contenedor);

    const panel = document.createElement('div');
    panel.className = 'ayudante-confirmar';
    panel.setAttribute('role', 'alertdialog');
    panel.setAttribute('aria-modal', 'false');
    panel.setAttribute('aria-labelledby', 'ayudanteConfirmarTitulo');
    panel.setAttribute('aria-describedby', 'ayudanteConfirmarTexto');

    const titulo = document.createElement('p');
    titulo.id = 'ayudanteConfirmarTitulo';
    titulo.className = 'font-semibold text-ink';
    titulo.textContent = 'Ya tienes texto en el editor';

    const texto = document.createElement('p');
    texto.id = 'ayudanteConfirmarTexto';
    texto.className = 'text-sm text-muted';
    texto.textContent = '¿Qué hago con el borrador? Puedes reemplazar lo que hay o añadirlo al final. Si cancelas, lo guardo en el ayudante.';

    const botones = document.createElement('div');
    botones.className = 'ayudante-confirmar-botones';

    const boton = (etiqueta, clase, accion) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = `btn btn-sm ${clase}`;
        b.textContent = etiqueta;
        b.addEventListener('click', accion);
        return b;
    };

    const cancelar = () => {
        cerrarConfirmacion(contenedor);
        mostrarPendiente(paquete);
    };

    botones.append(
        boton('Reemplazar', 'btn-primary', () => {
            cerrarConfirmacion(contenedor);
            aplicarBorrador(destino, paquete, 'reemplazar');
        }),
        boton('Añadir al final', 'btn-secondary', () => {
            cerrarConfirmacion(contenedor);
            aplicarBorrador(destino, paquete, 'anadir');
        }),
        boton('Cancelar', 'btn-ghost', cancelar),
    );

    panel.append(titulo, texto, botones);

    // Esc cierra el panel (y guarda el borrador) sin cerrar el modal de publicar
    panel.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            cancelar();
        }
    });

    contenedor.prepend(panel);
    panel.querySelector('button')?.focus();
}

/* Borrador cancelado. Se pinta en el hueco wire:ignore del ayudante ([data-ayudante-pendiente]):
   Livewire no lo repinta y no viaja al servidor. Dura hasta la siguiente generación, hasta que se
   inserta o hasta recargar. El uso gastado sigue gastado. */
function limpiarPendiente() {
    document.querySelectorAll('[data-ayudante-pendiente]').forEach((hueco) => hueco.replaceChildren());
}

function mostrarPendiente(paquete) {
    const hueco = document.querySelector('[data-ayudante-pendiente]');

    if (!hueco) {
        return;
    }

    const caja = document.createElement('div');
    caja.className = 'ayudante-pendiente';

    const texto = document.createElement('p');
    texto.className = 'text-sm text-ink';
    texto.setAttribute('role', 'status');
    const icono = document.createElement('i');
    icono.className = 'fa-solid fa-box-archive';
    icono.setAttribute('aria-hidden', 'true');
    texto.append(icono, document.createTextNode(' Tienes un borrador sin insertar. Se guarda aquí hasta que generes otro o recargues la página.'));

    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'btn btn-primary btn-sm';
    const iconoBoton = document.createElement('i');
    iconoBoton.className = 'fa-solid fa-file-import';
    iconoBoton.setAttribute('aria-hidden', 'true');
    boton.append(iconoBoton, document.createTextNode(' Insertar el borrador'));
    boton.addEventListener('click', () => {
        limpiarPendiente();
        recibirBorrador({ detail: paquete });
    });

    caja.append(texto, boton);
    hueco.replaceChildren(caja);
    boton.focus();
}

// Borrador nuevo (Livewire) o recuperado («Insertar el borrador»): mismo camino
function recibirBorrador(event) {
    const paquete = event.detail ?? {};
    const destino = editores.get(paquete.editor ?? 'postContent');

    if (!destino || typeof paquete.borrador !== 'string' || paquete.borrador === '') {
        return;
    }

    if (destino.editor.value().trim() === '') {
        aplicarBorrador(destino, paquete, 'reemplazar');
    } else {
        preguntarQueHacer(destino, paquete);
    }
}

window.addEventListener('ayudante-borrador', recibirBorrador);
window.addEventListener('ayudante-generando', limpiarPendiente);

document.addEventListener('livewire:initialized', () => {
    document.querySelectorAll('textarea[data-markdown-editor]').forEach(initMarkdownEditor);
});
