const TIPOS = ['image/jpeg', 'image/png', 'image/webp']
const MAX_MB = 2

export function validarImagen(archivo) {
    if (!archivo) return ''
    if (!TIPOS.includes(archivo.type)) return 'La imagen debe ser JPG, PNG o WEBP.'
    if (archivo.size > MAX_MB * 1024 * 1024) return `La imagen no puede superar ${MAX_MB} MB.`
    return ''
}
