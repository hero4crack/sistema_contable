<?php
declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Core\Session;
use Models\BancoModel;
use Models\EmpresaModel;
use Models\PlanCuentasModel;
use Throwable;

/**
 * Controlador del Módulo de Enlace Bancario y Conciliación Bancaria
 */
final class BancosController extends Controller
{
    private function requireEmpresaActiva(): int
    {
        $empresaId    = Session::getEmpresaActivaId();
        $empresaModel = new EmpresaModel();
        $empresa      = $empresaId > 0 ? $empresaModel->obtenerPorId($empresaId) : null;

        if (!$empresa || (int)$empresa['activo'] !== 1) {
            $activas = $empresaModel->listarActivas();
            if (!empty($activas)) {
                $empresa = $empresaModel->obtenerPorId((int)$activas[0]['id']);
                if ($empresa) {
                    Session::setEmpresaActiva($empresa);
                    return (int)$empresa['id'];
                }
            }

            if ($this->isAjax()) {
                $this->json(['ok' => false, 'message' => 'Debe seleccionar una empresa cliente activa.'], 422);
            }
            $this->redirect('empresa', 'index');
        }

        return (int)$empresa['id'];
    }
    public function index(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $bancoModel = new BancoModel();
        $planModel  = new PlanCuentasModel();

        $cuentas          = $bancoModel->listarCuentas($empresaId);
        $cuentasContables = $planModel->listarImputablesPorEmpresa($empresaId);

        $cuentaSelId = (int)($_POST['cuenta_id'] ?? $_GET['cuenta_id'] ?? 0);
        if ($cuentaSelId <= 0 && !empty($cuentas)) {
            $cuentaSelId = (int)$cuentas[0]['id'];
        }

        $cuentaSeleccionada = $cuentaSelId > 0 ? $bancoModel->obtenerCuentaPorId($cuentaSelId, $empresaId) : null;
        $periodoFiltro      = trim((string)($_POST['periodo'] ?? $_GET['periodo'] ?? ''));

        if ($periodoFiltro !== '' && !preg_match('/^\d{4}-\d{2}$/', $periodoFiltro)) {
            $periodoFiltro = '';
        }

        $movimientos = $cuentaSeleccionada
            ? $bancoModel->listarMovimientos($empresaId, (int)$cuentaSeleccionada['id'], $periodoFiltro !== '' ? $periodoFiltro : null)
            : [];

        $this->render('bancos/index', [
            'tituloPagina'       => 'Enlace Bancario | ' . APP_NAME,
            'moduloActivo'       => 'bancos_index',
            'bancosCatalogo'     => BancoModel::BANCOS_VENEZOLANOS,
            'tiposCuenta'        => BancoModel::TIPOS_CUENTA,
            'tiposMovimiento'    => BancoModel::TIPOS_MOVIMIENTO,
            'cuentas'            => $cuentas,
            'cuentaSeleccionada' => $cuentaSeleccionada,
            'movimientos'        => $movimientos,
            'periodoFiltro'      => $periodoFiltro,
            'cuentasContables'   => $cuentasContables,
        ]);
    }

    public function obtenerCuenta(): void
    {
        $this->requireAuth();
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        $id        = (int)($payload['id'] ?? $_POST['id'] ?? 0);

        $bancoModel = new BancoModel();
        $cuenta     = $bancoModel->obtenerCuentaPorId($id, $empresaId);

        if (!$cuenta) {
            $this->json(['ok' => false, 'message' => 'Cuenta bancaria no encontrada.'], 404);
        }

        $this->json(['ok' => true, 'cuenta' => $cuenta]);
    }

    public function guardarCuenta(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $datos     = $this->getJsonInput();
        if (empty($datos)) {
            $datos = $_POST;
        }

        try {
            $bancoModel = new BancoModel();
            $id = $bancoModel->guardarCuenta($empresaId, $datos);
            $this->json([
                'ok'      => true,
                'id'      => $id,
                'message' => !empty($datos['id']) && (int)$datos['id'] > 0
                    ? 'Cuenta bancaria actualizada correctamente.'
                    : 'Cuenta bancaria registrada y enlazada correctamente.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function cambiarEstatusCuenta(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        $id        = (int)($payload['id'] ?? 0);
        $estatus   = (string)($payload['estatus'] ?? 'Activa');

        try {
            $bancoModel = new BancoModel();
            $bancoModel->cambiarEstatusCuenta($id, $empresaId, $estatus);
            $this->json([
                'ok'      => true,
                'message' => 'Estatus de cuenta bancaria actualizado a ' . $estatus . '.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function eliminarCuenta(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        $id        = (int)($payload['id'] ?? $_POST['id'] ?? 0);

        try {
            $bancoModel = new BancoModel();
            $bancoModel->eliminarCuenta($id, $empresaId);
            $this->json([
                'ok'      => true,
                'message' => 'Cuenta bancaria eliminada correctamente.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function registrarMovimiento(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $datos     = $this->getJsonInput();
        if (empty($datos)) {
            $datos = $_POST;
        }

        try {
            $bancoModel = new BancoModel();
            $id = $bancoModel->registrarMovimiento($empresaId, $datos);
            $this->json([
                'ok'      => true,
                'id'      => $id,
                'message' => 'Movimiento bancario registrado y saldo actualizado.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function previsualizarCsv(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $cuentaId  = (int)($_POST['cuenta_bancaria_id'] ?? 0);

        $bancoModel = new BancoModel();
        $cuenta     = $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId);
        if (!$cuenta) {
            $this->json(['ok' => false, 'message' => 'Debe seleccionar una cuenta bancaria válida.'], 422);
        }

        if (empty($_FILES['archivo_csv']) || (int)($_FILES['archivo_csv']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->json(['ok' => false, 'message' => 'Debe adjuntar un archivo .csv válido.'], 422);
        }

        $tmpPath = (string)$_FILES['archivo_csv']['tmp_name'];
        $ext     = strtolower(pathinfo((string)$_FILES['archivo_csv']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv' && $ext !== 'txt') {
            $this->json(['ok' => false, 'message' => 'Solo se admiten archivos CSV (.csv) exportados del banco o Excel.'], 422);
        }

        $contenido = file_get_contents($tmpPath);
        if ($contenido === false || trim($contenido) === '') {
            $this->json(['ok' => false, 'message' => 'El archivo CSV está vacío.'], 422);
        }

        // Eliminar BOM UTF-8 si existe
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido) ?? $contenido;
        $lineas    = preg_split('/\r\n|\r|\n/', trim($contenido)) ?: [];

        if (empty($lineas)) {
            $this->json(['ok' => false, 'message' => 'No se detectaron filas en el archivo CSV.'], 422);
        }

        // Detectar delimitador (; o ,)
        $primeraLinea = $lineas[0];
        $delimitador  = substr_count($primeraLinea, ';') >= substr_count($primeraLinea, ',') ? ';' : ',';

        $filasPreview = [];
        $errores      = 0;

        foreach ($lineas as $idx => $lineaRaw) {
            if (trim($lineaRaw) === '') {
                continue;
            }
            $cols = str_getcsv($lineaRaw, $delimitador);
            if (count($cols) < 4) {
                if ($idx > 0) {
                    $errores++;
                }
                continue;
            }

            // Saltar cabecera si la primera columna dice "Fecha"
            if ($idx === 0 && preg_match('/fecha|date/i', trim((string)$cols[0]))) {
                continue;
            }

            $fechaIso = $this->normalizarFechaCsv((string)$cols[0]);
            $ref      = trim((string)($cols[1] ?? ''));
            $desc     = trim((string)($cols[2] ?? ''));
            $debe     = $this->normalizarMontoCsv((string)($cols[3] ?? '0'));
            $haber    = isset($cols[4]) ? $this->normalizarMontoCsv((string)$cols[4]) : 0.0;

            if ($fechaIso === null || $ref === '' || ($debe <= 0.0 && $haber <= 0.0)) {
                $errores++;
                continue;
            }

            $esDup = $bancoModel->existeMovimientoDuplicado($cuentaId, $fechaIso, $ref, $debe, $haber);

            $filasPreview[] = [
                'fecha_operacion' => $fechaIso,
                'referencia'      => $ref,
                'descripcion'     => $desc !== '' ? $desc : 'Movimiento bancario CSV',
                'monto_debe'      => $debe,
                'monto_haber'     => $haber,
                'duplicado'       => $esDup,
            ];
        }

        if (empty($filasPreview)) {
            $this->json([
                'ok'      => false,
                'message' => 'No se encontraron movimientos válidos. Verifique el formato: Fecha, Referencia, Descripción, Débito (Entrada), Crédito (Salida).',
            ], 422);
        }

        $this->json([
            'ok'      => true,
            'filas'   => $filasPreview,
            'errores' => $errores,
        ]);
    }

    public function confirmarImportacionCsv(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        $cuentaId  = (int)($payload['cuenta_bancaria_id'] ?? 0);
        $filas     = is_array($payload['filas'] ?? null) ? $payload['filas'] : [];

        try {
            $bancoModel = new BancoModel();
            $res        = $bancoModel->importarMovimientosCsv($empresaId, $cuentaId, $filas);
            $this->json([
                'ok'         => true,
                'insertados' => $res['insertados'],
                'duplicados' => $res['duplicados'],
                'message'    => sprintf(
                    'Importación completada: %d movimientos cargados (%d duplicados omitidos).',
                    $res['insertados'],
                    $res['duplicados']
                ),
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function contabilizarMovimiento(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId       = $this->requireEmpresaActiva();
        $usuarioId       = (int)Session::get('usuario_id', 0);
        $payload         = $this->getJsonInput();
        $movimientoId    = (int)($payload['movimiento_id'] ?? 0);
        $contrapartidaId = (int)($payload['contrapartida_id'] ?? 0);
        $concepto        = trim((string)($payload['concepto'] ?? ''));

        try {
            $bancoModel = new BancoModel();
            $asiento    = $bancoModel->contabilizarMovimiento(
                $empresaId,
                $usuarioId,
                $movimientoId,
                $contrapartidaId,
                $concepto
            );
            $this->json([
                'ok'      => true,
                'asiento' => $asiento,
                'message' => 'Asiento contable ' . $asiento['numero_asiento'] . ' generado y enlazado correctamente.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    // =========================================================================
    // MESA DE CONCILIACIÓN BANCARIA
    // =========================================================================

    private function resolverRangoFechas(?array $empresa): array
    {
        $fechaDesde = trim((string)($_POST['fecha_desde'] ?? $_GET['fecha_desde'] ?? ''));
        $fechaHasta = trim((string)($_POST['fecha_hasta'] ?? $_GET['fecha_hasta'] ?? ''));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
            if ($fechaDesde > $fechaHasta) {
                [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
            }
            $periodo = substr($fechaHasta, 0, 7);
            return [
                'periodo'     => $periodo,
                'fecha_desde' => $fechaDesde,
                'fecha_hasta' => $fechaHasta,
            ];
        }

        $periodo = trim((string)($_POST['periodo'] ?? $_GET['periodo'] ?? ($empresa['periodo_fiscal_activo'] ?? date('Y-m'))));
        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            $periodo = date('Y-m');
        }
        $fechaDesde = $periodo . '-01';
        $fechaHasta = date('Y-m-t', strtotime($fechaDesde));

        return [
            'periodo'     => $periodo,
            'fecha_desde' => $fechaDesde,
            'fecha_hasta' => $fechaHasta,
        ];
    }

    public function conciliar(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $empresaModel = new EmpresaModel();
        $empresa      = $empresaModel->obtenerPorId($empresaId);
        $bancoModel   = new BancoModel();

        $cuentas = $bancoModel->listarCuentas($empresaId);
        $cuentaId = (int)($_POST['cuenta_id'] ?? $_GET['cuenta_id'] ?? 0);
        if ($cuentaId <= 0 && !empty($cuentas)) {
            $cuentaId = (int)$cuentas[0]['id'];
        }

        $rango      = $this->resolverRangoFechas($empresa);
        $periodo    = $rango['periodo'];
        $fechaDesde = $rango['fecha_desde'];
        $fechaHasta = $rango['fecha_hasta'];

        $cuentaSeleccionada = $cuentaId > 0 ? $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId) : null;
        $movimientosBanco     = [];
        $movimientosLibro     = [];
        $saldoBanco           = 0.00;
        $saldoAnteriorPeriodo = 0.00;
        $saldoLibros          = 0.00;
        $conciliacionActual   = null;

        if ($cuentaSeleccionada) {
            $fechaAnterior        = date('Y-m-d', strtotime($fechaDesde . ' -1 day'));
            $saldoAnteriorPeriodo = $bancoModel->calcularSaldoBancoAlCorte($empresaId, (int)$cuentaSeleccionada['id'], $fechaAnterior);
            $movimientosBanco     = $bancoModel->listarMovimientos($empresaId, (int)$cuentaSeleccionada['id'], $periodo, $fechaDesde, $fechaHasta);
            $saldoBanco           = $bancoModel->calcularSaldoBancoAlCorte($empresaId, (int)$cuentaSeleccionada['id'], $fechaHasta);
            $librosData           = $bancoModel->obtenerMovimientosLibros(
                $empresaId,
                !empty($cuentaSeleccionada['cuenta_contable_id']) ? (int)$cuentaSeleccionada['cuenta_contable_id'] : null,
                $periodo,
                $fechaDesde,
                $fechaHasta
            );
            $movimientosLibro   = $librosData['movimientos'];
            $saldoLibros        = (float)$librosData['saldo_libros'];
            $conciliacionActual = $bancoModel->obtenerConciliacion($empresaId, (int)$cuentaSeleccionada['id'], $periodo);
        }

        $historialConciliaciones = $bancoModel->listarConciliaciones($empresaId);

        $this->render('bancos/conciliar', [
            'tituloPagina'            => 'Conciliación Bancaria | ' . APP_NAME,
            'moduloActivo'            => 'bancos_conciliar',
            'cuentas'                 => $cuentas,
            'cuentaSeleccionada'      => $cuentaSeleccionada,
            'periodo'                 => $periodo,
            'fechaDesde'              => $fechaDesde,
            'fechaHasta'              => $fechaHasta,
            'saldoAnteriorPeriodo'    => $saldoAnteriorPeriodo,
            'movimientosBanco'        => $movimientosBanco,
            'movimientosLibro'        => $movimientosLibro,
            'saldoBanco'              => $saldoBanco,
            'saldoLibros'             => $saldoLibros,
            'conciliacionActual'      => $conciliacionActual,
            'historialConciliaciones' => $historialConciliaciones,
            'tiposMovimiento'         => BancoModel::TIPOS_MOVIMIENTO,
        ]);
    }

    public function toggleConciliado(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId    = $this->requireEmpresaActiva();
        $payload      = $this->getJsonInput();
        $movimientoId = (int)($payload['movimiento_id'] ?? 0);
        $conciliado   = (int)($payload['conciliado'] ?? 0);

        $bancoModel = new BancoModel();
        $bancoModel->toggleConciliadoMovimiento($empresaId, $movimientoId, $conciliado);

        $this->json(['ok' => true]);
    }

    public function autoConciliar(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        $cuentaId   = (int)($payload['cuenta_bancaria_id'] ?? 0);
        $periodo    = trim((string)($payload['periodo'] ?? ''));
        $fechaDesde = trim((string)($payload['fecha_desde'] ?? '')) ?: null;
        $fechaHasta = trim((string)($payload['fecha_hasta'] ?? '')) ?: null;

        try {
            $bancoModel   = new BancoModel();
            $conciliados  = $bancoModel->autoConciliar($empresaId, $cuentaId, $periodo, $fechaDesde, $fechaHasta);
            $this->json([
                'ok'          => true,
                'conciliados' => $conciliados,
                'message'     => $conciliados > 0
                    ? "Cruce automático exitoso: {$conciliados} partidas marcadas como conciliadas."
                    : 'No se detectaron nuevas coincidencias automáticas pendientes en este período.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function guardarConciliacion(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        if (empty($payload)) {
            $payload = $_POST;
        }

        try {
            $bancoModel = new BancoModel();
            $id         = $bancoModel->guardarConciliacion($empresaId, $payload);
            $estatus    = (string)($payload['estatus'] ?? 'Borrador');
            $this->json([
                'ok'      => true,
                'id'      => $id,
                'message' => $estatus === 'Conciliada'
                    ? 'Conciliación Bancaria cerrada y archivada con Diferencia = 0,00.'
                    : 'Borrador de Conciliación Bancaria guardado correctamente.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function eliminarConciliacion(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        if (empty($payload)) {
            $payload = $_POST;
        }

        try {
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Identificador de borrador inválido.');
            }
            $bancoModel = new BancoModel();
            $bancoModel->eliminarConciliacion($empresaId, $id);
            $this->json([
                'ok'      => true,
                'message' => 'Conciliación bancaria eliminada correctamente.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function conciliacionPrint(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $empresaModel = new EmpresaModel();
        $empresa      = $empresaModel->obtenerPorId($empresaId);
        $bancoModel   = new BancoModel();

        $cuentaId   = (int)($_GET['cuenta_id'] ?? $_POST['cuenta_id'] ?? 0);
        $rango      = $this->resolverRangoFechas($empresa);
        $periodo    = $rango['periodo'];
        $fechaDesde = $rango['fecha_desde'];
        $fechaHasta = $rango['fecha_hasta'];
        $formato    = (string)($_GET['formato'] ?? 'estandar');
        if (!in_array($formato, ['estandar', 'excel'], true)) {
            $formato = 'estandar';
        }

        $cuenta = $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId);
        if (!$cuenta) {
            http_response_code(404);
            exit('Cuenta bancaria no encontrada.');
        }

        $fechaAnterior        = date('Y-m-d', strtotime($fechaDesde . ' -1 day'));
        $saldoAnteriorPeriodo = $bancoModel->calcularSaldoBancoAlCorte($empresaId, $cuentaId, $fechaAnterior);

        $movimientosBanco   = $bancoModel->listarMovimientos($empresaId, $cuentaId, $periodo, $fechaDesde, $fechaHasta);
        $saldoBanco         = $bancoModel->calcularSaldoBancoAlCorte($empresaId, $cuentaId, $fechaHasta);
        $librosData         = $bancoModel->obtenerMovimientosLibros(
            $empresaId,
            !empty($cuenta['cuenta_contable_id']) ? (int)$cuenta['cuenta_contable_id'] : null,
            $periodo,
            $fechaDesde,
            $fechaHasta
        );
        $conciliacion = $bancoModel->obtenerConciliacion($empresaId, $cuentaId, $periodo);

        $this->render('bancos/conciliacion_print', [
            'empresa'              => $empresa,
            'empresaActiva'        => $empresa,
            'cuenta'               => $cuenta,
            'periodo'              => $periodo,
            'fechaDesde'           => $fechaDesde,
            'fechaHasta'           => $fechaHasta,
            'formato'              => $formato,
            'saldoAnteriorPeriodo' => $saldoAnteriorPeriodo,
            'movimientosBanco'     => $movimientosBanco,
            'movimientosLibro'     => $librosData['movimientos'],
            'saldoBanco'           => $conciliacion ? (float)$conciliacion['saldo_segun_banco'] : $saldoBanco,
            'saldoLibros'          => $conciliacion ? (float)$conciliacion['saldo_segun_libros'] : (float)$librosData['saldo_libros'],
            'conciliacion'         => $conciliacion,
        ], false);
    }

    public function conciliacionCsv(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $empresaModel = new EmpresaModel();
        $empresa      = $empresaModel->obtenerPorId($empresaId);
        $bancoModel   = new BancoModel();

        $cuentaId   = (int)($_GET['cuenta_id'] ?? 0);
        $rango      = $this->resolverRangoFechas($empresa);
        $periodo    = $rango['periodo'];
        $fechaDesde = $rango['fecha_desde'];
        $fechaHasta = $rango['fecha_hasta'];

        $cuenta = $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId);
        if (!$cuenta) {
            http_response_code(404);
            exit('Cuenta bancaria no encontrada.');
        }

        $fechaAnterior        = date('Y-m-d', strtotime($fechaDesde . ' -1 day'));
        $saldoAnteriorPeriodo = $bancoModel->calcularSaldoBancoAlCorte($empresaId, $cuentaId, $fechaAnterior);
        $movimientosBanco     = array_reverse($bancoModel->listarMovimientos($empresaId, $cuentaId, $periodo, $fechaDesde, $fechaHasta));
        $saldoBancoCalc       = $bancoModel->calcularSaldoBancoAlCorte($empresaId, $cuentaId, $fechaHasta);
        $librosData           = $bancoModel->obtenerMovimientosLibros(
            $empresaId,
            !empty($cuenta['cuenta_contable_id']) ? (int)$cuenta['cuenta_contable_id'] : null,
            $periodo,
            $fechaDesde,
            $fechaHasta
        );
        $conciliacion = $bancoModel->obtenerConciliacion($empresaId, $cuentaId, $periodo);

        $saldoBancoFinal  = $conciliacion ? (float)$conciliacion['saldo_segun_banco'] : $saldoBancoCalc;
        $saldoLibrosFinal = $conciliacion ? (float)$conciliacion['saldo_segun_libros'] : (float)$librosData['saldo_libros'];
        $depTrans         = (float)($conciliacion['depositos_en_transito'] ?? 0);
        $cheqTrans        = (float)($conciliacion['cheques_en_transito'] ?? 0);
        $transito         = round($depTrans - $cheqTrans, 2);

        $fechaCierreMes = date('d/m/Y', strtotime($fechaHasta));
        $fechaCierreAnt = date('d/m/Y', strtotime($fechaAnterior));

        $bancoTitulo = mb_strtoupper(trim((string)($cuenta['banco_nombre'] ?? '')));
        if ($bancoTitulo !== '' && !str_starts_with($bancoTitulo, 'BANCO')) {
            $bancoTitulo = 'BANCO ' . $bancoTitulo;
        }

        $nombreArchivo = 'conciliacion_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$cuenta['banco_nombre']) . "_{$periodo}.csv";

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [(string)($empresa['razon_social'] ?? ''), '', '', '', '', '', ''], ';');
        fputcsv($out, ['RIF: ' . (string)($empresa['rif'] ?? ''), '', '', '', '', '', ''], ';');
        fputcsv($out, [$bancoTitulo, '', '', '', '', '', ''], ';');
        fputcsv($out, ['Conciliacion ', '', '', '', '', '', ''], ';');
        fputcsv($out, ['AL ' . $fechaCierreMes, '', '', '', '', '', ''], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['Nroº', 'Fecha', 'REF.', 'Descripcion', 'Debe', 'Haber', 'Saldo'], ';');

        $saldoCorrido = (float)$saldoAnteriorPeriodo;
        fputcsv($out, ['-', '', '', 'Saldo al ' . $fechaCierreAnt, '0,00', '0,00', number_format($saldoCorrido, 2, ',', '')], ';');

        foreach ($movimientosBanco as $idx => $m) {
            $debe  = (float)$m['monto_debe'];
            $haber = (float)$m['monto_haber'];
            $saldoCorrido = round($saldoCorrido + $debe - $haber, 2);

            fputcsv($out, [
                $idx + 1,
                date('d/m/Y', strtotime((string)$m['fecha_operacion'])),
                (string)($m['referencia'] ?? ''),
                (string)($m['descripcion'] ?? ''),
                number_format($debe, 2, ',', ''),
                number_format($haber, 2, ',', ''),
                number_format($saldoCorrido, 2, ',', ''),
            ], ';');
        }

        fputcsv($out, ['', '', '', '', '', '', number_format($saldoCorrido, 2, ',', '')], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['', '', '', '', number_format($saldoLibrosFinal, 2, ',', ''), 'Libro Banco', ''], ';');
        fputcsv($out, ['', '', '', '', number_format($saldoBancoFinal, 2, ',', ''), 'Banco', ''], ';');
        fputcsv($out, ['', '', '', '', number_format($transito, 2, ',', ''), 'Transito', ''], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['Elaborado Por: ', '', '', '', 'Revisado y Aprobado: ', '', ''], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['', '', '', '', '', '', ''], ';');
        fputcsv($out, ['', '', 'Contabilizado Por : ', '', '', '', ''], ';');

        fclose($out);
        exit;
    }

    public function conciliacionExcel(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $empresaModel = new EmpresaModel();
        $empresa      = $empresaModel->obtenerPorId($empresaId);
        $bancoModel   = new BancoModel();

        $cuentaId   = (int)($_GET['cuenta_id'] ?? 0);
        $rango      = $this->resolverRangoFechas($empresa);
        $periodo    = $rango['periodo'];
        $fechaDesde = $rango['fecha_desde'];
        $fechaHasta = $rango['fecha_hasta'];

        $cuenta = $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId);
        if (!$cuenta) {
            http_response_code(404);
            exit('Cuenta bancaria no encontrada.');
        }

        $fechaAnterior        = date('Y-m-d', strtotime($fechaDesde . ' -1 day'));
        $saldoAnteriorPeriodo = $bancoModel->calcularSaldoBancoAlCorte($empresaId, $cuentaId, $fechaAnterior);
        $movimientosBanco     = array_reverse($bancoModel->listarMovimientos($empresaId, $cuentaId, $periodo, $fechaDesde, $fechaHasta));
        $saldoBancoCalc       = $bancoModel->calcularSaldoBancoAlCorte($empresaId, $cuentaId, $fechaHasta);
        $librosData           = $bancoModel->obtenerMovimientosLibros(
            $empresaId,
            !empty($cuenta['cuenta_contable_id']) ? (int)$cuenta['cuenta_contable_id'] : null,
            $periodo,
            $fechaDesde,
            $fechaHasta
        );
        $conciliacion = $bancoModel->obtenerConciliacion($empresaId, $cuentaId, $periodo);

        $saldoBancoFinal  = $conciliacion ? (float)$conciliacion['saldo_segun_banco'] : $saldoBancoCalc;
        $saldoLibrosFinal = $conciliacion ? (float)$conciliacion['saldo_segun_libros'] : (float)$librosData['saldo_libros'];
        $depTrans         = (float)($conciliacion['depositos_en_transito'] ?? 0);
        $cheqTrans        = (float)($conciliacion['cheques_en_transito'] ?? 0);
        $transito         = round($depTrans - $cheqTrans, 2);

        $fechaCierreMes = date('d/m/Y', strtotime($fechaHasta));
        $fechaCierreAnt = date('d/m/Y', strtotime($fechaAnterior));

        $bancoTitulo = mb_strtoupper(trim((string)($cuenta['banco_nombre'] ?? '')));
        if ($bancoTitulo !== '' && !str_starts_with($bancoTitulo, 'BANCO')) {
            $bancoTitulo = 'BANCO ' . $bancoTitulo;
        }

        $nombreArchivo = 'conciliacion_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$cuenta['banco_nombre']) . "_{$periodo}.xlsx";

        $rows = [];
        $rows[] = [['v' => (string)($empresa['razon_social'] ?? ''), 's' => 1, 't' => 's']];
        $rows[] = [['v' => 'RIF: ' . (string)($empresa['rif'] ?? ''), 's' => 1, 't' => 's']];
        $rows[] = [['v' => $bancoTitulo, 's' => 1, 't' => 's']];
        $rows[] = [['v' => 'Conciliacion', 's' => 1, 't' => 's']];
        $rows[] = [['v' => 'AL ' . $fechaCierreMes, 's' => 1, 't' => 's']];
        $rows[] = [];
        $rows[] = [
            ['v' => 'Nroº', 's' => 3, 't' => 's'],
            ['v' => 'Fecha', 's' => 3, 't' => 's'],
            ['v' => 'REF.', 's' => 3, 't' => 's'],
            ['v' => 'Descripcion', 's' => 3, 't' => 's'],
            ['v' => 'Debe', 's' => 3, 't' => 's'],
            ['v' => 'Haber', 's' => 3, 't' => 's'],
            ['v' => 'Saldo', 's' => 3, 't' => 's'],
        ];

        $saldoCorrido = (float)$saldoAnteriorPeriodo;
        $rows[] = [
            ['v' => '-', 's' => 5, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => 'Saldo al ' . $fechaCierreAnt, 's' => 4, 't' => 's'],
            ['v' => 0, 's' => 6, 't' => 'n'],
            ['v' => 0, 's' => 6, 't' => 'n'],
            ['v' => round($saldoCorrido, 2), 's' => 7, 't' => 'n'],
        ];

        foreach ($movimientosBanco as $idx => $m) {
            $debe  = (float)$m['monto_debe'];
            $haber = (float)$m['monto_haber'];
            $saldoCorrido = round($saldoCorrido + $debe - $haber, 2);

            $rows[] = [
                ['v' => $idx + 1, 's' => 5, 't' => 'n'],
                ['v' => date('d/m/Y', strtotime((string)$m['fecha_operacion'])), 's' => 5, 't' => 's'],
                ['v' => (string)($m['referencia'] ?? ''), 's' => 4, 't' => 's'],
                ['v' => (string)($m['descripcion'] ?? ''), 's' => 4, 't' => 's'],
                ['v' => round($debe, 2), 's' => 6, 't' => 'n'],
                ['v' => round($haber, 2), 's' => 6, 't' => 'n'],
                ['v' => round($saldoCorrido, 2), 's' => 7, 't' => 'n'],
            ];
        }

        $rows[] = [
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => 'Saldo Final:', 's' => 9, 't' => 's'],
            ['v' => round($saldoCorrido, 2), 's' => 8, 't' => 'n'],
        ];

        $rows[] = [];
        $rows[] = [];
        $rows[] = [null, null, null, null, ['v' => round($saldoLibrosFinal, 2), 's' => 7, 't' => 'n'], ['v' => 'Libro Banco', 's' => 17, 't' => 's']];
        $rows[] = [null, null, null, null, ['v' => round($saldoBancoFinal, 2), 's' => 7, 't' => 'n'], ['v' => 'Banco', 's' => 17, 't' => 's']];
        $rows[] = [null, null, null, null, ['v' => round($transito, 2), 's' => 7, 't' => 'n'], ['v' => 'Transito', 's' => 17, 't' => 's']];
        $rows[] = [];
        $rows[] = [];
        $rows[] = [
            ['v' => 'Elaborado Por:', 's' => 10, 't' => 's'],
            ['v' => '', 's' => 10, 't' => 's'],
            ['v' => '', 's' => 10, 't' => 's'],
            null,
            ['v' => 'Revisado y Aprobado:', 's' => 10, 't' => 's'],
            ['v' => '', 's' => 10, 't' => 's'],
            ['v' => '', 's' => 10, 't' => 's'],
        ];
        $rows[] = [];
        $rows[] = [];
        $rows[] = [
            null,
            null,
            ['v' => 'Contabilizado Por :', 's' => 11, 't' => 's'],
            ['v' => '', 's' => 11, 't' => 's'],
            ['v' => '', 's' => 11, 't' => 's'],
        ];

        $firma1Row = count($rows) - 3;
        $firma2Row = count($rows);
        $merges = [
            'A1:G1', 'A2:G2', 'A3:G3', 'A4:G4', 'A5:G5',
            "A{$firma1Row}:C{$firma1Row}",
            "E{$firma1Row}:G{$firma1Row}",
            "C{$firma2Row}:E{$firma2Row}",
        ];

        $xlsx = \Core\SimpleXlsx::build('Conciliacion', [7, 13, 15, 38, 15, 15, 16], $rows, $merges);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($xlsx));
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $xlsx;
        exit;
    }

    private function normalizarFechaCsv(string $raw): ?string
    {
        $raw = trim($raw);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
            return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $raw : null;
        }
        if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/', $raw, $m)) {
            return checkdate((int)$m[2], (int)$m[1], (int)$m[3]) ? "{$m[3]}-{$m[2]}-{$m[1]}" : null;
        }
        return null;
    }

    private function normalizarMontoCsv(string $raw): float
    {
        $limpio = preg_replace('/[^\d,.\-]/', '', trim($raw)) ?? '0';
        if ($limpio === '' || $limpio === '-') {
            return 0.0;
        }
        // Si contiene coma y punto, asumir formato europeo/venezolano (1.234,56) si la coma está al final
        if (str_contains($limpio, ',') && str_contains($limpio, '.')) {
            if (strrpos($limpio, ',') > strrpos($limpio, '.')) {
                $limpio = str_replace('.', '', $limpio);
                $limpio = str_replace(',', '.', $limpio);
            } else {
                $limpio = str_replace(',', '', $limpio);
            }
        } elseif (str_contains($limpio, ',')) {
            $limpio = str_replace(',', '.', $limpio);
        }
        return round(abs((float)$limpio), 2);
    }

    // =========================================================================
    // CONCILIACIÓN BANCARIA ADMINISTRATIVA (LIBRO BANCO POR CLIENTE)
    // =========================================================================

    public function conciliarAdmin(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $empresaModel = new EmpresaModel();
        $empresa      = $empresaModel->obtenerPorId($empresaId);
        $bancoModel   = new BancoModel();

        $cuentas  = $bancoModel->listarCuentas($empresaId);
        $cuentaId = (int)($_POST['cuenta_id'] ?? $_GET['cuenta_id'] ?? 0);
        if ($cuentaId <= 0 && !empty($cuentas)) {
            $cuentaId = (int)$cuentas[0]['id'];
        }

        $rango      = $this->resolverRangoFechas($empresa);
        $periodo    = $rango['periodo'];
        $fechaDesde = $rango['fecha_desde'];
        $fechaHasta = $rango['fecha_hasta'];

        $cuentaSeleccionada = $cuentaId > 0 ? $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId) : null;
        $saldoInicial       = 0.00;
        $movimientosAdmin   = [];

        if ($cuentaSeleccionada) {
            $saldoInicial     = $bancoModel->obtenerSaldoInicialAdmin($empresaId, (int)$cuentaSeleccionada['id'], $periodo);
            $movimientosAdmin = $bancoModel->listarMovimientosAdmin($empresaId, (int)$cuentaSeleccionada['id'], $periodo, $fechaDesde, $fechaHasta);
        }

        $this->render('bancos/conciliar_admin', [
            'tituloPagina'       => 'Conciliación Bancaria Administrativa | ' . APP_NAME,
            'moduloActivo'       => 'bancos_conciliar_admin',
            'cuentas'            => $cuentas,
            'cuentaSeleccionada' => $cuentaSeleccionada,
            'periodo'            => $periodo,
            'fechaDesde'         => $fechaDesde,
            'fechaHasta'         => $fechaHasta,
            'saldoInicial'       => $saldoInicial,
            'movimientosAdmin'   => $movimientosAdmin,
        ]);
    }

    public function guardarSaldoInicialAdmin(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        if (empty($payload)) {
            $payload = $_POST;
        }

        try {
            $bancoModel = new BancoModel();
            $bancoModel->guardarSaldoInicialAdmin(
                $empresaId,
                (int)($payload['cuenta_bancaria_id'] ?? 0),
                trim((string)($payload['periodo'] ?? '')),
                (float)($payload['saldo_inicial'] ?? 0)
            );
            $this->json(['ok' => true, 'message' => 'Saldo inicial actualizado correctamente.']);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function agregarMovimientoAdmin(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        if (empty($payload)) {
            $payload = $_POST;
        }

        try {
            $bancoModel = new BancoModel();
            $id = $bancoModel->agregarMovimientoAdmin($empresaId, $payload);
            $this->json(['ok' => true, 'id' => $id, 'message' => 'Movimiento administrativo registrado.']);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function eliminarMovimientoAdmin(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = $this->requireEmpresaActiva();
        $payload   = $this->getJsonInput();
        if (empty($payload)) {
            $payload = $_POST;
        }

        try {
            $id = (int)($payload['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Movimiento inválido.');
            }
            $bancoModel = new BancoModel();
            $bancoModel->eliminarMovimientoAdmin($empresaId, $id);
            $this->json(['ok' => true, 'message' => 'Movimiento eliminado.']);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function conciliacionAdminPrint(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $empresaModel = new EmpresaModel();
        $empresa      = $empresaModel->obtenerPorId($empresaId);
        $bancoModel   = new BancoModel();

        $cuentaId   = (int)($_GET['cuenta_id'] ?? 0);
        $rango      = $this->resolverRangoFechas($empresa);
        $periodo    = $rango['periodo'];
        $fechaDesde = $rango['fecha_desde'];
        $fechaHasta = $rango['fecha_hasta'];

        $cuenta = $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId);
        if (!$cuenta) {
            http_response_code(404);
            exit('Cuenta bancaria no encontrada.');
        }

        $saldoInicial     = $bancoModel->obtenerSaldoInicialAdmin($empresaId, $cuentaId, $periodo);
        $movimientosAdmin = $bancoModel->listarMovimientosAdmin($empresaId, $cuentaId, $periodo, $fechaDesde, $fechaHasta);

        $this->render('bancos/conciliacion_admin_print', [
            'empresa'          => $empresa,
            'empresaActiva'    => $empresa,
            'cuenta'           => $cuenta,
            'periodo'          => $periodo,
            'fechaDesde'       => $fechaDesde,
            'fechaHasta'       => $fechaHasta,
            'saldoInicial'     => $saldoInicial,
            'movimientosAdmin' => $movimientosAdmin,
        ], false);
    }

    public function conciliacionAdminExcel(): void
    {
        $this->requireAuth();
        $empresaId = $this->requireEmpresaActiva();

        $empresaModel = new EmpresaModel();
        $empresa      = $empresaModel->obtenerPorId($empresaId);
        $bancoModel   = new BancoModel();

        $cuentaId   = (int)($_GET['cuenta_id'] ?? 0);
        $rango      = $this->resolverRangoFechas($empresa);
        $periodo    = $rango['periodo'];
        $fechaDesde = $rango['fecha_desde'];
        $fechaHasta = $rango['fecha_hasta'];

        $cuenta = $bancoModel->obtenerCuentaPorId($cuentaId, $empresaId);
        if (!$cuenta) {
            http_response_code(404);
            exit('Cuenta bancaria no encontrada.');
        }

        $saldoInicial     = $bancoModel->obtenerSaldoInicialAdmin($empresaId, $cuentaId, $periodo);
        $movimientosAdmin = $bancoModel->listarMovimientosAdmin($empresaId, $cuentaId, $periodo, $fechaDesde, $fechaHasta);

        $meses = [
            '01' => 'ENERO', '02' => 'FEBRERO', '03' => 'MARZO', '04' => 'ABRIL',
            '05' => 'MAYO', '06' => 'JUNIO', '07' => 'JULIO', '08' => 'AGOSTO',
            '09' => 'SEPTIEMBRE', '10' => 'OCTUBRE', '11' => 'NOVIEMBRE', '12' => 'DICIEMBRE',
        ];
        [$anio, $mesNum] = explode('-', $periodo);
        $mesTexto = ($meses[$mesNum] ?? $mesNum) . ' ' . $anio;

        $bancoTitulo = (string)($cuenta['banco_nombre'] ?? '');
        if ($bancoTitulo !== '' && stripos($bancoTitulo, 'banco') === false) {
            $bancoTitulo = 'Banco ' . $bancoTitulo;
        }

        $rows = [];
        $rows[] = [['v' => mb_strtoupper((string)($empresa['razon_social'] ?? '')), 's' => 1, 't' => 's']];
        $rows[] = [['v' => 'RIF: ' . (string)($empresa['rif'] ?? ''), 's' => 1, 't' => 's']];
        $rows[] = [['v' => 'Libro ' . $bancoTitulo, 's' => 1, 't' => 's']];
        $rows[] = [['v' => $mesTexto, 's' => 1, 't' => 's']];
        $rows[] = [
            ['v' => 'Fecha', 's' => 3, 't' => 's'],
            ['v' => 'Cliente', 's' => 3, 't' => 's'],
            ['v' => 'Concepto', 's' => 3, 't' => 's'],
            ['v' => 'Honorarios', 's' => 3, 't' => 's'],
            ['v' => 'Pagos a Terceros', 's' => 3, 't' => 's'],
            ['v' => 'Gasto Tercero Por Pagar', 's' => 3, 't' => 's'],
            ['v' => 'Debe (Ingreso)', 's' => 3, 't' => 's'],
            ['v' => 'Haber (Egreso)', 's' => 3, 't' => 's'],
            ['v' => 'Saldo (Empresa)', 's' => 3, 't' => 's'],
        ];

        $saldoCorrido = (float)$saldoInicial;
        $rows[] = [
            ['v' => '01/' . $mesNum . '/' . $anio, 's' => 5, 't' => 's'],
            ['v' => 'Saldo INICIAL', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => 'Tranf', 's' => 5, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 6, 't' => 's'],
            ['v' => '', 's' => 6, 't' => 's'],
            ['v' => round($saldoCorrido, 2), 's' => 7, 't' => 'n'],
        ];

        $totHon = 0.0;
        $totPagTerc = 0.0;
        $totPorPag = 0.0;
        $totDebe = 0.0;
        $totHaber = 0.0;

        foreach ($movimientosAdmin as $m) {
            $hon   = (float)$m['honorarios'];
            $pTerc = (float)$m['pagos_tercero'];
            $pPag  = (float)$m['gasto_tercero_por_pagar'];
            $debe  = (float)$m['debe'];
            $haber = (float)$m['haber'];

            $totHon     = round($totHon + $hon, 2);
            $totPagTerc = round($totPagTerc + $pTerc, 2);
            $totPorPag  = round($totPorPag + $pPag, 2);
            $totDebe    = round($totDebe + $debe, 2);
            $totHaber   = round($totHaber + $haber, 2);
            $saldoCorrido = round($saldoCorrido + $debe - $haber, 2);

            $rows[] = [
                ['v' => !empty($m['fecha']) ? date('d/m/Y', strtotime((string)$m['fecha'])) : '', 's' => 5, 't' => 's'],
                ['v' => (string)($m['cliente'] ?? ''), 's' => 4, 't' => 's'],
                ['v' => (string)($m['concepto'] ?? ''), 's' => 4, 't' => 's'],
                ['v' => $hon != 0.0 ? round($hon, 2) : '', 's' => 6, 't' => $hon != 0.0 ? 'n' : 's'],
                ['v' => $pTerc != 0.0 ? round($pTerc, 2) : '', 's' => 6, 't' => $pTerc != 0.0 ? 'n' : 's'],
                ['v' => $pPag != 0.0 ? round($pPag, 2) : '', 's' => 6, 't' => $pPag != 0.0 ? 'n' : 's'],
                ['v' => $debe != 0.0 ? round($debe, 2) : '', 's' => 6, 't' => $debe != 0.0 ? 'n' : 's'],
                ['v' => $haber != 0.0 ? round($haber, 2) : '', 's' => 6, 't' => $haber != 0.0 ? 'n' : 's'],
                ['v' => round($saldoCorrido, 2), 's' => 7, 't' => 'n'],
            ];
        }

        $rows[] = [
            ['v' => 'TOTAL CONCILIADOS', 's' => 9, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => '', 's' => 4, 't' => 's'],
            ['v' => round($totHon, 2), 's' => 8, 't' => 'n'],
            ['v' => round($totPagTerc, 2), 's' => 8, 't' => 'n'],
            ['v' => round($totPorPag, 2), 's' => 8, 't' => 'n'],
            ['v' => round($totDebe, 2), 's' => 8, 't' => 'n'],
            ['v' => round($totHaber, 2), 's' => 8, 't' => 'n'],
            ['v' => round($saldoCorrido, 2), 's' => 8, 't' => 'n'],
        ];

        $saldoDisponible = round($saldoInicial + $totDebe - $totHaber, 2);
        $diferenciaFavor = round($saldoDisponible - $totPorPag, 2);

        $rows[] = [];
        $rows[] = [null, ['v' => 'Observacion', 's' => 1, 't' => 's']];
        $rows[] = [null, null, ['v' => 'Saldo Inicial', 's' => 1, 't' => 's'], null, ['v' => round($saldoInicial, 2), 's' => 16, 't' => 'n']];
        $rows[] = [null, null, ['v' => 'Deposito Recibidos', 's' => 1, 't' => 's'], null, ['v' => round($totDebe, 2), 's' => 16, 't' => 'n']];
        $rows[] = [null, null, ['v' => 'Gastos a tercero realizado', 's' => 1, 't' => 's'], null, ['v' => round($totHaber, 2), 's' => 16, 't' => 'n']];
        $rows[] = [null, null, ['v' => 'Saldo Disponible', 's' => 1, 't' => 's'], null, ['v' => $saldoDisponible, 's' => 13, 't' => 'n']];
        $rows[] = [null, null, ['v' => 'GASTO TERCERO POR PAGAR', 's' => 1, 't' => 's'], null, ['v' => round($totPorPag, 2), 's' => 16, 't' => 'n']];
        $rows[] = [null, null, ['v' => 'Diferencia a Favor de ' . (string)($empresa['razon_social'] ?? 'Empresa'), 's' => 1, 't' => 's'], null, ['v' => $diferenciaFavor, 's' => 14, 't' => 'n']];

        $merges = ['A1:I1', 'A2:I2', 'A3:I3', 'A4:I4'];
        $xlsx   = \Core\SimpleXlsx::build('Libro Banco Admin', [12, 22, 38, 15, 16, 20, 15, 15, 16], $rows, $merges);

        $nombreArchivo = 'conciliacion_admin_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$cuenta['banco_nombre']) . "_{$periodo}.xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($xlsx));
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $xlsx;
        exit;
    }
}
