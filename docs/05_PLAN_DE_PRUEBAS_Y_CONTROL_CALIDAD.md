# 🧪 Plan de Pruebas y Control de Calidad (QA)
## Validación de Algoritmos Financieros y Casos Borde
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

## 1. Estrategia de Calidad y Objetivos de Prueba

El objetivo fundamental del aseguramiento de calidad es certificar que el ERP web produce **exactamente los mismos resultados numéricos y contables** que la planilla modelo `Planilla_Liquidacion_Cosecha_MVP.xlsx`, tolerando además situaciones anómalas de terreno (cambios de furgón, adelantos que superan el devengado, caracteres inválidos en RUTs).

```mermaid
flowchart TD
    subgraph Niveles["Pirámide de Pruebas"]
        E2E["Pruebas E2E / Aceptación de Usuario<br>(Emisión de Boleta A4 y Lectura QR)"]
        Integ["Pruebas de Integración Transaccional<br>(Carga Masiva Excel + Rollback atómico)"]
        Unit["Pruebas Unitarias de Lógica Financiera<br>(Kilo, Jornal, Trato, Furgón, Adelantos)"]
    end

    Unit --> Integ --> E2E
```

---

## 2. Casos de Prueba de Aceptación (Basados en Datos Reales del MVP)

Los siguientes casos de prueba han sido extraídos directamente de las filas y fórmulas de `Planilla_Liquidacion_Cosecha_MVP.xlsx` para actuar como oráculo de verificación:

### Caso CP-01: Cosecha por Kilo Estándar con Transporte
* **Trabajador:** Juan Muñoz Pérez (RUT `19.369.672-4`)
* **Fecha:** `2025-12-01` | **Fundo:** Fundo Los Aromos (Tarifa: $600/kg)
* **Entradas:** Modalidad = `Por kilo`, Kilos = `118.00`, Furgón = `Furgón 1` (Costo: $2.500).
* **Cálculo Esperado:**
  $$\text{Bruto} = 118 \times 600 = \$70.800$$
  $$\text{Desc. Furgón} = \$2.500$$
  $$\text{Líquido Día} = \$70.800 - \$2.500 = \$68.300$$
* **Resultado Esperado:** Coincidencia exacta con celda `Registro!M6`.

---

### Caso CP-02: Liquidación Diaria con Descuento de Adelanto
* **Trabajador:** Pedro Sepúlveda Ortiz (RUT `15.683.075-5`)
* **Fecha de Corte:** `2025-12-10` (Liquidación Diaria)
* **Faena:** Fundo Los Aromos, 93 kg recolectados a $600/kg.
* **Adelantos Registrados:** Vale por $30.000 el `2025-12-10`.
* **Cálculo Esperado:**
  $$\text{Bruto} = 93 \times 600 = \$55.800$$
  $$\text{Desc. Furgón} = \$2.500$$
  $$\text{Adelantos} = \$30.000$$
  $$\text{LÍQUIDO A PAGAR} = \$55.800 - \$2.500 - \$30.000 = \$23.300$$
* **Resultado Esperado:** Coincidencia exacta con fila 18 de la hoja `Liquidación` y boleta individual.

---

### Caso CP-03: Modalidad Jornal con Alerta Crítica de Saldo Negativo
* **Trabajador:** Héctor Araya Toro (RUT `15.136.122-6`)
* **Fecha de Corte:** `2025-12-10`
* **Faena:** Modalidad `Por día`, 1 jornada a tarifa fundo ($28.000/día).
* **Adelanto Registrado:** Vale semanal por $40.000 entregado el `2025-12-10`.
* **Cálculo Esperado:**
  $$\text{Bruto} = 1 \times 28.000 = \$28.000$$
  $$\text{Desc. Furgón} = \$2.500$$
  $$\text{Subtotal Antes Anticipos} = \$25.500$$
  $$\text{Adelanto Deducido} = \$40.000$$
  $$\text{LÍQUIDO A PAGAR} = \$25.500 - \$40.000 = -\$14.500 \quad (\text{SALDO NEGATIVO})$$
* **Comportamiento Esperado:** La interfaz debe teñir la celda en **Rojo Frutilla (`#D92027`)**, alertar de pasivo insoluto y no bloquear el cierre contable. Coincide con celda `Liquidación!K20`.

---

### Caso CP-04: Modalidad A Trato (Sin Transporte Habitual)
* **Trabajador:** Claudio Núñez Rivera (RUT `16.188.936-9`)
* **Fecha:** `2025-12-10`
* **Faena:** Modalidad `A trato`, monto convenido = `$40.000`. Sin furgón asignado.
* **Cálculo Esperado:**
  $$\text{Bruto} = \$40.000 \quad | \quad \text{Desc. Furgón} = \$0 \quad | \quad \text{Líquido} = \$40.000$$
* **Resultado Esperado:** Coincidencia con fila 22 de `Liquidación`.

---

### Caso CP-05: Verificación del Código QR de la Boleta
* **Entradas:** RUT `15.683.075-5`, Nombre: `Pedro Sepúlveda Ortiz`, Rango: `10-12-2025` a `10-12-2025`, Kilos: `93`, Líquido: `$23.300`.
* **Cadena Canónica Generada:**
  ```
  LIQ|15.683.075-5|Pedro Sepúlveda Ortiz|10-12-2025|10-12-2025|KG 93|LIQUIDO $23300
  ```
* **Validación:** Escaneo del código QR renderizado con lector nativo de smartphone Android / iOS; verificación de que el texto coincide carácter por carácter con la celda `Boleta!B56`.

---

## 3. Matriz de Casos Borde y Pruebas de Robustez

| ID Caso | Escenario Anómalo | Acción del Sistema Esperada |
| :--- | :--- | :--- |
| **CB-01** | Trabajador inactivo intenta ser seleccionado en pesaje diario. | El autocompletado lo excluye. Si se intenta forzar por API, rechaza con código HTTP 422. |
| **CB-02** | Chofer reemplaza su furgón habitual por pana mecánica. | El pesaje permite seleccionar otro vehículo manteniendo la cuadrilla intacta bajo el RUT del chofer. |
| **CB-03** | Fila de Excel con RUT sintácticamente inválido (ej. `19.369.672-9`). | El validador Módulo 11 aborta la transacción y reporta el número de fila exacto. |
| **CB-04** | Cosechador no asistió a faena (0 kg, 0 días). | `Desc. Furgón` se evalúa en $0 (no se cobra transporte por días no trabajados). |
| **CB-05** | Corte de energía eléctrica en oficina durante importación masiva. | La transacción PostgreSQL revierte automáticamente sin registros duplicados ni huérfanos. |

---

## 4. Definición de Hecho (Definition of Done - DoD)
Una funcionalidad o módulo se considera finalizado cuando:
1. Pasa el 100% de las pruebas unitarias y de integración (cálculo financiero con tolerancia $0, sin mocks en producción).
2. Está integrado en la arquitectura desacoplada o interfaz responsiva con la paleta de colores oficial.
3. Cuenta con registro automático en `auditoria_logs` con snapshots JSONB.
4. Levanta y opera de forma reproducible dentro de los contenedores Docker en red local.
5. Supera el Quality Gate oficial de SonarQube sin violaciones bloqueantes ni críticas.

---

## 5. Inspección Estática y Calidad Continua (SonarQube SSDLC Strict 100)

El proyecto se somete a análisis estático automatizado en cada push y PR mediante GitHub Actions (`.github/workflows/sonar.yml`) e inspección local vía MCP SonarQube (`http://localhost:9000`), exigiendo cumplimiento estricto del perfil **SSDLC Strict 100**:

| Métrica / Dimensión | Resultado Oficial | Umbral Requerido | Veredicto |
| :--- | :---: | :---: | :---: |
| **Estado Global Quality Gate** | **PASSED (OK)** | `OK` | ✅ Certificado |
| **Reliability Rating** | **A (1.0)** | A | ✅ Óptimo (0 Bugs) |
| **Security Rating** | **A (1.0)** | A | ✅ Óptimo (0 Vulnerabilidades) |
| **Maintainability Rating (SQALE)** | **A (1.0)** | A | ✅ Óptimo (Deuda técnica < 5%) |
| **Security Hotspots** | **0** | 0 | ✅ Cero Hotspots |
| **Violaciones Bloqueantes (Blocker)** | **0** | 0 | ✅ Cero Bloqueantes |
| **Violaciones Críticas (Critical)** | **0** | 0 | ✅ Cero Críticas |
| **Nuevas Violaciones (New Issues)** | **0** | 0 | ✅ Cero Nuevas Violaciones |
| **Densidad de Duplicación de Código** | **1.03%** | < 3.0% | ✅ Cumplido |

---

## 6. Cobertura de Pruebas Automatizadas (PHPUnit 10)

* **Total de Pruebas Ejecutadas:** **130 pruebas**
* **Aserciones Verificadas:** **951 aserciones**
* **Tasa de Éxito:** **100% (0 errores, 0 fallos)**
* **Suites Clave:**
  - `tests/ComprehensiveAuditMvpTest.php`: Auditoría global de cálculos, cierres y consistencia.
  - `tests/SecurityAndRolesAuditTest.php`: Matriz RBAC, protección CSRF y prevención OWASP.
  - `tests/ApiDecoupledArchitectureTest.php`: Contratos de la capa desacoplada de Servicios y API RESTful.
  - `tests/TrabajadorChoferWorkflowTest.php`: Flujo integrado de resolución de chofer, cuadrilla y transporte.
  - `tests/PlanillaParserTest.php`: Ingestión heurística y tolerancia a formatos heterogéneos de Excel.
