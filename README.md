# Agenda de Contactos

Aplicación web Full Stack para la gestión de contactos personales, compuesta por un **Front-End desacoplado en Vue 3** y una **API REST en PHP nativo** con base de datos MySQL/MariaDB. Incluye autenticación mediante token propietario, CRUD completo de contactos y carga de imágenes de perfil y de contacto.

| Recurso | Enlace |
|---|---|
| Aplicación (GitHub Pages) | `https://codexincorp.github.io/agenda/` |
| API (AlwaysData) | `https://neosp.alwaysdata.net/api` |
| Repositorio | `https://github.com/CodexIncorp/agenda.git` |

---

## Tabla de contenido

1. [Descripción general](#1-descripción-general)
2. [Funcionalidades](#2-funcionalidades)
3. [Arquitectura y tecnologías](#3-arquitectura-y-tecnologías)
4. [Estructura del repositorio](#4-estructura-del-repositorio)
5. [Contrato de la API](#5-contrato-de-la-api)
6. [Autenticación y seguridad](#6-autenticación-y-seguridad)
7. [Base de datos](#7-base-de-datos)
8. [Gestión de imágenes](#8-gestión-de-imágenes)
9. [Validaciones](#9-validaciones)
10. [Front-End](#10-front-end)
11. [Instalación y ejecución local](#11-instalación-y-ejecución-local)
12. [Pruebas](#12-pruebas)
13. [Despliegue](#13-despliegue)
14. [Flujo de trabajo del equipo](#14-flujo-de-trabajo-del-equipo)
15. [Interoperabilidad](#15-interoperabilidad)
16. [Limitaciones conocidas](#16-limitaciones-conocidas)
17. [Autores](#17-autores)

---

## 1. Descripción general

El proyecto permite que cada usuario se registre, inicie sesión y administre exclusivamente **sus propios contactos** (crear, consultar, editar y eliminar), asociando una fotografía a cada uno. El propósito es desarrollar y publicar una aplicación completa aplicando autenticación con token, validación de datos, carga de archivos y prácticas básicas de seguridad.

El sistema se rige por un **contrato de comunicación estricto** (rutas, parámetros y estructuras JSON, descrito en la sección 5). Gracias a él, el Front-End de cualquier equipo debe poder conectarse al Back-End de cualquier otro equipo sin modificar código fuente.

## 2. Funcionalidades

- Registro, inicio y cierre de sesión con token almacenado en base de datos y fecha de expiración (24 horas).
- Perfil de usuario editable (nombre de usuario, contraseña opcional y foto).
- Listado, detalle, creación, edición y eliminación de contactos, con confirmación previa en la interfaz antes de eliminar.
- Aislamiento de datos: un usuario nunca puede consultar, modificar ni eliminar contactos de otro.
- Carga de imágenes (JPG, PNG o WEBP, máximo 2 MB) con vista previa y validación en cliente y servidor.
- Rutas protegidas en el Front-End y en el Back-End.
- Mensajes de éxito y error provenientes del API, mostrados al usuario.
- Interfaz responsiva con sistema de diseño basado en tokens CSS.

## 3. Arquitectura y tecnologías

El código se gestiona en un **monorepo** con dos carpetas independientes en la raíz.

| Componente | Tecnología | Publicación |
|---|---|---|
| `/frontend` | Vue 3 (Composition API, `<script setup>`), Vue Router (modo hash), Pinia y Vite | GitHub Pages |
| `/backend` | PHP 8.1 o superior, PDO con sentencias preparadas, MySQL/MariaDB | AlwaysData |
| Desarrollo local | PHP 8 con servidor integrado y PostgreSQL (mismo código; solo cambia el driver) | Equipo de desarrollo |

```
Navegador ──► GitHub Pages (Vue 3)
                 │  fetch + Authorization: Bearer TOKEN
                 ▼
             AlwaysData (API PHP) ──► MySQL
                 └──► /uploads (imágenes en disco)
```

## 4. Estructura del repositorio

```
/
├── .github/workflows/deploy.yml     Despliegue automático del Front-End
├── .gitignore
├── README.md
├── frontend/
│   ├── index.html
│   ├── package.json
│   ├── vite.config.js
│   ├── public/
│   │   ├── config.json              URL del API (se lee en tiempo de ejecución)
│   │   └── favicon.ico
│   └── src/
│       ├── main.js
│       ├── App.vue
│       ├── config/api.js            Lectura de config.json
│       ├── services/                http.js, authService.js, contactosService.js
│       ├── stores/auth.js           Store de Pinia (sesión)
│       ├── router/index.js          Rutas y guard de autenticación
│       ├── utils/validarImagen.js   Validación de imágenes (cliente)
│       ├── views/                   Home, Login, Registro, Agenda, ContactoForm,
│       │                            ContactoDetalle, Perfil
│       ├── components/              AppNavbar, CampoFormulario, CampoArchivo,
│       │                            MensajeAlerta, SpinnerCarga
│       ├── composables/ y directives/
│       └── styles/                  tokens.css, base.css, components.css
└── backend/
    ├── database/
    │   ├── schema_mysql.sql         Producción
    │   ├── schema_pgsql.sql         Desarrollo local
    │   └── .htaccess                Bloquea el acceso web
    └── api/
        ├── .htaccess                Preserva el encabezado Authorization
        ├── auth/                    login, registrar, perfil, editar, logout (.php)
        ├── contactos/               listar, detalle, crear, actualizar, eliminar (.php)
        ├── config/
        │   ├── database.php         Conexión PDO y manejo de errores
        │   ├── cors.php             Cabeceras CORS y preflight
        │   ├── auth.php             Validación del token
        │   ├── helpers.php          Respuestas, validación, imágenes
        │   ├── credenciales.example.php
        │   └── credenciales.php     (local; no se versiona)
        └── uploads/
            ├── usuarios/
            └── contactos/
```

La carpeta `database/` se mantiene **fuera de `api/`** para que los esquemas no queden expuestos.

## 5. Contrato de la API

### Formato de respuesta

```json
{ "success": true,  "message": "Operación realizada correctamente" }
{ "success": false, "message": "Descripción clara del error" }
```

Se utilizan únicamente los métodos **GET** y **POST**. Los envíos con archivos usan `multipart/form-data` sin fijar manualmente el encabezado `Content-Type`, de modo que el navegador genere el `boundary`.

### Endpoints

| Método | Endpoint | Envío | Parámetros | Descripción |
|---|---|---|---|---|
| POST | `/api/auth/login.php` | JSON | `nombre_de_usuario`, `password` | Inicia sesión y devuelve el token |
| POST | `/api/auth/registrar.php` | multipart | `nombre_de_usuario`, `password`, `foto` (opc.) | Registra un usuario |
| GET | `/api/auth/perfil.php` | Token | — | Datos del usuario autenticado |
| POST | `/api/auth/editar.php` | multipart | `nombre_de_usuario`, `password` (opc.), `foto` (opc.) | Actualiza el perfil |
| POST | `/api/auth/logout.php` | Token | — | Invalida el token |
| GET | `/api/contactos/listar.php` | Token | — | Lista los contactos del usuario |
| GET | `/api/contactos/detalle.php?id=1` | Token + query | `id` | Detalle de un contacto |
| POST | `/api/contactos/crear.php` | multipart | `nombre`, `telefono`, `foto` (obligatorios); `apellido`, `email`, `direccion`, `notas` (opc.) | Crea un contacto |
| POST | `/api/contactos/actualizar.php` | multipart | `id`, `nombre`, `telefono` (obligatorios); `foto`, `apellido`, `email`, `direccion`, `notas` (opc.) | Actualiza un contacto |
| POST | `/api/contactos/eliminar.php` | JSON | `id` | Elimina un contacto |

### Ejemplos

Respuesta de `login.php`:

```json
{
  "success": true,
  "message": "Inicio de sesión exitoso",
  "token": "TOKEN_GENERADO",
  "usuario": { "id": 1, "nombre_de_usuario": "admin", "foto": "https://.../api/uploads/usuarios/archivo.jpg" }
}
```

Respuesta de `listar.php` (`detalle.php` devuelve un objeto en `data`):

```json
{
  "success": true,
  "data": [
    {
      "id": 1, "nombre": "Ana", "apellido": "López", "telefono": "9611234567",
      "email": "ana@correo.com", "direccion": "Av. Central #123",
      "notas": "Compañera de clase", "foto": "https://.../api/uploads/contactos/archivo.jpg"
    }
  ]
}
```

El campo `foto` siempre es una **URL pública completa** (o cadena vacía si no existe).

### Códigos HTTP empleados

| Código | Uso |
|---|---|
| 200 / 201 | Operación exitosa / recurso creado |
| 400 | Datos inválidos |
| 401 | Token ausente, inválido o expirado; credenciales incorrectas |
| 404 | Contacto inexistente o perteneciente a otro usuario |
| 405 | Método HTTP no permitido |
| 409 | Nombre de usuario ya registrado |
| 413 | Envío mayor al límite del servidor |
| 500 | Error interno (mensaje genérico) |

### Campos del contacto

| Campo | Obligatorio al crear | Obligatorio al editar |
|---|---|---|
| nombre | Sí | Sí |
| apellido | No | No |
| telefono | Sí | Sí |
| email | No | No |
| direccion | No | No |
| notas | No | No |
| foto | Sí | No (conserva la anterior) |

## 6. Autenticación y seguridad

**Autenticación.** Token propietario almacenado en la tabla `usuarios`; no se utilizan JWT ni sesiones nativas de PHP.

1. `login.php` verifica las credenciales con `password_verify()`.
2. Genera un token con `bin2hex(random_bytes(32))` y lo guarda junto con `token_expiracion` (24 horas).
3. El Front-End guarda el token en Pinia y `localStorage`, y lo envía como `Authorization: Bearer TOKEN`.
4. `config/auth.php` (`requerirAuth()`) valida en cada endpoint protegido que el token exista y no haya expirado, e identifica el `usuario_id`.

**Aislamiento de datos.** El `usuario_id` nunca lo envía el cliente: se obtiene del token y se aplica en el `WHERE` de todas las consultas de contactos. Acceder a un contacto ajeno responde `success: false` (404).

**Medidas de seguridad implementadas.**

- Contraseñas almacenadas únicamente como hash (`password_hash()`).
- Sentencias preparadas reales (`prepare()` / `execute()`, `ATTR_EMULATE_PREPARES = false`) en todas las consultas.
- Sanitización de entradas de texto: `campo()` elimina etiquetas HTML/PHP con `strip_tags()`, recorta espacios y valida longitud. La contraseña no se modifica.
- Escapado de salida automático de Vue (no se utiliza `v-html`).
- Errores internos ocultos: `display_errors` desactivado, registro con `error_log()` y respuesta genérica en JSON.
- Validación del tipo real de las imágenes y nombres de archivo aleatorios.
- Archivos `.htaccess` que impiden ejecutar PHP en `uploads/` y abrir `config/` y `database/` desde el navegador.
- `credenciales.php` excluido del control de versiones.

## 7. Base de datos

Dos tablas relacionadas por `usuarios.id` → `contactos.usuario_id` (con `ON DELETE CASCADE`).

**`usuarios`**: `id`, `nombre_de_usuario` (único), `password` (hash), `foto`, `token`, `token_expiracion`, `fecha_registro`.

**`contactos`**: `id`, `usuario_id`, `nombre`, `apellido`, `telefono`, `email`, `direccion`, `notas`, `foto`, `fecha_creacion`.

Se incluye un esquema por motor en `backend/database/`: `schema_mysql.sql` (producción) y `schema_pgsql.sql` (desarrollo local). `config/database.php` selecciona el driver según `credenciales.php`.

## 8. Gestión de imágenes

- Formatos permitidos: **JPG, PNG y WEBP**; tamaño máximo: **2 MB**.
- Validación en el Front-End (`validarImagen`) y en el Back-End (`guardarImagen()`: tipo real con `finfo` y `getimagesize`, tamaño y nombre aleatorio).
- Almacenamiento físico en `api/uploads/usuarios/` y `api/uploads/contactos/`. En la base de datos solo se guarda el nombre del archivo; el API devuelve la URL pública completa.
- Al reemplazar una imagen o eliminar el registro, el archivo anterior se borra del disco.

## 9. Validaciones

Las validaciones se aplican en **ambos lados** (el servidor no confía en el cliente).

| Dato | Regla |
|---|---|
| Nombre de usuario | 3 a 50 caracteres, único |
| Contraseña | Mínimo 6 caracteres (en el registro y al cambiarla) |
| Nombre y teléfono del contacto | Obligatorios; nombre hasta 100 caracteres |
| Teléfono | Hasta 20 caracteres: números, espacios y `+ - ( ) .` |
| Correo | Formato válido, hasta 120 caracteres |
| Dirección | Hasta 255 caracteres |
| Foto del contacto | Obligatoria al crear; JPG/PNG/WEBP, máximo 2 MB |

## 10. Front-End

- **URL del API externa.** No se escribe en los componentes: `src/config/api.js` la lee de `public/config.json` mediante una ruta relativa (compatible con el subdirectorio de GitHub Pages):
  ```json
  { "API_URL": "https://neosp.alwaysdata.net/api" }
  ```
- **Cliente HTTP centralizado** (`services/http.js`): agrega el encabezado Bearer, serializa JSON sin alterar `FormData`, interpreta `{ success, message }` y muestra mensajes comprensibles ante fallos de conexión.
- **Manejo de sesión expirada.** Ante un 401, se limpian el estado de Pinia y `localStorage` y se redirige a `/login`. Solo el 401 cierra la sesión.
- **Router en modo hash** (`createWebHashHistory`) para evitar errores 404 al recargar en GitHub Pages, con un guard que protege las rutas privadas.
- **Componente `CampoArchivo`:** zona de carga con vista previa, accesible por teclado, que libera las URL temporales (`URL.revokeObjectURL`).
- **Diseño con tokens CSS** (`styles/tokens.css`): colores, escala tipográfica fluida (`clamp()`), espaciado, radios, sombras y animaciones definidos como variables, consumidas por el resto de las hojas de estilo. Respeta `prefers-reduced-motion` y un tamaño táctil mínimo de 44 px.

## 11. Instalación y ejecución local

**Requisitos:** PHP 8.1 o superior (extensiones `pdo_pgsql` o `pdo_mysql`, `fileinfo` y `mbstring`), PostgreSQL o MySQL, Node.js 22.18 o superior y Git.

### Back-End

1. Cree la base de datos `agenda` y ejecute `backend/database/schema_pgsql.sql` (o `schema_mysql.sql` si usa MySQL).
2. Copie `backend/api/config/credenciales.example.php` como `credenciales.php` y ajuste los datos de conexión.
3. Desde la carpeta **`backend`** (no desde `backend/api`), inicie el servidor:
   ```bash
   php -S localhost:8000 -t .
   ```
   El API queda disponible en `http://localhost:8000/api`.

### Front-End

```bash
cd frontend
npm install
npm run dev
```

Para trabajar contra el API local, cambie `frontend/public/config.json` a `http://localhost:8000/api`. **No incluya ese cambio en los commits**; para evitarlo puede ejecutar `git update-index --skip-worktree frontend/public/config.json`.

Para generar la versión de producción: `npm run build` (resultado en `frontend/dist`).

## 12. Pruebas

Las pruebas se realizaron de forma manual, con un cliente HTTP (REST Client o Thunder Client) y desde la propia interfaz:

1. Registro, inicio de sesión, perfil y cierre de sesión (verificando que el token deja de ser válido).
2. CRUD completo de contactos, con y sin imagen.
3. **Aislamiento:** con dos usuarios, verificar que el usuario B no puede ver, editar ni eliminar contactos del usuario A.
4. Rechazo de peticiones sin token y con token expirado.
5. Rechazo de imágenes con formato inválido o mayor a 2 MB.
6. Sanitización: contacto con etiquetas HTML en nombre y notas.
7. Prueba de interoperabilidad: Front-End propio contra el Back-End de otro equipo y viceversa.

## 13. Despliegue

### Back-End: AlwaysData

1. Crear una base MySQL en el panel y cargar `schema_mysql.sql` desde phpMyAdmin.
2. En **Web → Sites**, seleccionar PHP 8.1 o superior.
3. Conectarse por **SSH** y clonar el repositorio en el servidor, de modo que `/api/...` apunte a `backend/api/`:
   ```bash
   ssh neosp@ssh-neosp.alwaysdata.net
   git clone https://github.com/CodexIncorp/agenda.git ~/agenda
   ```
   Para publicar cambios posteriores basta con ejecutar `git pull` dentro de `~/agenda`.
4. Crear `api/config/credenciales.php` en el servidor con los datos de MySQL:
   ```php
   <?php
   return [
       'driver' => 'mysql',
       'host'   => 'mysql-neosp.alwaysdata.net',
       'port'   => '3306',
       'dbname' => 'neosp_nombrebase',
       'user'   => 'neosp',
       'pass'   => 'CLAVE',
   ];
   ```
5. Verificar los permisos de escritura de `uploads/usuarios` y `uploads/contactos`.

> Abrir `/api/` directamente muestra *Forbidden*, comportamiento esperado: la carpeta no tiene archivo de entrada y el listado de directorios está desactivado. Los endpoints responden normalmente en sus rutas (por ejemplo, `/api/auth/login.php`).

### Front-End: GitHub Pages

1. En **Settings → Pages**, seleccionar *Source: GitHub Actions*.
2. El flujo `.github/workflows/deploy.yml` se ejecuta con cada cambio que llega a `main` dentro de `frontend/`: instala dependencias (`npm ci`), compila con Vite (`base: './'`) y publica `frontend/dist`.
3. Verificar que `frontend/public/config.json` apunte al API de producción antes de fusionar.

## 14. Flujo de trabajo del equipo

Se trabajó con **una rama por integrante**; nadie modifica `main` directamente, y los cambios llegan a ella mediante Pull Requests revisados.

| Rama | Responsable | Alcance |
|---|---|---|
| `adrik/backend` | Back-End | API PHP, base de datos y publicación en AlwaysData |
| `alexis/frontend` | Front-End | Estructura base, router, store, cliente HTTP, listado y formulario de contactos, despliegue en Pages |
| `rafa/frontend-vistas` | Front-End | Login, registro, detalle, perfil y componentes de apoyo |

```bash
git checkout main && git pull
git checkout -b nombre/rama          # primera vez
git add . && git commit -m "feat(ámbito): descripción"
git push -u origin nombre/rama
git fetch origin && git merge origin/main   # mantener la rama actualizada
# Abrir Pull Request hacia main en GitHub
```

**Convención de commits:** `tipo(ámbito): descripción`, con tipos `feat`, `fix`, `docs`, `style`, `refactor` y `chore`.

## 15. Interoperabilidad

Para garantizar que este Front-End funcione con otros Back-End (y viceversa) se respetó el contrato sin añadir dependencias propias:

- Los nombres de rutas, campos y estructuras JSON son los definidos en la sección 5.
- El Front-End no depende de campos adicionales: si `editar.php` no devuelve los datos actualizados, recarga el perfil.
- Los códigos de error no afectan la sesión salvo el 401.
- El Back-End responde en el formato estándar con cualquier cliente que cumpla el contrato.

## 16. Limitaciones conocidas

- `strip_tags()` puede recortar un texto que contenga el símbolo `<` seguido de una letra (por ejemplo, `x<y`).
- Por especificación, CORS permite cualquier origen (`*`) y el token se guarda en `localStorage`; en un entorno de producción real convendría restringir el origen y usar cookies `HttpOnly`.
- No hay limitación de intentos de inicio de sesión.
- El almacenamiento de imágenes depende de la cuota de disco del hosting.

## 17. Autores

| Integrante | Rol | Cuenta de GitHub |
|---|---|---|
| Adrik Said Soancatl Niño | Back-End | Emil-R-Dev |
| Alexis Emiliano Morales Jiménez | Front-End | CodexIncorp |
| Rafael de Jesús Balderas Osorio | Front-End | Rafael-123-create |

Instituto Tecnológico de Tuxtla Gutiérrez · Programación Web · Mto. Jorge Octavio Guzmán Sánchez · S5B
