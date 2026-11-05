# 🐳 Guía de Despliegue con Docker, Operación Multi-PC y Soporte Técnico
## Puesta en Marcha en Oficina (PC 1 Servidor + PC 2 Cliente)
### Agrícola AgrÃ­cola Demo SpA (RUT: 76.000.000-0)

---

## 1. Arquitectura de Despliegue Multi-PC (2 Equipos)

El sistema está diseñado para que la oficina opere de manera colaborativa sin necesidad de un servidor dedicado caro ni licencias adicionales:

```
┌────────────────────────────────────────────────────────────────────────┐
│                   RED LOCAL DE OFICINA (LAN / WI-FI)                  │
├───────────────────────────────────┬────────────────────────────────────┤
│   PC 1 (Servidor + Estación)      │       PC 2 (Estación de Usuario)   │
│                                   │                                    │
│   • Docker Compose:               │   • Solo Navegador Web             │
│       - erp_app (PHP 8.4)  │     (Chrome / Edge / Firefox)      │
│       - agricola_erp_webserver      │                                    │
│         (Nginx Puerto 8080)       │   • NO requiere Docker             │
│       - erp_db (Postgres)  │   • NO requiere PHP ni Git         │
│         (Aislado en 127.0.0.1)    │                                    │
│                                   │                                    │
│   • Acceso Directo de Escritorio: │   • Acceso Directo de Escritorio:  │
│     👉 http://localhost:8080/     │     👉 http://[IP_PC1]:8080/       │
│                                   │                                    │
│   • Usuario: admin / lucia        │   • Usuario: alejo / lucia         │
└───────────────────────────────────┴────────────────────────────────────┘
```

### Reglas Clave de Operación:
1. **PC 1 debe permanecer encendido** para que el PC 2 pueda registrar datos y consultar liquidaciones.
2. **PostgreSQL está protegido**: El puerto 5432 no se expone a la red LAN; está enlazado únicamente a `127.0.0.1` dentro del PC 1 y a la red interna de Docker. Solo el servidor web responde en el puerto `8080`.
3. **Misma base de datos compartida**: Todo pesaje, cuadrilla, anticipo o cálculo hecho desde el PC 1 o el PC 2 impacta en tiempo real la misma base de datos relacional 3FN con integridad transaccional.

---

## 2. Puesta en Marcha Rápida con Scripts Automatizados (PC 1)

En la carpeta `scripts/` se proporcionan herramientas automatizadas para Windows:

### Paso 2.1: Habilitar el Puerto en el Firewall de Windows (Una sola vez en PC 1)
Haga clic derecho en `scripts\configurar_firewall_pc1.bat` y seleccione **"Ejecutar como Administrador"**.
* El script creará la regla de entrada para TCP puerto 8080 en el perfil privado de la red.
* Mostrará en pantalla la dirección IPv4 del PC 1 (por ejemplo `192.168.1.150`).

### Paso 2.2: Iniciar el Servidor con 1 Clic (PC 1)
Haga doble clic en `scripts\iniciar_servidor_pc1.bat`.
El script realizará automáticamente:
1. Verificación de Docker Desktop (si está cerrado, lo arranca y espera que esté listo).
2. Ejecución de `docker compose up -d` (levanta App PHP 8.4, Nginx y PostgreSQL 16).
3. Ejecución de migraciones pendientes (`php spark migrate`).
4. Inicialización segura e idempotente de cuentas (`php spark auth:bootstrap`).
5. Detección de la dirección IP local de la oficina.
6. Apertura automática del navegador en `http://localhost:8080/`.

---

## 3. Configuración de Accesos Directos en Ambos Escritorios

### En PC 1 (Servidor):
Ejecute el script:
```
scripts\crear_acceso_directo_pc1.bat
```
Creará en su escritorio el acceso directo:
* **Nombre:** `ERP AgrÃ­cola ERP (Servidor)`
* **Enlace:** `http://localhost:8080/`

### En PC 2 (Cliente):
1. Copie el archivo `scripts\crear_acceso_directo_pc2.bat` al PC 2 (vía pendrive o carpeta compartida).
2. Ejecútelo con doble clic.
3. El asistente le solicitará la dirección IP del PC 1 (ejemplo: `192.168.1.150`).
4. Creará en el escritorio del PC 2 el acceso directo:
   * **Nombre:** `ERP AgrÃ­cola ERP`
   * **Enlace:** `http://192.168.1.150:8080/`

---

## 4. Estructura de Cuentas, Roles y Separación de Responsabilidades

Para cumplir con la trazabilidad contable y auditoría (quién ingresó cada kilo, quién autorizó un adelanto), cada persona tiene su cuenta individual y un perfil ajustado a sus funciones:

| Usuario | Correo Institucional | Rol del Sistema | Alcance y Permisos |
| :--- | :--- | :--- | :--- |
| **`admin`** | `admin@ejemplo.com` | **`ADMIN_TECNICO`** | **Acceso Total Técnico y Operativo:** Gestión de cuentas (creación, bloqueo, desbloqueo, reseteo de claves), monitor de auditoría JSONB, diagnóstico de PostgreSQL y configuración del sistema. |
| **`julio`** | `julio@ejemplo.com` | **`GESTOR_OPERATIVO`** | **Privilegios Operativos Elevados:** Gestión y edición de trabajadores, cuadrillas, fundos, furgones, autorización de adelantos/vales, escaneo de lotes en terreno (`/cosecha/scan`) y exportación oficial de nóminas en CSV/Excel. |
| **`lucia`** | `lucia@ejemplo.com` | **`OPERARIO` (Personal)** | **Personal de Terreno (Restringido):** Solo puede ingresar pesajes diarios, **sumar kilos a registros existentes del día**, buscar/consultar información de faena e imprimir boletas individuales con QR y planillas. Estrictamente bloqueada de editar/eliminar datos maestros, crear adelantos, exportar CSV o acceder a la administración técnica. |

### Primer Acceso y Cambio Obligatorio de Contraseña:
* En el primer inicio (`auth:bootstrap`), las cuentas se inicializan con contraseñas temporales y con la bandera `debe_cambiar_password = true`.
* Al iniciar sesión por primera vez, el sistema redirige forzosamente a la pantalla de **Cambio de Contraseña**, impidiendo operar hasta establecer una clave personal segura (mínimo 8 caracteres, mayúscula, minúscula y número).

---

## 5. Respaldos (Backups) y Recuperación ante Fallos

### 5.1. Generar Respaldo con 1 Clic
Ejecute en el PC 1:
```
scripts\respaldo_base_datos.bat
```
* Generará un volcado SQL completo con timestamp en la carpeta `backups\respaldo_agricola_erp_YYYYMMDD_HHMMSS.sql`.
* El asistente le preguntará si desea copiarlo a un **Pendrive o disco externo (D:\ o E:\)** para tener respaldo fuera del equipo físico.

### 5.2. Restaurar Respaldo
Si requiere volver a un punto anterior o recuperar datos tras formateo:
```
scripts\restaurar_base_datos.bat
```
El asistente listará los respaldos disponibles, solicitará confirmación explícita (S/N) y cargará la información en PostgreSQL.

---

## 6. Modelo Comercial: Planes de Soporte Técnico y Mantención

Para rentabilizar el software y asegurar la continuidad operativa después de la marcha blanca, se recomienda establecer un contrato de mantención mensual preventiva y soporte técnico delimitado:

### Matriz de Planes Propuestos

| Característica | Plan Esencial | Plan Operativo ⭐ *(Recomendado)* | Plan Continuidad |
| :--- | :---: | :---: | :---: |
| **Valor Mensual** | **$39.900 CLP** | **$69.900 CLP** | **$119.900 CLP** |
| **Horas Remotas Incluidas** | 2 hrs / mes | 4 hrs / mes | 8 hrs / mes |
| **Tiempo de Respuesta (SLA)** | < 24 horas | < 8 horas hábiles | < 4 horas hábiles |
| **Revisión de Respaldos (Backups)** | Quincenal | Semanal con prueba de restauración | Semanal + sincronización externa |
| **Optimización de Base de Datos** | Mensual | Mensual | Quincenal |
| **Resolución de Bloqueos de Usuario** | Incluido | Incluido | Prioritario |
| **Hora de Soporte Adicional** | $15.000 / hr | $12.500 / hr | $10.000 / hr |
| **Visita Presencial en Faena (Maule)** | $35.000 + viático | $25.000 + viático | 1 visita bimensual incluida |

### Reglas de Oro para Vender el Soporte y Proteger el Alcance:
1. **Garantía del MVP:** Cubre exclusivamente fallos de código (bugs) atribuibles a lo entregado en el ERS durante los primeros 30 a 60 días de marcha blanca. No cubre errores causados por cortes de energía en el PC 1, virus en Windows o manipulación indebida de archivos.
2. **Nuevas Funcionalidades (Fuera de la Mantención):** Todo requerimiento nuevo (ej. módulo de contratos, integración con báscula Bluetooth, control de combustible) se cotiza por separado como proyecto puntual con alcance cerrado, estimación de días y valor cerrado.
3. **Límite de Horas:** Las horas no utilizadas en el mes no son acumulables para meses futuros, garantizando ingresos predecibles para el técnico.
