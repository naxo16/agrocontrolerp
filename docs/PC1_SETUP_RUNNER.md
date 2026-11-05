# Guía de Instalación y Configuración del Self-Hosted Runner en PC1

## 1. Arquitectura de Red y Seguridad del Runner

El servidor de producción del ERP **Agrícola AgrÃ­cola Demo SpA** opera en el equipo **PC1**, ubicado en una oficina de campo rural detrás de una conexión a Internet con IP dinámica y NAT (Network Address Translation).

Para permitir despliegues controlados desde GitHub sin comprometer la seguridad de la red agrícola:

1. **Sin Puertos Entrantes Abiertos:**  
   El runner autoalojado de GitHub Actions (**GitHub Self-Hosted Runner**) no actúa como un servidor web; no escucha en ningún puerto local y **no requiere abrir ningún puerto en el router ni en el Firewall de Windows**.
2. **Conexiones Salientes Exclusivas (Long Polling):**  
   El agente runner establece conexiones HTTPS salientes (TCP puerto 443) hacia `api.github.com` mediante Sondeo de Larga Duración (*long polling*), consultando periódicamente si existe algún trabajo de despliegue encolado y aprobado.
3. **Aislamiento de Docker:**  
   El socket y la API de Docker permanecen confinados al entorno local de Windows (`//./pipe/dockerDesktopLinuxEngine`) y **nunca se exponen a Internet**.

---

## 2. Requisitos Previos en PC1

Antes de instalar el runner, verifique en PC1:
- **Sistema Operativo:** Windows 10 Pro / Windows 11 Pro de 64 bits.
- **Docker Desktop:** Instalado y configurado en modo Linux Containers, con inicio automático con Windows ("Start Docker Desktop when you log in").
- **Git para Windows:** Instalado (`git --version` >= 2.40).
- **PowerShell:** PowerShell 5.1 (incluido en Windows) o PowerShell 7 (recomendado).
- **Espacio en Disco:** Mínimo 20 GB libres en la unidad principal.

---

## 3. Instalación Paso a Paso del Runner en PC1

### Paso 1: Obtener el Token de Registro en GitHub
1. Abra el navegador web e inicie sesión en GitHub con una cuenta con privilegios de Administrador en el repositorio:  
   `https://github.com/<ORGANIZACION>/<REPOSITORIO>`
2. Vaya a **Settings** (pestaña superior derecha del repositorio).
3. En el menú lateral izquierdo, seleccione **Actions** -> **Runners**.
4. Haga clic en el botón verde **New runner** -> **New self-hosted runner**.
5. Seleccione como sistema operativo: **Windows**, y arquitectura: **x64**.
6. GitHub le proporcionará una URL y un Token de registro temporal (ej. `AB12CD34EF56...`).

### Paso 2: Crear el directorio del Runner en PC1
Abra **PowerShell** como Administrador en PC1 y ejecute:

```powershell
# Crear directorio dedicado en la raíz
mkdir C:\actions-runner
cd C:\actions-runner

# Descargar el paquete oficial del runner de GitHub (verifique la versión indicada en GitHub)
Invoke-WebRequest -Uri https://github.com/actions/runner/releases/download/v2.321.0/actions-runner-win-x64-2.321.0.zip -OutFile actions-runner.zip

# Descomprimir
Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::ExtractToDirectory("$PWD\actions-runner.zip", "$PWD")
Remove-Item actions-runner.zip
```

### Paso 3: Configurar el Agente Runner
Ejecute el script de configuración proporcionando las etiquetas requeridas:

```powershell
.\config.cmd --url https://github.com/<ORGANIZACION>/<REPOSITORIO> --token <TOKEN_PROPORCIONADO_POR_GITHUB>
```

Durante el asistente interactivo:
1. **Enter the name of the runner group to add to:** Presione ENTER (default).
2. **Enter the name of runner:** Escriba `PC1-agricola_erp-PROD` (o presione ENTER para el nombre del equipo).
3. **Enter any additional labels:** Escriba exactamente:  
   `self-hosted,pc1-production`
4. **Enter name of work folder:** Presione ENTER (default `_work`).

### Paso 4: Instalar y Ejecutar el Runner como Servicio de Windows
Para que el runner se ejecute automáticamente cada vez que se encienda el equipo PC1 (incluso si ningún usuario ha iniciado sesión interactiva):

```powershell
# Instalar el servicio de Windows
.\svc.cmd install

# Iniciar el servicio
.\svc.cmd start

# Comprobar estado del servicio
.\svc.cmd status
```

El servicio aparecerá registrado en Windows como `actions.runner.<ORGANIZACION>-agricola_erp.PC1-agricola_erp-PROD`.

---

## 4. Verificación en GitHub

1. Vuelva a la página de GitHub: `https://github.com/<ORGANIZACION>/<REPOSITORIO>/settings/actions/runners`.
2. Deberá visualizar el runner `PC1-agricola_erp-PROD` con:
   - Estado: **Idle (en verde)**.
   - Etiquetas: `self-hosted`, `pc1-production`, `Windows`, `X64`.

---

## 5. Mantenimiento y Solución de Problemas

### ¿Cómo reiniciar el servicio del runner si pierde conexión?
Abra PowerShell como Administrador en PC1:
```powershell
cd C:\actions-runner
.\svc.cmd stop
.\svc.cmd start
```

### ¿Dónde consultar los registros de ejecución del runner?
Los logs de diagnóstico se almacenan en:
```text
C:\actions-runner\_diag\
```

### ¿Cómo desinstalar el runner en caso de migración de PC1?
```powershell
cd C:\actions-runner
.\svc.cmd stop
.\svc.cmd uninstall
.\config.cmd remove --token <NUEVO_TOKEN_GITHUB>
```
