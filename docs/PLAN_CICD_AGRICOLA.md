# Plan y Registro de Implementación CI/CD — Agrícola AgrÃ­cola Demo SpA

**Fecha:** 28 de Octubre, 2026  
**Responsable:** Ingeniero DevOps Senior  
**Estado:** Implementado, Verificado y Documentado  

---

## 1. Alcance y Objetivos Cumplidos

Se diseñó e implementó un flujo completo de Integración Continua (CI) y Despliegue Continuo Controlado (CD) para el ERP de **Agrícola AgrÃ­cola Demo SpA**, satisfaciendo el 100% de los requerimientos y restricciones técnicas fijadas:

1. **Desacoplamiento Total:** El desarrollador opera desde su notebook, versiona en Git, somete cambios mediante Pull Requests y no toca la base de datos de producción durante las pruebas.
2. **CI 100% Efímero en GitHub Actions:** Flujo de validación automática (`ci.yml`) con linter de Docker Compose, linter sintáctico de PHP 8.4, ejecución de migraciones en un contenedor Postgres 16 efímero y suite completa de 121 pruebas unitarias.
3. **CD Controlado y Seguro:** Flujo de despliegue (`deploy-production.yml`) mediante `workflow_dispatch` con confirmación obligatoria `DESPLEGAR`, ejecutado en el runner autoalojado de PC1 (`self-hosted, pc1-production`).
4. **Respaldos Transaccionales con Hash:** Script PowerShell (`scripts/backup_postgresql_seguro.ps1`) y Batch (`scripts/respaldo_base_datos.bat`) con verificación de tamaño mayor a 0 bytes, cálculo de checksum criptográfico SHA-256 y política de retención de 14 copias.
5. **Restauración Asistida con Salvaguardas:** Script (`scripts/restaurar_postgresql_seguro.ps1`) con comprobación de checksum, confirmación explícita `SI` y generación automática de respaldo preventivo antes de sobrescribir.
6. **Despliegue Local de 1 Clic en PC1:** Script (`scripts/desplegar_produccion_pc1.bat` / `.ps1`) que verifica Docker, respalda base de datos, sincroniza con `git pull --ff-only`, actualiza contenedores conservando el volumen `erp_pgdata`, corre migraciones y valida prueba de humo HTTP 200 en `/login`.
7. **Documentación Exhaustiva:** Manuales operativos generados en `docs/CI_CD.md`, `docs/DEPLOYMENT.md`, `docs/DATABASE_BACKUP_RESTORE.md` y `docs/PC1_SETUP_RUNNER.md`.

---

## 2. Inventario de Componentes Creados y Modificados

### Archivos de Configuración y Flujos CI/CD:
- `.github/workflows/ci.yml`: Flujo de validación e integración continua en GitHub.
- `.github/workflows/sonar.yml`: Flujo automatizado de análisis estático continuo y verificación Quality Gate con SonarSource Scan Action.
- `.github/workflows/deploy-production.yml`: Flujo de despliegue controlado en PC1.
- `sonar-project.properties`: Configuración de análisis, exclusiones de terceros y reglas multicriterio SonarQube.
- `.env.example`: Plantilla limpia de variables de entorno sin credenciales reales.

### Scripts Operativos en `scripts/`:
- `scripts/backup_postgresql_seguro.ps1`: Script PowerShell de respaldo seguro con pg_dump, tamaño > 0, SHA-256 y rotación.
- `scripts/respaldo_base_datos.bat`: Lanzador batch compatible con interfaz interactiva y modo `/auto`.
- `scripts/restaurar_postgresql_seguro.ps1`: Script PowerShell interactivo de restauración segura con validación SHA-256.
- `scripts/restaurar_base_datos.bat`: Lanzador batch guiado para restauración en PC1.
- `scripts/desplegar_produccion_pc1.ps1`: Script PowerShell de despliegue integral de 7 fases en PC1.
- `scripts/desplegar_produccion_pc1.bat`: Acceso directo de doble clic para despliegue asistido en PC1.
- `scripts/programar_respaldo_automatico.bat`: Registro de tarea en Task Scheduler de Windows a las 20:00 hrs.

### Documentación Técnica en `docs/`:
- `docs/CI_CD.md`: Arquitectura, seguridad, modelo de amenazas y flujos.
- `docs/DEPLOYMENT.md`: Guía paso a paso desde el notebook hasta PC1.
- `docs/DATABASE_BACKUP_RESTORE.md`: Manual detallado de copias de seguridad y recuperación.
- `docs/PC1_SETUP_RUNNER.md`: Guía de instalación del self-hosted runner como servicio Windows.
- `docs/PLAN_CICD_AGRICOLA.md`: Este documento de trazabilidad y resumen.

### Seguridad y Calidad del Repositorio:
- `app/Config/Database.php`: Contraseña maestra eliminada de código; se lee estrictamente de `.env`.
- `docker/db/init.sql`: Comentarios con contraseñas en texto plano purgados.
- `docker-compose.yml`: Credenciales parametrizadas mediante variables de entorno.
- `phpunit.xml.dist`: Host de pruebas ajustado y bloque de cobertura comentado para evitar advertencias en entornos sin Xdebug/PCOV.
- `.gitignore`: Protecciones añadidas para `.env`, `.sql`, `.sha256`, `backups/`, `writable/debugbar/`, `writable/session/`, `writable/logs/` y archivos Excel temporales.
