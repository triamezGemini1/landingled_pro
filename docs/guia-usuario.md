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
2. Guarda el **estado o región** donde opera la empresa
3. **Asigna automáticamente** la solicitud al operador regional de esa zona (si existe)
4. Envía **notificaciones** al administrador general y al operador asignado (correo, Telegram y/o alertas en el navegador)
5. Muestra al visitante un mensaje de confirmación con su código de seguimiento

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

### Panel administrativo (CRM)

**URL:** `/dominoled_pro/admin/`

Acceso con usuario y contraseña. Desde ahí el equipo puede:

- Ver y responder solicitudes
- Asignar o reasignar operadores
- Gestionar inventario y presupuestos
- Administrar usuarios operadores (solo el administrador general)

---

## 3. Cómo usar el formulario de cotización

### Campos del formulario

| Campo | Obligatorio | Descripción |
|-------|-------------|-------------|
| Nombre de la Empresa | Sí | Razón social o nombre comercial |
| Nombre y Cargo del Contacto | Sí | Quien gestiona recursos humanos o eventos |
| Tamaño de la Nómina | Sí | Menos de 50 / 50–150 / Más de 150 empleados |
| Estado / Región de la Empresa | Sí | Ubicación donde opera la empresa (lista de estados de Venezuela) |
| Teléfono / WhatsApp | Sí | Mínimo 8 dígitos |
| Correo institucional | Sí | Email válido de la empresa |
| Comentarios adicionales | No | Si se escribe, mínimo 20 y máximo 500 caracteres |

El listado de estados se carga desde la base de datos (`tabla estados`). Debe estar cargada antes de publicar el sitio.

### Qué ve el visitante al enviar

- Mensaje de éxito: *«Solicitud recibida con éxito»*
- **Código de seguimiento** (ej. `SOL-2026-00042`)
- El formulario se limpia automáticamente

### Qué recibe el equipo interno

**Correo** a la dirección configurada (`notify_to`) y, además, notificaciones a los operadores según su configuración:

- **Administrador general:** siempre recibe alerta de cada solicitud nueva
- **Operador regional:** recibe la solicitud si está asignado a su estado

Cada notificación incluye:

- Código de la solicitud
- Datos de la empresa y contacto
- Tamaño de nómina, **estado/región**, teléfono y correo
- Comentarios del cliente (si los hubo)
- Enlace al panel para dar seguimiento

---

## 4. Usuarios operadores y asignación por región

El sistema distingue dos tipos de usuario en el panel:

| Rol | Función |
|-----|---------|
| **Administrador general** | Ve todas las solicitudes, gestiona usuarios, asigna o reasigna operadores |
| **Administrador regional** | Atiende las solicitudes de su estado; recibe notificaciones de su zona |

### Cómo se asigna una solicitud

1. El cliente elige su **estado** en el formulario web.
2. El sistema busca un **administrador regional activo** con el mismo estado configurado en su perfil.
3. Si lo encuentra, la solicitud queda **asignada automáticamente** a ese operador.
4. Si hay varios operadores en el mismo estado, se asigna al que tenga **menos solicitudes abiertas**.
5. Si **no hay operador** para ese estado, la solicitud queda sin asignar y solo alerta al administrador general, quien puede asignarla manualmente desde el dashboard.

### Configurar operadores regionales

1. Ingresar al panel como **administrador general**.
2. Ir a **Usuarios → Nuevo usuario**.
3. Elegir rol **Administrador regional**.
4. Seleccionar el **estado** que atenderá (debe coincidir con la tabla geográfica del sistema).
5. Completar correo, Telegram (opcional) y activar los canales de notificación deseados.

> Cada estado del país debe tener al menos un operador regional para que la asignación automática funcione en esa zona.

### Recordatorios de solicitudes pendientes

Un proceso automático (cron) revisa solicitudes sin cerrar que siguen pendientes de respuesta y envía recordatorios al **administrador general** y al **operador asignado**, hasta que la solicitud se cierre.

---

## 5. Estados de una solicitud (CRM)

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

Desde el panel (`/admin/`) el equipo puede ver el detalle, cambiar el estado, registrar respuestas, elaborar presupuestos y consultar el historial de interacciones.

---

## 6. Presupuestos

Desde una solicitud o el módulo **Presupuestos**, el equipo puede armar cotizaciones con ítems del inventario. Los **precios unitarios son editables** antes de guardar, para ajustar cada propuesta según el cliente sin cambiar el catálogo base.

---

## 7. Contenido y mensajes clave

Al comunicar el servicio, estos son los pilares del discurso del sitio:

1. **Torneos en sus propias instalaciones** — sin traslados masivos ni pérdida de jornadas completas
2. **Participación inclusiva** — dominó apto para todas las edades y géneros
3. **Dossier auditable** — documento técnico-legal para INPSASEL
4. **Estándares FVD** — mismos criterios que competencias nacionales
5. **Bloques de 4 horas** — de 1:00 PM a 5:00 PM sin afectar la mañana laboral

---

## 8. Imágenes y marca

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

## 9. Preguntas frecuentes

### ¿Puedo cambiar textos o enlaces del menú?

Sí. Solicite al equipo técnico la actualización en `index.html` o indique: *«Actualiza el enlace de contacto en todas las subcarpetas»* si usa las variantes en `/src/`.

### ¿Qué versión debo publicar en el dominio principal?

Se recomienda **`index.html`** como página principal porque incluye el formulario funcional. Use `versiones.html` solo para comparar diseños internamente o en reuniones con clientes.

### El visitante no recibe correo de confirmación

El sistema **notifica al equipo interno**, no envía correo automático al visitante. El visitante solo ve la confirmación en pantalla con su código.

### Una solicitud no se asignó a ningún operador regional

Ocurre cuando **no hay un administrador regional** configurado para el estado que eligió el cliente. El administrador general debe asignarla manualmente o crear el operador correspondiente en **Usuarios**.

### El formulario no muestra estados o dice «No se pudieron cargar»

La tabla `estados` debe existir y tener datos en la base de datos. Contacte al administrador técnico.

### El formulario muestra error al enviar

Posibles causas:

- Campos incompletos, estado no seleccionado o correo inválido
- Base de datos no configurada en el servidor
- Correo SMTP sin configurar (la solicitud puede guardarse igual; revise el panel o la base de datos)

Contacte al administrador técnico con la hora del intento y los datos que el visitante ingresó.

### ¿Cómo activo las alertas en el navegador (push)?

En el panel admin, use el botón **«Activar alertas»** en la barra superior. Requiere HTTPS en producción.

---

## 10. Soporte

| Necesidad | Contacto |
|-----------|----------|
| Cambios de contenido o diseño | Equipo técnico / desarrollo |
| Solicitudes que no llegan por correo | Administrador del hosting |
| Acceso al panel CRM o usuarios operadores | Administrador general del sistema |
| Acceso a base de datos de leads | Administrador técnico |

**Correo del proyecto:** laestaciondeldomino@gmail.com
