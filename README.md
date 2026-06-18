# La Estación del Dominó — Documentación

Plataforma web corporativa para **La Estación del Dominó**: landings de captación de leads, formulario de cotización conectado a CRM y notificaciones por correo.

**Dominio de producción:** [laestaciondeldomino.com](https://laestaciondeldomino.com)  
**Repositorio:** [github.com/triamezGemini1/landingled_pro](https://github.com/triamezGemini1/landingled_pro)

---

## Documentación disponible

| Documento | Audiencia | Contenido |
|-----------|-----------|-----------|
| [Guía de usuario](docs/guia-usuario.md) | Gerencia, marketing, operaciones | Cómo usar el sitio, las versiones de landing y el flujo de solicitudes |
| [Guía técnica](docs/guia-tecnica.md) | Desarrolladores, sysadmins | Instalación, configuración, API, base de datos y despliegue |
| [Instalación en producción](INSTALACION-PRODUCCION.txt) | Hosting / despliegue | Pasos rápidos para subir el ZIP al servidor |

---

## Inicio rápido

### Desarrollo local (WAMP)

```bash
cd c:\wamp64\www\dominoled_pro
composer install

# Opción A — .env (recomendado)
copy .env.example .env
# Editar .env con DB y SMTP

# Opción B — config PHP (alternativa)
copy config\config.local.php.example config\config.local.php

# Importar database/schema.sql y database/migrations/000_estados_venezuela.sql
```

Abrir: `http://localhost/dominoled_pro/`

### Producción

```powershell
powershell -ExecutionPolicy Bypass -File deploy\pack-for-hosting.ps1
```

Subir `deploy/dominoled_pro-produccion-completo.zip` a `html_public/dominoled_pro/`.

---

## Estructura del proyecto

```
dominoled_pro/
├── index.html              # Landing principal (formulario activo)
├── versiones.html          # Selector de las 4 variantes visuales
├── form-handler.js         # Envío del formulario vía API
├── api/                    # Endpoints PHP
├── assets/                 # Logos e imágenes
├── src/                    # 4 variantes de landing
│   ├── v1-minimalista/
│   ├── v2-dark-pro/
│   ├── v3-institucional/
│   └── v4-conversion/
├── config/                 # Configuración (local no va a Git)
├── database/               # Esquema MySQL
├── lib/                    # Lógica de negocio PHP
├── docs/                   # Esta documentación
└── deploy/                 # Script para generar ZIP de producción
```

---

## Contacto del proyecto

**Director:** Trino Amezquita  
**Correo:** laestaciondeldomino@gmail.com
