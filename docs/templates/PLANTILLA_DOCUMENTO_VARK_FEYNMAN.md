# 📄 Plantilla Maestra: Documento Técnico / Operativo Formal
## Metodología Dual: VARK (Visual, Auditivo, Lectura, Práctica) + Técnica Feynman
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

<!-- PORTADA EJECUTIVA FORMAL -->
<div class="doc-cover">
  <div class="doc-cover-header">
    <span class="doc-cover-badge">Documento Oficial de Operación</span>
    <h1 class="doc-cover-title">Protocolo de Liquidación y Control de Cosecha</h1>
    <p class="doc-cover-subtitle">Guía de Procedimientos, Algoritmos Financieros y Resolución en Terreno</p>
  </div>

  <div class="doc-cover-meta">
    <div class="doc-cover-meta-item">
      <span class="doc-cover-meta-label">Organización</span>
      <span class="doc-cover-meta-value">Agrícola AgrÃ­cola Demo SpA</span>
    </div>
    <div class="doc-cover-meta-item">
      <span class="doc-cover-meta-label">Versión del Sistema</span>
      <span class="doc-cover-meta-value">v1.8.0 (ERP Web CI4 + PG16)</span>
    </div>
    <div class="doc-cover-meta-item">
      <span class="doc-cover-meta-label">Destinatarios</span>
      <span class="doc-cover-meta-value">Supervisores de Campo, Digitadores y Administración</span>
    </div>
    <div class="doc-cover-meta-item">
      <span class="doc-cover-meta-label">Fecha de Emisión</span>
      <span class="doc-cover-meta-value">Octubre 2026</span>
    </div>
  </div>
</div>

---

## 1. 💡 La Intuición Feynman (Explicación en Palabras Simples)

> *"Si no puedes explicárselo a un niño de 10 años, en realidad no lo entiendes."* — Richard Feynman

<div class="feynman-box">
  <div class="feynman-title">El Concepto Central en 30 Segundos</div>
  <p>El sistema ERP de cosecha funciona exactamente como una balanza transparente: cada caja de fruta pesada en el predio se convierte inmediatamente en dinero para el cosechador. Al final de la semana, sumamos todos los kilos recolectados, multiplicamos por la tarifa acordada, restamos los pasajes del furgón y los vales de dinero que ya se le entregaron por adelantado, y el resultado exacto es lo que se paga en su boleta.</p>
</div>

<div class="feynman-analogy">
  <strong>Analogía de Terreno:</strong> Imagina una libreta de almacén donde anotas los kilos que entregas cada tarde. Si entregaste 100 kilos a $600, tu saldo a favor es $60.000. Si el martes pediste $20.000 para el almuerzo y el furgón cobró $2.500 por el viaje, el viernes el almacén no tiene que recalcular nada raro: toma tus $60.000, descuenta los $22.500 que ya consumiste y te entrega en mano tus $37.500 limpios. Cero misterio, cero errores de lápiz.
</div>

---

## 2. 👁️ Dimensión Visual (V) — Diagramas y Métricas Clave

### 2.1. Flujo de Información entre Terreno y Pago
```mermaid
flowchart LR
    subgraph Campo["1. Predio / Terreno"]
        Pesa["Pesaje en Báscula<br>(Kilos por Cosechador)"]
        Furgon["Asistencia Cuadrilla<br>(Furgón y Chofer)"]
    end

    subgraph Sistema["2. ERP AgrÃ­cola ERP"]
        Scan["Escaneo / Subida Excel<br>(OCR + Verificación)"]
        Calculo["Motor Financiero<br>(Bruto - Furgón - Vales)"]
    end

    subgraph Pago["3. Pago Final"]
        Boleta["Boleta con QR<br>(Auditoría Inmutable)"]
        Transf["Transferencia / Efectivo"]
    end

    Pesa --> Scan
    Furgon --> Scan
    Scan --> Calculo
    Calculo --> Boleta
    Boleta --> Transf
```

### 2.2. Indicadores Clave del Proceso (KPIs)
<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-number">100%</div>
    <div class="kpi-label">Alineación con Planilla Modelo</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-number">$0</div>
    <div class="kpi-label">Discrepancias en Liquidación</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-number">&lt; 3 seg</div>
    <div class="kpi-label">Emisión de Boleta con QR</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-number">0 Mocks</div>
    <div class="kpi-label">Datos 100% Reales en Producción</div>
  </div>
</div>

---

## 3. 👂 Dimensión Auditiva / Conversacional (A) — Preguntas Frecuentes y Diálogo

<div class="speech-bubble">
  <strong>Supervisor en Terreno:</strong> <em>"¿Qué pasa si un cosechador se cambió de cuadrilla a mitad de día o el furgón llevó a 3 personas de otro predio?"</em><br><br>
  <strong>Respuesta del Sistema:</strong> <em>"No te preocupes por recalcular manualmente. El sistema liquida a la persona por su RUT único. El costo del furgón se divide automáticamente entre las personas registradas en esa lista de traslado de ese día específico. Cada registro de peso mantiene su predio y tarifa individual intactos."</em>
</div>

> [!NOTE]
> **Aclaración Verbal Importante:** Cuando revises las planillas, recuerda que las fechas no se promedian. Si una persona trabajó en 2 fundos distintos el mismo día, el sistema agrupa los montos por separado para mantener el costo contable exacto de cada predio.

> [!WARNING]
> **Alerta de Saldo Negativo:** Si los adelantos solicitados por el trabajador superan el monto cosechado, el sistema no bloquea el cálculo; emite una alerta roja visible para que el administrador decida si autoriza un saldo retenido o posterga el cobro del vale para el siguiente período.

---

## 4. 📖 Dimensión Lectura / Escritura (R) — Tablas, Fórmulas y Reglas Formales

### 4.1. Fórmulas Matemáticas Oficiales
1. **Monto Bruto Cosecha ($B$):**
   $$B = \text{Kilos Recolectados} \times \text{Tarifa Fundo pactada}$$
2. **Descuento de Transporte ($T$):**
   $$T = \text{Costo Diario Furgón} \times \text{Días Asistidos}$$
3. **Monto Líquido a Pagar ($L$):**
   $$L = B - T - \sum \text{Adelantos del Período}$$

### 4.2. Matriz de Estados de la Liquidación
| Estado | Condición Matemática | Acción Operativa | Permiso Requerido |
| :--- | :--- | :--- | :--- |
| <span class="badge badge-success">Conforme</span> | $L > 0$ sin observaciones | Generar Boleta oficial A4 con código QR | Supervisor / Digitador |
| <span class="badge badge-warning">Retención</span> | Adelantos $\ge 80\%$ del Bruto | Revisión por Jefatura antes del pago | Gestor Operativo |
| <span class="badge badge-danger">Déficit</span> | $L < 0$ (Deuda con la empresa) | Alerta crítica: refinanciar o congelar vale | Administrador Técnico |
| <span class="badge badge-info">Auditoría</span> | Tarifa fuera de rango ($< \$400$ o $> \$1.200$) | Revalidar contrato de fundo | Contraloría |

---

## 5. 🛠️ Dimensión Kinestésica / Práctica (K) — Procedimiento Paso a Paso

Sigue esta secuencia operativa directamente en la pantalla del ERP:

<ol class="step-list">
  <li>
    <strong>Ingreso al Módulo de Cosecha:</strong><br>
    Navega a <code>Cosecha &gt; Escaneo y Carga de Planillas</code> desde el menú lateral.
  </li>
  <li>
    <strong>Selección o Arrastre del Archivo:</strong><br>
    Arrastra el archivo Excel (<code>.xlsx</code>) o foto de la planilla física. Si el libro contiene múltiples semanas u hojas, el sistema seleccionará automáticamente el <em>Consolidado general</em>.
  </li>
  <li>
    <strong>Aprobación de la Estructura de Columnas:</strong><br>
    Revisa la matriz minimalista: comprueba que las columnas detectadas correspondan a <code>RUT</code>, <code>Nombre</code>, <code>Kilos</code> y <code>Furgón</code>. Haz clic en <strong>Aprobar Estructura</strong>.
  </li>
  <li>
    <strong>Asentamiento Atómico en la Base de Datos:</strong><br>
    Presiona <strong>Guardar Lote</strong>. El sistema procesa todos los registros dentro de una transacción PostgreSQL. Si todo es conforme, se registrará el evento inmutable en auditoría.
  </li>
</ol>

### 5.1. Lista de Verificación en Terreno (Checklist de Salida)
- [ ] Todos los RUTs validados contra el algoritmo Módulo 11 (sin errores de dígito verificador).
- [ ] Chofer y furgón asignados a la cuadrilla de la jornada.
- [ ] No existen registros con tarifas en cero o predios no asociados.
- [ ] El reporte de auditoría coincide al centavo con la planilla física firmada en báscula.

---

<!-- PIE DE PÁGINA FORMAL -->
<div class="doc-footer">
  <span>Agrícola AgrÃ­cola Demo SpA · Sistema ERP v1.8.0</span>
  <span>Documento generado bajo el estándar SDLC docs/lifecycle/</span>
</div>
