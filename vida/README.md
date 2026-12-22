# VIDA360 — Aplicación Laravel

Este subdirectorio contiene la aplicación. La documentación de instalación y configuración se mantiene en un único lugar: el [README del repositorio](../README.md).

- [Instalación de desarrollo aislada](../README.md#instalación-de-desarrollo-aislada) y [tests](../README.md#tests).
- [Puesta en producción](../docs/puesta-en-produccion.md).
- [Mapa de documentación](../docs/documentacion-proyecto.md) y [manual de usuario](../docs/manual-usuario/README.md).
- [Reglas de trabajo del proyecto](../AGENTS.md).

Ejecutar los comandos Composer, Artisan y npm desde este directorio. No utilizar los procedimientos genéricos del esqueleto Laravel (`composer setup`, SQLite o migraciones automáticas) para instalar VIDA360. En particular, el entorno local del proyecto comparte BD con staging: no ejecutar migraciones, seeders ni operaciones de demo sobre esa conexión.
