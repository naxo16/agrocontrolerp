# 📋 Historias de Usuario (HU) - Mínimo Producto Viable (MVP)
## **Agrícola AgrÃ­cola Demo SpA** (R.U.T.: `76.000.000-0`)

> **Metodología:** Agile / Scrum  
> **Estándar:** INVEST (Independent, Negotiable, Valuable, Estimable, Small, Testable)  
> **Formato de Criterios:** BDD / Gherkin (`Dado que... Cuando... Entonces...`)

---

## 📑 Resumen del Backlog del MVP

| Código | Historia de Usuario | Rol Principal | Prioridad | Story Points | Estado MVP |
| :--- | :--- | :--- | :---: | :---: | :---: |
| **HU-01** | [Registro Diario de Cosecha en Báscula](#hu-01-registro-diario-de-cosecha-en-báscula) | Pesador / Báscula | **Must Have** | 8 SP | ✅ Operativo |
| **HU-02** | [Consolidado de Liquidaciones Multiperíodo](#hu-02-consolidado-de-liquidaciones-multiperíodo) | Administrador / RRHH | **Must Have** | 8 SP | ✅ Operativo |
| **HU-03** | [Emisión de Boleta Individual con QR Canónico](#hu-03-emisión-de-boleta-individual-con-qr-canónico) | Pagador / Administrador | **Must Have** | 5 SP | ✅ Operativo |
| **HU-04** | [Matriz Mensual Pivote de Producción (1-31)](#hu-04-matriz-mensual-pivote-de-producción-1-31) | Gerencia Agrícola | **Should Have** | 5 SP | ✅ Operativo |
| **HU-05** | [Digitalización y Verificación Asistida de Planillas](#hu-05-digitalización-y-verificación-asistida-de-planillas) | Supervisor de Terreno | **Should Have** | 8 SP | ✅ Operativo |
| **HU-06** | [Maestro de Cosechadores con Validación RUT Módulo 11](#hu-06-maestro-de-cosechadores-con-validación-rut-módulo-11) | Encargado de Cuadrilla | **Must Have** | 3 SP | ✅ Operativo |
| **HU-07** | [Maestro de Choferes, Cuadrillas y Flota de 30 Furgones](#hu-07-maestro-de-choferes-cuadrillas-y-furgones) | Logística de Transporte | **Must Have** | 5 SP | ✅ Operativo |
| **HU-08** | [Registro y Control de Anticipos / Vales de Dinero](#hu-08-registro-y-control-de-anticipos--vales-de-dinero) | Cajero / Pagador | **Must Have** | 3 SP | ✅ Operativo |
| **HU-09** | [Control de Acceso Basado en Roles (RBAC) y Auditoría](#hu-09-control-de-acceso-basado-en-roles-rbac-y-auditoría) | Seguridad / Administrador | **Must Have** | 5 SP | ✅ Operativo |
| **HU-10** | [Acumulación Automática de Kilos en Entregas Continuas](#hu-10-acumulación-automática-de-kilos-en-entregas-continuas) | Personal de Terreno (Lucía) | **Must Have** | 5 SP | ✅ Operativo |
| **HU-11** | [Plantillas Estandarizadas de Captura e Informes Excel Paramétricos](#hu-11-plantillas-estandarizadas-de-captura-e-informes-excel-paramétricos) | Operaciones / Fundos / Choferes | **Must Have** | 8 SP | ✅ Operativo |

---

### HU-01: Registro Diario de Cosecha en Báscula
- **Como** Pesador o Encargado de Báscula en predio,
- **Quiero** registrar rápidamente el pesaje diario por cada cosechador seleccionando predio, modalidad y kilos o jornal,
- **Para** calcular en tiempo real el haber bruto, retención de furgón y líquido generado con trazabilidad inmediata.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Registro de cosecha por kilo exitoso
  Dado que selecciono el fundo "Fundo El Roble" (Tarifa: $600/kg)
  Y selecciono al cosechador "Juan Muñoz Pérez" con furgón asignado ($2.500)
  Cuando ingreso 118 kilos y envío el pesaje
  Entonces el sistema registra Bruto = $70.800, Furgón = -$2.500 y Líquido = $68.300
  Y el registro queda reflejado en la tabla del día de forma inmutable.

Escenario: Registro en modalidad Por Día (Jornal)
  Dado que selecciono un trabajador en modalidad "Por día"
  Cuando ingreso 1 jornada completa a tarifa base de $28.000
  Entonces el sistema calcula Bruto = $28.000 y aplica la deducción del transporte correspondiente.
```
- **Ruta:** `GET|POST /cosecha/registro`, `/cosecha/guardar`
- **Controlador:** [`app/Controllers/Cosecha.php`](../app/Controllers/Cosecha.php)

---

### HU-02: Consolidado de Liquidaciones Multiperíodo
- **Como** Jefe Administrativo / Encargado de Nómina,
- **Quiero** generar consolidados de liquidación para períodos Semanales, Quincenales, Mensuales o Diarios,
- **Para** totalizar producción, retención de transporte y vales de dinero, detectando desbalances o sueldos negativos.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Liquidación semanal agrupada
  Dado que selecciono el período "Semanal" con fecha de referencia "2025-12-10"
  Cuando el sistema resuelve el rango del lunes 08-12-2025 al domingo 14-12-2025
  Entonces consolida los kilos acumulados, bruto total, furgones y descuenta los anticipos del período
  Y muestra una alerta visual si el saldo líquido resultante es inferior a $0.
```
- **Ruta:** `GET /liquidacion`
- **Controlador:** [`app/Controllers/Liquidacion.php`](../app/Controllers/Liquidacion.php)

---

### HU-03: Emisión de Boleta Individual con QR Canónico
- **Como** Pagador en terreno o Administrador de Faena,
- **Quiero** imprimir en formato estándar A4 la boleta de liquidación unitaria con código QR institucional,
- **Para** entregar un comprobante legal firmado y verificable contra fraude o adulteraciones.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Impresión de boleta con cadena QR canónica
  Dado un cosechador con faenas registradas en el período seleccionado
  Cuando abro su boleta individual para imprimir
  Entonces se despliega el membrete de Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)
  Y el código QR renderiza el formato canónico:
    "LIQ|[RUT]|[NOMBRE]|[DESDE]|[HASTA]|KG [KILOS]|LIQUIDO $[MONTO]"
  Y la hoja cumple con los estilos `@media print` para ajustarse exactamente a una página A4.
```
- **Ruta:** `GET /boleta/individual/(:num)`
- **Controlador:** [`app/Controllers/Boleta.php`](../app/Controllers/Boleta.php)

---

### HU-04: Matriz Mensual Pivote de Producción (1-31)
- **Como** Gerente Agrícola,
- **Quiero** visualizar una cuadrícula pivote mensual con los trabajadores en filas y los días 1 al 31 en columnas,
- **Para** monitorear la asistencia diaria, rendimiento de cosecha y acumulados mensuales tanto en kilos como en dinero líquido.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Conmutación de vista Kilos / Líquido
  Dado que consulto el mes "2025-12"
  Cuando conmuto entre la vista "Kilos" y la vista "Líquido"
  Entonces los valores de las celdas se actualizan reactivamente
  Y las sumatorias verticales por día y horizontales por cosechador coinciden exactamente.
```
- **Ruta:** `GET /matriz`
- **Controlador:** [`app/Controllers/Matriz.php`](../app/Controllers/Matriz.php)

---

### HU-05: Digitalización y Verificación Asistida de Planillas
- **Como** Supervisor en Terreno,
- **Quiero** tomar una foto o subir la planilla física de báscula y verificar los datos en una pantalla side-by-side,
- **Para** corregir inconsistencias y aprobar la inserción de pesajes por lote con un solo clic.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Carga y aprobación de lote escaneado
  Dado que subo una fotografía de la planilla de terreno
  Cuando se despliega la interfaz con la imagen al lado izquierdo y la grilla editable al lado derecho
  Y modifico los valores dudosos y presiono "Aprobar e Insertar"
  Entonces el sistema procesa transaccionalmente el lote
  Y registra cada pesaje en `cosecha_registros` bajo el origen 'scan'.
```
- **Ruta:** `GET /cosecha/scan`, `POST /cosecha/scan/subir`, `POST /cosecha/guardar_lote_scan`
- **Controlador:** [`app/Controllers/Scan.php`](../app/Controllers/Scan.php), [`app/Controllers/Cosecha.php`](../app/Controllers/Cosecha.php)

---

### HU-06: Maestro de Cosechadores con Validación RUT Módulo 11
- **Como** Encargado de Contratación / Recursos Humanos,
- **Quiero** ingresar cosechadores al sistema validando matemáticamente el dígito verificador del RUT,
- **Para** evitar duplicidades, homónimos y errores de digitación en el pago.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Ingreso de RUT inválido
  Dado que el usuario intenta ingresar un RUT como "19.369.672-9"
  Cuando envía el formulario
  Entonces el sistema rechaza la operación informando que el dígito verificador no cumple el Módulo 11
  Y no se realiza ninguna modificación en la base de datos.
```
- **Ruta:** `GET|POST /maestros/trabajadores`, `/maestros/trabajadores/guardar`
- **Controlador:** [`app/Controllers/Maestros.php`](../app/Controllers/Maestros.php)
- **Modelo:** [`app/Models/TrabajadorModel.php`](../app/Models/TrabajadorModel.php)

---

### HU-07: Maestro de Choferes, Cuadrillas y Flota de 30 Furgones
- **Como** Coordinador de Logística y Transporte,
- **Quiero** administrar la flota completa de 30 furgones (12 a 15 pasajeros), sus 30 choferes/jefes (llave única) y cuadrillas vinculadas,
- **Para** asegurar la cobertura de traslado de los 360 cosechadores activos y el control estricto de aforos y tarifas de transporte.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Consulta y control de aforo de la flota de 30 furgones
  Dado que accedo a `/maestros/furgones`
  Cuando se renderiza el maestro de vehículos
  Entonces se listan los 30 furgones con patentes chilenas únicas
  Y cada furgón muestra su capacidad homologada entre 12 y 15 pasajeros
  Y muestra el chofer habitual vinculado y alerta si los trabajadores asignados superan el límite de asientos.
```
- **Ruta:** `GET /maestros/choferes`, `/maestros/cuadrillas`, `/maestros/furgones`
- **Controlador:** [`app/Controllers/Maestros.php`](../app/Controllers/Maestros.php)

---

### HU-08: Registro y Control de Anticipos / Vales de Dinero
- **Como** Cajero o Pagador,
- **Quiero** registrar entregas de dinero en efectivo (vales/adelantos) asignadas a un trabajador con fecha y motivo,
- **Para** que se descuenten de forma automática e íntegra en la liquidación del período correspondiente.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Otorgamiento de vale de dinero
  Dado un cosechador registrado
  Cuando se registra un anticipo de $10.000 para el trabajador
  Entonces el monto queda registrado con trazabilidad de auditoría
  Y la liquidación del período descuenta automáticamente los $10.000 del saldo líquido.
```
- **Ruta:** `GET|POST /maestros/adelantos`, `/maestros/adelantos/guardar`
- **Controlador:** [`app/Controllers/Maestros.php`](../app/Controllers/Maestros.php)
- **Modelo:** [`app/Models/AdelantoModel.php`](../app/Models/AdelantoModel.php)

---

### HU-09: Control de Acceso Basado en Roles (RBAC) y Auditoría
- **Como** Administrador del Sistema / Oficial de Seguridad,
- **Quiero** autenticación con hash seguro y autorización estricta en 3 roles (`ADMIN_TECNICO`, `GESTOR_OPERATIVO`, `OPERARIO`),
- **Para** proteger las liquidaciones financieras, resguardar datos sensibles y trazar cada mutación en la bitácora JSONB.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Acceso del Operario limitado a funciones de terreno
  Dado que Lucía inicia sesión con rol "OPERARIO"
  Cuando intenta acceder a la consola técnica o eliminar un registro en `/maestros/trabajadores/eliminar/1`
  Entonces el sistema bloquea la acción con error HTTP 403 Prohibido
  Y le permite únicamente consultar datos, registrar pesajes e imprimir boletas.

Escenario: Acceso del Gestor Operativo a operaciones de negocio
  Dado que Julio inicia sesión con rol "GESTOR_OPERATIVO"
  Cuando realiza operaciones CRUD en cosechadores, furgones, anticipos o liquidaciones
  Entonces el sistema procesa exitosamente los cambios y registra el evento en auditoria_logs
  Pero si intenta entrar a `/admin/usuarios` el acceso es denegado.
```
- **Rutas:** `GET|POST /login`, `/logout`, `/admin/auditoria`, `/admin/usuarios`
- **Filtros:** [`app/Filters/AuthFilter.php`](../app/Filters/AuthFilter.php), [`app/Filters/RoleFilter.php`](../app/Filters/RoleFilter.php)

---

### HU-10: Acumulación Automática de Kilos en Entregas Continuas
- **Como** Pesador en Terreno (Lucía / Rol Operario),
- **Quiero** ingresar una nueva entrega de kilos para un cosechador que ya registró pesaje en el mismo día y fundo,
- **Para** que el sistema acumule automáticamente los kilos al registro existente sin duplicar filas, sin generar errores de llave única y sin requerir permisos de edición.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Acumulación automática de kilos en entrega vespertina
  Dado que el trabajador "Juan Muñoz Pérez" ya tiene un pesaje registrado de 25.00 kg para el día de hoy
  Cuando la operadora Lucía ingresa una nueva entrega de 35.00 kg para el mismo trabajador, fecha y fundo
  Entonces el sistema actualiza el registro existente acumulando el total a 60.00 kg
  Y recalcula reactivamente el pago bruto y el líquido final aplicando el descuento de furgón una única vez
  Y notifica el éxito de la acumulación en pantalla.
```
- **Ruta:** `POST /cosecha/guardar`
- **Controlador:** [`app/Controllers/Cosecha.php`](../app/Controllers/Cosecha.php)
- **Librería:** [`app/Libraries/PayrollEngine.php`](../app/Libraries/PayrollEngine.php)

---

### HU-11: Plantillas Estandarizadas de Captura e Informes Excel Paramétricos
- **Como** Encargado de Operaciones / Digitador (Julio),
- **Quiero** disponer de una plantilla Excel (.xlsx) oficial descargable para que los fundos completen los pesajes de terreno con autoliquidación, así como exportaciones personalizadas por vista (para choferes con raya de firma física y para fundos con respaldo de báscula),
- **Para** acelerar el ingreso masivo de datos eliminando la digitación manual y proveer planillas ejecutivas estandarizadas listas para imprimir y auditar.

#### Criterios de Aceptación (Gherkin):
```gherkin
Escenario: Descarga de plantilla de captura para fundos y auto-ingesta instantánea
  Dado que un administrador o fundo descarga la plantilla oficial desde `/cosecha/descargar_plantilla_fundo`
  Cuando el pesador en terreno completa los kilos pesados en la columna "Kilos Cosechados (kg)"
  Y sube el archivo Excel completado en el módulo `/cosecha/scan`
  Entonces el motor `PlanillaParser` detecta automáticamente el predio agrícola y la fecha de faena
  Y mapea el 100% de los cosechadores activos por RUT chileno
  Y consolida el lote en la base de datos sin requerir digitación manual en oficina.

Escenario: Exportación personalizada de planilla de cuadrilla para chofer con raya de firma
  Dado que el usuario accede a `/liquidacion` y selecciona un período semanal
  Cuando abre el modal de choferes y selecciona al chofer "Pedro González"
  Entonces el sistema emite el archivo `.xlsx` personalizado con su furgón y los 12-15 cosechadores de su grupo
  Y calcula el total de recaudación de pasajes a pagarle al chofer
  Y genera la columna en blanco "Firma de Conformidad Cosechador" lista para imprimir en A4 horizontal y firmar con lápiz en el campo.

Escenario: Exportación de estado de pago comercial para fundos mandantes
  Dado que el usuario selecciona un fundo cliente (ej. "Fundo Los Aromos") en `/liquidacion`
  Cuando solicita la exportación ejecutiva del predio
  Entonces el sistema genera el informe agrupado por fecha y cuadrilla aplicando la tarifa contractual $/kg
  Y omite estrictamente los anticipos y préstamos personales de los cosechadores para proteger su confidencialidad
  Y proporciona los recuadros de firma y timbre para el Administrador del Fundo y AgrÃ­cola ERP.
```
- **Rutas:** `GET /cosecha/descargar_plantilla_fundo`, `GET /liquidacion/exportar_xlsx`, `GET /liquidacion/exportar_chofer_xlsx`, `GET /liquidacion/exportar_fundo_xlsx`
- **Librería Central:** [`app/Libraries/ExcelExportEngine.php`](../app/Libraries/ExcelExportEngine.php)
- **Controladores:** [`app/Controllers/Liquidacion.php`](../app/Controllers/Liquidacion.php), [`app/Controllers/Cosecha.php`](../app/Controllers/Cosecha.php)
- **Pruebas:** [`tests/ExcelExportsTest.php`](../tests/ExcelExportsTest.php)

