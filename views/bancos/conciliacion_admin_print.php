<?php
declare(strict_types=1);

$emp = $empresa ?? ($empresaActiva ?? []);
$meses = [
    '01' => 'ENERO', '02' => 'FEBRERO', '03' => 'MARZO', '04' => 'ABRIL',
    '05' => 'MAYO', '06' => 'JUNIO', '07' => 'JULIO', '08' => 'AGOSTO',
    '09' => 'SEPTIEMBRE', '10' => 'OCTUBRE', '11' => 'NOVIEMBRE', '12' => 'DICIEMBRE',
];
[$anioPer, $mesPer] = explode('-', $periodo);
$mesNombre = ($meses[$mesPer] ?? $mesPer) . ' ' . $anioPer;

$bancoTitulo = (string)($cuenta['banco_nombre'] ?? '');
if ($bancoTitulo !== '' && stripos($bancoTitulo, 'banco') === false) {
    $bancoTitulo = 'Banco ' . $bancoTitulo;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Libro <?= e($bancoTitulo) ?> <?= e($mesNombre) ?> — <?= e((string)$emp['razon_social']) ?></title>
    <script src="<?= e(base_url('assets/vendor/tailwind/tailwindcss.js')) ?>"></script>
    <style>
        @page { size: letter landscape; margin: 0mm; }
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .no-print { display: none !important; }
            html, body { background: #ffffff !important; color: #000000 !important; padding: 8mm !important; margin: 0 !important; }
            .hoja { box-shadow: none !important; border: none !important; max-width: 100% !important; padding: 0 !important; }
        }
        body { font-family: Arial, Helvetica, sans-serif; background: #e2e8f0; color: #0f172a; }
        .tabla { width: 100%; border-collapse: collapse; }
        .tabla th, .tabla td { border: 1px solid #334155; padding: 3px 5px; font-size: 9px; }
    </style>
</head>
<body class="p-5">

    <div class="max-w-6xl mx-auto mb-4 flex items-center justify-between bg-white border border-slate-300 px-5 py-3 shadow-sm no-print">
        <div>
            <span class="text-[11px] font-bold uppercase text-emerald-800 block">Conciliación Bancaria Administrativa</span>
            <span class="text-sm font-bold text-slate-900">Libro <?= e($bancoTitulo) ?> — <?= e($mesNombre) ?></span>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= e(route_url('bancos', 'conciliacionAdminExcel', ['cuenta_id' => $cuenta['id'], 'periodo' => $periodo])) ?>"
               class="px-3 py-1.5 text-xs font-semibold border bg-white text-emerald-800 border-emerald-300">
                Descargar Excel (.xlsx)
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-1.5 text-xs font-bold bg-emerald-700 text-white">Imprimir / PDF</button>
            <button type="button" onclick="window.close()" class="px-3 py-1.5 text-xs font-semibold bg-slate-200 text-slate-800">Cerrar</button>
        </div>
    </div>

    <div class="hoja max-w-6xl mx-auto bg-white border border-slate-300 shadow-lg p-6 text-xs space-y-4">
        <div class="border-b border-slate-300 pb-2 leading-snug">
            <h2 class="text-sm font-bold uppercase text-slate-900"><?= e((string)($emp['razon_social'] ?? '')) ?></h2>
            <p class="font-mono font-semibold text-xs">RIF: <?= e((string)($emp['rif'] ?? '')) ?></p>
            <p class="font-bold text-xs">Libro <?= e($bancoTitulo) ?></p>
            <p class="font-bold text-xs"><?= e($mesNombre) ?></p>
        </div>

        <?php
        $saldoCorrido = (float)$saldoInicial;
        $totHon = 0.0;
        $totPagTerc = 0.0;
        $totPorPag = 0.0;
        $totDebe = 0.0;
        $totHaber = 0.0;
        ?>
        <table class="tabla">
            <thead class="bg-slate-200 uppercase font-bold">
                <tr>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Concepto</th>
                    <th class="text-right">Honorarios</th>
                    <th class="text-right">Pagos a Terceros</th>
                    <th class="text-right">Gasto Tercero Por Pagar</th>
                    <th class="text-right">Debe (Ingreso)</th>
                    <th class="text-right">Haber (Egreso)</th>
                    <th class="text-right">Saldo (Empresa)</th>
                </tr>
            </thead>
            <tbody>
                <tr class="bg-slate-50 font-semibold">
                    <td class="font-mono"><?= e('01/' . $mesPer . '/' . $anioPer) ?></td>
                    <td>Saldo INICIAL</td>
                    <td class="font-mono">Tranf</td>
                    <td></td><td></td><td></td><td></td><td></td>
                    <td class="text-right font-mono font-bold"><?= number_format($saldoCorrido, 2, ',', '.') ?></td>
                </tr>
                <?php foreach ($movimientosAdmin as $m): ?>
                    <?php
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
                    ?>
                    <tr>
                        <td class="font-mono whitespace-nowrap"><?= !empty($m['fecha']) ? e(date('d/m/Y', strtotime((string)$m['fecha']))) : '' ?></td>
                        <td><?= e((string)($m['cliente'] ?? '')) ?></td>
                        <td><?= e((string)($m['concepto'] ?? '')) ?></td>
                        <td class="text-right font-mono"><?= $hon != 0.0 ? number_format($hon, 2, ',', '.') : '' ?></td>
                        <td class="text-right font-mono"><?= $pTerc != 0.0 ? number_format($pTerc, 2, ',', '.') : '' ?></td>
                        <td class="text-right font-mono"><?= $pPag != 0.0 ? number_format($pPag, 2, ',', '.') : '' ?></td>
                        <td class="text-right font-mono"><?= $debe != 0.0 ? number_format($debe, 2, ',', '.') : '' ?></td>
                        <td class="text-right font-mono"><?= $haber != 0.0 ? number_format($haber, 2, ',', '.') : '' ?></td>
                        <td class="text-right font-mono font-bold"><?= number_format($saldoCorrido, 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-slate-100 font-mono font-bold">
                <tr>
                    <td colspan="3" class="font-sans uppercase">TOTAL CONCILIADOS</td>
                    <td class="text-right"><?= number_format($totHon, 2, ',', '.') ?></td>
                    <td class="text-right"><?= number_format($totPagTerc, 2, ',', '.') ?></td>
                    <td class="text-right"><?= number_format($totPorPag, 2, ',', '.') ?></td>
                    <td class="text-right"><?= number_format($totDebe, 2, ',', '.') ?></td>
                    <td class="text-right"><?= number_format($totHaber, 2, ',', '.') ?></td>
                    <td class="text-right"><?= number_format($saldoCorrido, 2, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>

        <?php
        $saldoDisponible = round((float)$saldoInicial + $totDebe - $totHaber, 2);
        $diferenciaFavor = round($saldoDisponible - $totPorPag, 2);
        ?>
        <div class="w-96 pt-2">
            <table class="tabla">
                <tr><td colspan="2" class="bg-slate-100 font-bold">Observación</td></tr>
                <tr><td>Saldo Inicial</td><td class="text-right font-mono font-bold"><?= number_format((float)$saldoInicial, 2, ',', '.') ?></td></tr>
                <tr><td>Depósito Recibidos</td><td class="text-right font-mono font-bold"><?= number_format($totDebe, 2, ',', '.') ?></td></tr>
                <tr><td>Gastos a tercero realizado</td><td class="text-right font-mono font-bold"><?= number_format($totHaber, 2, ',', '.') ?></td></tr>
                <tr class="bg-slate-50 font-bold"><td>Saldo Disponible</td><td class="text-right font-mono"><?= number_format($saldoDisponible, 2, ',', '.') ?></td></tr>
                <tr class="font-bold"><td>GASTO TERCERO POR PAGAR</td><td class="text-right font-mono"><?= number_format($totPorPag, 2, ',', '.') ?></td></tr>
                <tr class="bg-emerald-50 font-bold"><td>Diferencia a Favor de <?= e($emp['razon_social'] ?? 'Empresa') ?></td><td class="text-right font-mono"><?= number_format($diferenciaFavor, 2, ',', '.') ?></td></tr>
            </table>
        </div>
    </div>

</body>
</html>
