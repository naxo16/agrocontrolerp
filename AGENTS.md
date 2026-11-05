# Reglas de Orquestación del Agente

- Todo código, refactorización, test o documentación que propongas o crees en este repositorio DEBE alinearse estrictamente con los estándares y conexiones descritos en la carpeta `docs/lifecycle/`.
- Consultar como marco rector el estándar del ciclo de vida en [`docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md`](docs/lifecycle/01_SDLC_ESTANDARES_Y_BUENAS_PRACTICAS.md).
- Respetar de forma inmutable las 10 reglas operativas definidas en [`docs/lifecycle/02_REGLAS_ORQUESTACION_Y_AGENTES.md`](docs/lifecycle/02_REGLAS_ORQUESTACION_Y_AGENTES.md):
  1. **REGLA-01:** Alineación estricta con el SDLC y la documentación de `docs/`.
  2. **REGLA-02:** Cero mocks y cero datos estáticos en código de producción.
  3. **REGLA-03:** Aislamiento absoluto de la base de datos de producción (`agricola_erp`) frente a tests (`agricola_erp_tests`).
  4. **REGLA-04:** Suite de pruebas PHPUnit al 100% (cero errores, cero fallos).
  5. **REGLA-05:** PHP 8.4 con `declare(strict_types=1);` y cumplimiento de PSR-12.
  6. **REGLA-06:** Seguridad defensiva OWASP Top 10 (PDO parametrizado, escape `esc()`, validación CSRF y RUT Módulo 11).
  7. **REGLA-07:** Atomicidad transaccional obligatoria (`transBegin`, `transCommit`, `transRollback`) en operaciones complejas.
  8. **REGLA-08:** Calidad estática con SonarQube, GitHub Actions (`.github/workflows/sonar.yml`) y cumplimiento inmutable del Quality Gate SSDLC Strict 100 (Triple-A, 0 bugs, 0 vulnerabilidades, 0 hotspots, duplicación < 3.0%).
  9. **REGLA-09:** GitFlow en rama `develop` y formato Conventional Commits.
  10. **REGLA-10:** Trazabilidad documental y actualización obligatoria de `docs/11_REGISTRO_DE_CAMBIOS_CHANGELOG.md`.
