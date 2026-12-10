<?php
declare(strict_types=1);

$emp  = $empresaActiva ?? [];
$comp = $comprobante ?? [];
$cfg  = $configFiscal ?? [];

$numComp       = (string)($comp['numero_comprobante'] ?? '');
$fechaEmision  = (string)($comp['fecha_emision'] ?? date('Y-m-d'));
$fechaEntrega  = (string)($comp['fecha_entrega'] ?: $fechaEmision);
$fechaDoc      = (string)($comp['fecha_documento'] ?: $fechaEmision);
$periodoImp    = (string)($comp['periodo_fiscal'] ?: substr($fechaEmision, 0, 7));
$valorUt       = (float)($comp['valor_ut_aplicado'] ?? 0) > 0
    ? (float)$comp['valor_ut_aplicado']
    : (float)($cfg['valor_unidad_tributaria'] ?? 9.00);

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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Retención ISLR N° <?= e($numComp) ?></title>
    <script src="<?= e(base_url('assets/vendor/tailwind/tailwindcss.js')) ?>"></script>
    <style>
        @page { size: letter landscape; margin: 6mm; }
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
            html, body { background: #ffffff !important; padding: 0 !important; margin: 0 !important; height: auto !important; }
            .hoja-comprobante {
                box-shadow: none !important;
                border: 1px solid #1e293b !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                padding: 10px 12px !important;
                zoom: 0.85;
                page-break-inside: avoid !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans p-6">

    <!-- Barra de acciones superior -->
    <div class="max-w-6xl mx-auto mb-5 flex items-center justify-between bg-white text-slate-900 px-5 py-3 rounded-xl shadow no-print">
        <div class="flex items-center gap-3">
            <span class="font-mono text-xs px-2.5 py-1 rounded bg-sky-500/20 text-sky-800 border border-sky-500/30">
                SNAT/2026/00093 • DECRETO 1.808
            </span>
            <span class="text-sm font-semibold">Comprobante ISLR N° <?= e($numComp) ?></span>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="<?= e(route_url('tributario', 'comprobanteIslrExcel', ['id' => (int)($comp['id'] ?? 0)])) ?>"
               class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-sky-600 hover:bg-sky-500 text-white">
                Descargar Excel (.xlsx)
            </a>
            <button type="button" onclick="window.print()"
                    class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white">
                Imprimir / Guardar PDF
            </button>
            <button type="button" onclick="window.close()"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 hover:bg-slate-200 text-slate-700">
                Cerrar Ventana
            </button>
        </div>
    </div>

    <!-- HOJA OFICIAL DEL COMPROBANTE DE RETENCIÓN DE ISLR -->
    <div class="hoja-comprobante max-w-6xl mx-auto bg-white border border-slate-400 rounded-xl shadow-xl p-6 text-[11px]">
        <!-- ENCABEZADO OFICIAL -->
        <div class="text-center border-b-2 border-slate-800 pb-3 mb-4">
            <h1 class="text-base font-bold uppercase tracking-wide text-slate-900">
                COMPROBANTE DE RETENCIÓN DE IMPUESTO SOBRE LA RENTA (ISLR)
            </h1>
            <p class="text-[11px] text-slate-700 mt-0.5">
                Emitido conforme a lo dispuesto en la <strong>Providencia Administrativa N° SNAT/2026/00093</strong> (Gaceta Oficial N° 43.484 del 21/10/2026) y <strong>Decreto N° 1.808</strong>
            </p>
        </div>

        <!-- METADATOS DEL COMPROBANTE -->
        <div class="grid grid-cols-12 border border-slate-400 mb-4 text-[11px]">
            <div class="col-span-2 bg-slate-100 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold uppercase text-slate-700">N° DE COMPROBANTE:</div>
            <div class="col-span-3 border-b border-r border-slate-300 px-2.5 py-1.5 font-mono font-bold text-slate-900"><?= e($numComp) ?></div>
            <div class="col-span-2 bg-slate-100 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold uppercase text-slate-700">FECHA DE EMISIÓN:</div>
            <div class="col-span-2 border-b border-r border-slate-300 px-2.5 py-1.5 font-mono font-semibold"><?= e($fechaEmision) ?></div>
            <div class="col-span-1 bg-slate-100 border-b border-r border-slate-300 px-2 py-1.5 font-bold uppercase text-slate-700">ENTREGA:</div>
            <div class="col-span-2 border-b border-slate-300 px-2.5 py-1.5 font-mono font-semibold"><?= e($fechaEntrega) ?></div>

            <div class="col-span-2 bg-slate-100 border-r border-slate-300 px-2.5 py-1.5 font-bold uppercase text-slate-700">PERÍODO DE IMPOSICIÓN:</div>
            <div class="col-span-3 border-r border-slate-300 px-2.5 py-1.5 font-mono font-bold"><?= e($periodoImp) ?></div>
            <div class="col-span-2 bg-slate-100 border-r border-slate-300 px-2.5 py-1.5 font-bold uppercase text-slate-700">VALOR U.T. VIGENTE (Bs.):</div>
            <div class="col-span-2 border-r border-slate-300 px-2.5 py-1.5 font-mono font-semibold"><?= number_format($valorUt, 2, ',', '.') ?></div>
            <div class="col-span-2 bg-slate-100 border-r border-slate-300 px-2 py-1.5 font-bold uppercase text-slate-700">CORRELATIVO SECUENCIAL:</div>
            <div class="col-span-1 px-2.5 py-1.5 font-mono font-bold text-right"><?= (int)$correlativoSec ?></div>
        </div>

        <!-- 1. IDENTIFICACIÓN DEL AGENTE DE RETENCIÓN -->
        <div class="border border-slate-400 mb-3">
            <div class="bg-slate-800 text-white px-3 py-1.5 font-bold uppercase text-[11px] tracking-wide">
                1. IDENTIFICACIÓN DEL AGENTE DE RETENCIÓN
            </div>
            <div class="grid grid-cols-12 text-[11px]">
                <div class="col-span-2 bg-slate-50 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">NOMBRE O RAZÓN SOCIAL:</div>
                <div class="col-span-6 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold uppercase"><?= e($emp['razon_social'] ?? '') ?></div>
                <div class="col-span-2 bg-slate-50 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">N° DE RIF:</div>
                <div class="col-span-2 border-b border-slate-300 px-2.5 py-1.5 font-mono font-bold"><?= e($emp['rif'] ?? '') ?></div>
                <div class="col-span-2 bg-slate-50 border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">DOMICILIO FISCAL:</div>
                <div class="col-span-10 px-2.5 py-1.5 uppercase"><?= e($emp['direccion_fiscal'] ?? '') ?></div>
            </div>
        </div>

        <!-- 2. IDENTIFICACIÓN DEL SUJETO RETENIDO -->
        <div class="border border-slate-400 mb-4">
            <div class="bg-slate-800 text-white px-3 py-1.5 font-bold uppercase text-[11px] tracking-wide">
                2. IDENTIFICACIÓN DEL SUJETO RETENIDO (PROVEEDOR O PRESTADOR DE SERVICIO)
            </div>
            <div class="grid grid-cols-12 text-[11px]">
                <div class="col-span-2 bg-slate-50 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">NOMBRE O RAZÓN SOCIAL:</div>
                <div class="col-span-6 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold uppercase"><?= e($comp['nombre_beneficiario'] ?? '') ?></div>
                <div class="col-span-2 bg-slate-50 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">N° DE RIF:</div>
                <div class="col-span-2 border-b border-slate-300 px-2.5 py-1.5 font-mono font-bold"><?= e($comp['rif_beneficiario'] ?? '') ?></div>

                <div class="col-span-2 bg-slate-50 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">TIPO DE PERSONA:</div>
                <div class="col-span-4 border-b border-r border-slate-300 px-2.5 py-1.5 font-semibold"><?= e($tipoPersonaTexto) ?></div>
                <div class="col-span-2 bg-slate-50 border-b border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">CORREO ELECTRÓNICO:</div>
                <div class="col-span-4 border-b border-slate-300 px-2.5 py-1.5 font-mono"><?= e($comp['email_beneficiario'] ?: '') ?></div>

                <div class="col-span-2 bg-slate-50 border-r border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">DOMICILIO FISCAL:</div>
                <div class="col-span-10 px-2.5 py-1.5 uppercase"><?= e($comp['direccion_beneficiario'] ?: 'DOMICILIO FISCAL REGISTRADO EN FACTURA') ?></div>
            </div>
        </div>

        <!-- 3. DETALLE DE DOCUMENTOS SUJETOS A RETENCIÓN DE ISLR -->
        <div class="mb-6">
            <div class="bg-slate-800 text-white px-3 py-1.5 font-bold uppercase text-[11px] tracking-wide border border-b-0 border-slate-400">
                3. DETALLE DE DOCUMENTOS SUJETOS A RETENCIÓN DE ISLR
            </div>
            <table class="w-full border-collapse border border-slate-400 text-[10px]">
                <thead class="bg-slate-100 font-bold text-slate-800">
                    <tr>
                        <th class="border border-slate-400 py-2 px-1.5 text-center">Ítem</th>
                        <th class="border border-slate-400 py-2 px-2 text-center">Fecha Doc.</th>
                        <th class="border border-slate-400 py-2 px-2 text-center">N° Factura / N.D.</th>
                        <th class="border border-slate-400 py-2 px-2 text-center">N° Control</th>
                        <th class="border border-slate-400 py-2 px-1.5 text-center">Cód. ISLR</th>
                        <th class="border border-slate-400 py-2 px-2 text-left">Concepto de la Retención</th>
                        <th class="border border-slate-400 py-2 px-2 text-right">Monto Total Doc. (Bs.)</th>
                        <th class="border border-slate-400 py-2 px-2 text-right">Base Imponible (Bs.)</th>
                        <th class="border border-slate-400 py-2 px-1.5 text-center">% Ret.</th>
                        <th class="border border-slate-400 py-2 px-2 text-right">Impuesto Causado (Bs.)</th>
                        <th class="border border-slate-400 py-2 px-2 text-right">Sustraendo (Bs.)</th>
                        <th class="border border-slate-400 py-2 px-2 text-right">ISLR Retenido (Bs.)</th>
                        <th class="border border-slate-400 py-2 px-2 text-right">Neto a Pagar (Bs.)</th>
                    </tr>
                </thead>
                <tbody class="font-mono">
                    <tr>
                        <td class="border border-slate-400 py-2.5 px-1.5 text-center">1</td>
                        <td class="border border-slate-400 py-2.5 px-2 text-center"><?= e(date('d/m/Y', strtotime($fechaDoc))) ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 text-center font-bold"><?= e($comp['numero_factura'] ?: 'S/N') ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 text-center"><?= e($comp['numero_control'] ?: 'S/C') ?></td>
                        <td class="border border-slate-400 py-2.5 px-1.5 text-center font-bold"><?= e($comp['codigo_concepto'] ?? '') ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 font-sans text-left"><?= e($comp['descripcion_concepto'] ?? '') ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 text-right"><?= formato_ves($montoTotalDoc, false) ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 text-right"><?= formato_ves($baseImponible, false) ?></td>
                        <td class="border border-slate-400 py-2.5 px-1.5 text-center"><?= number_format($porcRet, 2, ',', '.') ?>%</td>
                        <td class="border border-slate-400 py-2.5 px-2 text-right"><?= formato_ves($impuestoCausado, false) ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 text-right"><?= formato_ves($sustraendo, false) ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 text-right font-bold text-slate-900"><?= formato_ves($islrRetenido, false) ?></td>
                        <td class="border border-slate-400 py-2.5 px-2 text-right font-bold"><?= formato_ves($netoPagar, false) ?></td>
                    </tr>
                </tbody>
                <tfoot class="bg-slate-100 font-mono font-bold">
                    <tr>
                        <td colspan="6" class="border border-slate-400 py-2 px-2.5 text-right font-sans uppercase">
                            TOTALES DEL COMPROBANTE (Bs.)
                        </td>
                        <td class="border border-slate-400 py-2 px-2 text-right"><?= formato_ves($montoTotalDoc, false) ?></td>
                        <td class="border border-slate-400 py-2 px-2 text-right"><?= formato_ves($baseImponible, false) ?></td>
                        <td class="border border-slate-400 py-2 px-1.5 text-center">-</td>
                        <td class="border border-slate-400 py-2 px-2 text-right"><?= formato_ves($impuestoCausado, false) ?></td>
                        <td class="border border-slate-400 py-2 px-2 text-right"><?= formato_ves($sustraendo, false) ?></td>
                        <td class="border border-slate-400 py-2 px-2 text-right text-slate-900"><?= formato_ves($islrRetenido, false) ?></td>
                        <td class="border border-slate-400 py-2 px-2 text-right"><?= formato_ves($netoPagar, false) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- FIRMAS Y SELLOS -->
        <div class="grid grid-cols-2 gap-16 pt-10 mt-6 mb-5 text-center">
            <div class="border-t border-slate-700 pt-2 mx-6">
                <p class="font-bold uppercase text-[10px]">FIRMA Y SELLO DEL AGENTE DE RETENCIÓN</p>
                <p class="text-[10px] text-slate-600 mt-0.5"><?= e($emp['razon_social'] ?? '') ?> — RIF: <?= e($emp['rif'] ?? '') ?></p>
            </div>

            <div class="border-t border-slate-700 pt-2 mx-6">
                <p class="font-bold uppercase text-[10px]">FIRMA, SELLO Y FECHA DE RECEPCIÓN DEL SUJETO RETENIDO</p>
                <p class="text-[10px] text-slate-600 mt-0.5"><?= e($comp['nombre_beneficiario'] ?? '') ?> — RIF: <?= e($comp['rif_beneficiario'] ?? '') ?></p>
            </div>
        </div>

        <!-- BASE LEGAL SNAT/2026/00093 -->
        <div class="border-t border-slate-300 pt-2.5 text-[10px] text-slate-600 leading-relaxed">
            <strong>BASE LEGAL:</strong> Comprobante emitido en cumplimiento del Artículo 18 de la Providencia Administrativa N° SNAT/2026/00093 (G.O. N° 43.484 del 21/10/2026, vigente a partir del 19/04/2027) y el Artículo 24 del Decreto N° 1.808 (Reglamento Parcial de la Ley de ISLR en Materia de Retenciones). Numeración consecutiva de 14 caracteres (AAAAMMSSSSSSSS). Conservar original y copia sin tachaduras ni enmiendas.
        </div>
    </div>

</body>
</html>
