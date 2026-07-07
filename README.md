# Real State Headless

Plugin WordPress "Zero-Dependencies" para CMS inmobiliario headless: sin ACF ni librerías de terceros, PHP 8.0+ orientado a objetos con namespaces `RealStateHeadless\*`, y admin en Vanilla JS ESM sin build step. WordPress actúa como motor de datos headless, exponiendo todo vía una API REST propia.

## Requisitos

- WordPress 6.0+
- PHP 8.0+

## Instalación

1. Copiar la carpeta `real-state-headless` a `wp-content/plugins/`.
2. Activar el plugin desde el panel de administración de WordPress.
3. El menú "Real State" muestra el estado de los módulos instalados.

## Arquitectura

```
real-state-headless/
├── real-state-headless.php     # bootstrap + header plugin
├── uninstall.php
├── src/Core|PostTypes|Taxonomies|Fields|Admin|Agents|Leads|Api|Installer|Backup|Support/
├── assets/admin/{js,css}/
├── templates/                  # formularios frontend + panel agente
└── README.md
```

## Roadmap

| Fase | Descripción | Versión |
|------|-------------|---------|
| 1 | Fundación del plugin | v0.1.0 |
| 2 | Arquitectura de datos + Fields Builder | v0.2.0 |
| 3 | Agentes, Leads y comunicación | v0.3.0 |
| 4 | API Headless (keys, OpenAPI, búsqueda+caché) | v0.4.0 |
| 5 | Instalador de datos demo | v0.5.0 |
| 6 | Backup / Restore | v0.6.0 |
| 7 | QA, Seguridad y Cierre | v1.0.0 |

## Hooks

Se documentarán al cierre del proyecto (Fase 7, v1.0.0).

## Licencia

Free para uso no comercial.
