# Manual de Respaldo, Integridad y Restauración de Base de Datos PostgreSQL

## 1. Arquitectura y Estrategia de Copias de Seguridad

La base de datos del ERP **Agrícola AgrÃ­cola Demo SpA** reside en un motor **PostgreSQL 16 Alpine**, montada sobre el volumen Docker persistente `erp_pgdata`.

Para asegurar la continuidad del negocio agrícola ante cualquier falla de hardware, error de usuario o incidente de software, se ha implementado una estrategia de respaldo multicapa:

```text
[ PostgreSQL Contenedor ] 
       │
       ▼ (pg_dump transaccional con --clean --if-exists)
[ Archivo SQL en .\backups\respaldo_agricola_erp_YYYYMMDD_HHMMSS.sql ]
       │
       ├─► Validación de Integridad (Tamaño > 0 Bytes)
       ├─► Firma Criptográfica SHA-256 (.sha256)
       ├─► Rotación Automática (Últimas 14 copias diarias)
       └─► Copia Espejo Opcional a Unidad Externa (USB / Pendrive)
```

---

## 2. Scripts y Herramientas Disponibles

| Script | Ubicación | Propósito |
| :--- | :--- | :--- |
| `backup_postgresql_seguro.ps1` | `scripts/` | Script principal en PowerShell para respaldo seguro, validación de tamaño, cálculo de hash SHA-256 y rotación de 14 días. |
| `respaldo_base_datos.bat` | `scripts/` | Envoltorio Batch para ejecución con doble clic en Windows o mediante el Programador de Tareas. |
| `restaurar_postgresql_seguro.ps1` | `scripts/` | Script interactivo con validación de hash, confirmación estricta y respaldo previo de salvaguarda. |
| `restaurar_base_datos.bat` | `scripts/` | Envoltorio Batch para restauración con interfaz de consola guiada. |
| `programar_respaldo_automatico.bat` | `scripts/` | Registra automáticamente una tarea diaria a las 20:00 hrs en el Programador de Tareas de Windows. |

---

## 3. Respaldo Manual y en Caliente

### 3.1 Ejecución Interactiva (Recomendada para operadores)
1. En PC1, abra la carpeta `scripts\`.
2. Haga doble clic en `respaldo_base_datos.bat`.
3. El script extraerá el volcado, validará que el tamaño sea mayor a cero, generará la firma SHA-256 y le consultará si desea copiar el archivo a un Pendrive o disco externo:
   ```text
   ¿Desea copiar este respaldo a una unidad externa (ej. D:\, E:\Backups, Pendrive USB)?
   Ingrese la ruta de destino (o presione ENTER para omitir): D:\Respaldosagricola_erp
   ```
4. Presione ENTER para finalizar.

### 3.2 Ejecución Desatendida (Para CI/CD y tareas programadas)
```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup_postgresql_seguro.ps1 -Unattended
```

---

## 4. Programación Automática Diaria (Task Scheduler)

Para asegurar que se genere una copia de seguridad todos los días a las **20:00 hrs** sin intervención humana:

1. En PC1, haga clic derecho sobre `scripts\programar_respaldo_automatico.bat` y seleccione **Ejecutar como Administrador**.
2. El script creará la tarea `agricola_erp_Respaldo_Diario` en el Programador de Tareas de Windows.
3. Para verificar que la tarea esté correctamente programada, abra una consola de PowerShell y ejecute:
   ```powershell
   schtasks /query /tn "agricola_erp_Respaldo_Diario" /fo LIST /v
   ```

---

## 5. Procedimiento Seguro de Restauración de Datos

> [!CAUTION]
> La restauración de una base de datos sobrescribe los registros actuales de trabajadores, pesajes, anticipos y liquidaciones con el estado del archivo seleccionado.

### Paso a Paso para Restaurar un Respaldo:

1. Inicie sesión en **PC1**.
2. Abra PowerShell o ejecute `scripts\restaurar_base_datos.bat`.
3. El sistema listará los últimos 10 respaldos disponibles en la carpeta `backups/`, ordenados por fecha:
   ```text
   Respaldos disponibles en 'C:\...\backups':
   -------------------------------------------------------------------------------
     [1] respaldo_agricola_erp_20261028_203046.sql  (1.15 MB - 2026-10-28 20:30:46)
     [2] respaldo_agricola_erp_20261027_201400.sql  (0.45 MB - 2026-10-27 20:14:00)
   -------------------------------------------------------------------------------
   ```
4. Ingrese el número `1` (o el nombre del archivo deseado).
5. **Verificación Criptográfica:** El script buscará el archivo `.sha256` y comparará el hash real del archivo con el hash original. Si no coinciden, alertará de posible corrupción y detendrá el proceso.
6. **Confirmación Obligatoria:** Deberá escribir la palabra `SI` en mayúsculas para continuar.
7. **Salvaguarda Automática:** Antes de tocar la base de datos viva, el script generará automáticamente un nuevo respaldo del estado actual por si necesita revertir la restauración.
8. **Inyección y Migraciones:** Los datos serán inyectados vía `psql` y se correrá `php spark migrate` para certificar la consistencia del esquema.
9. Al finalizar, el sistema mostrará `[OK] RESTAURACIÓN DE BASE DE DATOS COMPLETADA EXITOSAMENTE`.

---

## 6. Plan de Recuperación ante Desastres (Disaster Recovery)

### Escenario A: Falla de Disco o Daño Catastrófico del PC1
Si el equipo PC1 sufre una falla total de hardware:
1. Instale Windows 11 y Docker Desktop en el equipo de reemplazo (PC de contingencia).
2. Clone el repositorio:
   ```bash
   git clone <URL_DEL_REPOSITORIO> agricola_erp
   cd agricola_erp
   ```
3. Copie el último archivo de respaldo (`.sql` y `.sha256`) desde el Pendrive o almacenamiento externo a la carpeta `backups/`.
4. Configure el archivo `.env` a partir de `.env.example`.
5. Levante los contenedores:
   ```bash
   docker compose up -d
   ```
6. Ejecute la restauración:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\restaurar_postgresql_seguro.ps1
   ```
7. El sistema estará 100% operativo con todos los datos históricos intactos.
