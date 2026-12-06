<script setup>
// Vista de registro de usuario.
// Valida el formulario, registra al usuario (con foto opcional) y redirige al login.
import { reactive, ref, onBeforeUnmount } from 'vue'
import { UserPlus } from 'lucide-vue-next'
import { useRouter } from 'vue-router'
import * as authService from '@/services/authService'
import CampoFormulario from '@/components/CampoFormulario.vue'
import CampoArchivo from '@/components/CampoArchivo.vue'
import SpinnerCarga from '@/components/SpinnerCarga.vue'
import MensajeAlerta from '@/components/MensajeAlerta.vue'
import { validarImagen } from '@/utils/validarImagen'

const router = useRouter()
let temporizador = null

// Estado del formulario.
const formulario = reactive({
    nombre_de_usuario: '',
    password: '',
    confirmar_password: '',
})

// Foto seleccionada (archivo) y vista previa.
const fotoArchivo = ref(null)
const fotoPreview = ref('')

// Estado de la interfaz.
const cargando = ref(false)
const error = ref('')
const exito = ref('')

// Longitud mínima de la contraseña.
const PASSWORD_MIN = 6;

/**
 * Valida los campos del formulario.
 * @returns {string} Mensaje de error o cadena vacía si es válido.
 */
function validar() {
    if (!formulario.nombre_de_usuario.trim()) {
        return 'El nombre de usuario es obligatorio.';
    }

    const usuario = formulario.nombre_de_usuario.trim();
    if (usuario.length < 3 || usuario.length > 50) {
        return 'El nombre de usuario debe tener entre 3 y 50 caracteres.';
    }

    if (formulario.password.length < PASSWORD_MIN) {
        return `La contraseña debe tener al menos ${PASSWORD_MIN} caracteres.`;
    }
    if (formulario.password !== formulario.confirmar_password) {
        return 'Las contraseñas no coinciden.';
    }

    const errorImagen = validarImagen(fotoArchivo.value)
    if (errorImagen) return errorImagen
    return '';
}

/**
 * Registra al usuario y redirige al login tras el éxito.
 */
async function registrar() {
    error.value = '';
    exito.value = '';

    const mensajeError = validar();
    if (mensajeError) {
        error.value = mensajeError;
        return;
    }

    cargando.value = true;
    try {
        // Se usa FormData para incluir la foto opcional.
        // http.js NO fija Content-Type: el navegador genera el boundary.
        const datos = new FormData();
        datos.append('nombre_de_usuario', formulario.nombre_de_usuario.trim());
        datos.append('password', formulario.password);
        if (fotoArchivo.value) {
            datos.append('foto', fotoArchivo.value);
        }

        await authService.registrar(datos);
        exito.value = 'Cuenta creada correctamente. Redirigiendo al inicio de sesión...';
        // Se redirige al login tras un breve momento para que se lea el mensaje.
        temporizador = setTimeout(() => router.push('/login'), 1200);
    } catch (e) {
        error.value = e.message || 'No se pudo registrar el usuario.';
    } finally {
        cargando.value = false;
    }
}

onBeforeUnmount(() => {
    clearTimeout(temporizador);
    if (fotoPreview.value.startsWith('blob:')) URL.revokeObjectURL(fotoPreview.value);
});
</script>

<template>
    <main class="autenticacion">
        <section class="tarjeta">
            <h1 class="tarjeta__titulo">Crear cuenta</h1>

            <MensajeAlerta tipo="error" :mensaje="error" @cerrar="error = ''" />
            <MensajeAlerta tipo="success" :mensaje="exito" @cerrar="exito = ''" />

            <form class="formulario" @submit.prevent="registrar">
                <CampoFormulario id="registro-usuario" label="Nombre de usuario" v-model="formulario.nombre_de_usuario"
                    placeholder="admin" :requerido="true" :maxlength="100" />
                <CampoFormulario id="registro-password" label="Contraseña" tipo="password" v-model="formulario.password"
                    placeholder="Mínimo 6 caracteres" :requerido="true" />
                <CampoFormulario id="registro-confirmar" label="Confirmar contraseña" tipo="password"
                    v-model="formulario.confirmar_password" placeholder="Repite la contraseña" :requerido="true" />

                <!-- Foto de usuario (opcional) -->
                <CampoArchivo
                    id="registro-foto"
                    label="Foto de usuario"
                    ayuda="JPG, PNG o WEBP (opcional)"
                    v-model="fotoArchivo"
                    v-model:preview="fotoPreview"
                />

                <button type="submit" class="btn formulario__boton" :disabled="cargando">
                    <SpinnerCarga v-if="cargando" />
                    <template v-else>
                        <UserPlus :size="20" :stroke-width="2" />
                        <span>Registrarme</span>
                    </template>
                </button>
            </form>

            <p class="autenticacion__enlace">
                ¿Ya tienes cuenta?
                <router-link to="/login">Inicia sesión</router-link>
            </p>
        </section>
    </main>
</template>
