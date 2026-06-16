# Guía técnica

**La Estación del Dominó — `dominoled_pro`**

Documentación para desarrolladores y administradores de sistemas.

---

## 1. Requisitos del sistema

| Componente | Versión mínima |
|------------|----------------|
| PHP | 7.4+ (recomendado 8.1+) |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Apache | con `mod_rewrite` |
| Composer | 2.x |
| Extensiones PHP | `pdo_mysql`, `mbstring`, `json` |

**Dependencias PHP (Composer):**

- `phpmailer/phpmailer` ^6.9

**Frontend:**

- Tailwind CSS vía CDN (`cdn.tailwindcss.com`)
- Lucide Icons vía CDN
- Google Fonts (Inter)

---

## 2. Arquitectura

```
┌─────────────────────────────────────────────────────────────┐
│  Navegador                                                   │
│  index.html + form-handler.js                               │
└──────────────────────────┬──────────────────────────────────┘
                           │ POST JSON
                           ▼
┌─────────────────────────────────────────────────────────────┐
│  api/submit-solicitud.php                                   │
│  ├── validarPayload()                                       │
│  ├── SolicitudService::crearDesdeFormulario()               │
│  ├── Mailer::sendSolicitudNotification()                    │
│  └── JSON response { ok, codigo, email_sent }               │
└──────────────┬─────────────────────────────┬────────────────┘
               │                             │
               ▼                             ▼
        ┌─────────────┐              ┌─────────────┐
        │   MySQL     │              │  SMTP Gmail │
        │ solicitudes │              │  PHPMailer  │
        │interacciones│              └─────────────┘
        └─────────────┘
```

### Capas

| Capa | Ubicación | Responsabilidad |
|------|-----------|-----------------|
| Presentación | `index.html`, `src/*/index.html` | UI, marketing, formulario |
| Cliente | `form-handler.js` | Validación front, `fetch` a API |
| API | `api/submit-solicitud.php` | Endpoint REST JSON |
| Dominio | `lib/SolicitudService.php` | Reglas de negocio, códigos, CRM |
| Infraestructura | `lib/Database.php`, `lib/Mailer.php` | PDO, correo |
| Config | `config/config.php` + `config.local.php` | Credenciales y URLs |

---

## 3. Estructura de directorios

```
dominoled_pro/
├── api/
│   └── submit-solicitud.php    # Endpoint único de captación
├── assets/                     # Imágenes públicas
├── config/
│   ├── config.php              # Carga config.local.php
│   ├── config.local.php        # ⚠ NO versionar — credenciales
│   ├── config.local.php.example
│   └── config.production.php.example
├── database/
│   └── schema.sql              # DDL MySQL
├── deploy/
│   └── pack-for-hosting.ps1    # Genera ZIP de producción
├── docs/                       # Documentación
├── lib/
│   ├── Database.php
│   ├── Mailer.php
│   └── SolicitudService.php
├── src/
│   ├── v1-minimalista/index.html
│   ├── v2-dark-pro/index.html
│   ├── v3-institucional/index.html
│   └── v4-conversion/index.html
├── vendor/                     # Composer (no editar manualmente)
├── .htaccess                   # Seguridad Apache
├── form-handler.js
├── index.html                  # Landing producción
├── tailwind.config.js          # Paleta compartida (referencia)
├── versiones.html              # Índice de variantes
└── composer.json
```

---

## 4. Instalación en desarrollo (WAMP)

```bash
# 1. Clonar
git clone https://github.com/triamezGemini1/landingled_pro.git dominoled_pro
cd dominoled_pro

# 2. Dependencias
composer install

# 3. Configuración
copy config\config.local.php.example config\config.local.php
# Editar config.local.php con DB y SMTP

# 4. Base de datos
# En phpMyAdmin: importar database/schema.sql
# O: mysql -u root < database/schema.sql

# 5. Probar
# http://localhost/dominoled_pro/
# http://localhost/dominoled_pro/versiones.html
```

---

## 5. Configuración

### Archivo `config/config.local.php`

```php
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'dominoled_crm',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'mail' => [
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_user' => 'laestaciondeldomino@gmail.com',
        'smtp_pass' => 'CONTRASEÑA_DE_APLICACION_GMAIL',
        'from_email' => 'laestaciondeldomino@gmail.com',
        'from_name' => 'La Estación del Dominó',
        'notify_to' => 'laestaciondeldomino@gmail.com',
    ],
    'admin' => [
        'username' => 'admin',
        'password' => 'clave_segura',
    ],
    'app' => [
        'timezone' => 'America/Caracas',
        'base_url' => 'http://localhost/dominoled_pro',
    ],
];
```

### Gmail SMTP

1. Activar verificación en 2 pasos en la cuenta Google
2. Crear **Contraseña de aplicación** en [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords)
3. Usar esa contraseña en `smtp_pass` (no la contraseña normal de Gmail)

### Producción

Copiar `config/config.production.php.example` → `config/config.local.php` y ajustar:

```php
'base_url' => 'https://laestaciondeldomino.com/dominoled_pro',
// o si el docroot no es html_public:
// 'base_url' => 'https://laestaciondeldomino.com/html_public/dominoled_pro',
```

---

## 6. Base de datos

### Tablas

#### `solicitudes`

Almacena cada lead del formulario web.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT PK | Identificador interno |
| `codigo` | VARCHAR(20) UNIQUE | Ej. `SOL-2026-00001` |
| `nombre_empresa` | VARCHAR(200) | |
| `nombre_contacto` | VARCHAR(200) | |
| `tamano_nomina` | TINYINT | 1, 2 o 3 |
| `tamano_nomina_label` | VARCHAR(80) | Etiqueta legible |
| `telefono` | VARCHAR(40) | |
| `correo` | VARCHAR(150) | |
| `comentarios` | TEXT NULL | |
| `estado` | ENUM | Ciclo comercial (default `nueva`) |
| `prioridad` | ENUM | baja, media, alta, urgente |
| `asignado_a` | VARCHAR(100) NULL | Responsable comercial |
| `proximo_seguimiento` | DATETIME NULL | |
| `origen` | VARCHAR(50) | Default `web_form` |
| `ip_origen` | VARCHAR(45) | IP del visitante |
| `user_agent` | VARCHAR(500) | |
| `email_notificado` | TINYINT(1) | 1 si el correo se envió |
| `email_error` | TEXT NULL | Error SMTP si falló |
| `created_at` / `updated_at` | DATETIME | |

#### `interacciones`

Historial de seguimiento por solicitud (FK a `solicitudes.id`).

Al crear una solicitud, el sistema inserta automáticamente una interacción tipo `respuesta_inicial` con próxima acción en 24 horas.

### Consultas útiles

```sql
-- Solicitudes nuevas sin contactar
SELECT codigo, nombre_empresa, correo, telefono, created_at
FROM solicitudes
WHERE estado = 'nueva'
ORDER BY created_at DESC;

-- Solicitudes con correo fallido
SELECT codigo, email_error, created_at
FROM solicitudes
WHERE email_notificado = 0;

-- Historial de una solicitud
SELECT i.* FROM interacciones i
JOIN solicitudes s ON s.id = i.solicitud_id
WHERE s.codigo = 'SOL-2026-00001'
ORDER BY i.created_at DESC;
```

---

## 7. API REST

### `POST /api/submit-solicitud.php`

Registra una solicitud de cotización.

**Headers:**

```
Content-Type: application/json
```

**Body (JSON):**

```json
{
  "nombreEmpresa": "Corporación Ejemplo S.A.",
  "contacto": "María Pérez - Gerente de RRHH",
  "tamanoNomina": "2",
  "telefono": "+58 412 1234567",
  "correo": "gerencia@ejemplo.com",
  "comentariosAdicionales": "Tenemos sede en Caracas y Valencia, preferimos horario vespertino."
}
```

| Campo | Tipo | Reglas |
|-------|------|--------|
| `nombreEmpresa` | string | Obligatorio, no vacío |
| `contacto` | string | Obligatorio |
| `tamanoNomina` | string | `"1"`, `"2"` o `"3"` |
| `telefono` | string | Mínimo 8 dígitos |
| `correo` | string | Email válido |
| `comentariosAdicionales` | string\|null | Opcional; si se envía: 20–500 caracteres |

**Respuesta 200 (éxito):**

```json
{
  "ok": true,
  "codigo": "SOL-2026-00001",
  "message": "Solicitud registrada correctamente.",
  "email_sent": true
}
```

**Respuesta 422 (validación):**

```json
{
  "ok": false,
  "errors": ["El nombre de la empresa es obligatorio."]
}
```

**Respuesta 500:**

```json
{
  "ok": false,
  "error": "No se pudo procesar la solicitud. Intenta nuevamente en unos minutos."
}
```

**CORS:** `Access-Control-Allow-Origin: *` (habilitado para POST desde el mismo origen o pruebas).

### Generación de código

Formato: `SOL-{AÑO}-{SECUENCIAL}` donde el secuencial es el conteo anual + 1, con 5 dígitos.

Implementado en `SolicitudService::generarCodigo()`.

---

## 8. Frontend — formulario

`form-handler.js` se enlaza al formulario con `id="cotizar-form"` en `index.html`.

Elementos requeridos en el DOM:

| ID | Elemento |
|----|----------|
| `cotizar-form` | `<form>` |
| `form-errors` | Contenedor de errores |
| `form-success` | Mensaje de éxito |
| `form-submit-btn` | Botón enviar |
| `nombreEmpresa` | Input |
| `nombreContacto` | Input |
| `tamanoNomina` | Select |
| `telefono` | Input |
| `correo` | Input |
| `comentariosAdicionales` | Textarea (opcional) |

La ruta del API es **relativa**: `api/submit-solicitud.php` (válida desde la raíz de `dominoled_pro`).

Las variantes en `/src/` **no incluyen** `form-handler.js` por defecto.

---

## 9. Sistema de diseño (Tailwind)

Archivo de referencia: `tailwind.config.js`

```javascript
colors: {
  brand: {
    red:    '#e11d48',
    blue:   '#1d4ed8',
    yellow: '#fbbf24',
    black:  '#000000',
    gray:   '#f9fafb',
  }
}
```

En HTML se usa CDN con bloque inline:

```html
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = { theme: { extend: { colors: { brand: { ... } } } } };
</script>
```

**v3-institucional** añade colores FVD inline:

- `fvd.blue`: `#003087`
- `fvd.yellow`: `#FFD100`
- `fvd.red`: `#CC0000`

### Rutas de assets desde `/src/`

```html
<img src="../../assets/logo5.png" alt="...">
```

---

## 10. Seguridad

### `.htaccess`

- Bloquea acceso HTTP a `config/`, `lib/`, `database/`, `vendor/`
- Redirige HTTP → HTTPS
- Niega acceso directo a `config.local.php`

### Buenas prácticas

- **Nunca** commitear `config/config.local.php`
- Rotar contraseña de aplicación Gmail si se expone
- Revisar logs de Apache/PHP en errores 500
- Mantener `vendor/` actualizado: `composer update`

### Panel admin

El correo de notificación incluye enlace a `admin/solicitud.php?id={id}`. Ese módulo **no está incluido** en el repositorio actual; las solicitudes se gestionan vía base de datos hasta que se despliegue el panel.

---

## 11. Despliegue en producción

### Generar ZIP

```powershell
powershell -ExecutionPolicy Bypass -File deploy\pack-for-hosting.ps1
```

Salida: `deploy/dominoled_pro-produccion-completo.zip`

**Incluye:** todo excepto `.git`, `config.local.php`, carpeta `deploy/`

### Pasos en el servidor

1. Subir y descomprimir en `html_public/dominoled_pro/`
2. Importar `database/schema.sql`
3. Crear `config/config.local.php` desde plantilla de producción
4. Verificar permisos de lectura en `api/` y `vendor/`
5. Probar POST al API y revisar tabla `solicitudes`

### URLs de verificación

```
GET  /dominoled_pro/
GET  /dominoled_pro/versiones.html
POST /dominoled_pro/api/submit-solicitud.php
```

---

## 12. Git

```bash
git remote -v
# origin  https://github.com/triamezGemini1/landingled_pro.git

git pull origin main
git add .
git commit -m "Descripción del cambio"
git push origin main
```

Archivos ignorados (`.gitignore`):

- `/vendor/` — regenerar con Composer
- `/config/config.local.php`
- `/deploy/*.zip`

---

## 13. Solución de problemas

| Síntoma | Causa probable | Solución |
|---------|----------------|----------|
| JSON: *Sistema no configurado* | Falta `config.local.php` | Copiar desde `.example` |
| 500 al enviar formulario | MySQL incorrecto | Verificar credenciales y que exista `dominoled_crm` |
| Solicitud guardada, sin correo | SMTP mal configurado | Revisar `email_error` en BD; configurar app password Gmail |
| 403 en `/api/` | `.htaccess` mal ubicado | Debe estar en raíz de `dominoled_pro` |
| Imágenes rotas en `/src/` | Ruta incorrecta | Usar `../../assets/nombre.jpg` |
| Redirect infinito HTTPS | SSL no configurado en hosting | Comentar bloque HTTPS en `.htaccess` temporalmente |

### Logs

```php
// Errores registrados por la API:
error_log('dominoled_crm submit error: ...');
error_log('dominoled_crm mail error: ...');
```

Ubicación típica en WAMP: `C:\wamp64\logs\php_error.log`  
En hosting: panel cPanel → Errores de PHP

---

## 14. Extensión futura

Puntos preparados en el código para evolución:

- Panel `admin/` referenciado en emails de notificación
- `SolicitudService::listar()`, `actualizarSeguimiento()`, `estadisticas()` listos para un CRM admin
- Cuatro variantes de landing para A/B testing o segmentación
- `tailwind.config.js` centralizado para unificar colores al escalar

---

## 15. Referencias

| Recurso | URL |
|---------|-----|
| Repositorio | https://github.com/triamezGemini1/landingled_pro |
| Tailwind CSS | https://tailwindcss.com/docs |
| PHPMailer | https://github.com/PHPMailer/PHPMailer |
| Lucide Icons | https://lucide.dev/icons |
