# 📖 Manual de Usuario y Operación de Terreno
## Sistema ERP Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

---

## 1. Acceso al Sistema y Roles de Usuario

1. Abra su navegador web (Google Chrome, Edge, Safari o Firefox).
2. Ingrese la dirección del ERP según su ubicación:
   * **En el computador principal (PC 1 Servidor):** `http://localhost:8080`
   * **En el segundo computador (PC 2 Oficina) o teléfonos conectados al Wi-Fi:** `http://[IP-DEL-SERVIDOR]:8080` (ej. `http://192.168.1.150:8080`).
3. En la pantalla de inicio de sesión, introduzca su usuario o correo y su contraseña:

| Cuenta Oficial | Rol en el ERP | Perfil de Responsabilidad y Permisos |
| :--- | :--- | :--- |
| **admin** (`admin@ejemplo.com`) | `ADMIN_TECNICO` | **Administrador Técnico:** Control total de infraestructura, auditoría, configuración del servidor, gestión de usuarios y reseteo de claves. |
| **julio** (`julio@ejemplo.com`) | `GESTOR_OPERATIVO` | **Personal Administrativo:** Gestión integral CRUD de maestros (cosechadores, furgones, cuadrillas, fundos), registro y anulación de adelantos/vales, importación masiva Excel/CSV y exportación de nómina. |
| **lucia** (`lucia@ejemplo.com`) | `OPERARIO` | **Personal de Terreno:** Vista y búsqueda de información, registro rápido de pesajes en campo, **acumulación automática de kilos** en entregas continuas, e impresión de boletas de pago. No tiene permisos de edición, eliminación ni registro de anticipos. |

4. Presione **Iniciar Sesión**. La barra superior mostrará el logo oficial de **Agrícola AgrÃ­cola Demo SpA**, el rol activo del usuario y el menú adaptado a sus privilegios.

---

## 2. Gestión de Maestros (Carga Inicial)

Antes de registrar pesajes diarios, configure los catálogos en el orden recomendado:

```mermaid
flowchart LR
    A["1. Fundos<br>(Tarifas por Kilo/Día)"] --> B["2. Choferes / Jefes<br>(RUT y Pasaje)"]
    B --> C["3. Furgones & Cuadrillas<br>(Patente y Asignación)"]
    C --> D["4. Cosechadores<br>(RUT, Nombre, Estado)"]
```

### 2.1. Fundos (Predios)
* Ingrese a **Maestros ▸ Fundos**.
* Registre cada predio con su nombre, ubicación, nombre del administrador de campo y las tarifas base:
  * **Tarifa por kilo ($):** Valor estándar que pagará el fundo por kilo recolectado (ej. `$600` o `$650`).
  * **Tarifa por día ($):** Jornal pactado para labores por día completo (ej. `$28.000` o `$30.000`).

### 2.2. Choferes, Cuadrillas y Furgones (Flota de 30 Vehículos y Regla de Llave Única)
* El sistema viene precargado y calibrado para una flota de **30 furgones de cosecha**, con capacidades nominales entre 12 y 15 asientos de pasajeros (ej. Hyundai H1, Mercedes Sprinter, Toyota HiAce, Peugeot Boxer, Ford Transit).
* Ingrese a **Maestros ▸ Choferes & Cuadrillas**.
* Registre al chofer ingresando su **RUT**, nombre y el costo diario de pasaje (ej. `$2.500`). Cada chofer representa la **llave única** de la cuadrilla: si un furgón entra al taller por mantenimiento, el chofer toma otro furgón y los cosechadores conservan intactos sus vínculos y tarifas.
* En **Maestros ▸ Furgones** se visualiza la patente, marca/modelo, chofer habitual asignado y capacidad máxima (12 a 15 pasajeros). Si una cuadrilla excede el aforo permitido, el sistema emite una advertencia visual.

### 2.3. Trabajadores (Cosechadores de Faena)
* Ingrese a **Maestros ▸ Trabajadores**. El catálogo cuenta con **360 cosechadores activos** distribuidos de forma homogénea entre los 30 furgones (~12 trabajadores por vehículo).
* Ingrese el RUT del cosechador (el sistema valida matemáticamente el dígito verificador mediante el algoritmo del Módulo 11 chileno), nombre completo, teléfono de contacto, cuadrilla habitual, furgón y modalidad predeterminada (`Por kilo`, `Por día`, `A trato`).
* Marque el estado como **Activo**. Si un trabajador abandona temporalmente la faena, cámbielo a **Inactivo**; no aparecerá en las listas de pesaje diario pero su historial de pagos se conservará íntegro.
* **Nota de permisos:** Julio (Personal Administrativo) y el Administrador pueden crear, modificar o desactivar cosechadores; Lucía (Personal de Terreno) solo tiene permiso de consulta, búsqueda y lectura en este módulo.

---

## 3. Registro Diario de Cosecha y Acumulación Automática de Kilos

Este módulo está optimizado para velocidad extrema mediante teclado numérico en oficina o toques en tablet/smartphone en báscula:

```
[ FECHA: 22-10-2026 ]  [ FUNDO: Fundo Los Aromos ▼ ]  [ CUADRILLA: Cuadrilla 1 - Parra ▼ ]
────────────────────────────────────────────────────────────────────────────────
Trabajador              Modalidad   Kilos   Jornada   Monto Trato   Bruto     Furgón    Líquido Día
────────────────────────────────────────────────────────────────────────────────
Juan Muñoz Pérez        Por kilo    118.00  --        --            $70.800   -$2.500   $68.300
María Soto Vega         Por kilo    114.00  --        --            $68.400   -$2.500   $65.900
Héctor Araya Toro       Por día     --      1.0       --            $28.000   -$2.500   $25.500
Claudio Núñez Rivera    A trato     --      --        $40.000       $40.000   $0        $40.000
```

1. Seleccione la **Fecha de Faena**, el **Fundo** y opcionalmente la **Cuadrilla**.
2. Al seleccionar un trabajador, el sistema precarga automáticamente su chofer de transporte, furgón y la tarifa pactada.
3. Ingrese la producción según la modalidad:
   * **Por Kilo:** Digite los kilos pesados en báscula. El sistema calcula `Kilos × Tarifa`.
   * **Por Día:** Ingrese `1` para día completo o `0.5` para media jornada. El sistema calcula `Jornada × Tarifa Día`.
   * **A Trato:** Digite directamente el valor monetario acordado para la tarea.
4. El sistema descuenta en tiempo real la tarifa de furgón (si corresponde) y muestra el **Líquido del Día**.
5. Presione **Guardar Faena**.

### 3.1. Funcionalidad Clave: Sumar Kilos a Registro Existente (Entregas Continuas)
En terreno es habitual que un cosechador acuda varias veces a la báscula durante su jornada (por ejemplo: entrega 25 kg a las 11:00 hrs y otros 35 kg a las 15:30 hrs):
* **Comportamiento Automático:** Lucía o el operador no necesitan buscar la fila anterior ni tener permisos de edición o borrado.
* Simplemente seleccionan nuevamente al cosechador, ingresan la nueva pesada (35 kg) y guardan.
* El sistema detecta el registro previo de la misma fecha y fundo, y **acumula automáticamente los kilos** (25 + 35 = 60 kg en total), recalculando de inmediato el haber bruto (`60 kg × $600 = $36.000`) y el líquido final descontando el furgón una sola vez.
* Se notifica al operador con un mensaje claro: `Se acumularon +35.00 kg al pesaje existente (Total del día: 60.00 kg)`.

---

## 4. Ingestión Masiva de Datos

### 4.1. Importación mediante Excel o CSV
1. Ingrese a **Cosecha ▸ Importar Planilla**.
2. Descargue la plantilla oficial en formato `.xlsx` o `.csv` si aún no la tiene.
3. Seleccione el archivo recibido del fundo o contratista y presione **Subir y Procesar**.
4. El sistema validará fila por fila. Si todos los RUTs y predios son válidos, insertará los registros en bloque. Si se detecta un error, el sistema abortará la operación indicando el número exacto de fila a corregir para evitar datos huérfanos.

### 4.2. Módulo de Escaneo Móvil (Planillas Manuscritas de Campo)
Para predios donde el pesaje se registra en papel:
1. Desde el celular del supervisor, acceda a **Cosecha ▸ Scan Terreno**.
2. Pulse **Tomar Fotografía** o suba la foto de la planilla desde la galería.
3. El sistema procesará la imagen y abrirá la **Pantalla de Verificación en Grilla Dividida**:
   * A la izquierda: foto original con opción de zoom.
   * A la derecha: grilla con los datos extraídos (RUT, Nombre, Kilos).
4. Las filas dudosas aparecerán resaltadas en amarillo. El operador corrige con el teclado numérico cualquier dígito confuso.
5. Una vez revisada, pulse **Aprobar e Insertar en Cosecha Diaria**.

---

## 5. Módulo de Liquidaciones Multiperíodo

Permite calcular de forma consolidada lo devengado por cada trabajador en cualquier intervalo temporal:

```
──────────────────────────────────────────────────────────────────────────────────────────
SELECTOR DE PERÍODO: [ Semanal ▼ ]  FECHA CORTE: [ 10-12-2025 ]  RANGO: 08-12-2025 al 14-12-2025
──────────────────────────────────────────────────────────────────────────────────────────
Trabajador           Cuadrilla    Días  Kilos   Bruto      Furgón     Adelantos   LÍQUIDO FINAL
──────────────────────────────────────────────────────────────────────────────────────────
Pedro Sepúlveda      Cuadrilla B  1     93.00   $55.800    -$2.500    -$30.000    $23.300
Héctor Araya Toro    Cuadrilla B  1     0.00    $28.000    -$2.500    -$40.000   -$14.500 ⚠️ ALERTA
TOTALES GENERALES                 11    978.00  $767.050   -$22.500   -$100.000   $644.550
```

1. Seleccione el **Tipo de Período**:
   * **Diaria:** Muestra faenas del día exacto seleccionado.
   * **Semanal:** Consolida automáticamente de lunes a domingo.
   * **Quincenal:** Agrupa del día 1 al 15 o del 16 al fin de mes.
   * **Mensual:** Consolida el mes calendario completo (1 al 30/31).
   * **Trimestral / Semestral / Personalizado:** Rango libre de fechas.
2. El sistema totaliza días trabajados, kilos recolectados, retenciones de furgón y **descuenta de forma transparente todos los adelantos y préstamos** registrados en esas fechas.
3. **Alerta de Saldo Negativo:** Si los adelantos superan lo devengado, la celda se pintará en **Rojo Frutilla (`#D92027`)** con un ícono de advertencia para gestión de cobro o arrastre al siguiente período.
4. Pulse **Exportar a Excel (.xlsx)** o **Exportar a CSV** para descargar la nómina consolidada.

---

## 6. Boleta de Liquidación Personalizada con Código QR

Para emitir el comprobante individual formal de pago:
1. En la lista de liquidación, haga clic en el botón **Ver Boleta** junto al cosechador, o acceda a **Liquidaciones ▸ Boleta Individual**.
2. La pantalla renderiza el documento formal con:
   * Membrete corporativo y logo oficial de **Agrícola AgrÃ­cola Demo SpA**, RUT `76.000.000-0`.
   * Identificación del cosechador (RUT, Cuadrilla, Chofer, Furgón).
   * Tabla detallada día a día con fecha, predio, kilos/jornadas, bruto, pasaje y neto diario.
   * Resumen contable: Total Bruto − Total Transporte − Adelantos = **Total Líquido a Pagar**.
   * Cuadros para firma de recepción conforme del trabajador y firma del contratista.
   * **Código QR Oficial:** Generado con la cadena canónica del pago. Al escanearlo con la cámara del celular, valida la autenticidad y permite descargar la copia digital en PDF.
3. Para imprimir, presione `Ctrl + P`. El estilo `@media print` ajusta el documento automáticamente al tamaño de una hoja A4 vertical, ocultando botones y barras del navegador.
