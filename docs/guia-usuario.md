# Guía de usuario

**La Estación del Dominó — Sitio web corporativo**

Esta guía está dirigida a gerencia, marketing y personal operativo que utiliza el sitio para captar solicitudes de empresas interesadas en torneos de dominó corporativos.

---

## 1. ¿Qué hace esta aplicación?

El sitio presenta el servicio de **torneos de dominó de alto rendimiento para empresas**, con enfoque en:

- Recreación del personal según **LOPCYMAT**
- Blindaje ante auditorías del **INPSASEL**
- Entrega del **Dossier de Cumplimiento Recreativo**
- Respaldo institucional de la **Federación Venezolana de Dominó (FVD)**

Cuando un visitante completa el formulario de cotización, el sistema:

1. Registra la solicitud en la base de datos con un **código único** (ej. `SOL-2026-00001`)
2. Envía un **correo de notificación** al equipo comercial
3. Muestra al visitante un mensaje de confirmación con su código de seguimiento

---

## 2. Páginas del sitio

### Landing principal (recomendada para producción)

**URL:** `/dominoled_pro/index.html` (o la raíz del sitio si está configurada)

Es la versión completa con todas las secciones:

| Sección | Descripción |
|---------|-------------|
| Hero | Propuesta de valor y botones de acción |
| El Dilema | Problemas de eventos deportivos tradicionales |
| La Solución | Infraestructura de mobiliario, arbitraje y capa digital |
| Blindaje Legal | Dossier de cumplimiento LOPCYMAT |
| Trayectoria | 16 años de experiencia con la FVD |
| Contacto | Formulario de cotización **funcional** |

### Selector de versiones

**URL:** `/dominoled_pro/versiones.html`

Permite comparar **cuatro diseños alternativos** del mismo contenido:

| Versión | Estilo | Uso sugerido |
|---------|--------|--------------|
| **v1 — Minimalista** | Fondo blanco, mucho espacio, tipografía limpia | Presentaciones sobrias, B2B ejecutivo |
| **v2 — Dark Pro** | Tema oscuro, acentos rojos | Impacto visual, audiencia tech/corporativa |
| **v3 — Institucional** | Banda tricolor FVD, fotos de torneos | Enfatizar aval federativo |
| **v4 — Conversión** | Bloques de color, CTAs amplios | Maximizar clics y captación de leads |

> **Importante:** Solo la **landing principal** (`index.html`) tiene el formulario conectado al sistema de registro y correo. Las versiones en `/src/` son variantes visuales para evaluación o pruebas A/B.

---

## 3. Cómo usar el formulario de cotización

### Campos del formulario

| Campo | Obligatorio | Descripción |
|-------|-------------|-------------|
| Nombre de la Empresa | Sí | Razón social o nombre comercial |
| Nombre y Cargo del Contacto | Sí | Quien gestiona recursos humanos o eventos |
| Tamaño de la Nómina | Sí | Menos de 50 / 50–150 / Más de 150 empleados |
| Teléfono / WhatsApp | Sí | Mínimo 8 dígitos |
| Correo institucional | Sí | Email válido de la empresa |
| Comentarios adicionales | No | Si se escribe, mínimo 20 y máximo 500 caracteres |

### Qué ve el visitante al enviar

- Mensaje de éxito: *«Solicitud recibida con éxito»*
- **Código de seguimiento** (ej. `SOL-2026-00042`)
- El formulario se limpia automáticamente

### Qué recibe el equipo interno

Un correo a la dirección configurada (`notify_to` en la configuración) con:

- Código de la solicitud
- Datos de la empresa y contacto
- Tamaño de nómina, teléfono y correo
- Comentarios del cliente (si los hubo)

---

## 4. Estados de una solicitud (CRM)

Cada solicitud registrada pasa por un ciclo de seguimiento. Los estados disponibles en la base de datos son:

| Estado | Significado |
|--------|-------------|
| `nueva` | Recién recibida desde el formulario web |
| `contactada` | Ya se estableció primer contacto |
| `en_negociacion` | En conversación activa con el cliente |
| `propuesta_enviada` | Se envió propuesta formal |
| `cerrada_ganada` | Cliente confirmó el servicio |
| `cerrada_perdida` | No procedió |
| `sin_respuesta` | Sin respuesta tras intentos de contacto |

La prioridad puede ser: baja, media, alta o urgente.

> La gestión detallada de solicitudes (panel administrativo) se realiza vía base de datos o herramientas que el equipo técnico habilite. Consulte con soporte si necesita acceso al panel de seguimiento.

---

## 5. Contenido y mensajes clave

Al comunicar el servicio, estos son los pilares del discurso del sitio:

1. **Torneos en sus propias instalaciones** — sin traslados masivos ni pérdida de jornadas completas
2. **Participación inclusiva** — dominó apto para todas las edades y géneros
3. **Dossier auditable** — documento técnico-legal para INPSASEL
4. **Estándares FVD** — mismos criterios que competencias nacionales
5. **Bloques de 4 horas** — de 1:00 PM a 5:00 PM sin afectar la mañana laboral

---

## 6. Imágenes y marca

Los recursos visuales están en la carpeta `assets/`:

| Archivo | Uso |
|---------|-----|
| `logo5.png` | Logo en el header de todas las landings |
| `torneo_accion.jpg` | Foto de jugadores en torneo (v3, v4) |
| `trayectoria_fvd.jpg` | Foto institucional / trayectoria FVD |
| `version1.png` … `version4.png` | Mockups de referencia de diseño |

**Colores institucionales** (definidos en `tailwind.config.js`):

- Rojo corporativo: `#e11d48`
- Azul: `#1d4ed8`
- Amarillo: `#fbbf24`

---

## 7. Preguntas frecuentes

### ¿Puedo cambiar textos o enlaces del menú?

Sí. Solicite al equipo técnico la actualización en `index.html` o indique: *«Actualiza el enlace de contacto en todas las subcarpetas»* si usa las variantes en `/src/`.

### ¿Qué versión debo publicar en el dominio principal?

Se recomienda **`index.html`** como página principal porque incluye el formulario funcional. Use `versiones.html` solo para comparar diseños internamente o en reuniones con clientes.

### El visitante no recibe correo de confirmación

El sistema **notifica al equipo interno**, no envía correo automático al visitante. El visitante solo ve la confirmación en pantalla con su código.

### El formulario muestra error al enviar

Posibles causas:

- Campos incompletos o correo inválido
- Base de datos no configurada en el servidor
- Correo SMTP sin configurar (la solicitud puede guardarse igual; revise la base de datos)

Contacte al administrador técnico con la hora del intento y los datos que el visitante ingresó.

---

## 8. Soporte

| Necesidad | Contacto |
|-----------|----------|
| Cambios de contenido o diseño | Equipo técnico / desarrollo |
| Solicitudes que no llegan por correo | Administrador del hosting |
| Acceso a base de datos de leads | Administrador técnico |

**Correo del proyecto:** laestaciondeldomino@gmail.com
