# 🛡️ Guía de Seguridad y Desarrollo Seguro
## ERP Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT: 76.000.000-0)

**Estándar de Referencia:** OWASP Top 10:2021 & OWASP ASVS v4.0.3 (Adaptado a Entorno Agrícola Web)  
**Versión:** 1.0.0  
**Fecha de Aprobación:** 22 de Octubre de 2026  

---

## 1. Controles de Seguridad Implementados

### 1.1. Autenticación y Gestión de Sesiones (OWASP A07:2021)
- **Hash de Contraseñas:** Algoritmo Bcrypt (coste 10/12) y soporte nativo para Argon2id mediante `password_hash()` y `password_verify()`.
- **Cierre por Inactividad (RF-03):** Configuración estricta en `.env` (`session.expiration = 1800`) para forzar la caducidad de la sesión tras 30 minutos sin interacción.
- **Regeneración de ID de Sesión:** Invocación forzada de `session()->regenerate()` tras la autenticación exitosa para prevenir fijación de sesión (Session Fixation).
- **Protección contra Fuerza Bruta y Política de Bloqueo:**
  * Límite estricto de **5 intentos fallidos consecutivos** (`intentos_fallidos >= 5`).
  * Bloqueo temporal automático por exactamente **15 minutos** (`bloqueado_hasta = +15 minutes` con almacenamiento ISO-8601 con offset de zona horaria para compatibilidad total con PostgreSQL).
  * Notificación al usuario con los intentos restantes antes de gatillar el bloqueo.
  * Inserción de retardo deliberado (`usleep(250000)`) en intentos de login fallidos para mitigar ataques automatizados de diccionario.
  * Registro de auditoría con evento `AUTH_LOCK` y reseteo automático a 0 al autenticarse exitosamente o por desbloqueo manual del Administrador Técnico.

### 1.2. Prevención de Inyecciones (OWASP A03:2021)
- **Consultas Parametrizadas:** Todas las consultas SQL en controladores y modelos utilizan el Query Builder de CodeIgniter 4 o sentencias preparadas con placeholders `?` / `:param:`.
- **Driver Seguro PDO / PostgreSQL:** Cero concatenación directa de variables de usuario en sentencias SQL.
- **Tipado Fuerte en Backend:** Forzado de casting estricto `(int)`, `(float)`, `(string)` en parámetros de request antes de invocar operaciones de persistencia o agregación.

### 1.3. Control de Acceso Basado en Roles (RBAC) y CSRF (OWASP A01:2021)
- **Matriz de Control de Acceso Estricta (Segregación de Funciones):**
  * `ADMIN_TECNICO` (admin): Control total sobre infraestructura, parámetros, gestión de usuarios, reseteo de claves, bitácora de auditoría y comandos CLI. Acceso exclusivo para crear, editar y eliminar en `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos`.
  * `GESTOR_OPERATIVO` (julio): Control de cosechadores (crear, editar, eliminar/desactivar), digitalización/scan de lotes en terreno y exportación de nóminas. En `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos` opera en **Modo Consulta** (módulos sujetos a pago).
  * `OPERARIO` (lucia): Personal de terreno restringido a ver, buscar, registrar cosechadores (con clasificación de chofer/furgón en alta asistida), registrar pesajes diarios, acumular kilos automáticamente e imprimir boletas. En `Choferes`, `Cuadrillas`, `Furgones` y `Adelantos` opera en **Modo Consulta**. Bloqueada en edición y borrado de trabajadores.
- **Enforcement en el Backend:** La autorización no depende de ocultar elementos visuales en HTML/JS. El filtro [`RoleFilter.php`](../app/Filters/RoleFilter.php) intercepta cada solicitud HTTP a nivel de enrutador y responde con `403 Forbidden` ante cualquier intento no autorizado.
- **Protección CSRF Activa:** Habilitado el filtro `csrf` nativo de CodeIgniter 4 en `app/Config/Filters.php` para todos los métodos HTTP `POST`.
- **Integridad de Criptografía Frontend (OWASP A02:2021):** Prohibido el uso de generadores pseudo-aleatorios débiles (`Math.random()`) en operaciones de autenticación o cliente. Se exige la API estándar `window.crypto.getRandomValues()` mitigando predicciones criptográficas.
- **Subresource Integrity (SRI - OWASP A08:2021):** Todos los recursos CDN externos (estilos y scripts) deben declarar atributos `integrity` y `crossorigin="anonymous"`, previniendo inyección de código ante compromisos de proveedores CDN.
- **Tokens Randomizados:** Configuración `security.tokenRandomize = true` en `.env` para mitigar ataques basados en compresión (BREACH).
- **Cabeceras HTTP Seguras:** Filtro `secureheaders` aplicado globalmente en todas las respuestas para inyectar `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` y `X-XSS-Protection: 1; mode=block`.

### 1.4. Validación y Sanitización de Entradas (OWASP A04:2021)
- **Validación Oficial de RUT (RN-07):** Todo RUT de trabajador, chofer o mandatario es validado formalmente mediante el algoritmo oficial del Módulo 11 chileno en `TrabajadorModel::validarRutChileno()`.
- **Subida Segura de Archivos (Scan Terreno):**
  - Lista blanca estricta de extensiones (`xlsx`, `csv`, `tsv`, `txt`, `jpg`, `jpeg`, `png`, `webp`, `pdf`).
  - Bloqueo categórico de extensiones ejecutables (`.php`, `.phtml`, `.exe`, `.sh`).
  - Límite estricto de tamaño en 15 MB.
  - Almacenamiento con nombres pseudoaleatorios sanitizados mediante `$archivo->getRandomName()`.

### 1.5. Protección de Datos Personales y Financieros (OWASP A02:2021)
- **Minimización de Exposición:** El hash de contraseña se excluye sistemáticamente (`unset($usuario['password_hash'])`) en todos los retornos de consulta.
- **Inmutabilidad Financiera (ADR-003):** Tarifas de kilo, jornada y transporte se graban estáticamente en `cosecha_registros` al momento del pesaje, evitando alteraciones retroactivas de comprobantes fiscales ya pagados.
- **Trazabilidad Inalterable (ADR-007):** Toda mutación de datos (`INSERT`, `UPDATE`, `DELETE`) en tablas críticas se almacena en `auditoria_logs` con usuario, IP, timestamp y snapshot `JSONB`.

---

## 2. Gestión de Secretos y Configuración de Entornos

| Clave de Configuración | Valor en Desarrollo | Valor en Producción / LAN | Almacenamiento Seguro |
| :--- | :--- | :--- | :--- |
| `CI_ENVIRONMENT` | `development` | `production` | Archivo `.env` (fuera de Git) |
| `app.baseURL` | `http://localhost:8080/` | `http://192.168.1.xxx:8080/` | Archivo `.env` |
| `database.default.password` | Clave local | Clave robusta autogenerada | Archivo `.env` / Docker Secret |
| `security.csrfProtection` | `session` | `session` | Archivo `.env` |
| `session.expiration` | `1800` | `1800` (30 min) | Archivo `.env` |

> [!IMPORTANT]
> El archivo `.env` está expresamente excluido en `.gitignore` para evitar filtraciones accidentales de credenciales en el repositorio. Para nuevos despliegues, copie `env` de ejemplo hacia `.env`.

> [!TIP]
> **Regla de Oro para Túneles (ngrok), Red Local (LAN) y Producción:**
> Nunca escribas `http://localhost:8080` de forma fija dentro del código fuente (ni en enlaces `<a href>`, ni en formularios `<form action>`, ni en redirecciones del backend). Usa siempre rutas que empiecen con una barra diagonal `/` (ej: `/authenticate`, `/dashboard`, `/login`), o resolución dinámica en `App.php`. Así el ERP funcionará idéntico y sin errores en localhost, a través de ngrok y en cualquier servidor en la nube.

---

## 3. Riesgos Residuales y Plan de Tratamiento

1. **Tráfico HTTP sin cifrar en LAN:**
   - *Riesgo:* En la red local de la faena agrícola el tráfico viaja en HTTP plano sobre el puerto 8080.
   - *Mitigación recomendada para fase futura:* Habilitar certificado TLS autofirmado o Let's Encrypt mediante Nginx Reverse Proxy si se requiere acceso remoto seguro o fuera de la oficina.
2. **Backups en Disco Local del Host:**
   - *Riesgo:* Un fallo físico del disco del computador servidor comprometería los volcados de base de datos.
   - *Mitigación recomendada:* Configurar sincronización del directorio de backups hacia almacenamiento externo (disco USB o almacenamiento en la nube).
