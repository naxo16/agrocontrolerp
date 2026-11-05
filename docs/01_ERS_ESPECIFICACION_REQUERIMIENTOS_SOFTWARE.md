# 📋 Especificación de Requerimientos de Software (ERS / SRS)
## Sistema ERP Web Cosecha, Cuadrillas, Transporte y Liquidaciones
### Estándar IEEE 830-1998 Adaptado a Metodologías Ágiles

| Información del Documento | Detalle |
| :--- | :--- |
| **Proyecto** | ERP Agrícola Cosecha & Liquidaciones |
| **Empresa Mandante** | **Agrícola AgrÃ­cola Demo SpA** |
| **RUT Empresa** | `76.000.000-0` |
| **Versión** | 1.0.0 |
| **Fecha de Aprobación** | 20 de Octubre de 2026 |
| **Estado** | Aprobado para Construcción |
| **Fuente de Verificación** | `Planilla_Liquidacion_Cosecha_MVP.xlsx` & `logo-default.svg` |

---

## 1. Introducción

### 1.1. Propósito
El propósito del presente documento es especificar de forma completa, precisa y no ambigua los requerimientos funcionales, requerimientos no funcionales, reglas de negocio y restricciones técnicas del software ERP Web desarrollado para **Agrícola AgrÃ­cola Demo SpA**. Este documento sirve como contrato técnico entre los analistas programadores, la administración y los operadores de terreno.

### 1.2. Alcance del Sistema
El sistema automatiza el ciclo operativo de servicios agrícolas de cosecha (arándanos, uvas, frutillas), abarcando:
1. Maestro de cosechadores, cuadrillas, fundos y flota de furgones.
2. Captura transaccional diaria de faenas en terreno por kilo, por día (jornal) o a trato.
3. Ingestión masiva de datos (archivos Excel/CSV y escaneo asistido de planillas manuscritas de campo).
4. Motor de liquidaciones multiperíodo (diaria, semanal, quincenal, mensual, trimestral y semestral).
5. Descuentos automáticos por transporte en furgón y vales de adelantos/préstamos.
6. Emisión de boletas individuales de liquidación personalizadas, imprimibles en formato A4 y dotadas de un **código QR dinámico** para verificación y descarga digital.
7. Cuadro de mando pivote mensual (Matriz de producción en kilos y montos devengados).

### 1.3. Glosario y Definiciones
* **Cosechador / Trabajador:** Persona natural contratada para labores de recolección agrícola.
* **Chofer / Jefe de Cuadrilla:** Entidad clave y llave de negocio única que lidera una cuadrilla y es titular o responsable del furgón de transporte.
* **Furgón:** Unidad de transporte vehicular. Puede rotar o ser sustituida por mantenimiento, pero mantiene la asignación con el chofer.
* **Fundo / Predio:** Unidad productiva agrícola donde se ejecutan las cosechas bajo tarifas convenidas.
* **Adelanto / Préstamo:** Desembolso financiero anticipado a favor del trabajador que debe ser deducido en la liquidación del período correspondiente.
* **Líquido a Pagar:** Monto final a transferir o pagar en efectivo tras deducir transporte y anticipos:  
  $$\text{Líquido} = \text{Pago Bruto} - \text{Descuento Furgón} - \text{Adelantos}$$

---

## 2. Descripción General del Producto

### 2.1. Perspectiva del Producto
El ERP opera como una solución web desplegada en contenedores Docker, accesible simultáneamente por múltiples estaciones de trabajo de oficina (computadores conectados en red local) y dispositivos móviles de supervisores en terreno.

```mermaid
graph TD
    A[Supervisores en Terreno] -->|Captura Diaria / Scan Movil| B(ERP Web AgrÃ­cola ERP)
    C[Digitadores Oficina] -->|Carga Masiva Excel / CSV| B
    D[Administracion / Contabilidad] -->|Liquidaciones / Boletas QR / Matriz| B
    B --> E[(PostgreSQL 16 3FN)]
    B --> F[Auditoria & Logs]
```

### 2.2. Perfiles de Usuario y Matriz de Permisos (RBAC)

1. **Administrador Técnico (`ADMIN_TECNICO` - admin):**
   * **Alcance:** Control total del sistema y la infraestructura.
   * **Permisos:** Operaciones CRUD completas sobre todas las entidades (cosecha, maestros, liquidaciones, adelantos). Exclusividad para dar y quitar permisos, crear/gestionar usuarios, bloquear/desbloquear cuentas, restablecer contraseñas de cualquier operador, consultar logs de auditoría contable y técnica JSONB, diagnósticos del motor PostgreSQL y copias de seguridad.
2. **Personal Administrativo (`GESTOR_OPERATIVO` - Julio):**
   * **Alcance:** Gestión operativa completa de faena agrícola, no técnica.
   * **Permisos:** Todas las operaciones CRUD sobre el negocio: crear, editar, eliminar/desactivar y buscar trabajadores, cuadrillas, choferes, flota de 30 furgones y fundos; registrar, corregir y supervisar pesajes de cosecha; autorizar y emitir vales de adelanto; carga inteligente de lotes / escaneo de terreno (`/cosecha/scan`); consolidar liquidaciones multiperíodo y exportar nómina a CSV/Excel.
   * **Restricciones:** Estrictamente excluido de administración técnica (sin acceso a cuentas de usuario, contraseñas, variables de entorno ni auditoría técnica).
3. **Personal de Terreno (`OPERARIO` / Personal - Lucía):**
   * **Alcance:** Labores directas de pesaje en báscula y consulta en terreno.
   * **Permisos:** Ver y buscar en Tablero, catálogo de trabajadores, registros del día, liquidaciones y matriz mensual; registrar pesajes individuales; **sumar kilos a registros existentes del día** (sin generar duplicados ni rechazos); imprimir boletas individuales con QR oficial y planillas consolidadas.
   * **Restricciones:** Bloqueada de modificar o eliminar datos maestros (trabajadores, tarifas, predios, vehículos), bloqueada de registrar vales de dinero/adelantos, bloqueada de exportar CSV y bloqueada de la consola técnica.

---

## 3. Reglas de Negocio (RN)

* **RN-01 (Llave de Cuadrilla y Transporte):** El chofer del furgón es el jefe de la cuadrilla. La relación de negocio se ancla al RUT del chofer, permitiendo que la patente del vehículo cambie sin romper la asignación de cosechadores. Flota oficial dimensionada en 30 furgones con capacidad entre 12 y 15 asientos.
* **RN-02 (Modalidades de Remuneración):**
  * *Por Kilo:* $\text{Pago} = \text{Kilos Cosechados} \times \text{Tarifa Kilo Fundo}$ (permite tarifa pactada especial).
  * *Por Día (Jornal):* $\text{Pago} = \text{Jornadas (1.0 ó 0.5)} \times \text{Tarifa Diaria Fundo}$.
  * *A Trato:* $\text{Pago} = \text{Monto Fijo Directo}$, sin cómputo de kilos ni jornadas.
* **RN-03 (Descuento de Pasaje en Furgón):** El descuento diario configurado para el furgón (ej. $2.500) se aplica única y exclusivamente si el trabajador registra producción en esa fecha ($\text{Pago Bruto} > 0$). Si no asistió o produjo 0, no se aplica descuento.
* **RN-04 (Imputación Temporal de Adelantos):** Los vales de anticipo se descuentan automáticamente de la liquidación cuyo rango de fechas contenga la fecha del adelanto.
* **RN-05 (Alerta de Saldo Negativo):** Si en un corte corto (ej. liquidación diaria o semanal) los adelantos superan lo devengado ($\text{Líquido} < 0$), el sistema emitirá una alerta visual roja (Rojo Frutilla `#D92027`) y no bloqueará el registro contable, arrastrando el saldo como pasivo exigible.
* **RN-06 (Inmutabilidad Contable):** Al guardar un registro diario de cosecha, la tarifa por kilo, la tarifa por día y el valor del furgón aplicados se graban de forma estática en la fila transaccional para garantizar que futuros cambios tarifarios en los fundos no alteren liquidaciones históricas ya cerradas.
* **RN-07 (Validación de Identidad):** Todo RUT de trabajador, chofer o administrador debe ser validado formalmente mediante el algoritmo del Módulo 11 oficial chileno.
* **RN-08 (Copia Digital y QR):** Cada boleta de pago emitida debe contener un código QR legible con la estructura canónica `LIQ|{RUT}|{Nombre}|{Desde}|{Hasta}|KG {Kilos}|LIQUIDO ${Monto}` y enlace a descarga del PDF.
* **RN-09 (Acumulación y Suma de Kilos por Jornada):** Cuando un trabajador registra más de un pesaje en una misma fecha y predio (múltiples entregas de cosecha a lo largo del día), el sistema no genera duplicados ni rechaza la operación: suma automáticamente los nuevos kilos al registro preexistente de la jornada y recalcula en vivo el pago bruto y líquido correspondiente.

---

## 4. Requerimientos Funcionales (RF)

### 4.1. Módulo de Autenticación y Seguridad
* **RF-01:** Autenticación por correo y contraseña con hash Argon2id/Bcrypt.
* **RF-02:** Control de acceso basado en roles (RBAC: Administrador, Supervisor, Digitador).
* **RF-03:** Cierre automático de sesión tras 30 minutos de inactividad.

### 4.2. Módulo de Maestros (CRUDs)
* **RF-04 (Gestión de Trabajadores):** Registrar, modificar, activar/desactivar y buscar cosechadores por RUT o nombre, asociando cuadrilla, furgón habitual y modalidad de pago predeterminada.
* **RF-05 (Gestión de Choferes y Cuadrillas):** Registrar choferes/jefes por RUT, asignando nombre de cuadrilla y tarifa diaria de transporte.
* **RF-06 (Gestión de Furgones):** Administrar vehículos (patente, capacidad, modelo) vinculados al chofer habitual.
* **RF-07 (Gestión Flexible de Predios y Tarifas Dinámicas):** Captura ágil de predios y tarifas pactadas al vuelo en el registro diario, sin requerir la preexistencia obligatoria de un catálogo maestro rígido, auto-resolviendo el historial en segundo plano.
* **RF-08 (Gestión de Adelantos):** Registrar entrega de adelantos y préstamos especificando fecha, beneficiario, monto y glosa explicativa.

### 4.3. Módulo de Registro Diario de Cosecha
* **RF-09 (Ingreso Rápido de Producción):** Formulario optimizado para captura en lote con autocompletado de trabajadores activos, precarga de cuadrilla/furgón y cálculo en vivo del líquido diario.
* **RF-10 (Sobreescritura de Tarifas):** Posibilidad de modificar la tarifa del kilo o el monto a trato para faenas extraordinarias sin alterar el maestro del fundo.

### 4.4. Módulo de Ingestión Masiva & Escaneo Terreno
* **RF-11 (Importación Excel/CSV):** Carga masiva de planillas operativas con validación atómica y rechazo transaccional de lotes con inconsistencias.
* **RF-12 (Scan Móvil Asistido):** Subida fotográfica de planillas manuscritas desde smartphones con interfaz de verificación y corrección manual en pantalla dividida (imagen vs. datos).

### 4.5. Módulo de Liquidaciones y Matriz
* **RF-13 (Motor Multiperíodo):** Generar liquidaciones consolidadas por período diario, semanal, quincenal, mensual, trimestral o rango libre, calculando días trabajados, kilos acumulados, bruto, furgón, adelantos y líquido final.
* **RF-14 (Matriz Mensual Pivote):** Vista en cuadrícula interactiva de trabajadores vs. días 1 al 31 con alternancia dinámica entre visualización de kilos o montos ($).

### 4.6. Módulo de Reportes y Boletas
* **RF-15 (Emisión de Boleta con QR):** Generación de boleta personalizada tamaño A4 con identidad corporativa de *Agrícola AgrÃ­cola Demo SpA*, desglose cronológico diario, resumen financiero, casillas de firma y código QR dinámico.
* **RF-16 (Exportación Paramétrica):** Descarga de liquidaciones y reportes en formato Excel nativo (.xlsx) y CSV con codificación UTF-8 con BOM.

---

## 5. Requerimientos No Funcionales (RNF)

* **RNF-01 (Rendimiento):** El cálculo de una liquidación mensual de 200 trabajadores no debe exceder los 800 milisegundos.
* **RNF-02 (Concurrencia Multi-PC):** El sistema debe permitir el trabajo simultáneo de al menos 5 usuarios en red local sin colisiones ni bloqueo de tablas.
* **RNF-03 (Consistencia ACID):** Toda transacción de nómina o importación masiva debe ejecutarse bajo aislamiento transaccional estricto en PostgreSQL.
* **RNF-04 (Usabilidad y Ergonomía):** La interfaz debe implementar la paleta corporativa y diseño BEM responsivo, usable en dispositivos móviles desde 360px de ancho y pantallas de escritorio Full HD.
* **RNF-05 (Portabilidad y Despliegue):** El sistema debe desplegarse en cualquier máquina mediante un comando único (`docker compose up -d`).
* **RNF-06 (Auditoría Integral):** Toda operación de inserción, modificación o eliminación sobre tablas maestras y transaccionales debe quedar registrada en la tabla `auditoria_logs` con usuario, IP, timestamp y diferencias JSON.
* **RNF-07 (Impresión Fiel):** Las boletas deben ajustarse perfectamente a una página A4 vertical al presionar `Ctrl+P` (`@media print`), sin barras de desplazamiento ni elementos de navegación web.

---

## 6. Matriz de Trazabilidad de Requerimientos

| ID Requerimiento | Regla Asociada | Componente / Vista | Caso de Prueba / Validación |
| :--- | :--- | :--- | :--- |
| **RF-04** (Trabajadores) | RN-07 | `Trabajadores::index` / `form` | Test validación RUT Módulo 11. |
| **RF-05** (Choferes/Cuadrillas) | RN-01 | `Cuadrillas::index` / `Choferes` | Verificar asignación por RUT de chofer. |
| **RF-09** (Registro Cosecha) | RN-02, RN-03, RN-06 | `Cosecha::registro` | Verificar cálculo bruto, furgón y líquido. |
| **RF-13** (Liquidaciones) | RN-04, RN-05 | `Liquidacion::calcular` | Cotejar totales con `Planilla_Liquidacion_Cosecha_MVP.xlsx`. |
| **RF-15** (Boleta con QR) | RN-08 | `Boleta::imprimir` | Escaneo físico de código QR con celular. |
| **RF-12** (Scan Terreno) | RN-06 | `Scan::verificar` | Prueba de carga de imagen y corrección en grilla. |
