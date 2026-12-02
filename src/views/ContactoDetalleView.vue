<script setup>
// Vista de detalle de contacto (solo lectura).
// Muestra toda la información de un contacto sin permitir edición.
import { onMounted, ref } from 'vue'
import { ArrowLeft, Pencil, Phone, Mail, MapPin, FileText } from 'lucide-vue-next'
import { useRoute, useRouter } from 'vue-router'
import * as contactosService from '@/services/contactosService'
import SpinnerCarga from '@/components/SpinnerCarga.vue'
import MensajeAlerta from '@/components/MensajeAlerta.vue'

const route = useRoute()
const router = useRouter()

// Id del contacto desde la ruta.
const id = route.params.id

// Estado de la vista.
const contacto = ref(null)
const cargando = ref(true)
const error = ref('')

/**
 * Carga el detalle del contacto desde el backend.
 */
async function cargarContacto() {
    cargando.value = true;
    error.value = '';
    try {
        const data = await contactosService.detalle(id);
        contacto.value = data.data || null;
    } catch (e) {
        error.value = e.message || 'No se pudo cargar el contacto.';
    } finally {
        cargando.value = false;
    }
}

onMounted(cargarContacto);
</script>

<template>
    <main class="contacto-detalle">
        <header class="contacto-detalle__cabecera">
            <router-link to="/agenda" class="btn btn--secundario">
                <ArrowLeft :size="20" :stroke-width="2" />
                <span>Volver</span>
            </router-link>
        </header>

        <MensajeAlerta tipo="error" :mensaje="error" @cerrar="error = ''" />

        <!-- Estado de carga -->
        <SpinnerCarga v-if="cargando" />

        <!-- Detalle del contacto -->
        <section v-else-if="contacto" class="tarjeta contacto-detalle__tarjeta">
            <!-- Foto y nombre -->
            <div class="contacto-detalle__resumen">
                <img
                    v-if="contacto.foto"
                    :src="contacto.foto"
                    :alt="`Foto de ${contacto.nombre}`"
                    class="contacto-detalle__foto"
                    width="120"
                    height="120"
                    decoding="async"
                />
                <div
                    v-else
                    class="contacto-detalle__foto contacto-detalle__foto--vacia"
                    aria-hidden="true"
                >
                    {{ (contacto.nombre || '?').charAt(0).toUpperCase() }}
                </div>
                <h1 class="contacto-detalle__nombre">
                    {{ contacto.nombre }} {{ contacto.apellido }}
                </h1>
            </div>

            <!-- Información del contacto -->
            <dl class="contacto-detalle__info">
                <div v-if="contacto.telefono" class="contacto-detalle__campo">
                    <dt class="contacto-detalle__etiqueta">
                        <Phone :size="18" :stroke-width="2" />
                        Teléfono
                    </dt>
                    <dd class="contacto-detalle__valor">{{ contacto.telefono }}</dd>
                </div>
                <div v-if="contacto.email" class="contacto-detalle__campo">
                    <dt class="contacto-detalle__etiqueta">
                        <Mail :size="18" :stroke-width="2" />
                        Email
                    </dt>
                    <dd class="contacto-detalle__valor">{{ contacto.email }}</dd>
                </div>
                <div v-if="contacto.direccion" class="contacto-detalle__campo">
                    <dt class="contacto-detalle__etiqueta">
                        <MapPin :size="18" :stroke-width="2" />
                        Dirección
                    </dt>
                    <dd class="contacto-detalle__valor">{{ contacto.direccion }}</dd>
                </div>
                <div v-if="contacto.notas" class="contacto-detalle__campo">
                    <dt class="contacto-detalle__etiqueta">
                        <FileText :size="18" :stroke-width="2" />
                        Notas
                    </dt>
                    <dd class="contacto-detalle__valor">{{ contacto.notas }}</dd>
                </div>
            </dl>

            <!-- Acciones -->
            <div class="contacto-detalle__acciones">
                <router-link
                    :to="`/agenda/${contacto.id}`"
                    class="btn"
                >
                    <Pencil :size="20" :stroke-width="2" />
                    <span>Editar contacto</span>
                </router-link>
            </div>
        </section>
    </main>
</template>