# 📜 Reglas de Orquestación y Operación del Agente
## Normas Obligatorias de Ingeniería, Seguridad y Desarrollo
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

## 1. Declaración de Obligatoriedad

Este documento establece las **reglas inmutables** que rigen a cualquier agente de inteligencia artificial (incluyendo Antigravity/Gemini), desarrollador de software o proceso automatizado que opere dentro de este repositorio.

Cualquier propuesta, commit, refactorización o adición que viole estas reglas será rechazada automáticamente.

---

## 2. Reglas Fundamentales de Operación

### REGLA-01: Alineación Estricta con el Ciclo de Vida (SDLC)
* Todo código, refactorización, test o documentación DEBE alinearse con las fases, estándares y conexiones descritos en [`docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md) y los documentos técnicos correspondientes en `docs/`.

### REGLA-02: Cero Mocks y Cero Datos Estáticos en Producción
* Queda terminantemente prohibido incorporar datos falsos, nombres fijos (ej. `"FRANCO MORAGA"`, `"Juan Pérez"`), RUTs simulados, o valores inventados de producción (ej. fórmulas artificiales de peso `100.0 + ($index % 5) * 5.5`) en controladores, modelos, vistas o librerías de producción.
* Todo dato mostrado o procesado por el sistema debe provenir de fuentes legítimas: base de datos PostgreSQL, archivos subidos por el usuario, variables de configuración (`.env`) o cálculos matemáticos auditables.

### REGLA-03: Aislamiento Riguroso de Base de Datos entre Producción y Pruebas
* **Base de datos operativa (`agricola_erp`):** NUNCA debe ser truncada, borrada ni poblada por la suite de pruebas unitarias o de integración.
* **Base de datos de pruebas (`agricola_erp_tests`):** Es el único entorno autorizado para la ejecución de PHPUnit, definido explícitamente en [`phpunit.xml.dist`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/phpunit.xml.dist).
* **Protección de Volúmenes Docker:** Prohibido el uso de `docker compose down -v` o comandos destructivos sobre el volumen `erp_pgdata`.

### REGLA-04: Suite de Pruebas Automatizadas al 100% (Zero-Defect Gate)
* Antes de dar por concluida cualquier modificación de código o refactorización, la suite completa de pruebas automatizadas debe ejecutarse y aprobarse al 100%:
  ```bash
  docker exec -t erp_app ./vendor/bin/phpunit --configuration phpunit.xml.dist
  ```
* Se debe registrar 0 errores, 0 fallos y 0 advertencias de regresión.
* Cualquier nueva funcionalidad o caso borde descubierto debe acompañarse de su respectiva prueba unitaria o de integración.

### REGLA-05: Estándares de Codificación PHP 8.4 y Tipado Estricto
* Todos los archivos PHP nuevos o modificados deben declarar tipado estricto al inicio:
  ```php
  <?php declare(strict_types=1);
  ```
* Todo método y función debe especificar tipos de retorno y tipos de parámetros explícitos (`int`, `float`, `string`, `bool`, `array`, `?Tipo`).
* Formateo compatible al 100% con la norma **PSR-12**.

### REGLA-06: Seguridad Defensiva y Prevención OWASP Top 10
* **Prevención de SQL Injection:** Uso obligatorio del Query Builder de CodeIgniter 4 o sentencias preparadas con Query Binding. Prohibida la interpolación directa de variables en cadenas SQL.
* **Prevención de XSS:** Toda salida renderizada en plantillas HTML/PHP debe protegerse con `<?= esc($valor) ?>`.
* **Protección CSRF:** Toda solicitud que altere estado (POST, PUT, DELETE) debe validar el token CSRF configurado en el framework.
* **Validación de Identidad Nacional:** Todo RUT debe validarse con el algoritmo Módulo 11 (usando `RutHelper`).

### REGLA-07: Atomicidad en Operaciones Transaccionales Críticas
* Cualquier proceso que involucre más de una inserción, actualización o eliminación en la base de datos (tales como importación de planillas de cosecha, liquidaciones de sueldo, transferencias de cuadrilla o pagos de adelantos) DEBE encapsularse en una transacción de base de datos (`$db->transBegin()`, `$db->transCommit()`, `$db->transRollback()`) con captura de excepciones `\Throwable`.

### REGLA-08: Calidad Estática con SonarQube, GitHub Actions & Protocolo MCP
* El agente y desarrollador deben auditar la calidad del código utilizando el servidor MCP oficial (`sonarsource/sonarqube-mcp`) y el flujo automatizado CI de GitHub Actions (`.github/workflows/sonar.yml`).
* Todo código incorporado debe satisfacer de forma inmutable el Quality Gate **SSDLC Strict 100**:
  * **Reliability Rating:** A (1.0) — 0 bugs (bloqueantes, críticos o mayores).
  * **Security Rating:** A (1.0) — 0 vulnerabilidades OWASP Top 10.
  * **Security Hotspots:** 0 hotspots abiertos o pendientes de revisión.
  * **Maintainability Rating:** A (1.0) — Deuda técnica estrictamente inferior al 5%.
  * **Duplicación de Código:** Densidad estrictamente menor al 3.0% (actual: 1.03%).
  * **New Violations:** 0 nuevas violaciones en el código entrante.

### REGLA-09: Estrategia de Ramas Git y Conventional Commits
* Las tareas de desarrollo activo se realizan en la rama `develop`.
* La rama `main` está reservada exclusivamente para versiones estables listas para producción y desplegadas mediante el pipeline manual de CI/CD.
* Los commits deben seguir la convención de `Conventional Commits` en idioma español o inglés:
  * `feat:` Nueva funcionalidad.
  * `fix:` Corrección de error.
  * `refactor:` Refactorización sin cambio funcional.
  * `test:` Creación o ajuste de pruebas.
  * `docs:` Actualización de documentación.
  * `chore:` Tareas de mantenimiento o configuración.

### REGLA-10: Trazabilidad y Actualización de Documentación
* Si un cambio modifica el comportamiento funcional del sistema, el esquema de base de datos o la interfaz de usuario:
  1. Debe registrarse en [`docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md).
  2. Si se alteran tablas o campos, debe actualizarse [`docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/04_DICCIONARIO_DATOS_Y_MODELO_3FN.md).
  3. Si se toma una decisión técnica estructural, debe registrarse un ADR en [`docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/docs/02_ADR_REGISTRO_DECISIONES_ARQUITECTURA.md).
