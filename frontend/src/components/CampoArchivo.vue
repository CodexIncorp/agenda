<script setup>
// Campo de carga de archivo reutilizable con v-model.
// Oculta el <input type="file"> nativo y muestra una dropzone estilizada
// (icono + texto + vista previa opcional), acorde al sistema "Fresh Modern".
import { computed, ref } from 'vue'
import { ImagePlus, X } from 'lucide-vue-next'

const props = defineProps({
    // Identificador único del input (debe coincidir con el label).
    id: { type: String, required: true },
    // Texto de la etiqueta.
    label: { type: String, required: true },
    // Indica si el campo es obligatorio.
    requerido: { type: Boolean, default: false },
    // Texto de ayuda (formatos permitidos).
    ayuda: { type: String, default: 'JPG, PNG o WEBP' },
    // Tipos MIME aceptados.
    accept: { type: String, default: 'image/jpeg,image/png,image/webp' },
    // Archivo seleccionado (soporta v-model).
    modelValue: { type: File, default: null },
    // URL de vista previa (puede ser una URL existente o un blob local).
    preview: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue', 'update:preview'])

// Referencia al input nativo (oculto) para abrirlo desde la dropzone.
const inputRef = ref(null)

// Nombre del archivo seleccionado (para mostrarlo en la dropzone).
const nombreArchivo = computed(() => props.modelValue?.name || '')

/**
 * Abre el selector de archivos al hacer clic en la dropzone.
 */
function abrirSelector() {
    inputRef.value?.click()
}

function limpiarSelector() {
    if (inputRef.value) {
        inputRef.value.value = ''
    }
}

/**
 * Procesa el archivo seleccionado y actualiza el modelo y la vista previa.
 * @param {Event} evento
 */
function seleccionar(evento) {
    const archivo = evento.target.files?.[0] || null;

    // Se libera la vista previa anterior si era un blob local.
    if (props.preview.startsWith('blob:')) {
        URL.revokeObjectURL(props.preview);
    }

    emit('update:modelValue', archivo);
    emit('update:preview', archivo ? URL.createObjectURL(archivo) : '');
}

/**
 * Quita el archivo seleccionado y limpia la vista previa.
 */
function quitar() {
    if (props.preview.startsWith('blob:')) {
        URL.revokeObjectURL(props.preview);
    }
    emit('update:modelValue', null);
    emit('update:preview', '');
    if (inputRef.value) {
        inputRef.value.value = '';
    }
}

defineExpose({ limpiarSelector })
</script>

<template>
    <div class="campo">
        <label :for="id" class="campo__label">
            {{ label }}<span v-if="requerido" class="campo__obligatorio"> *</span>
        </label>

        <input
            :id="id"
            ref="inputRef"
            type="file"
            :accept="accept"
            class="campo-archivo__input"
            @change="seleccionar"
        />

        <div
            class="campo-archivo__dropzone"
            :class="{ 'campo-archivo__dropzone--con-archivo': preview || nombreArchivo }"
            @click="abrirSelector"
            @keydown.enter.prevent="abrirSelector"
            @keydown.space.prevent="abrirSelector"
            role="button"
            tabindex="0"
        >
            <img
                v-if="preview"
                :src="preview"
                alt="Vista previa"
                class="campo-archivo__preview"
                width="64"
                height="64"
                decoding="async"
            />
            <span v-else class="campo-archivo__icono">
                <ImagePlus :size="24" :stroke-width="2" />
            </span>

            <span class="campo-archivo__texto">
                <template v-if="nombreArchivo">
                    <strong class="campo-archivo__nombre">{{ nombreArchivo }}</strong>
                    <span class="campo-archivo__ayuda">Haz clic para cambiar</span>
                </template>
                <template v-else>
                    <strong class="campo-archivo__nombre">Seleccionar imagen</strong>
                    <span class="campo-archivo__ayuda">{{ ayuda }}</span>
                </template>
            </span>

            <button
                v-if="preview || nombreArchivo"
                type="button"
                class="campo-archivo__quitar"
                aria-label="Quitar imagen"
                @click.stop="quitar"
            >
                <X :size="16" :stroke-width="2" />
            </button>
        </div>
    </div>
</template>

<style scoped>
.campo-archivo__input {
    /* Oculto pero accesible: la dropzone controla la interacción. */
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
    border: 0;
}

.campo-archivo__dropzone {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    min-height: var(--tactil-minimo);
    padding: var(--space-3) var(--space-4);
    background: var(--surface);
    border: 1px dashed var(--border);
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: border-color 0.15s var(--ease-out),
        background 0.15s var(--ease-out),
        box-shadow 0.15s var(--ease-out);
}

.campo-archivo__dropzone:hover {
    background: var(--surface-2);
    border-color: var(--accent-300);
}

.campo-archivo__dropzone:focus-visible {
    outline: none;
    border-color: var(--accent-500);
    box-shadow: 0 0 0 3px var(--accent-100);
}

.campo-archivo__dropzone--con-archivo {
    border-style: solid;
    border-color: var(--accent-300);
}

.campo-archivo__icono {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    border-radius: var(--radius-sm);
    background: var(--accent-50);
    color: var(--accent-700);
}

.campo-archivo__preview {
    flex-shrink: 0;
    width: 64px;
    height: 64px;
    border-radius: var(--radius-sm);
    object-fit: cover;
    border: 1px solid var(--border);
}

.campo-archivo__texto {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}

.campo-archivo__nombre {
    font-size: var(--fs-sm);
    font-weight: 600;
    color: var(--text);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.campo-archivo__ayuda {
    font-size: var(--fs-xs);
    color: var(--text-muted);
}

.campo-archivo__quitar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-left: auto;
    width: var(--tactil-minimo);
    height: var(--tactil-minimo);
    border: none;
    border-radius: var(--radius-sm);
    background: transparent;
    color: var(--text-muted);
    cursor: pointer;
    transition: background 0.15s var(--ease-out), color 0.15s var(--ease-out);
}

.campo-archivo__quitar:hover {
    background: var(--danger);
    color: #fff;
}

@media (prefers-reduced-motion: reduce) {
    .campo-archivo__dropzone,
    .campo-archivo__quitar {
        transition: none;
    }
}
</style>