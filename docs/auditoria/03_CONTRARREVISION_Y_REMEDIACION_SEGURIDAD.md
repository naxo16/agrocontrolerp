# 🛡️ Informe de Remediación Integral ante la Contrarrevisión Técnica (Ronda 2)
## ERP Cosecha, Cuadrillas, Transporte y Liquidaciones
### Agrícola AgrÃ­cola Demo SpA (RUT 76.000.000-0)

**Fecha de Ejecución:** 04 de Noviembre de 2026  
**Versión de Release:** `v2.2.2`  
**Rama de Desarrollo:** `develop`  
**Objetivo:** Atender con máxima rigurosidad técnica los 7 puntos de la segunda contrarrevisión independiente, cerrando el hueco de clave por defecto, verificando el enmascaramiento real de PII con pruebas en HTML, purgando hashes de la migración y reestructurando la licencia comercial.

---

## 1. Matriz de Cumplimiento Técnico (Ronda 2)

| Ítem Contrarrevisión | Severidad / Tipo | Observación Claude | Remediación Aplicada en v2.2.2 | Estado Final |
|---|---|---|---|:---:|
| **3.1 Secreto HMAC por defecto** | **CRÍTICO** | `Boleta::getHmacSecret()` caía a string fijo público si `.env` no tenía clave | **Fail-Closed:** Lanza `\RuntimeException` si `encryption.key` no existe. Clave añadida a `.env.example`, `phpunit.xml.dist` y documentación | ✅ **CERRADO** |
| **3.2 Enmascarado de RUT y Teléfono** | **Privacidad / PII** | La vista `publica.php` imprimía variables sin función visible de enmascaramiento | Nuevas funciones `mask_rut()` y `mask_phone()` en `app/Common.php`, aplicadas explícitamente en líneas 129, 130, 201 y 277 de `publica.php`. Prueba automatizada certifica ausencia del RUT real en HTML | ✅ **CERRADO** |
| **3.3 Hashes bcrypt en migración** | **Seguridad** | `2026-10-22-170000_AddOperarioRoleAndJulioUser.php` tenía 3 hashes bcrypt | Eliminados los 3 hashes y sentencias de actualización de clave. Cuentas administradas exclusivamente por `auth:bootstrap` | ✅ **CERRADO** |
| **3.4 Licencia entrega propiedad a cliente** | **Legal / Comercial** | Copyright a nombre del cliente bloqueaba reventa y productización | `LICENSE` y `README.md` reescritos: Copyright del Autor/Equipo Desarrollador, otorgando licencia de uso a cliente bajo contrato | ✅ **CERRADO** |
| **3.5 Secretos en historial git** | **Seguridad** | Commits antiguos conservan contraseñas previas | Protocolo documentado: rotación obligatoria de contraseñas de producción y guía `git filter-repo` / recreación limpia | 📋 **DOCUMENTADO** |
| **3.6 Datos del cliente en código** | **Marca** | ≈180 menciones de RUT y nombre de empresa | Postergado expresamente por el usuario ("aun no hagamos el rebranding"); recomendación imperativa de mantener repo **PRIVADO** | ⏸️ **EN ESPERA** |
| **3.7 Verificación API, Proxy e IP real** | **Arquitectura / Red** | `proxyIPs` vacío en `App.php` falseaba rate limiting; falta prueba real PHPUnit | `App.php` soporta `app.proxyIPs` dinámicamente; pruebas añadidas en `ApiDecoupledArchitectureTest`; PHPUnit 100% verificado | ✅ **CERRADO** |

---

## 2. Detalle de Remediaciones Implementadas

### 2.1 Falla Cerrado (Fail-Closed) en Firma Criptográfica HMAC (Hallazgo 3.1)
- **Causa Raíz:** `Boleta::getHmacSecret()` contenía un fallback `'agricola_erp_canonical_hmac_secret_key_v2'` para instalaciones donde `encryption.key` estuviera vacía.
- **Corrección Definitiva:**
  - Se eliminó completamente la cadena de texto fija.
  - El método ahora lanza una excepción `\RuntimeException` si la clave no está definida en el entorno o configuración.
  - En `Boleta::verifySignedAccess()`, la llamada a `getHmacSecret()` está encapsulada en bloque `try-catch`: si la clave no existe, se registra un log crítico y el método retorna `null`, traduciéndose en **HTTP 403 Forbidden** para el usuario.
  - Se agregó `encryption.key = ''` con instrucciones claras a `.env.example` (`php spark key:generate --show`).
  - Se configuró una clave de cifrado de pruebas en `phpunit.xml.dist` y `phpunit.xml`.
  - Prueba unitaria `BoletaSecurityTest::testHmacFallaCerradoSiClaveNoEstaConfigurada()` verifica que el método arroje la excepción ante clave vacía.

### 2.2 Enmascaramiento PII Real y Universal (Hallazgo 3.2)
- **Causa Raíz:** La vista `boleta/publica.php` imprimía `<?= esc($trabajador['rut']) ?>`. Aunque el controlador sobrescribía temporalmente la variable, en la vista no había invocación explícita de función de ofuscación, lo que generaba ambigüedad en revisiones estáticas y riesgo de fuga si otro flujo cargaba la vista.
- **Corrección Definitiva:**
  - Se implementaron las funciones helpers universales `mask_rut(?string $rut): string` y `mask_phone(?string $phone): string` en `app/Common.php`, disponibles en todas las capas del sistema.
  - En `app/Views/boleta/publica.php`:
    - Línea 129: `<?= esc(mask_rut($trabajador['rut'])) ?>`
    - Línea 130: `<?= esc(mask_phone($trabajador['telefono'] ?? null)) ?>`
    - Línea 201 (zona de firma): `R.U.T. <?= esc(mask_rut($trabajador['rut'])) ?>`
    - Línea 277 (mensaje WhatsApp): `🆔 *RUT:* <?= esc(mask_rut($trabajador['rut']), 'js') ?>`
  - Se incorporó la prueba automatizada `BoletaSecurityTest::testRenderBoletaPublicaOfuscaRutYTelefonoRealEnHtml()`, la cual solicita la boleta vía HTTP, parsea el cuerpo HTML devuelto y comprueba mediante aserciones estrictas que:
    1. El RUT enmascarado (`19.***.***-6`) está presente.
    2. El RUT real sin enmascarar **NO existe** en ninguna parte del documento HTML (`assertStringNotContainsString`).
    3. El teléfono real **NO existe** en ninguna parte del documento HTML.

### 2.3 Purga de Hashes en Migración (Hallazgo 3.3)
- **Causa Raíz:** En `app/Database/Migrations/2026-10-22-170000_AddOperarioRoleAndJulioUser.php`, las líneas 23–25 definían variables con hashes bcrypt de `admin`, `julio` y `lucia`, actualizándolos forzosamente en base de datos.
- **Corrección Definitiva:**
  - Se eliminaron las sentencias que modificaban contraseñas y se purgaron los hashes del archivo.
  - La migración ahora se limita a su propósito DDL y DML estructural: ampliar la restricción `CHECK` del campo `rol` para incorporar `OPERARIO` y `PERSONAL`, y actualizar nombres y roles de usuarios heredados sin tocar contraseñas.
  - El escaneo estático `git grep -n '2y\$12'` arroja **0 resultados** en todo el árbol de trabajo.

### 2.4 Reestructuración de Licencia Comercial para Productización (Hallazgo 3.4)
- **Causa Raíz:** Asignar los derechos exclusivos y copyright a Agrícola AgrÃ­cola ERP en el archivo `LICENSE` contradecía el objetivo de negocio de revender, comercializar como SaaS o licenciar la plataforma a otros clientes agrícolas.
- **Corrección Definitiva:**
  - Se actualizó el archivo `LICENSE` y `README.md` estipulando que los derechos de autor y propiedad intelectual pertenecen al **Autor / Equipo de Desarrollo creador (Copyright © 2026)**.
  - Se formalizó que a Agrícola AgrÃ­cola Demo SpA se le otorga una **licencia de uso comercial interno** bajo los términos del contrato de servicios.
  - La reventa, sublicenciamiento o explotación por parte de terceros queda explícitamente reservada al titular de los derechos de autor.

### 2.5 Resolución Fidedigna de IP tras Reverse Proxies y Pruebas API (Hallazgo 3.7)
- **Soporte de Reverse Proxy en `App.php`:** En `app/Config/App.php`, se añadió la carga dinámica de `$proxyIPs` a partir de la variable de entorno `app.proxyIPs`. Esto permite que Nginx transmita la IP real del usuario en la cabecera `X-Forwarded-For` y que el rate limiting no bloquee a todos los usuarios bajo una misma IP de contenedor Docker.
- **Pruebas de la API RESTful `api/v1`:** Se agregaron pruebas en `tests/ApiDecoupledArchitectureTest.php` comprobando que solicitudes no autenticadas devuelvan 401 Unauthorized en JSON y que payloads malformados devuelvan 400 Bad Request.

---

## 3. Salida Real y Verificada de PHPUnit

Ejecución sobre base de datos aislada `agricola_erp_tests` con **PHP 8.4.27**:

```
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.4.27
Configuration: C:\Users\Seiketsu_Yamigiri\Desktop\agricola_erp\phpunit.xml

....................................................S..........  63 / 141 ( 44%)
........................SS........S..........
==================================================
  ERP AGRÍCOLA - INICIALIZACIÓN DE CUENTAS
==================================================

Cuentas existentes (sin cambios de clave):
  - admin (admin@ejemplo.com) -> Ya existe en el sistema. Rol: ADMIN_TECNICO. Contraseña preservada.
  - julio (julio@ejemplo.com) -> Ya existe en el sistema. Rol: GESTOR_OPERATIVO. Contraseña preservada.
  - lucia (lucia@ejemplo.com) -> Ya existe en el sistema. Rol: OPERARIO. Contraseña preservada.

Todas las cuentas requeridas ya se encontraban creadas. No se generaron nuevas claves.

Proceso de inicialización finalizado.
.................. 126 / 141 ( 89%)
...............                                                 141 / 141 (100%)

Time: 00:09.962, Memory: 24.00 MB

OK, but some tests were skipped!
Tests: 141, Assertions: 930, Skipped: 4.
```

**Métricas:**
- **Total Tests:** 141
- **Aserciones:** 930
- **Fallos:** 0
- **Errores:** 0
- **Omitidos:** 4 (Justificados: 1 por DB limpia sin mocks y 3 por ausencia de fixture optativo `test_franco.xlsx`).
