# Juris Contable — Documentación Completa del Proyecto y Verificación de Correcciones

> **Propósito de este documento:** Servir como guía integral para entender la arquitectura, módulos, base de datos y flujo de **Juris Contable** (`C:\xampp\htdocs\sistema_contable`), junto con el **informe de verificación real** de todas las correcciones y funcionalidades solicitadas.

---

## 1. Arquitectura General del Sistema

- **Patrón:** MVC nativo en **PHP 8+ (strict_types)** con autoloader PSR-4 (`Core\`, `Models\`, `Controllers\`) definido en `public/index.php`.
- **Base de Datos:** MySQL / MariaDB (`juris_contable`) mediante PDO singleton (`Core\Database`), con zona horaria `-04:00` y soporte **Multi-Tenant** (`empresa_id` en todas las tablas operativas).
- **Enrutamiento:** `?c=<controlador>&a=<accion>` resuelto en `public/index.php` mediante `$controllerMap`.
- **Seguridad:**
  - Sesiones HTTPOnly/SameSite (`Core\Session`).
  - Protección CSRF (`Core\Csrf`) en formularios y peticiones Fetch/JSON.
  - Control de acceso por roles (`admin`, `contador`, `asistente`) vía `Controller::requireRole()`.
  - **Auditoría Global Automática** (`Core\AuditLogger`) enganchada en `public/index.php` mediante `register_shutdown_function`.

---

## 2. Estructura de Carpetas y Archivos Clave

| Carpeta / Archivo | Función |
|---|---|
| `public/index.php` | Front controller, autoloader PSR-4, mapa de controladores y hook de `AuditLogger`. |
| `config/app.php` & `config/database.php` | Constantes globales, rutas, helpers (`e()`, `route_url()`, `base_url()`) y conexión PDO. |
| `core/Controller.php` | Controlador base (`render()`, `json()`, `redirect()`, `requireAuth()`, `requireRole()`, `requireCsrf()`). |
| `core/Database.php` | Singleton PDO con auto-aprovisionamiento desde `database/juris_contable.sql` si la BD no existe. |
| `core/Session.php` | Gestión de sesión y contexto Multi-Empresa (`empresa_activa_id`, tasa BCV, período fiscal). |
| `core/Csrf.php` | Generación y validación de tokens CSRF. |
| `core/AuditLogger.php` | Registro automático en `auditoria_logs` de todas las acciones, usuarios, IP y payload sanitizado. |
| `models/` | Lógica de negocio y consultas PDO por módulo (12 modelos). |
| `controllers/` | Controladores HTTP/AJAX por módulo (14 controladores). |
| `views/` | Vistas Tailwind CSS organizadas por módulo + `views/layouts/` (`header.php`, `sidebar.php`, `footer.php`). |
| `database/juris_contable.sql` | Esquema base y datos iniciales (empresas, usuarios, plan de cuentas, conceptos ISLR). |

---

## 3. Mapa de Módulos del Sistema

1. **Escritorio Multi-Tenant (`dashboard`, `empresa`)**
   - Panel fiscal resumen, cambio de empresa activa y actualización de tasa oficial BCV USD.
2. **Contabilidad General (`plan_cuentas`, `contabilidad`, `bancos`, `divisas`)**
   - Plan de Cuentas jerárquico por empresa.
   - Libro Diario y Asientos, Libro Mayor Analítico, Estados Financieros (con impresión limpia).
   - Enlace Bancario, importación de extractos, **Conciliación Bancaria** (cruce automático, borradores/aprobación, historial con carga/impresión/borrado y doble formato de reporte).
   - Relación en Divisas USD.
3. **Tributario SENIAT (`tributario`, `deberes`)**
   - Libros Auxiliares de Compras y Ventas (IVA), Resumen Art. 72 (Forma 30), exportación CSV/Excel e impresión horizontal oficial sin URLs impresas.
   - Retenciones de IVA e ISLR (con emisión, edición de comprobantes existentes y gestión/reinicio de correlativos).
   - Deberes Formales con alertas, gestión de renovaciones y carga de soportes (PDF/imagen).
4. **Laboral LOTTT (`nomina`)**
   - Directorio de Trabajadores, Cálculo de Nómina Quincenal/Mensual, Sábana de Nómina imprimible (`sabanaPrint`), Bono de Alimentación (Cestaticket) y Recibos de Pago LOTTT.
5. **Administración, Seguridad y Ayuda (`usuarios`, `respaldo`, `auditoria`, `manual`)**
   - Gestión de Usuarios y Permisos (`admin`).
   - Respaldo y Restauración SQL de Base de Datos (`admin`).
   - **Auditoría y Bitácora del Sistema** (`admin`) con trazabilidad total y exportación CSV.
   - Manual de Usuario.

---

## 4. Verificación Realizada (Estado Actual Comprobado)

### 4.1 Pruebas Técnicas Ejecutadas

| Prueba Ejecutada | Resultado | Detalle |
|---|---|---|
| **Sintaxis PHP (`php -l`) en todo el proyecto** | ✅ **APROBADO (0 errores)** | **73 archivos `.php`** revisados en `config/`, `core/`, `controllers/`, `models/`, `views/` y `public/`. |
| **Conexión a Base de Datos MySQL** | ✅ **APROBADO (`DB_OK`)** | Conexión PDO exitosa a `juris_contable`. |
| **Instanciación de los 11 Modelos** | ✅ **APROBADO** | `AuditoriaModel`, `BancoModel`, `NominaModel`, `TributarioModel`, `DeberesFormalesModel`, `EmpresaModel`, `UsuarioModel`, `AsientoModel`, `PlanCuentasModel`, `DivisaModel`, `RespaldoModel`. |
| **Existencia de Tablas Críticas** | ✅ **APROBADO** | `empresas` (2), `usuarios` (2), `auditoria_logs` (23 eventos ya registrados), `conciliaciones_bancarias` (1), `configuracion_fiscal` (2). |

---

### 4.2 Checklist de Correcciones y Funcionalidades Solicitadas

1. **Deberes Formales (gestión y no solo fechas de vencimiento)** — ✅ **Aplicado**
   - Gestión de renovaciones, adjunto de soportes (PDF/imagen) y matriz global de cumplimiento.
2. **Eliminación de URLs (`localhost/...`) y textos basura en reportes de impresión** — ✅ **Aplicado**
   - Reglas `@page { margin: 0mm; }` y limpieza visual aplicada en vistas de impresión (Estados Financieros, Cestaticket, Recibos LOTTT, Libros SENIAT, Conciliación Bancaria, Deberes Formales, Sábana de Nómina).
3. **Libros de Compras y Ventas (panel de impresión y columna retención)** — ✅ **Aplicado**
   - `views/tributario/libros_print.php` respeta el parámetro `tab` (`compras` / `ventas`) al abrir desde el panel correspondiente y muestra las ventas sin el warning `Undefined array key "numero_comprobante_retencion_cliente"`.
4. **Retenciones IVA / ISLR (correlativo y edición de comprobantes)** — ✅ **Aplicado**
   - `TributarioController::actualizarRetencionIva()`, `TributarioController::actualizarRetencionIslr()` y gestión/reinicio de correlativos verificados (`METHOD_OK`).
5. **Conciliación Bancaria: doble formato de reporte (Estándar y Excel)** — ✅ **Aplicado**
   - `BancosController::conciliacionPrint()` soporta selección de formato (`estandar` / `excel`).
6. **Conciliación Bancaria: guardar borrador, listado visible y mantener selección** — ✅ **Aplicado**
   - `BancoModel::listarConciliaciones()` (`METHOD_OK`) + tabla **Conciliaciones Guardadas (Borradores y Aprobadas)** en `views/bancos/conciliar.php` + redirección JS conservando `cuenta_id` y `periodo`.
7. **Conciliación Bancaria: borrar borradores y conciliaciones aprobadas** — ✅ **Aplicado**
   - `BancoModel::eliminarConciliacion()` y `BancosController::eliminarConciliacion()` (`METHOD_OK`) habilitados para cualquier registro (`Borrador` o `Conciliada`) con confirmación previa.
8. **Módulo de Auditoría Global (`¿Qué se hizo y quién lo hizo?`)** — ✅ **Aplicado**
   - `Core\AuditLogger`, `Models\AuditoriaModel`, `Controllers\AuditoriaController` (`index`, `exportarCsv`), `views/auditoria/index.php`, ruta en `public/index.php` y enlace en `views/layouts/sidebar.php` verificados y registrando eventos reales en `auditoria_logs`.
9. **Error fatal en Sábana de Nómina (`sabanaPrint`)** — ✅ **Aplicado**
   - `Controllers\NominaController::sabanaPrint()` corregido para invocar `NominaModel::obtenerNominaConDetalles($empresaId, $nominaId)` (`METHOD_OK`).

---

## 5. Notas para Continuar el Desarrollo en Antigravity

- **Usuario administrador y pruebas:** El módulo de **Auditoría del Sistema** (`?c=auditoria&a=index`), **Usuarios y Permisos** y **Respaldo BD** requieren sesión con rol `admin`.
- **Impresión limpia en navegador:** Al imprimir o guardar como PDF desde Chrome/Edge, si en algún equipo volviera a aparecer encabezado/pie del navegador, verificar que la opción *"Encabezados y pies de página"* esté desmarcada o que `@page { margin: 0mm; }` esté activo en la vista `*_print.php`.
- **Respaldo:** Antes de hacer cambios estructurales en BD, usar el módulo **Respaldo Base de Datos** (`?c=respaldo&a=index`).
