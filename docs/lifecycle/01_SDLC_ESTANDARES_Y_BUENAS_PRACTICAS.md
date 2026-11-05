# 📋 Estándar Corporativo de Ciclo de Vida de Desarrollo de Software (SDLC)
## Marco de Ingeniería, Buenas Prácticas y Calidad Continua
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

## 1. Propósito y Alcance

Este estándar define el marco integral del **Ciclo de Vida de Desarrollo de Software Seguro (Secure SDLC / SSDLC)** para el ERP web de **Agrícola AgrÃ­cola Demo SpA**.

Su cumplimiento es **obligatorio** para todos los desarrolladores humanos, agentes autónomos de Inteligencia Artificial, auditores y mantenedores de la plataforma. Ningún cambio de código, migración, refactorización o despliegue será aceptado en el repositorio si no cumple rigurosamente con los lineamientos, compuertas de calidad (Quality Gates) y verificaciones descritas en este documento.

---

## 2. Mapa Integral del Ciclo de Vida (SDLC Workflow)

El ciclo de vida del software en AgrÃ­cola ERP sigue un flujo estructurado de 7 fases interconectadas:

```mermaid
flowchart TD
    subgraph F1["Fase 1: Requerimientos"]
        Req["Historias de Usuario & Criterios Aceptación<br>(docs/01_ERS, docs/08_HISTORIAS)"]
    end

    subgraph F2["Fase 2: Arquitectura & Diseño"]
        Arch["Modelo C4, ADRs & Esquema 3FN<br>(docs/02_ADR, docs/03_ARQ, docs/04_MODELO)"]
    end

    subgraph F3["Fase 3: Construcción & Clean Code"]
        Code["PHP 8.4 + CI4 + Strict Types<br>PSR-12 + Cero Mocks en Prod"]
    end

    subgraph F4["Fase 4: Testing & Aislamiento QA"]
        Tests["PHPUnit 10+ (Unit + Integ + E2E)<br>DB Aislada agricola_erp_tests"]
    end

    subgraph F5["Fase 5: Inspección & SonarQube"]
        Sonar["SonarQube Local / Servidor MCP<br>Quality Gate Cero Bloqueantes"]
    end

    subgraph F6["Fase 6: CI/CD & Despliegue"]
        CICD["GitHub Actions + Runner PC1<br>Respaldo Lógico + Deploy Manual"]
    end

    subgraph F7["Fase 7: Auditoría & Operación"]
        Audit["Logs Inmutables PostgreSQL<br>docs/11_CHANGELOG"]
    end

    Req --> Arch --> Code --> Tests --> Sonar --> CICD --> Audit
```

---

## 3. Fases Detalladas del SDLC

### Fase 1: Análisis de Requerimientos y Modelado de Negocio
* **Entrada:** Necesidades de la operación agrícola (cosecha por kilo, jornal, trato, cuadrillas, choferes/furgones, adelantos y liquidaciones).
* **Estándar:**
  1. Todo requerimiento debe formalizarse en una Historia de Usuario con criterios de aceptación `Dado / Cuando / Entonces` en [`docs/08_HISTORIAS_DE_USUARIO_MVP.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/08_HISTORIAS_DE_USUARIO_MVP.md).
  2. Alineación con las especificaciones del sistema en [`docs/01_ERS_ESPECIFICACION_REQUERIMIENTOS_SOFTWARE.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/01_ERS_ESPECIFICACION_REQUERIMIENTOS_SOFTWARE.md).
  3. Prohibido codificar funcionalidades sin requerimiento trazable.

### Fase 2: Diseño de Arquitectura y Base de Datos
* **Estándar:**
  1. Las decisiones arquitectónicas de impacto (framework, base de datos, motor de reportes, estrategia de importación) deben registrarse como un ADR en [`docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md).
  2. La arquitectura debe respetar el Modelo C4 documentado en [`docs/03_ARQUITECTURA_Y_DISENO_SISTEMA.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/03_ARQUITECTURA_Y_DISENO_SISTEMA.md).
  3. Todo cambio en el esquema de PostgreSQL 16 debe mantener la Tercera Forma Normal (3FN), claves foráneas explícitas con integridad referencial, índices de alto rendimiento y actualizarse en [`docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md).

### Fase 3: Codificación Limpia y Estándares de Implementación
* **Estándar:**
  1. **PHP 8.4 Estricto:** Todo archivo PHP debe iniciar con `<?php declare(strict_types=1);`.
  2. **PSR-12:** Cumplimiento estricto del estándar de formateo de código PSR-12.
  3. **Cero Datos Estáticos / Hardcodeados:**
     * Prohibido introducir RUTs ficticios, nombres fijos (ej. `"FRANCO MORAGA"`, `"Juan Pérez"`), valores inventados de kilos (`100.0 + ($index % 5) * 5.5`), o tarifas quemadas en controladores, modelos o vistas.
     * Toda tarifa, trabajador, cuadrilla, chofer o parámetro debe provenir de la base de datos o de la configuración del sistema.
  4. **Atomicidad Transaccional:**
     * Cualquier operación que afecte múltiples tablas o registros masivos (ej. importación de planillas, registro de cuadrillas, liquidaciones) DEBE ejecutarse dentro de una transacción con bloque `try-catch`:
       ```php
       $db = \Config\Database::connect();
       $db->transBegin();
       try {
           // Operaciones SQL / Modelo
           if ($db->transStatus() === false) {
               $db->transRollback();
               throw new \RuntimeException('Fallo en la transacción de base de datos.');
           }
           $db->transCommit();
       } catch (\Throwable $e) {
           $db->transRollback();
           log_message('error', $e->getMessage());
           throw $e;
       }
       ```
  5. **Manejo de Moneda y Números:** Los cálculos de kilos usan precisión `DECIMAL(10,2)` y los montos monetarios CLP se redondean a enteros (`ROUND()`) sin centavos en las liquidaciones finales, de acuerdo con la normativa tributaria chilena.

### Fase 4: Aseguramiento de Calidad y Pruebas Automatizadas (QA)
* **Estándar:**
  1. **Aislamiento Estricto de Entornos:**
     * La base de datos operativa `agricola_erp` **NUNCA** debe ser tocada por la suite de pruebas.
     * Las pruebas se ejecutan exclusivamente contra la base de datos `agricola_erp_tests` configurada en [`phpunit.xml.dist`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/phpunit.xml.dist).
  2. **Regla de Cero Fallos:** La suite completa de PHPUnit debe pasar al 100% (cero errores, cero fallos) antes de cualquier commit o merge.
  3. **Pirámide de Pruebas:**
     * **Unitarias:** Verificación exhaustiva de librerías de cálculo matemático (`LiquidacionCalculador`, `PlanillaParser`, `RutHelper`).
     * **Integración:** Pruebas de repositorios, modelos, migraciones y transacciones de base de datos.
     * **Seguridad y Casos Borde:** RUTs inválidos, adelantos superiores al líquido, trabajadores inactivos, cosechas sin tarifa.
  4. Documentado en [`docs/05_PLAN_DE_PRUEBAS_Y_CONTROL_CALIDAD.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/05_PLAN_DE_PRUEBAS_Y_CONTROL_CALIDAD.md).

### Fase 5: Análisis Estático de Código y Quality Gates (SonarQube)
* **Estándar:**
  1. **Servidor SonarQube & Protocolo MCP:** Conexión local a `http://localhost:9000` asistida por el servidor MCP `sonarsource/sonarqube-mcp`.
  2. **Pipeline Automatizado GitHub Actions:** Integración continua mediante `.github/workflows/sonar.yml` con `SonarSource/sonarqube-scan-action@v4`.
  3. **Compuerta de Calidad Oficial (Quality Gate SSDLC Strict 100):**
     * **Reliability Rating:** A (1.0) — 0 bugs bloqueantes, críticos o mayores.
     * **Security Rating:** A (1.0) — 0 vulnerabilidades OWASP Top 10.
     * **Security Hotspots:** 0 hotspots abiertos.
     * **Maintainability Rating (SQALE):** A (1.0) — Deuda técnica inferior al 5%.
     * **Duplicación de Código:** Densidad estrictamente menor al 3% (actual: 1.03%).
     * **New Violations:** 0 nuevas violaciones permitidas en el código entrante.

### Fase 6: Integración y Despliegue Continuo (CI/CD)
* **Estándar:**
  1. **Aislamiento CI en la Nube:** Las validaciones de CI se ejecutan en GitHub Actions (`ubuntu-latest`) con base de datos efímera.
  2. **Despliegues Controlados:**
     * Prohibido el despliegue automático con un simple `push`.
     * El despliegue a producción (PC1) se ejecuta mediante `workflow_dispatch` con confirmación manual `DESPLEGAR`.
  3. **Respaldo Preventivo Obligatorio:** Antes de aplicar cualquier cambio en PC1, el runner ejecuta un `pg_dump` con hash SHA-256 verificado.
  4. **Protección de Volúmenes:** Prohibido el uso de `docker compose down -v` en servidores de producción o pruebas.
  5. Documentado en [`docs/CI_CD.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/CI_CD.md).

### Fase 7: Seguridad, Operación y Auditoría
* **Estándar:**
  1. **DevSecOps y OWASP Top 10:**
     * Todas las consultas SQL deben usar Query Binding / Prepared Statements de CodeIgniter 4 (inmunidad contra SQLi).
     * Todas las salidas renderizadas en vistas deben pasar por la función de escape `<?= esc($variable) ?>` (inmunidad contra XSS).
     * Toda petición POST/PUT debe validar el token anti-CSRF.
     * Validación de RUT chileno mediante algoritmo Módulo 11 tanto en cliente (JavaScript) como en servidor (PHP).
  2. **Auditoría Inmutable:** Cada modificación de tarifas, anulación de registros, importación de planillas o emisión de liquidación debe registrar un evento en la tabla `auditoria_logs` con IP, usuario y timestamp.
  3. Documentado en [`docs/09_GUIA_DE_SEGURIDAD_Y_DESARROLLO_SEGURO.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/09_GUIA_DE_SEGURIDAD_Y_DESARROLLO_SEGURO.md) y [`docs/10_GUIA_BASE_DE_DATOS_MIGRACIONES_Y_BACKUP.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/10_GUIA_BASE_DE_DATOS_MIGRACIONES_Y_BACKUP.md).

---

## 4. Estrategia de Ramas y Convenciones Git (Git Workflow)

```mermaid
gitGraph
    commit id: "v1.0.0"
    branch develop
    checkout develop
    commit id: "chore: init develop"
    branch feature/nueva-tarifa
    checkout feature/nueva-tarifa
    commit id: "feat(tarifas): agregar vigencia temporal"
    commit id: "test(tarifas): pruebas unitarias de traslape"
    checkout develop
    merge feature/nueva-tarifa
    branch fix/rut-validador
    checkout fix/rut-validador
    commit id: "fix(rut): soportar guion con espacios"
    checkout develop
    merge fix/rut-validador
    checkout main
    merge develop id: "release: v1.1.0" tag: "v1.1.0"
```

### Reglas de Ramas:
1. **`main`:** Rama protegida de producción. Solo recibe merges validados de `develop` o hotfixes críticos. Cada merge a `main` genera un tag de versión (`vX.Y.Z`).
2. **`develop`:** Rama principal de integración y desarrollo activo. Todos los PRs y commits cotidianos convergen aquí.
3. **`feature/<nombre>`:** Ramas para nuevas funcionalidades derivadas de `develop`.
4. **`fix/<nombre>`:** Ramas para corrección de bugs derivadas de `develop`.
5. **`hotfix/<nombre>`:** Ramas urgentes derivadas directamente de `main`.

### Convención de Commits (Conventional Commits):
Todo mensaje de commit debe seguir la estructura:
`<tipo>(<ámbito opcional>): <descripción imperativa en minúsculas>`

* `feat:` Nueva funcionalidad para el usuario.
* `fix:` Corrección de un defecto o bug.
* `refactor:` Modificación de código sin alterar comportamiento externo.
* `test:` Adición o corrección de pruebas automatizadas.
* `docs:` Cambios o creación de documentación.
* `chore:` Mantenimiento de configuración, dependencias o tooling.
* `perf:` Mejoras de rendimiento o consultas SQL.

---

## 5. Matriz de Conexiones Documentales del SDLC

| Fase SDLC | Documento de Referencia | Propósito |
| :--- | :--- | :--- |
| **01. Requerimientos** | [`docs/01_ERS_ESPECIFICACION_REQUERIMIENTOS_SOFTWARE.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/01_ERS_ESPECIFICACION_REQUERIMIENTOS_SOFTWARE.md) | Especificación de casos de uso y reglas de negocio. |
| **01. Historias** | [`docs/08_HISTORIAS_DE_USUARIO_MVP.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/08_HISTORIAS_DE_USUARIO_MVP.md) | Historias de usuario ágiles con criterios Gherkin. |
| **02. Arquitectura** | [`docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md) | Historial de decisiones arquitectónicas. |
| **02. Diseño C4** | [`docs/03_ARQUITECTURA_Y_DISENO_SISTEMA.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/03_ARQUITECTURA_Y_DISENO_SISTEMA.md) | Diagramas Contexto, Contenedor, Componente y Código. |
| **02. Datos 3FN** | [`docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md) | Diccionario de datos, tipos y restricciones 3FN. |
| **04. Calidad QA** | [`docs/05_PLAN_DE_PRUEBAS_Y_CONTROL_CALIDAD.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/05_PLAN_DE_PRUEBAS_Y_CONTROL_CALIDAD.md) | Estrategia de pruebas, oráculos y casos borde. |
| **05. Despliegue** | [`docs/06_GUIA_DESPLIEGUE_DOCKER_Y_OPERACION_MULTI_PC.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/06_GUIA_DESPLIEGUE_DOCKER_Y_OPERACION_MULTI_PC.md) | Manual de despliegue en PC1 y operación multi-PC. |
| **05. Operación** | [`docs/07_MANUAL_DE_USUARIO_Y_OPERACION_TERRENO.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/07_MANUAL_DE_USUARIO_Y_OPERACION_TERRENO.md) | Manual de uso para supervisores y digitadores. |
| **06. Seguridad** | [`docs/09_GUIA_DE_SEGURIDAD_Y_DESARROLLO_SEGURO.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/09_GUIA_DE_SEGURIDAD_Y_DESARROLLO_SEGURO.md) | Hardening, sanitización, roles y OWASP Top 10. |
| **06. Base de Datos** | [`docs/10_GUIA_BASE_DE_DATOS_MIGRACIONES_Y_BACKUP.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/10_GUIA_BASE_DE_DATOS_MIGRACIONES_Y_BACKUP.md) | Guía de migraciones Spark, pg_dump y restauración. |
| **07. Trazabilidad** | [`docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md) | Registro histórico de cambios y versiones (Keep a Changelog). |
| **07. CI/CD** | [`docs/CI_CD.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/CI_CD.md) | Arquitectura y directrices de CI/CD para PC1 y GitHub. |

---

## 6. Lista de Verificación Previa a Merge (Definition of Done - DoD)

Antes de considerar una tarea terminada o fusionar una rama en `develop` o `main`:

* [ ] El código cumple el estándar PSR-12 y usa `declare(strict_types=1);`.
* [ ] No existen datos estáticos, mocks ni valores simulados en el código de producción.
* [ ] Todas las consultas SQL usan parámetros vinculados y todas las vistas escapan salidas con `esc()`.
* [ ] Las migraciones de base de datos son reversibles y respetan 3FN.
* [ ] El 100% de las pruebas automatizadas en `agricola_erp_tests` pasan sin fallas (`./vendor/bin/phpunit`).
* [ ] El análisis en SonarQube cumple el Quality Gate (0 bugs críticos, 0 vulnerabilidades, deuda técnica < 5%).
* [ ] La documentación afectada ha sido actualizada (diagramas, ERS, diccionario de datos o changelog).
