# 📘 Manual de Usuario y Operación de Terreno
## Sistema Web ERP de Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT: 76.000.000-0)

---

## 1. Introducción al Sistema

### 1.1. Propósito y Filosofía Operativa
El **Web ERP ERP AgrÃ­cola 2.0** es una plataforma corporativa desarrollada a la medida para gestionar de punta a punta el ciclo operativo y financiero de faenas agrícolas intensivas (cosecha de uva de mesa, arándanos, frambuesas y frutos rojos).

El sistema centraliza en tiempo real:
* La logística de transporte y cuadrillas rurales en terreno.
* El pesaje en báscula de predio con soporte de entregas múltiples continuas.
* La ingestión masiva de planillas de campo (Excel/CSV y digitalización asistida).
* El control estricto de vales de dinero en efectivo y anticipos.
* La liquidación de remuneraciones multiperíodo con **tolerancia financiera $0**.
* La emisión de boletas legales de pago con **código QR canónico** para auditoría y verificación digital inmediata.

### 1.2. Flujo de Trabajo Operativo Integral (End-to-End)

El ciclo de operación dentro del ERP sigue la siguiente secuencia lógica de negocio:

```mermaid
flowchart TD
    A["1. Catálogos Maestros<br>Fundos, Tarifas, Choferes y Cuadrillas"] --> B["2. Logística de Transporte<br>Asignación de Cosechadores a Furgones"]
    B --> C["3. Registro de Faena Diaria<br>Báscula en Terreno / Importación Excel / Scan"]
    C --> D["4. Acumulación Continua<br>Suma automática de entregas (Mañana/Tarde)"]
    D --> E["5. Control de Anticipos<br>Emisión y deducción de Vales de Efectivo"]
    E --> F["6. Cierre de Liquidaciones<br>Diaria, Semanal, Quincenal o Mensual"]
    F --> G["7. Emisión de Comprobantes<br>Boletas con QR Oficial y Exportación Excel/CSV"]
    G --> H["8. Análisis y Cuadro de Mando<br>Matriz Mensual Pivote 1-31 (Kilos vs. $)"]
```

---

## 2. Guía de Inicio Rápido

### 2.1. Requisitos de Acceso y Compatibilidad
El sistema se ejecuta como una plataforma web ligera, accesible desde cualquier navegador moderno sin requerir la instalación de software adicional en las estaciones de trabajo cliente:
* **Navegadores Homologados:** Google Chrome (recomendado), Microsoft Edge, Mozilla Firefox o Safari.
* **Dispositivos Soportados:** Computadores de escritorio, portátiles, tablets de faena y smartphones de supervisores (resolución mínima recomendada: 360px de ancho).

### 2.2. Conexión en Red Local de Oficina y Báscula (Operación Multi-PC)
En el entorno operativo de *Agrícola AgrÃ­cola Demo SpA*, los equipos se conectan mediante la red local (LAN o Wi-Fi de oficina/báscula):

| Estación de Trabajo | Dirección de Acceso Web | Rol / Uso Habitual |
| :--- | :--- | :--- |
| **PC 1 (Servidor Principal y Báscula)** | `http://localhost:8000/` (o puerto configurado) | Administrador / Pesaje directo / Servidor de Base de Datos |
| **PC 2 (Oficina Administrativa y Contabilidad)** | `http://[IP-DEL-PC1]:8000/` (ej. `http://192.168.1.150:8000/`) | Gestión de Personal, Anticipos, Liquidaciones y Reportes |
| **Teléfonos y Tablets de Supervisores** | `http://[IP-DEL-PC1]:8000/` (vía Wi-Fi de faena) | Consulta de cuadrillas y escaneo de planillas |

> [!IMPORTANT]
> El computador **PC 1 (Servidor)** debe permanecer encendido y conectado a la red local durante la jornada laboral para permitir que las demás estaciones registren datos y emitan liquidaciones.

### 2.3. Cuentas de Acceso y Perfiles de Responsabilidad (RBAC)
El acceso al sistema está protegido por credenciales individuales con permisos estrictamente diferenciados:

| Usuario / Correo | Perfil / Rol | Responsabilidad Operativa en el Negocio |
| :--- | :--- | :--- |
| **admin** (`admin@ejemplo.com`) | `ADMIN_TECNICO` | **Administrador del Sistema:** Control técnico absoluto, auditoría de seguridad JSONB, gestión de cuentas de usuario y reseteo de contraseñas. |
| **julio** (`julio@ejemplo.com`) | `GESTOR_OPERATIVO` | **Jefatura Administrativa:** Gestión integral de cuadrillas, furgones, predios, cosechadores, anticipos, importación masiva y exportación de nóminas. |
| **lucia** (`lucia@ejemplo.com`) | `OPERARIO` | **Encargada de Báscula / Terreno:** Registro rápido de pesajes diarios, acumulación automática de kilos en campo e impresión de boletas de pago. |

### 2.4. Primer Inicio de Sesión y Seguridad de Contraseña
1. Abra el navegador e ingrese a la dirección web del ERP.
2. En la pantalla de bienvenida, digite su usuario (o correo corporativo) y su contraseña provista por administración.
3. Al presionar **Iniciar Sesión**, el sistema valida la identidad y carga la interfaz personalizada con el logotipo oficial de *AgrÃ­cola ERP*, desplegando únicamente los módulos correspondientes a su perfil.
4. Para mayor seguridad, el operador puede actualizar su contraseña personal en cualquier momento desde la esquina superior derecha pulsando sobre su nombre y seleccionando **"Cambiar Contraseña"**.

---

## 3. Módulos del Sistema (Orientación a Procesos de Negocio)

### 3.1. Módulo de Catálogos Maestros y Logística de Cuadrillas

#### A. Gestión de Fundos y Predios Agrícolas (`/maestros/fundos`)
* **Propósito del Negocio:** Definir las unidades productivas donde se ejecutan las cosechas, estableciendo las tarifas base vigentes por predio.
* **Procedimiento:**
  1. Ingrese a **Maestros ▸ Fundos**.
  2. Pulse **"Nuevo Fundo"**.
  3. Registre el nombre del predio (ej. *Fundo Los Aromos*), ubicación geográfica o sector, nombre del administrador de campo y las tarifas contractuales:
     * **Tarifa por Kilo Base ($):** Valor estándar por kilogramo cosechado (ej. `$600` o `$650`).
     * **Tarifa por Día Base ($):** Valor fijado para la jornada completa de labor diaria (ej. `$28.000` o `$30.000`).
  4. Guarde el registro. Las tarifas ingresadas actuarán como valores sugeridos al registrar pesajes diarios, con plena flexibilidad para pactar tarifas extraordinarias por labor.

#### B. Choferes / Jefes de Cuadrilla (Concepto de Llave Única) (`/maestros/choferes`)
* **Propósito del Negocio:** En faenas agrícolas, los vehículos pueden rotar o entrar a taller, pero el chofer es quien reúne, traslada y responde por los mismos cosechadores. El ERP utiliza al **Chofer (por su RUT)** como la llave de negocio persistente.
* **Procedimiento:**
  1. Ingrese a **Maestros ▸ Choferes & Cuadrillas**.
  2. Ingrese el RUT del chofer (validado formalmente por el algoritmo del Módulo 11 chileno), su nombre completo, teléfono de contacto y la tarifa diaria estándar de transporte (si aplica).
  3. Al registrar al chofer, queda habilitada automáticamente la jefatura de su cuadrilla respectiva.

#### C. Control de Flota de Furgones y Aforos (`/maestros/furgones`)
* **Propósito del Negocio:** Monitorear el parque vehicular oficial (flota de 30 furgones habilitados) con capacidades reglamentarias de 12 a 15 pasajeros.
* **Procedimiento:**
  1. Ingrese a **Maestros ▸ Furgones**.
  2. Registre la patente chilena única, marca/modelo del vehículo, capacidad máxima de asientos y vincule al chofer habitual.
  3. **Control de Sobrecupo:** La interfaz supervisa la cantidad de cosechadores asignados a la cuadrilla. Si el grupo sobrepasa la capacidad del furgón, el sistema emite una advertencia de aforo para resguardar la seguridad vial de los traslados.

#### D. Padrón de Cosechadores (`/maestros/trabajadores`)
* **Propósito del Negocio:** Mantener el padrón activo de personal recolector, previniendo duplicidades de identidad y errores de pago.
* **Procedimiento:**
  1. Ingrese a **Maestros ▸ Trabajadores**.
  2. Ingrese el **RUT del trabajador**: El sistema calcula y valida en tiempo real el dígito verificador. Si un RUT es erróneo o inventado, el sistema bloquea el guardado evitando errores de nómina.
  3. Ingrese los nombres y apellidos, teléfono de contacto, asigne el chofer/cuadrilla habitual y la modalidad de pago por defecto (`Por kilo`, `Por día`, `A trato`).
  4. Si un trabajador deja de asistir temporalmente a la cosecha, modifique su estado a **"Inactivo"**. Esto lo ocultará de las pantallas de pesaje diario para agilizar la búsqueda, preservando intacto todo su historial de liquidaciones pasadas.

---

### 3.2. Módulo de Registro de Faena y Pesaje Diario en Báscula (`/cosecha/registro`)

* **Propósito del Negocio:** Capturar de forma ultra-rápida la producción de cada trabajador en terreno mediante teclado numérico o pantalla táctil, con cálculo en vivo de haberes.

```
┌──────────────────────────────────────────────────────────────────────────────────┐
│ FECHA: [ 28-10-2026 ]  FUNDO: [ Fundo El Roble ($600/kg) ▼ ]  CUADRILLA: [ Todas ▼ ] │
├──────────────────────────────────────────────────────────────────────────────────┤
│ Cosechador: [ 18.452.123-4 | Juan Muñoz Pérez ▼ ]    Modalidad: [ Por Kilo ▼ ]    │
│ Kilos Pesados: [ 118.00 ] kg    Tarifa Aplicada: $ [ 600 ] /kg                  │
│ Retención Transporte: $ [ 0 ]   ──►  LÍQUIDO DEL DÍA: $ 70.800                   │
│ [ BOTÓN: GUARDAR PESAJE ]                                                        │
└──────────────────────────────────────────────────────────────────────────────────┘
```

#### Modalidades de Remuneración Soportadas:
1. **Por Kilo:** Se ingresan los kilogramos netos de fruta pesados en báscula. El sistema computa:  
   $$\text{Bruto} = \text{Kilos Cosechados} \times \text{Tarifa Kilo Aplicada}$$
2. **Por Día (Jornal):** Se registra la jornada cumplida (`1.0` para jornada completa o `0.5` para media jornada). El sistema calcula:  
   $$\text{Bruto} = \text{Jornada} \times \text{Tarifa Diaria Aplicada}$$
3. **A Trato:** Se digita de forma directa el monto convenido para una tarea específica acordada con el contratista.

#### Inmutabilidad Financiera (Regla de Oro):
Al guardar el pesaje, la tarifa por kilo y el valor de transporte vigentes en ese instante se graban de manera estática en el registro transaccional. Si el fundo actualiza sus precios la semana entrante, las liquidaciones de días anteriores **jamás sufrirán alteraciones retroactivas**.

---

### 3.3. Acumulación Automática de Kilos en Entregas Continuas (Doble Pesaje)

* **Problema Operativo Común:** Durante la faena, un cosechador suele entregar baldes o bandejas a la báscula en dos o más ocasiones durante el mismo día (por ejemplo: 45 kg en la mañana y 52 kg en la tarde).
* **Solución Inteligente del Sistema:**
  1. El encargado de báscula no necesita editar la fila anterior ni buscar registros previos.
  2. Simplemente selecciona nuevamente al trabajador e ingresa los nuevos kilos de la entrega de la tarde.
  3. El motor del ERP detecta automáticamente el pesaje previo en la misma fecha y predio:
     * **Suma de Kilos:** Acumula atómicamente el pesaje: $45.00\text{ kg} + 52.00\text{ kg} = 97.00\text{ kg}$.
     * **Recálculo Inmediato:** Actualiza el haber bruto del día ($97.00 \times \$600 = \$58.200$).
     * **Transporte Justo:** Aplica la tarifa de transporte **una sola vez por día**, sin duplicar cobros.
  4. El sistema notifica en pantalla con un mensaje de éxito:  
     `"Se acumularon exitosamente +52.00 kg al pesaje de hoy. Total acumulado de la jornada: 97.00 kg"`.

---

### 3.4. Ingestión Masiva de Planillas de Campo (`/cosecha/scan`)

El sistema ofrece dos alternativas para procesar volúmenes masivos de pesaje sin digitación manual individual:

#### A. Carga de Archivos de Faena (Excel .xlsx / .xls / CSV)
1. Ingrese a **Cosecha ▸ Importar Planilla / Scan**.
2. Puede descargar la **Plantilla Oficial de Captura** para entregar a los predios o supervisores.
3. Seleccione el archivo generado en terreno y presione **"Procesar Planilla"**.
4. **Validación Numérica Inteligente:** El motor procesa sin errores formatos con comas decimales (`125,50`), separadores de miles con punto (`1.250,50`) y detecta de forma autónoma columnas de RUT, Nombre, Modalidad y Kilos.
5. El sistema muestra una vista previa del lote con semáforo verde para filas válidas y rojo para filas inconsistentes antes de confirmar la inserción definitiva.

#### B. Digitalización Asistida de Planillas Físicas (Scan con Verificación Dividida)
Para fundos donde los pesajes se anotan con lápiz en hojas impresas:
1. Desde un teléfono o computador, tome una fotografía nítida o suba la imagen escaneada de la hoja de faena.
2. La plataforma despliega la **Pantalla de Verificación en Dos Paneles**:
   * **Panel Izquierdo:** Visualizador de la imagen original con controles de zoom y desplazamiento.
   * **Panel Derecho:** Grilla interactiva editable con los datos reconocidos (RUT, Trabajador, Kilos).
3. Las filas con caligrafía confusa se destacan en color amarillo de advertencia.
4. El operador de oficina coteja visualmente la foto con la grilla, corrige cualquier dígito dudoso y pulsa **"Aprobar e Insertar en Cosecha Diaria"**.

---

### 3.5. Control Financiero de Anticipos y Préstamos (`/maestros/adelantos`)

* **Propósito del Negocio:** Gestionar las entregas de dinero en efectivo (vales de adelanto) otorgadas a cosechadores durante la semana, asegurando su descuento íntegro y exacto en la liquidación de pago.
* **Procedimiento:**
  1. Ingrese a **Maestros ▸ Anticipos / Vales**.
  2. Seleccione al cosechador beneficiario.
  3. Ingrese la fecha del adelanto, el monto en pesos chilenos ($) y el motivo o glosa explicativa (ej. *"Vale combustible fin de semana"* o *"Préstamo de emergencia"*).
  4. Presione **"Guardar Vale"**.
  5. **Comprobante de Anticipo:** El sistema genera de inmediato el vale imprimible con el monto detallado en palabras (ej. *"Cincuenta mil pesos chilenos"*), listo para ser firmado por el trabajador al recibir el dinero.

---

### 3.6. Motor de Liquidaciones Multiperíodo (`/liquidacion`)

* **Propósito del Negocio:** Consolidar con precisión contable absoluta ($0 tolerancia) los pagos debidos a toda la dotación agrícola en cualquier ventana de tiempo requerida.

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│ MODALIDAD: [ Semanal (Lunes a Domingo) ▼ ]    FECHA CORTE: [ 28-10-2026 ]              │
│ RANGO RESUELTO: 26-10-2026 al 01-11-2026 (Semana ISO 44)                               │
├────────────────────────────────────────────────────────────────────────────────────────┤
│ Cosechador        Cuadrilla       Días   Kilos   Bruto ($)   Furgón ($)  Vales ($)  LÍQUIDO │
├────────────────────────────────────────────────────────────────────────────────────────┤
│ Juan Muñoz Pérez  Cuadrilla 1      6    680.00   $408.000       $0      -$50.000   $358.000│
│ Héctor Araya Toro Cuadrilla 1      5      0.00   $140.000       $0     -$160.000  -$20.000 🔴│
│ TOTALES NÓMINA                    11    680.00   $548.000       $0     -$210.000   $338.000│
└────────────────────────────────────────────────────────────────────────────────────────┘
```

#### Períodos de Pago Soportados:
* **Diaria:** Cierre de faena del día seleccionado.
* **Semanal (ISO-8601):** Agrupa automáticamente de lunes a domingo.
* **Quincenal:** Consolida del 1 al 15 o del 16 al último día del mes.
* **Mensual:** Mes calendario completo (1 al 30/31).
* **Rango Libre / Personalizado:** Ventana flexible entre dos fechas cualesquiera para contratos especiales.

#### Tratamiento de Saldos Negativos (Alerta Roja Frutilla `#D92027`):
Si en un corte de nómina los adelantos recibidos por un cosechador superan el valor de su fruta cosechada ($\text{Líquido} < 0$), el sistema resalta la fila en **Rojo Frutilla** con un indicador de saldo pendiente. El sistema no bloquea el procesamiento, permitiendo a la administración acordar la prórroga del cobro o descontarlo en el siguiente período.

#### Exportaciones Disponibles:
* **Exportar a Excel (.xlsx):** Genera la planilla corporativa con encabezados institucionales, fórmulas y sumatorias.
* **Exportar a CSV:** Archivo optimizado con codificación UTF-8 con BOM para importación directa en sistemas bancarios y contables.

---

### 3.7. Emisión de Boletas Individuales de Pago con Código QR (`/boleta/individual`)

* **Propósito del Negocio:** Entregar a cada cosechador un comprobante formal, transparente e inalterable que respalde los días laborados, kilos entregados y descuentos practicados.
* **Características del Comprobante A4:**
  1. **Membrete Corporativo:** Razón social (*Agrícola AgrÃ­cola Demo SpA*), RUT institucional (`76.000.000-0`) y datos de faena.
  2. **Detalle Diario:** Tabla desglose fecha a fecha indicando fundo, modalidad, kilos pesados, tarifas aplicadas y líquido diario devengado.
  3. **Resumen de Conciliación:** Total Bruto − Retención Transporte − Anticipos = **Líquido a Pagar**.
  4. **Código QR Canónico:** Cada boleta genera un código QR bidimensional con la firma digital del pago:
     ```text
     LIQ|18.452.123-4|Juan Munoz Perez|26-10-2026|01-11-2026|KG 680.00|LIQUIDO $358000
     ```
     Al escanear el código QR con cualquier smartphone, se valida al instante la autenticidad del documento físico y se previene cualquier adulteración en los valores entregados al trabajador.
  5. **Impresión Optimizada:** Al presionar `Ctrl + P`, la hoja se adapta de forma milimétrica al formato de página A4 vertical, ocultando automáticamente menús, barras de herramientas y fondos innecesarios.

---

### 3.8. Matriz Mensual Pivote de Producción (1 al 31) (`/matriz`)

* **Propósito del Negocio:** Cuadro de mando gerencial que permite visualizar en una sola grilla continua la asistencia y el rendimiento de toda la dotación a lo largo de los 31 días del mes seleccionado.
* **Funcionalidad Interactiva:**
  * **Conmutador Kilos / Dinero ($):** Con un solo clic, la cuadrícula alterna entre los kilogramos recolectados por trabajador y los montos líquidos en pesos devengados por cada jornada.
  * **Sumatorias Cruzadas:** Totales verticales diarios para medir la productividad global del fundo y totales horizontales por cosechador para auditoría de rendimiento mensual.

---

## 4. Gestión de Errores Comunes (Guía de Troubleshooting)

A continuación se detallan las incidencias operativas más frecuentes en terreno y oficina, junto a sus causas y resolución inmediata:

| Situación Detectada | Causa Raíz Probable | Solución Operativa Paso a Paso |
| :--- | :--- | :--- |
| **"Error: RUT Inválido (Módulo 11)" al registrar un trabajador** | El dígito verificador digitado no coincide con el algoritmo matemático chileno oficial. | 1. Verifique la cédula de identidad física del cosechador.<br>2. Digite nuevamente el cuerpo del RUT y el dígito sin puntos ni guión (el sistema formatea automáticamente).<br>3. Asegúrese de no confundir la letra `K` con números. |
| **El cosechador no aparece en la lista de pesaje diario de báscula** | El cosechador se encuentra marcado con estado "Inactivo" en el maestro. | 1. Ingrese a **Maestros ▸ Trabajadores** con perfil administrativo.<br>2. Busque al trabajador por su nombre o RUT.<br>3. Cambie su estado a **"Activo"** y guarde los cambios. Aparecerá de inmediato en la báscula. |
| **Un trabajador entregó dos veces fruta hoy y el operador teme duplicar datos** | Procedimiento normal de campo en entregas de mañana y tarde. | No es un error. Seleccione al trabajador e ingrese la segunda pesada de forma normal. El sistema detectará la entrega previa y **sumará automáticamente los kilos** recalculando el total sin crear filas duplicadas. |
| **La estación de oficina (PC 2) no puede acceder a la dirección web** | El computador principal (PC 1 Servidor) está apagado o cambió su dirección IP local. | 1. Verifique que el **PC 1 esté encendido** con el servidor en ejecución.<br>2. En el PC 1, abra una consola de comandos y ejecute `ipconfig` para verificar su IP actual (ej. `192.168.1.150`).<br>3. En el PC 2, escriba en el navegador la dirección actualizada con el puerto: `http://192.168.1.150:8000/`. |
| **Al imprimir la boleta de liquidación en A4 se cortan los bordes** | La configuración de la ventana de impresión del navegador tiene márgenes inadecuados. | 1. Presione `Ctrl + P`.<br>2. En el panel de impresión, seleccione destino: "Guardar como PDF" o la impresora conectada.<br>3. En **Márgenes**, seleccione **"Mínimos"** o **"Predeterminados"**.<br>4. Verifique que la casilla **"Gráficos de fondo"** esté activada para visualizar el membrete. |
| **La liquidación muestra un monto resaltado en Rojo Frutilla con saldo negativo** | El cosechador solicitó anticipos en dinero por un valor mayor a la fruta cosechada en ese rango. | 1. El cálculo es matemáticamente correcto. Revise la columna de "Adelantos".<br>2. Consensúe con el cosechador si se retiene el 100% de la fruta cosechada y el remanente se descuenta en la siguiente semana. |
| **Error al importar planilla Excel: "Columna de RUT o Kilos no identificada"** | El archivo Excel recibido contiene encabezados combinados o títulos en las primeras filas. | 1. Abra el archivo Excel.<br>2. Verifique que la primera fila contenga claramente los títulos (ej: `RUT`, `Trabajador`, `Kilos`).<br>3. Elimine logotipos o celdas fusionadas sobre los encabezados.<br>4. Alternativamente, descargue la plantilla estándar desde el módulo y copie allí los datos. |

---

## 5. Notas de Revisión / Pendientes de Confirmación

Para garantizar la evolución continua y alineación con la gerencia de *Agrícola AgrÃ­cola Demo SpA*, se registran los siguientes puntos operativos sujetos a confirmación de negocio:

1. **Política de Bloqueo Estricto de Sobrecupo en Furgones:**  
   * *Estado Actual:* El sistema emite una advertencia visual si una cuadrilla supera los 12 o 15 pasajeros asignados a un furgón, pero permite guardar la faena para evitar detenciones imprevistas en terreno.  
   * *Punto a Confirmar:* Definir si la administración desea que el sistema **bloquee completamente** el registro de nuevos trabajadores en un vehículo una vez alcanzado el aforo máximo.
2. **Formatos Bancarios Específicos para Transferencias Masivas (PAC / TEF):**  
   * *Estado Actual:* El módulo de liquidaciones exporta planillas maestras en formatos `.xlsx` y `.csv` estándar.  
   * *Punto a Confirmar:* Si la empresa opera con convenios bancarios específicos (ej. BancoEstado Pago Proveedores, Banco de Chile Nómina TXT), se requiere la entrega de las especificaciones de estructura de columnas de dicho banco para incorporar la exportación automática con formato bancario directo.
3. **OCR Automatizado Autónomo vs. Verificación Asistida:**  
   * *Estado Actual:* Se mantiene el flujo de verificación humana en pantalla dividida (ADR-005) para asegurar una exactitud del 100% en las liquidaciones antes de persistir los pesajes en la base de datos.  
   * *Punto a Confirmar:* Evaluar en una segunda etapa el entrenamiento de un modelo de visión artificial para transcripción autónoma si los supervisores estandarizan el uso de formularios de cuadrícula rígida.
