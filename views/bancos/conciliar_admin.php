<?php
declare(strict_types=1);

use Core\Csrf;
use Core\Session;

$emp         = $empresaActiva ?? [];
$usuarioRol  = (string)Session::get('usuario_rol', 'contador');
$puedeEditar = in_array($usuarioRol, ['admin', 'contador'], true);

$simboloMoneda = ($cuentaSeleccionada['moneda'] ?? 'VES') === 'USD' ? '$ ' : 'Bs. ';
$meses = [
    '01' => 'ENERO', '02' => 'FEBRERO', '03' => 'MARZO', '04' => 'ABRIL',
    '05' => 'MAYO', '06' => 'JUNIO', '07' => 'JULIO', '08' => 'AGOSTO',
    '09' => 'SEPTIEMBRE', '10' => 'OCTUBRE', '11' => 'NOVIEMBRE', '12' => 'DICIEMBRE',
];
[$anioPer, $mesPer] = explode('-', $periodo);
$mesNombre = ($meses[$mesPer] ?? $mesPer) . ' ' . $anioPer;
?>

<div class="max-w-7xl mx-auto space-y-6">

    <!-- ENCABEZADO -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono text-emerald-700 uppercase tracking-wider font-semibold">
                <span>Módulo 2 • Control Administrativo por Banco Cliente</span>
                <span>•</span>
                <span><?= e($emp['rif'] ?? '') ?></span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-0.5">
                Conciliación Bancaria Administrativa (Libro Banco)
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Control administrativo por cliente de ingresos, pagos a terceros, honorarios, gastos por pagar y saldo disponible para <strong class="text-slate-800"><?= e($emp['razon_social'] ?? '') ?></strong>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($cuentaSeleccionada): ?>
                <?php
                $paramsRangoAdmin = [
                    'cuenta_id'   => $cuentaSeleccionada['id'],
                    'periodo'     => $periodo,
                    'fecha_desde' => $fechaDesde ?? ($periodo . '-01'),
                    'fecha_hasta' => $fechaHasta ?? date('Y-m-t', strtotime($periodo . '-01')),
                ];
                ?>
                <a href="<?= e(route_url('bancos', 'conciliar', $paramsRangoAdmin)) ?>"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 transition-colors">
                    ← Conciliación Contable
                </a>
                <a href="<?= e(route_url('bancos', 'conciliacionAdminExcel', $paramsRangoAdmin)) ?>"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white hover:bg-emerald-50 text-emerald-800 border border-emerald-300 transition-colors">
                    Descargar Excel (.xlsx)
                </a>
                <a href="<?= e(route_url('bancos', 'conciliacionAdminPrint', $paramsRangoAdmin)) ?>"
                   target="_blank"
                   class="px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm transition-colors">
                    Imprimir Libro Banco
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- SELECTOR DE BANCO CLIENTE Y RANGO DE FECHAS -->
    <form method="POST" action="<?= e(route_url('bancos', 'conciliarAdmin')) ?>"
          class="rounded-2xl bg-white border border-slate-200 shadow-sm p-4 flex flex-wrap items-end justify-between gap-4">
        <?= Csrf::field() ?>
        <div class="flex flex-wrap items-end gap-3 flex-1">
            <div class="min-w-[240px] flex-1">
                <label class="block text-xs font-medium text-slate-700 mb-1">Banco / Cuenta</label>
                <select name="cuenta_id" class="w-full rounded-xl bg-white border border-slate-300 px-3.5 py-2 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none">
                    <?php foreach ($cuentas as $cta): ?>
                        <option value="<?= (int)$cta['id'] ?>" <?= $cuentaSeleccionada && (int)$cuentaSeleccionada['id'] === (int)$cta['id'] ? 'selected' : '' ?>>
                            <?= e($cta['banco_nombre'] . ' •••• ' . substr((string)$cta['numero_cuenta'], -4) . ' (' . $cta['moneda'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Período Desde</label>
                <input type="date" name="fecha_desde" value="<?= e($fechaDesde ?? ($periodo . '-01')) ?>" required
                       class="rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono text-slate-900 focus:border-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Período Hasta</label>
                <input type="date" name="fecha_hasta" value="<?= e($fechaHasta ?? date('Y-m-t', strtotime($periodo . '-01'))) ?>" required
                       class="rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono text-slate-900 focus:border-emerald-600 focus:outline-none">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 transition-colors">
                Cargar Período
            </button>
        </div>

        <?php if ($cuentaSeleccionada && $puedeEditar): ?>
            <div class="flex items-end gap-2">
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Saldo Inicial (<?= e($mesNombre) ?>)</label>
                    <div class="flex items-center gap-1.5">
                        <input type="number" step="0.01" id="inputSaldoInicialAdmin"
                               value="<?= number_format((float)$saldoInicial, 2, '.', '') ?>"
                               class="w-36 rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-xs font-mono font-bold text-slate-900 text-right">
                        <button type="button" onclick="guardarSaldoInicialAdmin()"
                                class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-900 text-white">
                            Fijar Saldo
                        </button>
                    </div>
                </div>
                <button type="button" onclick="abrirModalMovAdmin()"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm">
                    + Agregar Movimiento
                </button>
            </div>
        <?php endif; ?>
    </form>

    <?php if (!$cuentaSeleccionada): ?>
        <div class="rounded-2xl bg-white border border-slate-200 p-10 text-center space-y-3">
            <p class="text-sm text-slate-600">Debe registrar al menos una cuenta bancaria para usar la Conciliación Administrativa.</p>
            <a href="<?= e(route_url('bancos', 'index')) ?>"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white">
                Ir a Enlace Bancario →
            </a>
        </div>
    <?php else: ?>
        <?php
        $saldoCorrido = (float)$saldoInicial;
        $totHon = 0.0;
        $totPagTerc = 0.0;
        $totPorPag = 0.0;
        $totDebe = 0.0;
        $totHaber = 0.0;
        ?>
        <!-- TABLA LIBRO BANCO ADMINISTRATIVO -->
        <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Libro <?= e($cuentaSeleccionada['banco_nombre']) ?> — <?= e($mesNombre) ?>
                    </h2>
                    <p class="text-[11px] text-slate-500">Detalle por cliente de honorarios, pagos a terceros, gastos por pagar, ingresos y egresos.</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    <?= count($movimientosAdmin) ?> registros
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-100 border-b border-slate-300 text-[10px] uppercase text-slate-700">
                        <tr>
                            <th class="py-2.5 px-3">Fecha</th>
                            <th class="py-2.5 px-3">Cliente</th>
                            <th class="py-2.5 px-3">Concepto / Referencia</th>
                            <th class="py-2.5 px-3 text-right">Honorarios (Bs.)</th>
                            <th class="py-2.5 px-3 text-right">Pagos a Terceros</th>
                            <th class="py-2.5 px-3 text-right">Gasto Tercero Por Pagar</th>
                            <th class="py-2.5 px-3 text-right text-emerald-800">Debe (Ingreso)</th>
                            <th class="py-2.5 px-3 text-right text-rose-800">Haber (Egreso)</th>
                            <th class="py-2.5 px-3 text-right">Saldo (Empresa)</th>
                            <?php if ($puedeEditar): ?>
                                <th class="py-2.5 px-3 text-center">Acción</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr class="bg-slate-50 font-semibold">
                            <td class="py-2 px-3 font-mono whitespace-nowrap"><?= e('01/' . $mesPer . '/' . $anioPer) ?></td>
                            <td class="py-2 px-3 text-slate-900">Saldo INICIAL</td>
                            <td class="py-2 px-3 font-mono text-slate-500">Tranf</td>
                            <td class="py-2 px-3 text-right font-mono"></td>
                            <td class="py-2 px-3 text-right font-mono"></td>
                            <td class="py-2 px-3 text-right font-mono"></td>
                            <td class="py-2 px-3 text-right font-mono"></td>
                            <td class="py-2 px-3 text-right font-mono"></td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900"><?= number_format($saldoCorrido, 2, ',', '.') ?></td>
                            <?php if ($puedeEditar): ?><td></td><?php endif; ?>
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
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-2 px-3 font-mono whitespace-nowrap">
                                    <?= !empty($m['fecha']) ? e(date('d/m/Y', strtotime((string)$m['fecha']))) : '—' ?>
                                </td>
                                <td class="py-2 px-3 font-semibold text-slate-800"><?= e($m['cliente'] ?: '—') ?></td>
                                <td class="py-2 px-3 text-slate-700"><?= e($m['concepto']) ?></td>
                                <td class="py-2 px-3 text-right font-mono"><?= $hon != 0.0 ? number_format($hon, 2, ',', '.') : '' ?></td>
                                <td class="py-2 px-3 text-right font-mono"><?= $pTerc != 0.0 ? number_format($pTerc, 2, ',', '.') : '' ?></td>
                                <td class="py-2 px-3 text-right font-mono text-amber-800"><?= $pPag != 0.0 ? number_format($pPag, 2, ',', '.') : '' ?></td>
                                <td class="py-2 px-3 text-right font-mono text-emerald-700"><?= $debe != 0.0 ? number_format($debe, 2, ',', '.') : '' ?></td>
                                <td class="py-2 px-3 text-right font-mono text-rose-700"><?= $haber != 0.0 ? number_format($haber, 2, ',', '.') : '' ?></td>
                                <td class="py-2 px-3 text-right font-mono font-bold <?= $saldoCorrido < 0 ? 'text-rose-700' : 'text-slate-900' ?>">
                                    <?= number_format($saldoCorrido, 2, ',', '.') ?>
                                </td>
                                <?php if ($puedeEditar): ?>
                                    <td class="py-2 px-3 text-center">
                                        <button type="button" onclick="eliminarMovAdmin(<?= (int)$m['id'] ?>)"
                                                class="px-2 py-1 rounded text-[11px] font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200">
                                            Quitar
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="bg-slate-100 border-t-2 border-slate-300 font-mono font-bold text-slate-900">
                        <tr>
                            <td colspan="3" class="py-2.5 px-3 font-sans uppercase text-xs">TOTAL CONCILIADOS</td>
                            <td class="py-2.5 px-3 text-right"><?= number_format($totHon, 2, ',', '.') ?></td>
                            <td class="py-2.5 px-3 text-right"><?= number_format($totPagTerc, 2, ',', '.') ?></td>
                            <td class="py-2.5 px-3 text-right text-amber-800"><?= number_format($totPorPag, 2, ',', '.') ?></td>
                            <td class="py-2.5 px-3 text-right text-emerald-800"><?= number_format($totDebe, 2, ',', '.') ?></td>
                            <td class="py-2.5 px-3 text-right text-rose-800"><?= number_format($totHaber, 2, ',', '.') ?></td>
                            <td class="py-2.5 px-3 text-right"><?= e($simboloMoneda . number_format($saldoCorrido, 2, ',', '.')) ?></td>
                            <?php if ($puedeEditar): ?><td></td><?php endif; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php
        $saldoDisponible = round((float)$saldoInicial + $totDebe - $totHaber, 2);
        $diferenciaFavor = round($saldoDisponible - $totPorPag, 2);
        ?>
        <!-- CUADRO RESUMEN ADMINISTRATIVO (OBSERVACIÓN) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3 border-b border-slate-200 pb-2">Observación y Resumen Disponible</h3>
                <table class="w-full text-xs">
                    <tbody class="divide-y divide-slate-200">
                        <tr>
                            <td class="py-2 font-semibold text-slate-700">Saldo Inicial</td>
                            <td class="py-2 text-right font-mono font-bold"><?= e($simboloMoneda . number_format((float)$saldoInicial, 2, ',', '.')) ?></td>
                        </tr>
                        <tr>
                            <td class="py-2 font-semibold text-slate-700">Depósitos Recibidos (Debe)</td>
                            <td class="py-2 text-right font-mono font-bold text-emerald-700"><?= e($simboloMoneda . number_format($totDebe, 2, ',', '.')) ?></td>
                        </tr>
                        <tr>
                            <td class="py-2 font-semibold text-slate-700">Gastos a Tercero Realizados (Haber)</td>
                            <td class="py-2 text-right font-mono font-bold text-rose-700"><?= e($simboloMoneda . number_format($totHaber, 2, ',', '.')) ?></td>
                        </tr>
                        <tr class="bg-slate-50">
                            <td class="py-2.5 font-bold text-slate-900">Saldo Disponible</td>
                            <td class="py-2.5 text-right font-mono font-bold text-sm text-slate-900"><?= e($simboloMoneda . number_format($saldoDisponible, 2, ',', '.')) ?></td>
                        </tr>
                        <tr>
                            <td class="py-2 font-bold text-amber-800">GASTO TERCERO POR PAGAR</td>
                            <td class="py-2 text-right font-mono font-bold text-amber-800"><?= e($simboloMoneda . number_format($totPorPag, 2, ',', '.')) ?></td>
                        </tr>
                        <tr class="<?= $diferenciaFavor >= 0 ? 'bg-emerald-50 text-emerald-900' : 'bg-rose-50 text-rose-900' ?>">
                            <td class="py-3 font-bold">Diferencia a Favor de <?= e($emp['razon_social'] ?? 'Empresa') ?></td>
                            <td class="py-3 text-right font-mono font-bold text-base"><?= e($simboloMoneda . number_format($diferenciaFavor, 2, ',', '.')) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php if ($cuentaSeleccionada && $puedeEditar): ?>
<!-- MODAL AGREGAR MOVIMIENTO ADMINISTRATIVO -->
<div id="modalMovAdmin" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden">
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">Agregar Movimiento — Libro Banco Administrativo</h3>
                <p class="text-[11px] text-slate-500"><?= e($cuentaSeleccionada['banco_nombre']) ?> • Período <?= e($periodo) ?></p>
            </div>
            <button type="button" onclick="cerrarModalMovAdmin()" class="p-2 text-slate-500 hover:text-slate-900">✕</button>
        </div>

        <form id="formMovAdmin" class="p-6 space-y-4">
            <input type="hidden" name="cuenta_bancaria_id" value="<?= (int)$cuentaSeleccionada['id'] ?>">
            <input type="hidden" name="periodo" value="<?= e($periodo) ?>">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Fecha</label>
                    <input type="date" name="fecha"
                           value="<?= e(date('Y-m') === $periodo ? date('Y-m-d') : ($periodo . '-01')) ?>"
                           class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Cliente (Opcional)</label>
                    <input type="text" name="cliente" maxlength="150" placeholder="Ej: Prolarsa / Total Tools"
                           class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Concepto / Referencia *</label>
                    <input type="text" name="concepto" required maxlength="255" placeholder="Ej: Pago seniat planilla F-99030 / Traslado Banesco"
                           class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Honorarios (Bs.)</label>
                    <input type="number" step="0.01" name="honorarios" value="0.00"
                           class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Pagos a Terceros</label>
                    <input type="number" step="0.01" name="pagos_tercero" value="0.00"
                           class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Gasto Tercero Por Pagar (Planilla)</label>
                    <input type="number" step="0.01" name="gasto_tercero_por_pagar" value="0.00"
                           class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono text-amber-800">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-emerald-700 mb-1">Debe (Ingreso)</label>
                        <input type="number" step="0.01" min="0" name="debe" value="0.00"
                               class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono text-emerald-700">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-rose-700 mb-1">Haber (Egreso)</label>
                        <input type="number" step="0.01" min="0" name="haber" value="0.00"
                               class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono text-rose-700">
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="cerrarModalMovAdmin()" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const getMeta  = (n) => document.querySelector(`meta[name="${n}"]`)?.getAttribute('content') || '';
    const BASE_URL = getMeta('base-url');
    const CSRF     = getMeta('csrf-token');
    const CUENTA_ID = <?= (int)$cuentaSeleccionada['id'] ?>;
    const PERIODO   = <?= json_encode($periodo) ?>;
    const reloadUrl = `${BASE_URL}/index.php?c=bancos&a=conciliarAdmin&cuenta_id=${CUENTA_ID}&periodo=${encodeURIComponent(PERIODO)}`;

    const post = async (url, payload) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Error en la operación.');
        return data;
    };

    window.abrirModalMovAdmin = () => {
        const m = document.getElementById('modalMovAdmin');
        m?.classList.remove('hidden');
        m?.classList.add('flex');
    };
    window.cerrarModalMovAdmin = () => {
        const m = document.getElementById('modalMovAdmin');
        m?.classList.add('hidden');
        m?.classList.remove('flex');
    };

    window.guardarSaldoInicialAdmin = async () => {
        try {
            const val = parseFloat(document.getElementById('inputSaldoInicialAdmin')?.value || '0');
            const data = await post(`${BASE_URL}/index.php?c=bancos&a=guardarSaldoInicialAdmin`, {
                cuenta_bancaria_id: CUENTA_ID,
                periodo: PERIODO,
                saldo_inicial: val
            });
            await Swal.fire({ icon: 'success', title: 'Saldo Inicial', text: data.message, timer: 1100, showConfirmButton: false });
            window.location.href = reloadUrl;
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        }
    };

    document.getElementById('formMovAdmin')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            const data = await post(`${BASE_URL}/index.php?c=bancos&a=agregarMovimientoAdmin`, payload);
            cerrarModalMovAdmin();
            await Swal.fire({ icon: 'success', title: 'Registrado', text: data.message, timer: 1100, showConfirmButton: false });
            window.location.href = reloadUrl;
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        }
    });

    window.eliminarMovAdmin = async (id) => {
        const conf = await Swal.fire({
            icon: 'warning',
            title: '¿Quitar movimiento?',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Sí, quitar',
            cancelButtonText: 'Cancelar'
        });
        if (!conf.isConfirmed) return;
        try {
            await post(`${BASE_URL}/index.php?c=bancos&a=eliminarMovimientoAdmin`, { id });
            window.location.href = reloadUrl;
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        }
    };
})();
</script>
<?php endif; ?>
