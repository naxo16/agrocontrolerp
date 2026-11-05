# Arquitectura y Flujo de CI/CD — Agrícola AgrÃ­cola Demo SpA

## 1. Visión General del Sistema CI/CD

El flujo de Integración Continua (CI) y Despliegue Continuo Controlado (CD) para el ERP de **Agrícola AgrÃ­cola Demo SpA** está diseñado específicamente para desacoplar el entorno de desarrollo (notebook del programador) de la infraestructura de producción (PC1 en oficina de campo con Windows, Docker Compose y PostgreSQL 16), garantizando **cero riesgo de pérdida de datos** y **alta disponibilidad operativa**.

```mermaid
flowchart TD
    subgraph Notebook["1. Notebook Desarrollador"]
        DevCode["Desarrollo en rama feature"]
        LocalTest["Pruebas locales (vendor/bin/phpunit)"]
        GitPush["Push a GitHub (Rama / PR)"]
    end

    subgraph GitHub["2. GitHub (Infraestructura Cloud)"]
        CI["Workflow CI (ci.yml / sonar.yml)<br/>- Linting Docker Compose<br/>- Linting Sintaxis PHP 8.4<br/>- Migraciones efímeras en PG16<br/>- 130 Pruebas PHPUnit (100% OK)<br/>- Escaneo SonarQube Quality Gate A"]
        PRCheck{"¿CI y Sonar Aprobados?"}
        MergeMain["Merge a rama 'main'"]
        DispatchGate["Trigger Manual CD (deploy-production.yml)<br/>Requiere confirmación 'DESPLEGAR'"]
    end

    subgraph PC1["3. PC1 Producción (Windows + Docker)"]
        Runner["GitHub Self-Hosted Runner<br/>(Conexión saliente segura HTTPS 443)"]
        PreBackup["Respaldo Lógico Preventivo<br/>(pg_dump + SHA-256 + Tamaño > 0)"]
        FFPull["Git Pull (--ff-only)"]
        DockerBuild["Docker Compose Build & Up -d<br/>(Volumen erp_pgdata INTACTO)"]
        Migrate["Migraciones DB (php spark migrate)"]
        Smoke["Prueba de Humo (HTTP 200 en /login)"]
    end

    DevCode --> LocalTest
    LocalTest --> GitPush
    GitPush --> CI
    CI --> PRCheck
    PRCheck -- Sí --> MergeMain
    MergeMain --> DispatchGate
    DispatchGate --> Runner
    Runner --> PreBackup
    PreBackup --> FFPull
    FFPull --> DockerBuild
    DockerBuild --> Migrate
    Migrate --> Smoke
```

---

## 2. Principios de Seguridad y Restricciones Obligatorias

1. **Aislamiento de Producción en CI:**  
   El flujo de CI se ejecuta **100% en runners alojados por GitHub** (`ubuntu-latest`) con un contenedor de servicio efímero de PostgreSQL 16. Ninguna validación de CI interactúa ni consume recursos de la máquina PC1.
2. **Despliegues Controlados (Sin Despliegue Automático):**  
   Está estrictamente prohibido que un simple `git push` a `main` despliegue a producción. Cada despliegue requiere una acción deliberada:
   - Activación manual (`workflow_dispatch`).
   - Parámetro de confirmación explícito (escribir exactamente `DESPLEGAR`).
   - El commit debe pertenecer a la rama `main` y haber superado la suite de CI.
3. **Preservación Estricta de Volúmenes y Datos:**  
   - Queda terminantemente prohibido el uso de `docker compose down -v`.
   - El volumen persistente `erp_pgdata` nunca es recreado ni formateado.
   - Todo despliegue ejecuta **obligatoriamente** un volcado lógico transaccional previo (`pg_dump`) con cálculo de hash SHA-256 antes de actualizar el código.
4. **Seguridad de Red en PC1 (Rural NAT / Sin Puertos Abiertos):**  
   - El PC1 del cliente opera en una red privada rural detrás de NAT/Firewall residencial.
   - El *GitHub Self-Hosted Runner* se comunica mediante **polling de larga duración (long polling) saliente por HTTPS (puerto 443)** hacia los servidores de GitHub.
   - **No se abre ningún puerto entrante en el firewall del PC1.**
   - El daemon de Docker nunca se expone a Internet.

---

## 3. Especificación de los Flujos de GitHub Actions

### 3.1 Integración Continua (`.github/workflows/ci.yml`)

- **Disparadores:**
  - `push` en rama `main`.
  - `pull_request` con destino a `main`.
  - `workflow_dispatch` (ejecución manual).
- **Permisos mínimos:** `contents: read`.
- **Trabajo 1: `lint-and-validate`:**
  - Descarga código mediante `actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683` (v4.2.2).
  - Valida sintaxis de `docker-compose.yml` (`docker compose config --quiet`).
  - Linta sintaxis de todos los archivos PHP con `php -l` en `app/` y `tests/`.
- **Trabajo 2: `test-suite`:**
  - Requiere aprobación del trabajo 1.
  - Inicia contenedor de servicio `postgres:16-alpine` con healthcheck `pg_isready`.
  - Instala dependencias con Composer (usando caché de dependencias).
  - Configura entorno `.env` efímero para pruebas.
  - Ejecuta migraciones completas (`php spark migrate --all`) para validar integridad del DDL.
  - Ejecuta `php spark auth:bootstrap` para verificar idempotencia de roles y credenciales iniciales.
  - Ejecuta suite de 121 pruebas unitarias y de integración de PHPUnit (`vendor/bin/phpunit --no-coverage`).

### 3.2 Despliegue Continuo Controlado (`.github/workflows/deploy-production.yml`)

- **Disparadores:** `workflow_dispatch` exclusivo desde la interfaz de GitHub Actions.
- **Entorno asignado:** `production` (permite configurar aprobaciones y auditoría en GitHub).
- **Ejecutor:** `runs-on: [self-hosted, pc1-production]`.
- **Fases de ejecución:**
  1. **Validación de parámetros:** Verifica que la confirmación sea `DESPLEGAR` y que la rama sea `main`.
  2. **Auditoría de Docker:** Comprueba que Docker Desktop y el volumen `erp_pgdata` estén disponibles.
  3. **Respaldo preventivo:** Ejecuta `scripts/backup_postgresql_seguro.ps1 -Unattended`. Si el respaldo falla o tiene 0 bytes, aborta inmediatamente.
  4. **Sincronización Git:** Registra el hash del commit anterior en `writable/pre_deploy_commit.txt` y ejecuta `git pull --ff-only origin main`.
  5. **Actualización de contenedores:** Ejecuta `docker compose build --pull app` y `docker compose up -d --remove-orphans`.
  6. **Migraciones:** Ejecuta `docker compose exec -T app php spark migrate --all`.
  7. **Prueba de humo:** Valida hasta por 10 reintentos que `http://127.0.0.1:8080/login` responda con código HTTP 200.

---

## 4. Matriz de Roles y Responsabilidades

| Rol | Entorno | Acciones Permitidas | Acciones Prohibidas |
| :--- | :--- | :--- | :--- |
| **Desarrollador** | Notebook | Crear ramas, escribir código, correr PHPUnit local, abrir PR. | No empujar cambios directamente a `main` sin PR; no almacenar credenciales en git. |
| **GitHub Actions (CI)** | Runners GitHub | Ejecutar linter, construir DDL en Postgres efímero, ejecutar tests. | No puede acceder a la red local del PC1 ni a datos reales de cosecha. |
| **Administrador Técnico** | GitHub Web / PC1 | Autorizar PR, aprobar releases, disparar CD con `DESPLEGAR`. | No autorizar despliegues con CI en estado fallido (`Red/Failed`). |
| **Operador PC1** | PC1 Físico | Iniciar Docker Desktop, ejecutar despliegue local o restaurar respaldos. | No ejecutar `docker compose down -v`; no editar archivos fuente en caliente. |
