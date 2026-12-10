<?php
declare(strict_types=1);

namespace Controllers;

use Core\Controller;
use Core\Session;
use Models\EmpresaModel;
use Models\TributarioModel;
use Throwable;

/**
 * Controlador del Módulo Tributario SENIAT:
 * - Libros Auxiliares de Compras y Ventas + Resumen Artículo 72 (Forma 30)
 * - Comprobantes de Retención de IVA (SNAT/2015/0049 - SNAT/2025/000054)
 * - Comprobantes de Retención de ISLR (Decreto 1.808)
 */
final class TributarioController extends Controller
{
    public function index(): void
    {
        $this->libros();
    }

    /**
     * Vista integrada de Libro de Compras y Libro de Ventas (?c=tributario&a=libros)
     */
    public function libros(): void
    {
        $this->requireAuth();

        $empresaId = Session::getEmpresaActivaId();
        $empresaModel = new EmpresaModel();
        $empresaActiva = $empresaModel->obtenerPorId($empresaId);

        if (!$empresaActiva) {
            $this->redirect('empresa', 'index');
        }

        $periodo = isset($_REQUEST['periodo']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$_REQUEST['periodo'])
            ? (string)$_REQUEST['periodo']
            : (string)$empresaActiva['periodo_fiscal_activo'];

        $tabActiva = isset($_REQUEST['tab']) && in_array($_REQUEST['tab'], ['compras', 'ventas', 'resumen72'], true)
            ? (string)$_REQUEST['tab']
            : 'compras';

        $tributarioModel = new TributarioModel();
        $configFiscal    = $tributarioModel->obtenerConfiguracionFiscal($empresaId);
        $libroCompras    = $tributarioModel->listarLibroCompras($empresaId, $periodo);
        $libroVentas     = $tributarioModel->listarLibroVentas($empresaId, $periodo);
        $resumenArt72    = $tributarioModel->obtenerResumenArticulo72($empresaId, $periodo);

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $tipoLibro = (string)($_GET['libro'] ?? 'compras');
            if ($tipoLibro === 'ventas') {
                $this->exportarLibroVentasCsv($empresaActiva, $libroVentas, $resumenArt72, $periodo);
            } else {
                $this->exportarLibroComprasCsv($empresaActiva, $libroCompras, $resumenArt72, $periodo);
            }
        }

        $this->render('tributario/libros', [
            'tituloPagina'  => 'Libros de Compras y Ventas SENIAT | ' . APP_NAME,
            'moduloActivo'  => 'tributario_libros',
            'empresaActiva' => $empresaActiva,
            'configFiscal'  => $configFiscal,
            'libroCompras'  => $libroCompras,
            'libroVentas'   => $libroVentas,
            'resumenArt72'  => $resumenArt72,
            'periodo'       => $periodo,
            'tabActiva'     => $tabActiva,
            'alertaFlash'   => Session::flash('alerta'),
        ]);
    }

    /**
     * Guarda la configuración tributaria de la empresa activa (UT, Sustraendo, % Retención IVA, Excedente)
     */
    public function guardarConfigFiscal(): void
    {
        $this->requireRole(['admin', 'contador']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Método HTTP no permitido.'], 405);
        }

        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $input = $this->getJsonInput();

        $tributarioModel = new TributarioModel();

        try {
            $tributarioModel->actualizarConfiguracionFiscal($empresaId, $input);

            $empresaModel = new EmpresaModel();
            $actualizada = $empresaModel->obtenerPorId($empresaId);
            if ($actualizada) {
                Session::setEmpresaActiva($actualizada);
            }

            $this->json([
                'ok'      => true,
                'message' => 'Parámetros tributarios SENIAT (Unidad Tributaria, Sustraendo y Alícuotas) actualizados correctamente.',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Registra una factura en el Libro de Compras (con opción de Retención IVA y Asiento Automático)
     */
    public function guardarCompra(): void
    {
        $this->requireRole(['admin', 'contador']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Método HTTP no permitido.'], 405);
        }

        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $usuarioId = (int)Session::get('usuario_id', 0);
        $input     = $this->getJsonInput();

        $tributarioModel = new TributarioModel();

        try {
            $res = $tributarioModel->registrarFacturaCompra($empresaId, $usuarioId, $input);

            $detallesMsg = [];
            if (!empty($res['comprobante_iva_num'])) {
                $detallesMsg[] = 'Comprobante Ret. IVA N° ' . $res['comprobante_iva_num'];
            }
            if (!empty($res['asiento_numero'])) {
                $detallesMsg[] = 'Asiento Contable ' . $res['asiento_numero'];
            }

            $extra = !empty($detallesMsg) ? ' (' . implode(' + ', $detallesMsg) . ')' : '';

            $this->json([
                'ok'        => true,
                'message'   => 'Factura registrada en el Libro de Compras por ' . formato_ves($res['total_compra']) . $extra . '.',
                'resultado' => $res,
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Registra una factura en el Libro de Ventas (con opción de Asiento Contable Automático)
     */
    public function guardarVenta(): void
    {
        $this->requireRole(['admin', 'contador']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Método HTTP no permitido.'], 405);
        }

        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $usuarioId = (int)Session::get('usuario_id', 0);
        $input     = $this->getJsonInput();

        $tributarioModel = new TributarioModel();

        try {
            $res = $tributarioModel->registrarFacturaVenta($empresaId, $usuarioId, $input);
            $extra = !empty($res['asiento_numero']) ? ' (Asiento Contable ' . $res['asiento_numero'] . ' generado)' : '';

            $this->json([
                'ok'        => true,
                'message'   => 'Factura registrada en el Libro de Ventas por ' . formato_ves($res['total_venta']) . $extra . '.',
                'resultado' => $res,
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Vista de Comprobantes de Retención de IVA e ISLR (?c=tributario&a=retenciones)
     */
    public function retenciones(): void
    {
        $this->requireAuth();

        $empresaId = Session::getEmpresaActivaId();
        $empresaModel = new EmpresaModel();
        $empresaActiva = $empresaModel->obtenerPorId($empresaId);

        if (!$empresaActiva) {
            $this->redirect('empresa', 'index');
        }

        $periodo = isset($_REQUEST['periodo']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$_REQUEST['periodo'])
            ? (string)$_REQUEST['periodo']
            : (string)$empresaActiva['periodo_fiscal_activo'];

        $tabActiva = isset($_REQUEST['tab']) && in_array($_REQUEST['tab'], ['iva', 'islr'], true)
            ? (string)$_REQUEST['tab']
            : 'iva';

        $tributarioModel = new TributarioModel();
        $configFiscal           = $tributarioModel->obtenerConfiguracionFiscal($empresaId);
        $retencionesIva         = $tributarioModel->listarRetencionesIva($empresaId, $periodo);
        $retencionesIslr        = $tributarioModel->listarRetencionesIslr($empresaId, $periodo);
        $comprasPendientesRet   = $tributarioModel->listarComprasSinRetencionIva($empresaId);
        $conceptosIslr          = $tributarioModel->listarConceptosIslr();
        $proximoCorrelativoIva  = $tributarioModel->generarCorrelativoIva($empresaId, $periodo);
        $proximoCorrelativoIslr = $tributarioModel->generarCorrelativoIslr($empresaId, $periodo);

        $this->render('tributario/retenciones', [
            'tituloPagina'           => 'Comprobantes de Retención IVA e ISLR | ' . APP_NAME,
            'moduloActivo'           => 'tributario_retenciones',
            'empresaActiva'          => $empresaActiva,
            'configFiscal'           => $configFiscal,
            'retencionesIva'         => $retencionesIva,
            'retencionesIslr'        => $retencionesIslr,
            'comprasPendientesRet'   => $comprasPendientesRet,
            'conceptosIslr'          => $conceptosIslr,
            'proximoCorrelativoIva'  => $proximoCorrelativoIva,
            'proximoCorrelativoIslr' => $proximoCorrelativoIslr,
            'periodo'                => $periodo,
            'tabActiva'              => $tabActiva,
            'alertaFlash'            => Session::flash('alerta'),
        ]);
    }

    /**
     * Emite un Comprobante de Retención de IVA (14 dígitos AAAAMM00000001) seleccionando 1 o más facturas
     * del Libro de Compras de un mismo proveedor.
     */
    public function emitirRetencionIva(): void
    {
        $this->requireRole(['admin', 'contador']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Método HTTP no permitido.'], 405);
        }

        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $input = $this->getJsonInput();

        $fechaEmision  = trim((string)($input['fecha_emision'] ?? date('Y-m-d')));
        $periodoFiscal = trim((string)($input['periodo_fiscal'] ?? substr($fechaEmision, 0, 7)));
        $porcentaje    = (float)($input['porcentaje_retencion'] ?? 75);
        $direccionProv = trim((string)($input['direccion_proveedor'] ?? ''));
        $idsCompras    = is_array($input['compras_ids'] ?? null) ? $input['compras_ids'] : [];

        $tributarioModel = new TributarioModel();

        try {
            $res = $tributarioModel->emitirComprobanteIvaDesdeCompras(
                $empresaId,
                $fechaEmision,
                $periodoFiscal,
                $porcentaje,
                $direccionProv,
                $idsCompras
            );

            $this->json([
                'ok'          => true,
                'message'     => sprintf(
                    'Comprobante de Retención de IVA N° %s emitido por %s.',
                    $res['numero_comprobante'],
                    formato_ves($res['monto_retenido'])
                ),
                'comprobante' => $res,
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Emite un Comprobante de Retención de ISLR (Decreto 1.808) calculando el Sustraendo según UT
     */
    public function emitirRetencionIslr(): void
    {
        $this->requireRole(['admin', 'contador']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Método HTTP no permitido.'], 405);
        }

        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $input     = $this->getJsonInput();

        $tributarioModel = new TributarioModel();

        try {
            $res = $tributarioModel->emitirComprobanteIslr($empresaId, $input);

            $this->json([
                'ok'          => true,
                'message'     => sprintf(
                    'Comprobante de Retención ISLR N° %s emitido por %s (Sustraendo aplicado: %s).',
                    $res['numero_comprobante'],
                    formato_ves($res['monto_retenido']),
                    formato_ves($res['sustraendo'])
                ),
                'comprobante' => $res,
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Vista de Impresión Oficial del Comprobante de Retención de IVA (?c=tributario&a=comprobanteIva&id=...)
     */
    public function comprobanteIva(): void
    {
        $this->requireAuth();

        $empresaId = Session::getEmpresaActivaId();
        $id = (int)($_GET['id'] ?? 0);

        $empresaModel = new EmpresaModel();
        $empresaActiva = $empresaModel->obtenerPorId($empresaId);

        $tributarioModel = new TributarioModel();
        $comprobante = $tributarioModel->obtenerComprobanteIvaConFacturas($id, $empresaId);

        if (!$empresaActiva || !$comprobante) {
            $this->redirect('tributario', 'retenciones');
        }

        $this->render('tributario/comprobante_iva_print', [
            'tituloPagina'  => 'Comprobante IVA ' . $comprobante['numero_comprobante'],
            'empresaActiva' => $empresaActiva,
            'comprobante'   => $comprobante,
        ], false);
    }

    /**
     * Vista de Impresión Oficial del Comprobante de Retención de ISLR (?c=tributario&a=comprobanteIslr&id=...)
     */
    public function comprobanteIslr(): void
    {
        $this->requireAuth();

        $empresaId = Session::getEmpresaActivaId();
        $id = (int)($_GET['id'] ?? 0);

        $empresaModel = new EmpresaModel();
        $empresaActiva = $empresaModel->obtenerPorId($empresaId);

        $tributarioModel = new TributarioModel();
        $comprobante = $tributarioModel->obtenerComprobanteIslr($id, $empresaId);
        $configFiscal = $tributarioModel->obtenerConfiguracionFiscal($empresaId);

        if (!$empresaActiva || !$comprobante) {
            $this->redirect('tributario', 'retenciones', ['tab' => 'islr']);
        }

        $this->render('tributario/comprobante_islr_print', [
            'tituloPagina'  => 'Comprobante ISLR ' . $comprobante['numero_comprobante'],
            'empresaActiva' => $empresaActiva,
            'comprobante'   => $comprobante,
            'configFiscal'  => $configFiscal,
        ], false);
    }

    /**
     * Exporta el Comprobante de Retención de ISLR en formato Excel nativo (.xlsx)
     * conforme a la Providencia SNAT/2026/00093 y Decreto N° 1.808 (?c=tributario&a=comprobanteIslrExcel&id=...)
     */
    public function comprobanteIslrExcel(): never
    {
        $this->requireAuth();

        $empresaId = Session::getEmpresaActivaId();
        $id = (int)($_GET['id'] ?? 0);

        $empresaModel  = new EmpresaModel();
        $empresaActiva = $empresaModel->obtenerPorId($empresaId);

        $tributarioModel = new TributarioModel();
        $comp      = $tributarioModel->obtenerComprobanteIslr($id, $empresaId);
        $cfg       = $tributarioModel->obtenerConfiguracionFiscal($empresaId);
        $conceptos = $tributarioModel->listarConceptosIslr();

        if (!$empresaActiva || !$comp) {
            $this->redirect('tributario', 'retenciones', ['tab' => 'islr']);
        }

        $numComp      = (string)($comp['numero_comprobante'] ?? '');
        $fechaEmision = (string)($comp['fecha_emision'] ?? date('Y-m-d'));
        $fechaEntrega = (string)($comp['fecha_entrega'] ?: $fechaEmision);
        $fechaDoc     = (string)($comp['fecha_documento'] ?: $fechaEmision);
        $periodoImp   = (string)($comp['periodo_fiscal'] ?: substr($fechaEmision, 0, 7));
        $valorUt      = (float)($comp['valor_ut_aplicado'] ?? 0) > 0
            ? (float)$comp['valor_ut_aplicado']
            : (float)($cfg['valor_unidad_tributaria'] ?? 9.00);
        $factorSust   = (float)($cfg['factor_sustraendo_islr'] ?? 83.3334);

        $correlativoSec = 1;
        if (strlen($numComp) === 14 && ctype_digit($numComp)) {
            $correlativoSec = (int)substr($numComp, 6);
        } elseif (preg_match('/-(\d+)$/', $numComp, $m)) {
            $correlativoSec = (int)$m[1];
        } else {
            $correlativoSec = (int)($comp['id'] ?? 1);
        }

        $tipoPersonaLabels = [
            'PJD'  => 'PJD - Persona Jurídica Domiciliada',
            'PNR'  => 'PNR - Persona Natural Residente',
            'PNNR' => 'PNNR - Persona Natural No Residente',
            'PJND' => 'PJND - Persona Jurídica No Domiciliada',
        ];
        $tipoPersonaCode  = (string)($comp['tipo_persona'] ?? 'PJD');
        $tipoPersonaTexto = $tipoPersonaLabels[$tipoPersonaCode] ?? $tipoPersonaCode;

        $montoTotalDoc   = (float)($comp['monto_total_factura'] ?? 0) > 0 ? (float)$comp['monto_total_factura'] : (float)($comp['base_imponible'] ?? 0);
        $baseImponible   = (float)($comp['base_imponible'] ?? 0);
        $porcRet         = (float)($comp['porcentaje_islr'] ?? 0);
        $impuestoCausado = (float)($comp['impuesto_causado'] ?? 0) > 0
            ? (float)$comp['impuesto_causado']
            : round($baseImponible * ($porcRet / 100), 2);
        $sustraendo      = (float)($comp['sustraendo'] ?? 0);
        $islrRetenido    = (float)($comp['monto_retenido'] ?? 0);
        $netoPagar       = (float)($comp['neto_pagar'] ?? 0) > 0
            ? (float)$comp['neto_pagar']
            : max(0.00, round($montoTotalDoc - $islrRetenido, 2));

        // Hoja 1: Comprobante de Retención ISLR (cols A..M -> 0..12)
        $rowsComp = [
            0 => [0 => ['v' => 'COMPROBANTE DE RETENCIÓN DE IMPUESTO SOBRE LA RENTA (ISLR)', 's' => 2]],
            1 => [0 => ['v' => 'Emitido conforme a lo dispuesto en la Providencia Administrativa N° SNAT/2026/00093 (Gaceta Oficial N° 43.484 del 21/10/2026) y Decreto N° 1.808', 's' => 2]],
            2 => [],
            3 => [
                0  => ['v' => 'N° DE COMPROBANTE :', 's' => 17],
                3  => ['v' => $numComp, 's' => 5],
                6  => ['v' => 'FECHA DE EMISIÓN:', 's' => 17],
                8  => ['v' => $fechaEmision, 's' => 5],
                9  => ['v' => 'FECHA DE ENTREGA:', 's' => 17],
                11 => ['v' => $fechaEntrega, 's' => 5],
            ],
            4 => [
                0  => ['v' => 'PERÍODO DE IMPOSICIÓN:', 's' => 17],
                3  => ['v' => $periodoImp, 's' => 5],
                6  => ['v' => 'VALOR U.T. VIGENTE (Bs.):', 's' => 17],
                8  => ['v' => round($valorUt, 2), 't' => 'n', 's' => 6],
                9  => ['v' => 'CORRELATIVO SECUENCIAL:', 's' => 17],
                11 => ['v' => $correlativoSec, 't' => 'n', 's' => 5],
            ],
            5 => [],
            6 => [0 => ['v' => '1. IDENTIFICACIÓN DEL AGENTE DE RETENCIÓN', 's' => 3]],
            7 => [
                0 => ['v' => 'NOMBRE O RAZÓN SOCIAL:', 's' => 17],
                3 => ['v' => strtoupper((string)($empresaActiva['razon_social'] ?? '')), 's' => 4],
                9 => ['v' => 'N° DE RIF:', 's' => 17],
                10 => ['v' => strtoupper((string)($empresaActiva['rif'] ?? '')), 's' => 5],
            ],
            8 => [
                0 => ['v' => 'DOMICILIO FISCAL:', 's' => 17],
                3 => ['v' => strtoupper((string)($empresaActiva['direccion_fiscal'] ?? '')), 's' => 4],
            ],
            9 => [],
            10 => [0 => ['v' => '2. IDENTIFICACIÓN DEL SUJETO RETENIDO (PROVEEDOR O PRESTADOR DE SERVICIO)', 's' => 3]],
            11 => [
                0  => ['v' => 'NOMBRE O RAZÓN SOCIAL:', 's' => 17],
                3  => ['v' => strtoupper((string)($comp['nombre_beneficiario'] ?? '')), 's' => 4],
                9  => ['v' => 'N° DE RIF:', 's' => 17],
                10 => ['v' => strtoupper((string)($comp['rif_beneficiario'] ?? '')), 's' => 5],
            ],
            12 => [
                0 => ['v' => 'TIPO DE PERSONA:', 's' => 17],
                3 => ['v' => $tipoPersonaTexto, 's' => 4],
                6 => ['v' => 'CORREO ELECTRÓNICO:', 's' => 17],
                8 => ['v' => (string)($comp['email_beneficiario'] ?? ''), 's' => 4],
            ],
            13 => [
                0 => ['v' => 'DOMICILIO FISCAL:', 's' => 17],
                3 => ['v' => strtoupper((string)($comp['direccion_beneficiario'] ?: 'DOMICILIO FISCAL REGISTRADO EN FACTURA')), 's' => 4],
            ],
            14 => [],
            15 => [0 => ['v' => '3. DETALLE DE DOCUMENTOS SUJETOS A RETENCIÓN DE ISLR', 's' => 3]],
            16 => [
                0  => ['v' => 'Ítem', 's' => 3],
                1  => ['v' => 'Fecha Doc.', 's' => 3],
                2  => ['v' => 'N° Factura / N.D.', 's' => 3],
                3  => ['v' => 'N° Control', 's' => 3],
                4  => ['v' => 'Cód. ISLR', 's' => 3],
                5  => ['v' => 'Concepto de la Retención', 's' => 3],
                6  => ['v' => 'Monto Total Doc. (Bs.)', 's' => 3],
                7  => ['v' => 'Base Imponible (Bs.)', 's' => 3],
                8  => ['v' => '% Ret.', 's' => 3],
                9  => ['v' => 'Impuesto Causado (Bs.)', 's' => 3],
                10 => ['v' => 'Sustraendo (Bs.)', 's' => 3],
                11 => ['v' => 'ISLR Retenido (Bs.)', 's' => 3],
                12 => ['v' => 'Neto a Pagar (Bs.)', 's' => 3],
            ],
            17 => [
                0  => ['v' => 1, 't' => 'n', 's' => 5],
                1  => ['v' => date('d/m/Y', strtotime($fechaDoc)), 's' => 5],
                2  => ['v' => (string)($comp['numero_factura'] ?: 'S/N'), 's' => 5],
                3  => ['v' => (string)($comp['numero_control'] ?: 'S/C'), 's' => 5],
                4  => ['v' => (string)($comp['codigo_concepto'] ?? ''), 's' => 5],
                5  => ['v' => (string)($comp['descripcion_concepto'] ?? ''), 's' => 4],
                6  => ['v' => round($montoTotalDoc, 2), 't' => 'n', 's' => 6],
                7  => ['v' => round($baseImponible, 2), 't' => 'n', 's' => 6],
                8  => ['v' => number_format($porcRet, 2, ',', '.') . '%', 's' => 5],
                9  => ['v' => round($impuestoCausado, 2), 't' => 'n', 's' => 6],
                10 => ['v' => round($sustraendo, 2), 't' => 'n', 's' => 6],
                11 => ['v' => round($islrRetenido, 2), 't' => 'n', 's' => 7],
                12 => ['v' => round($netoPagar, 2), 't' => 'n', 's' => 7],
            ],
            18 => [
                0  => ['v' => 'TOTALES DEL COMPROBANTE (Bs.)', 's' => 9],
                6  => ['v' => round($montoTotalDoc, 2), 't' => 'n', 's' => 8],
                7  => ['v' => round($baseImponible, 2), 't' => 'n', 's' => 8],
                8  => ['v' => '-', 's' => 5],
                9  => ['v' => round($impuestoCausado, 2), 't' => 'n', 's' => 8],
                10 => ['v' => round($sustraendo, 2), 't' => 'n', 's' => 8],
                11 => ['v' => round($islrRetenido, 2), 't' => 'n', 's' => 8],
                12 => ['v' => round($netoPagar, 2), 't' => 'n', 's' => 8],
            ],
            22 => [
                1 => ['v' => 'FIRMA Y SELLO DEL AGENTE DE RETENCIÓN', 's' => 11],
                7 => ['v' => 'FIRMA, SELLO Y FECHA DE RECEPCIÓN DEL SUJETO RETENIDO', 's' => 11],
            ],
            24 => [
                0 => ['v' => 'BASE LEGAL: Comprobante emitido en cumplimiento del Artículo 18 de la Providencia Administrativa N° SNAT/2026/00093 (G.O. N° 43.484 del 21/10/2026, vigente a partir del 19/04/2027) y el Artículo 24 del Decreto N° 1.808 (Reglamento Parcial de la Ley de ISLR en Materia de Retenciones). Numeración consecutiva de 14 caracteres (AAAAMMSSSSSSSS). Conservar original y copia sin tachaduras ni enmiendas.', 's' => 0],
            ],
        ];

        $mergesComp = [
            'A1:M1', 'A2:M2',
            'A4:C4', 'D4:F4', 'G4:H4', 'J4:K4', 'L4:M4',
            'A5:C5', 'D5:F5', 'G5:H5', 'J5:K5', 'L5:M5',
            'A7:M7',
            'A8:C8', 'D8:I8', 'K8:M8',
            'A9:C9', 'D9:M9',
            'A11:M11',
            'A12:C12', 'D12:I12', 'K12:M12',
            'A13:C13', 'D13:F13', 'G13:H13', 'I13:M13',
            'A14:C14', 'D14:M14',
            'A16:M16',
            'A19:F19',
            'B23:E23', 'H23:L23',
            'A25:M25',
        ];

        // Hoja 2: Tabla Referencial Decreto 1.808
        $rowsTabla = [
            0 => [0 => ['v' => 'TABLA REFERENCIAL DE RETENCIONES DE ISLR (DECRETO N° 1.808)', 's' => 2]],
            1 => [0 => ['v' => 'Factor Sustraendo = % Retención × ' . number_format($factorSust, 4, ',', '.') . ' UT (aplica solo a PNR)', 's' => 2]],
            2 => [],
            3 => [
                0 => ['v' => 'Código SENIAT', 's' => 3],
                1 => ['v' => 'Concepto de Pago / Actividad Sujeta a Retención', 's' => 3],
                2 => ['v' => 'Tipo Persona', 's' => 3],
                3 => ['v' => '% Retención', 's' => 3],
                4 => ['v' => 'Base Imponible (%)', 's' => 3],
                5 => ['v' => 'Factor Sustraendo (UT)', 's' => 3],
                6 => ['v' => 'Sustraendo en Bs. (UT = ' . number_format($valorUt, 2, ',', '.') . ')', 's' => 3],
            ],
        ];
        $rIdx = 4;
        foreach ($conceptos as $con) {
            $tarifa    = (float)$con['tarifa_porcentaje'];
            $basePct   = (float)$con['porcentaje_base'];
            $aplicaS   = (int)$con['aplica_sustraendo'] === 1 && $con['tipo_persona'] === 'PNR';
            $factorUt  = $aplicaS ? round(($tarifa / 100) * $factorSust, 4) : 0.0;
            $sustBs    = $aplicaS ? round($valorUt * $factorSust * ($tarifa / 100), 2) : 0.0;

            $rowsTabla[$rIdx++] = [
                0 => ['v' => (string)$con['codigo'], 's' => 5],
                1 => ['v' => (string)$con['nombre'], 's' => 4],
                2 => ['v' => (string)$con['tipo_persona'], 's' => 5],
                3 => ['v' => number_format($tarifa, 2, ',', '.') . '%', 's' => 5],
                4 => ['v' => number_format($basePct, 0, ',', '.') . '%', 's' => 5],
                5 => ['v' => round($factorUt, 4), 't' => 'n', 's' => 6],
                6 => ['v' => round($sustBs, 2), 't' => 'n', 's' => 6],
            ];
        }

        // Hoja 3: Guía de Cumplimiento SNAT/2026/00093
        $rowsGuia = [
            0 => [0 => ['v' => 'GUÍA DE CUMPLIMIENTO: PROVIDENCIA SNAT/2026/00093 (G.O. N° 43.484)', 's' => 2]],
            1 => [0 => ['v' => 'Requisitos obligatorios para Comprobantes de Retención de ISLR según el Artículo 18', 's' => 2]],
            2 => [],
            3 => [
                0 => ['v' => 'Numeral / Art.', 's' => 3],
                1 => ['v' => 'Requisito Exigido por la Norma', 's' => 3],
                2 => ['v' => 'Cómo lo cumple el Sistema', 's' => 3],
                3 => ['v' => 'Observaciones Operativas', 's' => 3],
            ],
            4  => [['v' => 'Art. 18, Num. 1', 's' => 5], ['v' => 'Numeración consecutiva de 14 caracteres: AAAAMMSSSSSSSS', 's' => 4], ['v' => 'Generación automática concatenando Año (4), Mes (2) y Secuencial (8).', 's' => 4], ['v' => 'El secuencial de 8 dígitos solo se reinicia si supera 99.999.999 comprobantes.', 's' => 4]],
            5  => [['v' => 'Art. 18, Num. 2', 's' => '5'], ['v' => 'Identificación del Agente de Retención (o impresor)', 's' => 4], ['v' => 'Sección 1: Razón Social, RIF y Domicilio Fiscal completo.', 's' => 4], ['v' => 'Obligatorio en todos los comprobantes emitidos.', 's' => 4]],
            6  => [['v' => 'Art. 18, Num. 3', 's' => 5], ['v' => 'Fecha de emisión y fecha de entrega del comprobante', 's' => 4], ['v' => 'Campos separados para Fecha de Emisión y Fecha de Entrega.', 's' => 4], ['v' => 'Permite documentar emisiones electrónicas y fechas efectivas de recepción.', 's' => 4]],
            7  => [['v' => 'Art. 18, Num. 4', 's' => 5], ['v' => 'Datos y Correo Electrónico del Proveedor / Sujeto Retenido', 's' => 4], ['v' => 'Sección 2: Incluye campo explícito para Correo Electrónico.', 's' => 4], ['v' => 'Novedad clave de la SNAT/2026/00093 para trazabilidad digital.', 's' => 4]],
            8  => [['v' => 'Art. 18, Num. 5 y 6', 's' => 5], ['v' => 'Número de Control y Número de Factura o Nota de Débito', 's' => 4], ['v' => 'Columnas C y D de la tabla de detalle.', 's' => 4], ['v' => 'Deben coincidir exactamente con el documento fiscal emitido por el proveedor.', 's' => 4]],
            9  => [['v' => 'Art. 18, Num. 7', 's' => 5], ['v' => 'Período de Imposición', 's' => 4], ['v' => 'Formato automático AAAA-MM vinculado a la fecha de emisión.', 's' => 4], ['v' => 'Identifica el mes fiscal en que se practica y entera la retención.', 's' => 4]],
            10 => [['v' => 'Art. 18, Num. 8', 's' => 5], ['v' => 'Monto total, base imponible, impuesto causado e impuesto retenido', 's' => 4], ['v' => 'Columnas G, H, J, K, L y M con cálculo automático y fila de totales.', 's' => 4], ['v' => 'Aplica sustraendo automáticamente cuando el código corresponde a PNR.', 's' => 4]],
            11 => [['v' => 'Art. 18, Num. 9', 's' => 5], ['v' => 'Datos de la Imprenta Digital Autorizada (cuando aplique)', 's' => 4], ['v' => 'Solo aplica si el comprobante es generado a través de imprenta digital autorizada.', 's' => 4], ['v' => 'Soporte digital conforme al sistema contable.', 's' => 4]],
            12 => [['v' => 'Mención Normativa', 's' => 5], ['v' => 'Indicación expresa de emisión conforme a la SNAT/2026/00093', 's' => 4], ['v' => 'Encabezado y pie de página legal completo.', 's' => 4], ['v' => 'Requisito formal exigido para los documentos regulados por esta Providencia.', 's' => 4]],
            13 => [['v' => 'Vigencia', 's' => 5], ['v' => 'Entrada en vigencia (Disposición Final Octava)', 's' => 4], ['v' => '180 días continuos tras G.O. 43.484 (21/10/2026) -> 19 de abril de 2027.', 's' => 4], ['v' => 'Puede implementarse de forma anticipada durante el período de adecuación.', 's' => 4]],
        ];

        $xlsxBin = \Core\SimpleXlsx::buildMultiSheet([
            [
                'name'      => 'Comprobante Retencion ISLR',
                'colWidths' => [6, 13, 16, 15, 11, 42, 18, 18, 9, 18, 15, 18, 18],
                'rows'      => $rowsComp,
                'merges'    => $mergesComp,
            ],
            [
                'name'      => 'Tabla Referencial Dec 1808',
                'colWidths' => [14, 52, 14, 14, 18, 22, 24],
                'rows'      => $rowsTabla,
                'merges'    => ['A1:G1', 'A2:G2'],
            ],
            [
                'name'      => 'Guia SNAT 2026-00093',
                'colWidths' => [18, 44, 48, 52],
                'rows'      => $rowsGuia,
                'merges'    => ['A1:D1', 'A2:D2'],
            ],
        ]);

        $filename = 'comprobante_islr_' . preg_replace('/[^A-Za-z0-9_-]/', '', $numComp) . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($xlsxBin));
        header('Cache-Control: max-age=0');
        echo $xlsxBin;
        exit;
    }

    public function librosPrint(): void
    {
        $this->requireAuth();
        $empresaId     = Session::getEmpresaActivaId();
        $empresaModel  = new EmpresaModel();
        $empresaActiva = $empresaModel->obtenerPorId($empresaId);

        if (!$empresaActiva) {
            $this->redirect('empresa', 'index');
        }

        $periodo = isset($_GET['periodo']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$_GET['periodo'])
            ? (string)$_GET['periodo']
            : (string)$empresaActiva['periodo_fiscal_activo'];
        $tab = isset($_GET['tab']) && in_array($_GET['tab'], ['compras', 'ventas'], true)
            ? (string)$_GET['tab']
            : 'compras';

        $tributarioModel = new TributarioModel();
        $libroCompras    = $tributarioModel->listarLibroCompras($empresaId, $periodo);
        $libroVentas     = $tributarioModel->listarLibroVentas($empresaId, $periodo);

        $this->render('tributario/libros_print', [
            'empresa'       => $empresaActiva,
            'empresaActiva' => $empresaActiva,
            'periodo'       => $periodo,
            'tab'           => $tab,
            'libroCompras'  => $libroCompras,
            'libroVentas'   => $libroVentas,
        ], false);
    }

    public function actualizarRetencionIva(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $payload   = $this->getJsonInput();
        if (empty($payload)) {
            $payload = $_POST;
        }
        $id = (int)($payload['id'] ?? 0);

        try {
            $tributarioModel = new TributarioModel();
            $res = $tributarioModel->actualizarRetencionIva($id, $empresaId, $payload);
            $this->json([
                'ok'      => true,
                'message' => 'Comprobante de Retención IVA actualizado (Retenido: ' . formato_ves($res['monto_iva_retenido']) . ').',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function actualizarRetencionIslr(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $payload   = $this->getJsonInput();
        if (empty($payload)) {
            $payload = $_POST;
        }
        $id = (int)($payload['id'] ?? 0);

        try {
            $tributarioModel = new TributarioModel();
            $res = $tributarioModel->actualizarRetencionIslr($id, $empresaId, $payload);
            $this->json([
                'ok'      => true,
                'message' => 'Comprobante de Retención ISLR actualizado (Retenido: ' . formato_ves($res['monto_retenido']) . ').',
            ]);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function eliminarRetencionIva(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $payload   = $this->getJsonInput();
        $id        = (int)($payload['id'] ?? $_POST['id'] ?? 0);

        try {
            $tributarioModel = new TributarioModel();
            $tributarioModel->eliminarRetencionIva($id, $empresaId);
            $this->json(['ok' => true, 'message' => 'Comprobante de Retención de IVA eliminado correctamente.']);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function eliminarRetencionIslr(): void
    {
        $this->requireAuth();
        $this->requireRole(['admin', 'contador']);
        $this->requirePost();
        $this->requireCsrf();

        $empresaId = Session::getEmpresaActivaId();
        $payload   = $this->getJsonInput();
        $id        = (int)($payload['id'] ?? $_POST['id'] ?? 0);

        try {
            $tributarioModel = new TributarioModel();
            $tributarioModel->eliminarRetencionIslr($id, $empresaId);
            $this->json(['ok' => true, 'message' => 'Comprobante de Retención de ISLR eliminado correctamente.']);
        } catch (Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Exporta el Libro de Compras + Resumen Artículo 72 a CSV/Excel
     */
    private function exportarLibroComprasCsv(array $empresa, array $compras, array $resumen72, string $periodo): never
    {
        $filename = sprintf('Libro_Compras_%s_%s.csv', $empresa['rif'], $periodo);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['NOMBRE DEL CONTRIBUYENTE: ' . $empresa['razon_social']], ';');
        fputcsv($out, ['RIF: ' . $empresa['rif'] . ' | PERIODO FISCAL: ' . $periodo], ';');
        fputcsv($out, ['LIBRO AUXILIAR DE COMPRAS SENIAT'], ';');
        fputcsv($out, [], ';');

        fputcsv($out, [
            'NRO', 'FECHA FACTURA', 'RIF PROVEEDOR', 'NOMBRE O RAZON SOCIAL',
            'NRO FACTURA', 'NRO CONTROL', 'NRO NOTA CREDITO', 'NRO NOTA DEBITO',
            'TIPO TRANSACCION', 'NRO FACTURA AFECTADA', 'TOTAL COMPRAS CON IVA',
            'COMPRAS EXENTAS / SIN DERECHO CREDITO', 'BASE IMPONIBLE GENERAL (16%)',
            'IMPUESTO IVA GENERAL (16%)', 'BASE IMPONIBLE REDUCIDA (8%)', 'IMPUESTO IVA REDUCIDO (8%)',
            'BASE IGTF', 'IMPUESTO IGTF (3%)', 'NRO COMPROBANTE RET IVA', 'IVA RETENIDO'
        ], ';');

        foreach ($compras as $i => $row) {
            fputcsv($out, [
                $i + 1,
                $row['fecha_factura'],
                $row['rif_proveedor'],
                $row['nombre_proveedor'],
                $row['numero_factura'],
                $row['numero_control'],
                $row['numero_nota_credito'] ?? '',
                $row['numero_nota_debito'] ?? '',
                $row['tipo_transaccion'] ?? '01-Reg',
                $row['numero_factura_afectada'] ?? '',
                number_format((float)$row['total_compra_con_iva'], 2, ',', '.'),
                number_format((float)$row['compras_exentas'], 2, ',', '.'),
                number_format((float)$row['base_imponible_general'], 2, ',', '.'),
                number_format((float)$row['monto_iva_general'], 2, ',', '.'),
                number_format((float)$row['base_imponible_reducida'], 2, ',', '.'),
                number_format((float)$row['monto_iva_reducida'], 2, ',', '.'),
                number_format((float)($row['base_igtf'] ?? 0), 2, ',', '.'),
                number_format((float)($row['monto_igtf'] ?? 0), 2, ',', '.'),
                $row['comprobante_iva_numero'] ?? '',
                number_format((float)($row['monto_iva_retenido'] ?? 0), 2, ',', '.'),
            ], ';');
        }

        fputcsv($out, [], ';');
        fputcsv($out, ['RESUMEN ARTICULO 72 DEL REGLAMENTO DE LA LEY DEL IVA (CREDITOS FISCALES)'], ';');
        fputcsv($out, ['CONCEPTO', 'CASILLA FORMA 30', 'BASE IMPONIBLE', 'CREDITO FISCAL'], ';');
        $cr = $resumen72['creditos'];
        fputcsv($out, ['Compras No Gravadas y/o Sin Derecho a Crédito Fiscal', '30', number_format($cr['casilla_30_no_gravadas'], 2, ',', '.'), '0,00'], ';');
        fputcsv($out, ['Compras Internas Gravadas por Alícuota General (16%)', '33', number_format($cr['casilla_33_base_general'], 2, ',', '.'), number_format($cr['casilla_33_cred_general'], 2, ',', '.')], ';');
        fputcsv($out, ['Compras Internas Gravadas por Alícuota General más Adicional (31%)', '332', number_format($cr['casilla_332_base_adic'], 2, ',', '.'), number_format($cr['casilla_332_cred_adic'], 2, ',', '.')], ';');
        fputcsv($out, ['Compras Internas Gravadas por Alícuota Reducida (8%)', '333', number_format($cr['casilla_333_base_red'], 2, ',', '.'), number_format($cr['casilla_333_cred_red'], 2, ',', '.')], ';');
        fputcsv($out, ['Total Compras y Créditos Fiscales del Período', '35', number_format($cr['casilla_35_total_base'], 2, ',', '.'), number_format($cr['casilla_35_cred_periodo'], 2, ',', '.')], ';');

        fclose($out);
        exit;
    }

    /**
     * Exporta el Libro de Ventas + Resumen Artículo 72 a CSV/Excel
     */
    private function exportarLibroVentasCsv(array $empresa, array $ventas, array $resumen72, string $periodo): never
    {
        $filename = sprintf('Libro_Ventas_%s_%s.csv', $empresa['rif'], $periodo);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['NOMBRE DEL CONTRIBUYENTE: ' . $empresa['razon_social']], ';');
        fputcsv($out, ['RIF: ' . $empresa['rif'] . ' | PERIODO FISCAL: ' . $periodo], ';');
        fputcsv($out, ['LIBRO AUXILIAR DE VENTAS SENIAT'], ';');
        fputcsv($out, [], ';');

        fputcsv($out, [
            'NRO', 'FECHA FACTURA', 'RIF CLIENTE', 'NOMBRE O RAZON SOCIAL', 'CONDICION CLIENTE',
            'NRO FACTURA', 'NRO CONTROL', 'NRO NOTA CREDITO', 'NRO NOTA DEBITO',
            'TIPO TRANSACCION', 'NRO FACTURA AFECTADA', 'TOTAL VENTAS CON IVA',
            'VENTAS EXENTAS / NO GRAVADAS', 'BASE IMPONIBLE GENERAL (16%)',
            'DEBITO FISCAL GENERAL (16%)', 'BASE IMPONIBLE REDUCIDA (8%)', 'DEBITO FISCAL REDUCIDO (8%)',
            'IMPUESTO IGTF (3%)', 'COMPROBANTE RET CLIENTE', 'IVA RETENIDO POR CLIENTE'
        ], ';');

        foreach ($ventas as $i => $row) {
            fputcsv($out, [
                $i + 1,
                $row['fecha_factura'],
                $row['rif_cliente'],
                $row['nombre_cliente'],
                $row['tipo_contribuyente_cliente'],
                $row['numero_factura'],
                $row['numero_control'],
                $row['numero_nota_credito'] ?? '',
                $row['numero_nota_debito'] ?? '',
                $row['tipo_transaccion'] ?? '01-Reg',
                $row['numero_factura_afectada'] ?? '',
                number_format((float)$row['total_venta_con_iva'], 2, ',', '.'),
                number_format((float)$row['ventas_exentas'], 2, ',', '.'),
                number_format((float)$row['base_imponible_general'], 2, ',', '.'),
                number_format((float)$row['monto_iva_general'], 2, ',', '.'),
                number_format((float)($row['base_imponible_reducida'] ?? 0), 2, ',', '.'),
                number_format((float)($row['monto_iva_reducida'] ?? 0), 2, ',', '.'),
                number_format((float)$row['monto_igtf'], 2, ',', '.'),
                $row['numero_comprobante_ret_cliente'] ?? '',
                number_format((float)$row['iva_retenido_por_cliente'], 2, ',', '.'),
            ], ';');
        }

        fputcsv($out, [], ';');
        fputcsv($out, ['RESUMEN ARTICULO 72 DEL REGLAMENTO DE LA LEY DEL IVA (DEBITOS FISCALES)'], ';');
        fputcsv($out, ['CONCEPTO', 'CASILLA FORMA 30', 'BASE IMPONIBLE', 'DEBITO FISCAL'], ';');
        $db = $resumen72['debitos'];
        fputcsv($out, ['Ventas Internas No Gravadas', '40', number_format($db['casilla_40_no_gravadas'], 2, ',', '.'), '0,00'], ';');
        fputcsv($out, ['Ventas Internas Gravadas por Alícuota General (16%)', '42', number_format($db['casilla_42_base_general'], 2, ',', '.'), number_format($db['casilla_42_deb_general'], 2, ',', '.')], ';');
        fputcsv($out, ['Total Ventas y Débitos Fiscales', '46 / 49', number_format($db['casilla_46_total_base'], 2, ',', '.'), number_format($db['casilla_49_total_debito'], 2, ',', '.')], ';');

        fclose($out);
        exit;
    }
}
