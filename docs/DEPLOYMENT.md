# Guía Operativa de Despliegues — Agrícola AgrÃ­cola Demo SpA

Esta guía detalla el ciclo completo de desarrollo y despliegue del software ERP, desde el trabajo cotidiano del desarrollador en su notebook personal hasta la puesta en producción en el servidor local **PC1** del cliente.

---

## 1. Flujo de Trabajo del Desarrollador (Notebook)

### Paso 1: Crear una rama de trabajo
Nunca trabaje directamente sobre la rama `main`. Cree siempre una rama específica para cada tarea o corrección:

```bash
git checkout main
git pull origin main
git checkout -b feature/optimizacion-kilos-cosecha
```

### Paso 2: Desarrollo y verificación de pruebas locales
Antes de enviar cualquier cambio, verifique que la suite completa de pruebas unitarias continúe pasando exitosamente:

```powershell
# En Windows (PowerShell)
vendor\bin\phpunit --no-coverage
```

Asegúrese de que el resultado indique:
```text
OK, but some tests were skipped!
Tests: 121, Assertions: 889, Skipped: 4.
```

### Paso 3: Confirmación y envío a GitHub
Asegúrese de que no haya archivos de configuración con credenciales en el commit (`.env` o contraseñas):

```bash
git status
git add app/ tests/
git commit -m "fix(cosecha): corregir suma de pesajes y validacion de kilos duplicados"
git push origin feature/optimizacion-kilos-cosecha
```

### Paso 4: Crear Pull Request en GitHub
1. Abra su navegador e ingrese al repositorio: `https://github.com/<ORGANIZACION>/<REPOSITORIO>`.
2. Haga clic en **Compare & pull request**.
3. Asigne un título descriptivo y detalle los cambios implementados.
4. Seleccione la rama base `main` y la rama de comparación `feature/...`.
5. Haga clic en **Create pull request**.

### Paso 5: Esperar validación automática de CI
- GitHub Actions ejecutará automáticamente el flujo **ERP AgrÃ­cola ERP - Continuous Integration (CI)**.
- El flujo validará la sintaxis de Docker Compose, la sintaxis PHP 8.4, aplicará las migraciones en una base de datos PostgreSQL 16 efímera y ejecutará las 121 pruebas unitarias.
- Solo si todos los pasos están en **verde (Check Passed)**, proceda al siguiente paso.

### Paso 6: Integración a la rama principal (`main`)
Haga clic en **Merge pull request** y confirme la fusión (**Confirm merge**).

---

## 2. Ejecución del Despliegue en Producción (PC1)

Existen dos modalidades oficiales para desplegar una versión aprobada en PC1:

### Modalidad A: Despliegue Remoto Controlado desde GitHub (Vía Self-Hosted Runner)

Esta modalidad permite al desarrollador o administrador autorizar y ejecutar el despliegue en PC1 desde la web de GitHub, sin necesidad de conectarse físicamente al equipo.

1. Ingrese a `https://github.com/<ORGANIZACION>/<REPOSITORIO>/actions`.
2. En la barra lateral izquierda, seleccione el workflow:  
   **ERP AgrÃ­cola ERP - Controlled Production Deployment (CD)**.
3. En la parte superior derecha, haga clic en el botón **Run workflow**.
4. Configure los parámetros:
   - **Use workflow from:** `Branch: main`.
   - **Commit SHA o tag a desplegar:** `HEAD` (o el SHA específico verificado).
   - **Escriba 'DESPLEGAR' para autorizar el despliegue a PC1:** Escriba exactamente `DESPLEGAR`.
5. Haga clic en el botón verde **Run workflow**.
6. El runner autoalojado en PC1 recibirá la instrucción, generará un respaldo de seguridad de PostgreSQL con hash SHA-256, actualizará el código vía `git pull --ff-only`, reconstruirá la imagen de Docker, ejecutará `php spark migrate --all` y comprobará que `http://localhost:8080/login` responda HTTP 200.

---

### Modalidad B: Despliegue Asistido de 1 Clic Directamente en PC1

Esta modalidad es ideal para mantenimiento en terreno o si el runner de GitHub no se encuentra disponible:

1. Inicie sesión en **PC1**.
2. Verifique que el ícono de **Docker Desktop** esté en verde ("Engine running") en la barra de tareas.
3. Abra el explorador de archivos y diríjase a la carpeta del sistema:  
   `C:\Users\...\agricola_erp\scripts\`
4. Haga doble clic sobre el archivo:  
   **`desplegar_produccion_pc1.bat`**
5. La consola ejecutará automáticamente los 7 pasos de seguridad:
   - Verificación de Docker Desktop.
   - Respaldo transaccional `pg_dump` con hash SHA-256 en carpeta `backups/`.
   - `git pull --ff-only origin main`.
   - Reconstrucción de imagen `app` conservando el volumen persistente `erp_pgdata`.
   - Aplicación de migraciones de base de datos (`php spark migrate`).
   - Auditoría de estado de contenedores (`docker compose ps`).
   - Prueba de humo HTTP en `http://localhost:8080/login`.
6. Si todo concluyó correctamente, el script mostrará el mensaje en verde:  
   `¡DESPLIEGUE EN PC1 FINALIZADO CON ÉXITO Y CERO PÉRDIDAS!`
7. Presione ENTER para cerrar la ventana.

---

## 3. Procedimiento de Reversión Inmediata (Rollback)

Si tras un despliegue se identifica una falla crítica funcional o de datos:

1. **Revertir Código Git al Commit Previo:**
   En PC1, consulte el commit previo que el script guardó automáticamente en `writable/pre_deploy_commit.txt`:
   ```powershell
   $prevCommit = Get-Content writable\pre_deploy_commit.txt
   git checkout $prevCommit
   docker compose up -d --build
   ```

2. **Restaurar la Base de Datos:**
   Ejecute el script de restauración segura:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\restaurar_postgresql_seguro.ps1
   ```
   - Seleccione la opción `[1]` (que corresponde al respaldo generado inmediatamente antes del despliegue fallido).
   - Confirme con `SI`.
   - El script verificará la integridad SHA-256 y restaurará el esquema exacto previo al fallo.

3. **Verificar Funcionamiento:**
   Ingrese a `http://localhost:8080/login` e inicie sesión para confirmar que los datos se encuentren en perfecto estado.
