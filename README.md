# Agenda de Contactos

Aplicación web Full Stack con **Front-End desacoplado (Vue 3)** y **API REST en PHP nativo** con MySQL/MariaDB. Incluye autenticación por token propietario, CRUD de contactos y carga de imágenes.

> **Regla de interoperabilidad:** nuestro Front-End debe funcionar con el Back-End de *cualquier* otro equipo, y viceversa, **sin modificar código**. Por eso las rutas, parámetros y estructuras JSON de este documento son un contrato: no se cambian.

---

## Integrantes y roles

| Integrante | Rol | Rama de trabajo | Responsabilidad |
|---|---|---|---|
| **Adrik** | Back-End | `adrik/backend` | API PHP, base de datos, publicación en AlwaysData |
| **Alexis** | Front-End (carga principal) | `alexis/frontend` | Estructura base de Vue, router, store, servicio HTTP, listado y formulario de contactos, despliegue en GitHub Pages |
| **Rafa** | Front-End (carga menor) | `rafa/frontend-vistas` | Login, Registro, Detalle de contacto, Perfil y componentes de apoyo |

> Cada integrante debe tener su cuenta de GitHub configurada con su nombre real (`git config user.name` y `user.email`), para que los commits reflejen su participación.

---

## Arquitectura

Monorepo con dos carpetas independientes:

| Componente | Tecnología | Publicación |
|---|---|---|
| `/frontend` | Vue 3 (Composition API, `<script setup>`), Vue Router, Pinia, Vite | GitHub Pages |
| `/backend` | PHP 8+, PDO con sentencias preparadas, MySQL/MariaDB | AlwaysData |

```
agenda/
├── .github/workflows/deploy.yml
├── .gitignore
├── README.md
├── frontend/
│   ├── public/config.json          ← URL del API (se lee en tiempo de ejecución)
│   ├── index.html
│   ├── package.json
│   ├── vite.config.js
│   └── src/
│       ├── main.js
│       ├── App.vue
│       ├── config/api.js
│       ├── services/http.js
│       ├── stores/auth.js
│       ├── router/index.js
│       ├── views/        LoginView, RegistroView, ContactosView,
│       │                 ContactoFormView, ContactoDetalleView, PerfilView
│       └── components/   NavBar, ContactoCard, MensajeAlerta
└── backend/
    ├── database/
    │   ├── schema_mysql.sql        ← producción (AlwaysData)
    │   └── schema_pgsql.sql        ← desarrollo local
    └── api/
        ├── .htaccess               ← preserva el header Authorization
        ├── auth/       login, registrar, perfil, editar, logout (.php)
        ├── contactos/  listar, detalle, crear, actualizar, eliminar (.php)
        ├── config/
        │   ├── database.php
        │   ├── cors.php
        │   ├── auth.php
        │   ├── helpers.php
        │   ├── credenciales.example.php
        │   └── credenciales.php    ← NO se sube a Git
        └── uploads/
            ├── usuarios/
            └── contactos/
```

`database/` está dentro de `backend/` pero **fuera de `api/`**, para que nunca quede expuesta por web.

---

## Contrato de la API (obligatorio)

### Formato de respuestas

```json
{ "success": true,  "message": "Operación realizada correctamente" }
{ "success": false, "message": "Descripción clara del error" }
```

### Endpoints

Solo se usan los métodos **GET** y **POST**.

| Método | Endpoint | Envío | Parámetros | Descripción |
|---|---|---|---|---|
| POST | `/api/auth/login.php` | `application/json` | `nombre_de_usuario`, `password` | Inicia sesión y devuelve token |
| POST | `/api/auth/registrar.php` | `multipart/form-data` | `nombre_de_usuario`, `password`, `foto` (opc.) | Registra usuario |
| GET | `/api/auth/perfil.php` | Header Token | — | Datos del usuario autenticado |
| POST | `/api/auth/editar.php` | `multipart/form-data` | `nombre_de_usuario`, `password` (opc.), `foto` (opc.) | Actualiza el usuario |
| POST | `/api/auth/logout.php` | `application/json` | (token en header) | Invalida el token |
| GET | `/api/contactos/listar.php` | Header Token | — | Lista los contactos del usuario |
| GET | `/api/contactos/detalle.php?id=1` | Query + Token | `id` | Obtiene un contacto |
| POST | `/api/contactos/crear.php` | `multipart/form-data` | `nombre`, `telefono`, `foto` (obligatorios); `apellido`, `email`, `direccion`, `notas` (opc.) | Crea contacto |
| POST | `/api/contactos/actualizar.php` | `multipart/form-data` | `id`, `nombre`, `telefono` (obligatorios); `foto`, `apellido`, `email`, `direccion`, `notas` (opc.) | Actualiza contacto |
| POST | `/api/contactos/eliminar.php` | `application/json` | `id` en el cuerpo | Elimina contacto |

> En envíos con `FormData` **no se fija** el header `Content-Type` en JavaScript: el navegador genera el `boundary`.

### Respuesta del login

```json
{
  "success": true,
  "message": "Inicio de sesión exitoso",
  "token": "TOKEN_GENERADO",
  "usuario": { "id": 1, "nombre_de_usuario": "admin", "foto": "" }
}
```

Credenciales incorrectas: `{ "success": false, "message": "Usuario o clave incorrectos." }`

### Respuesta de contacto (listar devuelve un arreglo en `data`; detalle y perfil un objeto)

```json
{
  "success": true,
  "data": {
    "id": 1,
    "nombre": "Ana",
    "apellido": "López",
    "telefono": "9611234567",
    "email": "ana@correo.com",
    "direccion": "Av. Central #123",
    "notas": "Compañera de clase",
    "foto": "https://dominio/api/uploads/contactos/archivo.jpg"
  }
}
```

El campo `foto` **siempre es una URL completa** (o cadena vacía si no hay imagen).

### Campos del contacto

| Campo | Obligatorio al crear | Obligatorio al editar |
|---|---|---|
| nombre | ✔️ | ✔️ |
| apellido | ❌ | ❌ |
| telefono | ✔️ | ✔️ |
| email | ❌ | ❌ |
| direccion | ❌ | ❌ |
| notas | ❌ | ❌ |
| foto | ✔️ | ❌ (conserva la anterior) |

---

## Autenticación

- **Token propietario** guardado en la base de datos. Sin JWT ni `$_SESSION`.
- Login: se verifica con `password_verify`, se genera `bin2hex(random_bytes(32))` y se guarda con su `token_expiracion`.
- El Front-End guarda token y datos básicos en **Pinia** (y `localStorage`) y envía `Authorization: Bearer TOKEN` en toda petición protegida.
- `config/auth.php` valida en cada endpoint protegido que el token exista y no haya expirado, e identifica el `usuario_id`.
- **Aislamiento de datos:** cada usuario solo puede listar, ver, crear, editar y eliminar **sus propios** contactos. Acceder a uno ajeno devuelve `success: false`.

## Imágenes

- Formatos permitidos: **JPG, PNG, WEBP**, validados en Front-End y Back-End (el Back-End verifica el MIME real).
- Se guardan en `api/uploads/usuarios/` y `api/uploads/contactos/`. En la BD se guarda solo el nombre del archivo; el JSON devuelve la URL pública completa.

## Base de datos

Tablas `usuarios` y `contactos` (ver `backend/database/`). Hay un esquema por motor:

- `schema_pgsql.sql` → desarrollo local (PostgreSQL).
- `schema_mysql.sql` → producción (MySQL en AlwaysData).

`config/database.php` elige el driver según `credenciales.php`.

---

## Desarrollo local (Windows 11 + VS Code)

Requisitos: PHP 8+, PostgreSQL, Node.js y Git.

### Back-End

1. Crea la base `agenda` en PostgreSQL y ejecuta `backend/database/schema_pgsql.sql`.
2. Copia `backend/api/config/credenciales.example.php` a `credenciales.php` y ajusta los datos locales.
3. Desde `backend/`:
   ```powershell
   php -S localhost:8000 -t .
   ```
   El API queda en `http://localhost:8000/api`.

> El servidor integrado de PHP no usa `.htaccess`; ahí el header `Authorization` llega sin problema.

### Front-End

```powershell
cd frontend
npm install
npm run dev
```

Para local, `frontend/public/config.json` debe apuntar a `http://localhost:8000/api`.
**No subas a `main` ese cambio**: antes de publicar, el `config.json` debe apuntar al API de producción (ver abajo).

---

## Publicación

### Back-End → AlwaysData

1. En el panel crea una base **MySQL** y ejecuta `schema_mysql.sql` desde phpMyAdmin.
2. En **Web → Sitios** elige PHP 8.1 o superior.
3. Sube el código: por SSH,
   ```bash
   git clone https://github.com/USUARIO/REPO.git ~/agenda
   ln -s ~/agenda/backend/api ~/www/api
   ```
   Para actualizar: `cd ~/agenda && git pull`.
4. Crea `~/agenda/backend/api/config/credenciales.php` en el servidor:
   ```php
   <?php
   return [
       'driver' => 'mysql',
       'host'   => 'mysql-TUCUENTA.alwaysdata.net',
       'port'   => '3306',
       'dbname' => 'TUCUENTA_agenda',
       'user'   => 'TUCUENTA',
       'pass'   => 'CLAVE',
   ];
   ```
5. Da permiso de escritura a `uploads/usuarios` y `uploads/contactos` (`chmod 775`).

URL final: `https://TUCUENTA.alwaysdata.net/api`

### Front-End → GitHub Pages

El workflow `.github/workflows/deploy.yml` compila y publica `frontend/dist` en cada push a `main` que toque `frontend/**`.
En GitHub: **Settings → Pages → Source: GitHub Actions**.

La URL del API **no se escribe en componentes**: se lee de `public/config.json` mediante `fetch('./config.json')`:

```json
{ "API_URL": "https://TUCUENTA.alwaysdata.net/api" }
```

`vite.config.js` usa `base: './'` y el router usa `createWebHashHistory()` para que el F5 no dé 404 en GitHub Pages.

---

## Flujo de trabajo del equipo (Git)

### Reglas

1. **Nadie trabaja ni hace push directo a `main`.** Cada integrante trabaja en su propia rama.
2. Los cambios llegan a `main` **solo mediante Pull Request (PR)**, revisado por al menos un compañero.
3. Commits pequeños, frecuentes y con mensaje claro, hechos desde la cuenta de cada integrante.
4. El contrato de la API (sección anterior) **no se modifica** sin acuerdo de los tres.
5. Antes de empezar a trabajar cada día, se sincroniza la rama con `main`.

### Preparación inicial (una sola vez)

Una persona (por ejemplo Adrik) sube a `main` el **commit inicial** con la estructura base, el `README.md`, el `.gitignore` y los dos esquemas SQL. Es la única excepción a la regla de no tocar `main`.

Después, en GitHub: **Settings → Branches → Add rule** para `main`, marcando *Require a pull request before merging* (y, si se quiere, *Require approvals: 1*).

Cada integrante:

```bash
git clone https://github.com/USUARIO/REPO.git
cd REPO
git config user.name "Nombre Apellido"
git config user.email "correo@dominio.com"
```

### Ciclo diario de trabajo

```bash
# 1. Crear tu rama (solo la primera vez)
git checkout main
git pull
git checkout -b adrik/backend        # alexis/frontend  |  rafa/frontend-vistas

# 2. Trabajar y confirmar cambios
git add .
git commit -m "feat(auth): agrega endpoint de login"

# 3. Subir la rama
git push -u origin adrik/backend     # las siguientes veces: git push

# 4. Mantener la rama al día con main
git fetch origin
git merge origin/main

# 5. Cuando haya algo terminado: abrir un Pull Request en GitHub
#    base: main  ←  compare: tu rama
```

Tras aprobar y fusionar el PR, todos actualizan:

```bash
git checkout main && git pull
git checkout tu-rama && git merge main
```

Si una tarea es grande, se pueden crear subramas desde la propia (`adrik/backend-contactos`), siempre con el nombre del autor al inicio.

### Convención de commits

`tipo(ámbito): descripción corta`

| Tipo | Uso |
|---|---|
| `feat` | funcionalidad nueva |
| `fix` | corrección de error |
| `docs` | documentación |
| `style` | formato o estilos, sin cambio de lógica |
| `refactor` | reestructuración sin cambio funcional |
| `chore` | configuración y tareas varias |

Ejemplos: `feat(contactos): agrega crear.php con subida de foto`, `fix(login): corrige validación del token`.

### Reparto de tareas

#### Adrik: Back-End (`adrik/backend`)

1. `config/`: `database.php`, `cors.php`, `helpers.php`, `auth.php`, `credenciales.example.php`.
2. `api/.htaccess` y `uploads/.htaccess`.
3. Auth: `registrar`, `login`, `perfil`, `editar`, `logout`.
4. Contactos: `listar`, `detalle`, `crear`, `actualizar`, `eliminar`, con aislamiento por `usuario_id`.
5. Pruebas con Thunder Client o Postman (incluida la prueba de que el usuario A no accede a contactos de B).
6. Publicación en AlwaysData y entrega de la URL del API al equipo.

#### Alexis: Front-End base y contactos (`alexis/frontend`)

1. Crear el proyecto Vue (`npm create vue@latest`, con Router y Pinia), `vite.config.js`, `config.json`.
2. `config/api.js`, `services/http.js`, `stores/auth.js`, `router/index.js` (con guardia de autenticación), `App.vue`.
3. `NavBar` y `ContactoCard`.
4. `ContactosView` (listado) y `ContactoFormView` (crear/editar, con validación e imagen).
5. Workflow de GitHub Pages.

> **Prioridad:** Alexis sube primero el esqueleto (punto 1 y 2) mediante un PR pequeño, para que Rafa pueda partir de él.

#### Rafa: Front-End vistas de usuario (`rafa/frontend-vistas`)

1. `LoginView` y `RegistroView` (validación de formularios y subida opcional de foto).
2. `ContactoDetalleView`.
3. `PerfilView` (ver y editar datos y foto).
4. `MensajeAlerta` (componente de mensajes de éxito y error).
5. Completar este `README.md` (capturas, URLs finales) y apoyar en pruebas de interoperabilidad.

### Evitar conflictos

- **Alexis** es dueño de `router/index.js`, `stores/auth.js`, `services/http.js`, `App.vue` y `package.json`. Si Rafa necesita un cambio ahí, se lo pide o lo hace en un PR corto y avisado.
- Cada quien edita solo sus propias vistas y componentes.
- Rafa crea su rama **después** de que el esqueleto de Alexis esté fusionado en `main`, o bien la crea desde `alexis/frontend` y luego hace `merge` de `main` cuando el PR se acepte.
- Mientras el Back-End no esté publicado, el Front-End puede trabajar contra el API local de Adrik (`http://localhost:8000/api`) o contra datos de prueba que sigan exactamente el contrato.

---

## Orden de trabajo sugerido

1. **Adrik:** esquema local + `auth.php` + `registrar` + `login` → probar con Thunder Client.
2. **Alexis:** esqueleto del Front-End (en paralelo) → PR a `main`.
3. **Adrik:** `perfil`, `editar`, `logout` y CRUD de contactos.
4. **Alexis y Rafa:** sus vistas, ya con el esqueleto compartido.
5. **Adrik:** publicar el API en AlwaysData y avisar la URL.
6. **Alexis:** actualizar `config.json` con la URL real y publicar en GitHub Pages.
7. **Todos:** prueba de interoperabilidad. Apuntar nuestro Front-End al Back-End de otro equipo y viceversa. Si algo falla, casi siempre es un nombre de campo o una diferencia en el JSON.

---

## Lista de verificación para la entrega

- [x] Repositorio público con `/frontend` y `/backend` en la raíz.
- [ ] Commits de los tres integrantes con su nombre real.
- [x] README con integrantes, roles y descripción.
- [x] Front-End publicado en GitHub Pages.
- [x] Back-End publicado en AlwaysData (no localhost ni túneles).
- [ ] `config.json` apunta al API de producción.
- [x] Todas las rutas, parámetros y JSON respetan el contrato.
- [x] Aislamiento de datos verificado entre dos usuarios.
- [ ] Imágenes JPG/PNG/WEBP validadas en Front-End y Back-End.
- [ ] Prueba cruzada con el Front-End o Back-End de otro equipo.

---

## Autores

- **Adrik**: Back-End
- **Alexis**: Front-End
- **Rafa**: Front-End
