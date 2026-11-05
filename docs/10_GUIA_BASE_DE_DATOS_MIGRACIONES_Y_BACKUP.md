# 🗄️ Guía de Base de Datos, Migraciones y Respaldo
## ERP Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT: 76.000.000-0)

**Motor Relacional:** PostgreSQL 16 Alpine / PostgreSQL 18 Local  
**Base de Datos Oficial:** `agricola_erp`  
**Esquema:** `public` (Cumplimiento Estricto 3FN)  

---

## 1. Métodos de Inicialización de la Base de Datos

El sistema ofrece dos alternativas de inicialización totalmente compatibles y consistentes:

### Opción A: Inicialización Automática mediante Docker Compose
El archivo `docker/db/init.sql` se ejecuta automáticamente la primera vez que se levanta el contenedor `erp_db`:
```bash
docker compose up -d
```
El script inicializa las 10 tablas, crea los 6 índices de alto rendimiento y siembra el usuario administrador, los 4 choferes, 4 furgones, 4 cuadrillas, 2 fundos y los 48 cosechadores del MVP.

### Opción B: Inicialización mediante Migraciones CodeIgniter 4 CLI
Para entornos nativos en host o servidores sin Docker:
```bash
# Ejecutar todas las migraciones del esquema canónico
php spark migrate
```
La migración oficial `2026-10-22-140000_App\Database\Migrations\Createagricola_erpSchema` genera las 10 tablas e índices con protección de idempotencia (`CREATE TABLE IF NOT EXISTS`).

Para re-ejecutar o revertir la migración:
```bash
# Revertir el esquema completo
php spark migrate:rollback

# Actualizar el esquema
php spark migrate:refresh
```

---

## 2. Índices de Rendimiento y Llaves de Integridad

| Nombre del Índice / Constraint | Tabla | Columnas | Justificación de Rendimiento / Negocio |
| :--- | :--- | :--- | :--- |
| `PRIMARY KEY` | Todas | `id_*` | Búsqueda por clave primaria en tiempo $O(1)$. |
| `uq_cosecha_trabajador_fecha_fundo` | `cosecha_registros` | `(fecha, trabajador_id, fundo_id)` | Impide duplicidad física del pesaje en un mismo predio y día. |
| `idx_cosecha_fecha` | `cosecha_registros` | `fecha` | Acelera agregaciones en liquidaciones semanales y mensuales. |
| `idx_cosecha_trabajador` | `cosecha_registros` | `trabajador_id` | Agrupación directa por cosechador en liquidaciones y boletas. |
| `idx_cosecha_fundo` | `cosecha_registros` | `fundo_id` | Filtros rápidos por predio de faena. |
| `idx_cosecha_chofer` | `cosecha_registros` | `chofer_id` | Reportes de transporte por cuadrilla/furgón. |
| `idx_adelantos_fecha_trabajador` | `adelantos` | `(fecha, trabajador_id)` | Imputación temporal inmediata al corte de nómina. |
| `idx_trabajadores_rut` | `trabajadores` | `rut` | Búsqueda instantánea de cosechadores en terreno. |

---

## 3. Política y Procedimiento de Respaldos (Backups)

### 3.1. Respaldo Lógico Automatizado y Manual Inmediato
El sistema incluye scripts por lotes de Windows listos para usar en la carpeta `scripts/`:

1. **Respaldo Automático Diario Programado (`scripts/programar_respaldo_automatico.bat`):**
   - Registra la tarea programada `agricola_erp_Respaldo_Diario` en el Programador de Tareas de Windows.
   - Ejecuta diariamente a las **20:00 hrs** el script de respaldo en modo silencioso (`/auto`) generando un archivo `.sql` completo en la carpeta `backups/`.

2. **Respaldo Manual con Doble Clic (`scripts/respaldo_base_datos.bat`):**
   - Genera un archivo con timestamp `backups/respaldo_agricola_erp_YYYYMMDD_HHMMSS.sql`.
   - Ofrece al usuario copiar opcionalmente el archivo a una unidad externa (Pendrive, USB, Disco D:).

**Comando Docker directo:**
```bash
docker exec -i erp_db pg_dump -U postgres -d agricola_erp > ./backups/agricola_erp_$(date +%Y%m%d_%H%M%S).sql
```

**En entorno Windows / PostgreSQL Local:**
```powershell
$env:PGPASSWORD = 'TuPassword'
& "C:\Program Files\PostgreSQL\18\bin\pg_dump.exe" -U postgres -h localhost -d agricola_erp -F c -b -v -f "C:\backups\agricola_erp_$(Get-Date -Format 'yyyyMMdd_HHmmss').backup"
```

### 3.2. Restauración de Base de Datos ante Contingencia
En caso de sustitución de equipo o fallo de disco, la restauración se completa en menos de 2 minutos mediante el asistente:
- **Asistente Gráfico / Batch:** Doble clic en [`scripts/restaurar_base_datos.bat`](file:///C:/Users/Seiketsu_Yamigiri/Desktop/agricola_erp/scripts/restaurar_base_datos.bat), el cual lista los respaldos disponibles en `backups/` y solicita confirmación antes de restaurar.

**En entorno Docker directo:**
```bash
type "backups/respaldo_agricola_erp_YYYYMMDD_HHMMSS.sql" | docker exec -i erp_db psql -U postgres -d agricola_erp
```

**En entorno Windows / PostgreSQL Local:**
```powershell
$env:PGPASSWORD = 'TuPassword'
& "C:\Program Files\PostgreSQL\18\bin\psql.exe" -U postgres -h localhost -d agricola_erp -f "docker\db\init.sql"
```

---

## 4. Trazabilidad y Auditoría Transaccional (ADR-007)

Toda mutación contable queda registrada en la tabla `auditoria_logs`:
```sql
SELECT 
    id_log,
    created_at,
    tabla_afectada,
    registro_id,
    accion,
    datos_anteriores,
    datos_nuevos,
    ip_origen
FROM auditoria_logs
ORDER BY created_at DESC
LIMIT 10;
```
Esto garantiza cumplimiento legal, resolución de disputas de kilos con contratistas y verificación retrospectiva inalterable.
