<?php
declare(strict_types=1);
?>
<div class="max-w-7xl mx-auto space-y-6">

    <!-- Cabecera del Manual de Usuario -->
    <div class="bg-white border border-emerald-200 rounded-2xl p-6 text-slate-900 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-800 text-xs font-mono font-bold mb-2">
                    DOCUMENTACIÓN OFICIAL INTERNA • VERSIÓN <?= e(APP_VERSION) ?>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Manual de Usuario Detallado — Juris Contable
                </h1>
                <p class="text-sm text-slate-700 mt-1 max-w-3xl">
                    Guía práctica paso a paso que explica <strong>qué hace cada módulo</strong>, <strong>para qué sirve cada botón</strong> y <strong>cómo realizar cada proceso</strong> contable, bancario, tributario (SENIAT), laboral (LOTTT) y administrativo.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 no-print shrink-0">
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Imprimir Manual en PDF
                </button>
            </div>
        </div>

        <!-- Buscador Rápido dentro del Manual -->
        <div class="mt-5 pt-5 border-t border-slate-200 flex flex-col gap-3 no-print">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-xl">
                    <input type="text"
                           id="inputBuscarManual"
                           oninput="filtrarSeccionesManual(this.value)"
                           placeholder="Buscar en el manual (ej. conciliar, borrador, retención, correlativo, deberes, respaldo, auditoría)..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl text-xs bg-slate-50 border border-slate-300 text-slate-900 placeholder-slate-400 focus:outline-none focus:border-emerald-600 focus:bg-white">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <span id="lblContadorResultadosManual" class="text-[11px] font-mono text-slate-500 hidden"></span>
            </div>

            <div class="flex flex-wrap gap-1.5 text-xs">
                <a href="#sec-multiempresa" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-slate-800 transition">1. Inicio, Multi-Empresa y BCV</a>
                <a href="#sec-contabilidad" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-slate-800 transition">2. Contabilidad y Libros</a>
                <a href="#sec-bancos-divisas" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-slate-800 transition">3. Bancos, Conciliación y Divisas</a>
                <a href="#sec-tributario" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-slate-800 transition">4. SENIAT (IVA, ISLR, Deberes)</a>
                <a href="#sec-nomina" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-slate-800 transition">5. Nómina LOTTT</a>
                <a href="#sec-admin" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 hover:text-emerald-800 text-slate-800 transition">6. Usuarios, Respaldo y Auditoría</a>
                <a href="#sec-reportes" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold transition">7. Directorio de Reportes</a>
                <a href="#sec-cierre" class="px-2.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-semibold transition">8. Rutina de Cierre</a>
            </div>
        </div>
    </div>

    <div id="manualSinResultados" class="hidden rounded-2xl bg-amber-50 border border-amber-200 p-6 text-center text-xs text-amber-900">
        No se encontraron secciones en el manual que coincidan con tu búsqueda. Prueba con otra palabra clave (por ejemplo: <em>asiento</em>, <em>conciliar</em>, <em>retención</em>, <em>cestaticket</em> o <em>respaldo</em>).
    </div>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 1: ESCRITORIO, MULTI-EMPRESA, NAVEGACIÓN Y DÓLAR BCV         -->
    <!-- ===================================================================== -->
    <section id="sec-multiempresa" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div>
                <span class="text-xs font-mono font-bold uppercase text-emerald-700">Capítulo 1</span>
                <h2 class="text-xl font-bold text-slate-900">
                    Primeros Pasos: Navegación, Multi-Empresa y Tasa Oficial BCV
                </h2>
            </div>
            <div class="flex flex-wrap gap-2 no-print">
                <a href="<?= e(route_url('dashboard', 'index')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 transition">Ir al Dashboard</a>
                <a href="<?= e(route_url('empresa', 'index')) ?>" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white transition">Empresas Clientes →</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs leading-relaxed text-slate-700">
            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 font-mono flex items-center justify-center font-bold">1.1</span>
                    ¿Cómo moverse rápido por el sistema? (Barra Lateral y `Ctrl+K`)
                </h3>
                <p><strong>Qué hace:</strong> Organiza todas las pantallas en 5 bloques numerados en el menú izquierdo y ofrece accesos directos desde el Dashboard.</p>
                <p class="font-semibold text-slate-900 mt-1">Cómo usarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Usa el campo <strong>"Buscar módulo... (Ctrl+K)"</strong> en la parte superior del menú lateral para filtrar pantallas por nombre al instante.</li>
                    <li>Si necesitas más espacio en pantalla, pulsa el botón de las tres líneas junto al logo para <strong>colapsar o expandir</strong> el menú lateral.</li>
                    <li>En el <strong>Dashboard Fiscal</strong> cuentas con la barra de <strong>Acciones rápidas</strong> para ir directo a Nuevo Asiento, Libros IVA, Retenciones, Conciliar Banco o Calcular Nómina.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 font-mono flex items-center justify-center font-bold">1.2</span>
                    Selector de Empresa Activa (Multi-Empresa)
                </h3>
                <p><strong>Qué hace:</strong> Permite administrar múltiples empresas clientes desde una sola cuenta manteniendo sus datos 100% aislados.</p>
                <p class="font-semibold text-slate-900 mt-1">Cómo usarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>En la barra superior izquierda, abre el desplegable <strong>Empresa</strong> y elige el cliente con el que vas a trabajar.</li>
                    <li>Al lado del selector verás siempre las píldoras con su <strong>RIF</strong>, tipo de contribuyente (<strong>Ordinario / Especial</strong> y % de retención) y <strong>Período Fiscal Activo</strong>.</li>
                    <li>Toda operación que registres (asientos, facturas, bancos, nómina o deberes) se guardará únicamente en la empresa que esté seleccionada en ese momento.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 font-mono flex items-center justify-center font-bold">1.3</span>
                    Crear y Editar Empresas Clientes
                </h3>
                <p><strong>Qué hace:</strong> Registra nuevas compañías y clona automáticamente un Plan de Cuentas venezolano completo para que puedas empezar a contabilizar de inmediato.</p>
                <p class="font-semibold text-slate-900 mt-1">Cómo hacerlo paso a paso:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Ve a <strong>1. Escritorio Multi-Empresa → Empresas Clientes</strong> (o pulsa <strong>+ Empresas</strong> en la barra superior).</li>
                    <li>Haz clic en <strong>"Nueva Empresa Cliente"</strong> y llena Razón Social, RIF (`J-`, `V-`, `G-`), Dirección Fiscal, Tipo de Contribuyente, % de Retención de IVA (`75%` o `100%` si es Especial) y Período Fiscal.</li>
                    <li>Al guardar, el sistema crea la ficha y <strong>clona automáticamente las cuentas contables</strong> base para esa empresa.</li>
                    <li>Desde la misma tabla puedes editar datos fiscales o cambiar el período fiscal activo de cualquier cliente.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 font-mono flex items-center justify-center font-bold">1.4</span>
                    Tasa Oficial Dólar BCV y Cestaticket
                </h3>
                <p><strong>Qué hace:</strong> Mantiene actualizada la tasa oficial Bs./USD para conversiones en nómina, divisas y el cálculo legal del Cestaticket (`$40 × BCV`).</p>
                <p class="font-semibold text-slate-900 mt-1">Cómo actualizarla:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Haz clic en el botón verde <strong>`BCV: Bs. XX,XX/$`</strong> en la esquina superior derecha.</li>
                    <li>Pulsa <strong>"Consultar BCV Hoy"</strong> para traer la tasa oficial en línea, o escríbela manualmente si trabajas sin conexión.</li>
                    <li>Verifica en el recuadro inferior la previsualización del Cestaticket resultante (`$40 × Tasa BCV`).</li>
                    <li>Deja marcada la casilla si deseas recalcular el Bono de Alimentación y pulsa <strong>"Aplicar Tasa BCV"</strong>.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 2: CONTABILIDAD GENERAL Y LIBROS LEGALES                      -->
    <!-- ===================================================================== -->
    <section id="sec-contabilidad" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div>
                <span class="text-xs font-mono font-bold uppercase text-emerald-700">Capítulo 2</span>
                <h2 class="text-xl font-bold text-slate-900">
                    Contabilidad General: Plan de Cuentas, Diario, Mayor y Estados Financieros
                </h2>
            </div>
            <div class="flex flex-wrap gap-2 no-print">
                <a href="<?= e(route_url('plan_cuentas', 'index')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Plan de Cuentas</a>
                <a href="<?= e(route_url('contabilidad', 'diario')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white">Libro Diario</a>
                <a href="<?= e(route_url('contabilidad', 'mayor')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Libro Mayor</a>
                <a href="<?= e(route_url('contabilidad', 'estados')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Estados Financieros</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs leading-relaxed text-slate-700">
            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">2.1. Plan de Cuentas Jerárquico</h3>
                <p><strong>Qué hace:</strong> Administra el catálogo de cuentas de 4 niveles (Rubro, Grupo, Subgrupo y Cuenta de Movimiento) específico de la empresa activa.</p>
                <p class="font-semibold text-slate-900">Cómo usarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Solo las cuentas de <strong>Nivel 4 (Movimiento / Imputables)</strong> reciben asientos en el Libro Diario (ej. `1.1.02.001 BANCO`).</li>
                    <li>Para crear una cuenta nueva, ubica el grupo o subgrupo padre y pulsa <strong>"+ Subcuenta"</strong>: el sistema sugiere automáticamente el siguiente código correlativo.</li>
                    <li>También puedes inspeccionar rápidamente el catálogo desde cualquier lugar usando el botón <strong>"Inspeccionar Plan de Cuentas"</strong> en el Dashboard.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">2.2. Libro Diario y Asientos Contables</h3>
                <p><strong>Qué hace:</strong> Registra y consulta los asientos de partida doble (`Debe = Haber`), tanto manuales como los generados automáticamente desde Compras, Ventas y Nómina.</p>
                <p class="font-semibold text-slate-900">Cómo registrar un asiento manual:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Entra a <strong>2. Contabilidad General → Libro Diario y Asientos</strong> y pulsa <strong>"Nuevo Asiento Contable"</strong>.</li>
                    <li>Completa la Fecha, Referencia y Concepto/Glosa descriptiva.</li>
                    <li>Agrega las líneas seleccionando la cuenta imputable y el monto en <strong>Debe</strong> o <strong>Haber</strong>.</li>
                    <li>Usa el botón <strong>"Cuadrar Última Línea"</strong> para completar automáticamente la diferencia y lograr `Total Debe = Total Haber`.</li>
                    <li>Si un asiento tiene un error luego de guardado, no se elimina de la BD para mantener la auditoría: usa la opción <strong>"Anular"</strong>.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                <h3 class="font-bold text-sm text-emerald-900">2.3. Libro Mayor Analítico y Formatos de Registro Mercantil</h3>
                <p><strong>Qué hace:</strong> Muestra el historial de movimientos y saldo acumulado por cada cuenta contable en un rango de fechas.</p>
                <p class="font-semibold text-slate-900">Cómo imprimir para libros sellados:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Filtra por rango de fechas o cuenta específica en <strong>Libro Mayor Analítico</strong> (o en el <strong>Libro Diario</strong>).</li>
                    <li>Elige el formato de impresión oficial:
                        <ul class="list-disc pl-4 mt-1 space-y-0.5">
                            <li><strong>Formato Folio Clásico:</strong> Encabezado centrado con RIF, número de folio arriba a la derecha, doble subrayado (`=======`) y opción de resumir el mes en <code>MOVIMIENTO DEL MES</code>.</li>
                            <li><strong>Formato Tabla Registro Mercantil:</strong> Cuadro formal con identificación fiscal, período, cuadre Debe/Haber y tabla cuadriculada.</li>
                        </ul>
                    </li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">2.4. Estados Financieros</h3>
                <p><strong>Qué hace:</strong> Calcula en tiempo real los 3 reportes financieros básicos a partir de los asientos publicados en el rango de fechas elegido.</p>
                <p class="font-semibold text-slate-900">Cómo consultarlos e imprimirlos:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Selecciona el rango de fechas y pulsa <strong>Consultar</strong>.</li>
                    <li>Navega entre las 3 pestañas: <strong>Balance de Comprobación (8 Columnas)</strong>, <strong>Estado de Resultados</strong> (Utilidad/Pérdida) y <strong>Balance General</strong> (`Activo = Pasivo + Patrimonio`).</li>
                    <li>Pulsa <strong>Imprimir</strong> para generar la vista limpia en PDF o <strong>Exportar CSV</strong> para trabajar en Excel.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 3: BANCOS, CONCILIACIÓN BANCARIA Y DIVISAS                   -->
    <!-- ===================================================================== -->
    <section id="sec-bancos-divisas" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div>
                <span class="text-xs font-mono font-bold uppercase text-emerald-700">Capítulo 3</span>
                <h2 class="text-xl font-bold text-slate-900">
                    Enlace Bancario, Conciliación Bancaria y Relación en Divisas USD
                </h2>
            </div>
            <div class="flex flex-wrap gap-2 no-print">
                <a href="<?= e(route_url('bancos', 'index')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Enlace Bancario</a>
                <a href="<?= e(route_url('bancos', 'conciliar')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white">Conciliación Bancaria</a>
                <a href="<?= e(route_url('divisas', 'index')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Divisas USD</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 text-xs leading-relaxed text-slate-700">
            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">3.1. Enlace Bancario y Extractos</h3>
                <p><strong>Qué hace:</strong> Gestiona las cuentas bancarias (Bs. o USD) de la empresa y los movimientos importados desde el estado de cuenta del banco.</p>
                <p class="font-semibold text-slate-900">Cómo usarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Registra la cuenta bancaria indicando Banco, últimos dígitos / número de cuenta, moneda (`VES` o `USD`) y cuenta contable asociada.</li>
                    <li>Carga los movimientos del estado de cuenta (manualmente o importando el extracto bancario) para tenerlos disponibles al conciliar.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                <h3 class="font-bold text-sm text-emerald-900">3.2. Conciliación Bancaria (Paso a Paso)</h3>
                <p><strong>Qué hace:</strong> Cruza los movimientos del banco contra el Libro Mayor, guarda borradores o conciliaciones aprobadas y genera el reporte oficial.</p>
                <p class="font-semibold text-slate-900">Cómo conciliar un mes:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Elige la <strong>Cuenta Bancaria</strong> y el <strong>Período</strong>, y pulsa <strong>Cargar Período</strong>.</li>
                    <li>Pulsa <strong>"⚡ Auto-Conciliar por Referencia y Monto"</strong> para que el sistema cruce automáticamente las partidas coincidentes, o marca manualmente las casillas en ambas columnas.</li>
                    <li>Ingresa los saldos y partidas en tránsito (depósitos en tránsito, cheques en tránsito, ND/NC no registradas).</li>
                    <li>Guarda como <strong>Borrador</strong> si aún estás trabajando o como <strong>Conciliada</strong> al finalizar; la página conservará la cuenta y el período seleccionados.</li>
                    <li>En la tabla inferior <strong>Conciliaciones Guardadas</strong> puedes volver a cargar un borrador, imprimir en <strong>formato Estándar o Excel</strong>, o eliminar cualquier registro (borrador o aprobado) con confirmación previa.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">3.3. Relación en Divisas USD</h3>
                <p><strong>Qué hace:</strong> Lleva el control de operaciones y saldos expresados en dólares estadounidenses (`USD`) y su contravalor en Bolívares.</p>
                <p class="font-semibold text-slate-900">Cómo usarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Registra los movimientos en divisas indicando fecha, concepto, monto en USD y tasa de cambio aplicada.</li>
                    <li>Consulta el resumen acumulado y utiliza el botón de impresión para emitir el reporte oficial de relación en divisas.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 4: MÓDULO TRIBUTARIO SENIAT (IVA, ISLR, ART. 72, DEBERES)    -->
    <!-- ===================================================================== -->
    <section id="sec-tributario" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div>
                <span class="text-xs font-mono font-bold uppercase text-amber-700">Capítulo 4</span>
                <h2 class="text-xl font-bold text-slate-900">
                    Tributario SENIAT: Libros de IVA, Retenciones y Deberes Formales
                </h2>
            </div>
            <div class="flex flex-wrap gap-2 no-print">
                <a href="<?= e(route_url('tributario', 'libros')) ?>" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-amber-600 text-white">Libros Compras y Ventas</a>
                <a href="<?= e(route_url('tributario', 'retenciones')) ?>" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Retenciones IVA / ISLR</a>
                <a href="<?= e(route_url('deberes', 'index')) ?>" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Deberes Formales</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs leading-relaxed text-slate-700">
            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">4.1. Libros Auxiliares de Compras y Ventas (IVA)</h3>
                <p><strong>Qué hace:</strong> Registra facturas, notas de débito/crédito, alícuotas (`16%`, `8%`, `31%`, Exento), IGTF (`3%`) y genera el formato oficial SENIAT.</p>
                <p class="font-semibold text-slate-900">Cómo trabajar con ellos:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Elige la pestaña <strong>Libro de Compras</strong> o <strong>Libro de Ventas</strong> y pulsa <strong>"Registrar Factura..."</strong>.</li>
                    <li>Carga RIF, Razón Social, N° de Factura, N° de Control y las bases imponibles correspondientes (el sistema calcula el IVA e IGTF).</li>
                    <li>En Compras, puedes marcar la casilla para generar en el mismo paso la <strong>Retención de IVA</strong> y el <strong>Asiento Contable automático</strong>.</li>
                    <li>Al pulsar <strong>Imprimir</strong> desde la pestaña de Compras o de Ventas, el reporte se abre directamente en el libro correspondiente en formato horizontal oficial. También puedes pulsar <strong>Exportar Libro (CSV/Excel)</strong>.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">4.2. Cuadro Resumen Art. 72 (Forma 30)</h3>
                <p><strong>Qué hace:</strong> Liquida automáticamente el IVA del período comparando Débitos Fiscales contra Créditos Fiscales.</p>
                <p class="font-semibold text-slate-900">Cómo revisarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Abre la tercera pestaña <strong>Resumen Art. 72</strong> dentro de <strong>Libros Compras y Ventas</strong>.</li>
                    <li>Si la empresa trae crédito fiscal a favor del mes anterior, configúralo en el botón <strong>"Parámetros UT"</strong>.</li>
                    <li>Verifica las retenciones de IVA soportadas por clientes y revisa la <strong>Cuota Tributaria a Pagar</strong> o el <strong>Excedente para el próximo mes</strong>.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">4.3. Retenciones IVA / ISLR (Emisión, Edición y Correlativos)</h3>
                <p><strong>Qué hace:</strong> Emite comprobantes oficiales de IVA (14 dígitos `AAAAMM00000001`) y de ISLR (Decreto 1.808 con sustraendo automático para PNR).</p>
                <p class="font-semibold text-slate-900">Cómo operar el módulo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li><strong>Emitir:</strong> Selecciona la pestaña IVA o ISLR, crea el comprobante indicando proveedor, facturas o concepto ISLR y guarda para generar el PDF oficial.</li>
                    <li><strong>Editar comprobantes existentes:</strong> Si necesitas corregir un dato o monto en un comprobante ya emitido, usa la acción <strong>Editar</strong> en la fila del comprobante y guarda los cambios.</li>
                    <li><strong>Gestionar o reiniciar correlativos:</strong> Desde el panel de configuración de correlativos puedes consultar el último número emitido y ajustar o reiniciar la secuencia inicial cuando la empresa lo requiera.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2">
                <h3 class="font-bold text-sm text-amber-900">4.4. Deberes Formales (Alertas, Renovaciones y Soportes)</h3>
                <p><strong>Qué hace:</strong> Controla licencias, solvencias, declaraciones y obligaciones legales con alertas tempranas en el Dashboard.</p>
                <p class="font-semibold text-slate-900">Cómo gestionarlos:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Registra cada obligación con su organismo (SENIAT, Alcaldía, IVSS, INCES, etc.), fecha de emisión y fecha de vencimiento.</li>
                    <li>Cuando una obligación esté próxima a vencer o vencida, aparecerá automáticamente una <strong>alerta en el Dashboard</strong>.</li>
                    <li>Para actualizar una obligación cumplida, usa la gestión de <strong>Renovaciones</strong> actualizando la nueva fecha de vencimiento y estado.</li>
                    <li>Adjunta el <strong>soporte digital (PDF o imagen)</strong> directamente en el registro para tener el expediente completo e imprimir la matriz de cumplimiento.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 5: MÓDULO LABORAL LOTTT                                      -->
    <!-- ===================================================================== -->
    <section id="sec-nomina" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div>
                <span class="text-xs font-mono font-bold uppercase text-indigo-700">Capítulo 5</span>
                <h2 class="text-xl font-bold text-slate-900">
                    Módulo Laboral LOTTT: Trabajadores, Nómina, Cestaticket y Recibos
                </h2>
            </div>
            <div class="flex flex-wrap gap-2 no-print">
                <a href="<?= e(route_url('nomina', 'trabajadores')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Trabajadores</a>
                <a href="<?= e(route_url('nomina', 'index')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-700 hover:bg-emerald-800 text-white">Procesar Nómina</a>
                <a href="<?= e(route_url('nomina', 'cestaticket')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-amber-600 text-white">Cestaticket</a>
                <a href="<?= e(route_url('nomina', 'recibos')) ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800">Recibos</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs leading-relaxed text-slate-700">
            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">5.1. Directorio de Trabajadores y Prestaciones (Art. 142 LOTTT)</h3>
                <p><strong>Qué hace:</strong> Mantiene la ficha del personal y calcula automáticamente antigüedad, salario integral diario y garantía de prestaciones sociales.</p>
                <p class="font-semibold text-slate-900">Cómo usarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Registra Cédula, Nombres, Cargo, Fecha de Ingreso, Cuenta Bancaria (20 dígitos) y Salario Base (puedes escribirlo en <em>Ref. en USD</em> para convertirlo a tasa BCV).</li>
                    <li>Usa <strong>"Parámetros LOTTT / IVSS"</strong> si necesitas ajustar los porcentajes de IVSS (`4%`), RPE (`0,5%`), FAOV (`1%`) o aportes patronales.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">5.2. Cálculo de Nómina y Sábana Imprimible</h3>
                <p><strong>Qué hace:</strong> Liquida la quincena o mes con asignaciones, deducciones parafiscales y asiento contable automático.</p>
                <p class="font-semibold text-slate-900">Cómo procesarla:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Selecciona el período, tipo (1ra Quincena, 2da Quincena o Mensual) y si el mes tiene <strong>4 o 5 lunes</strong> para el cálculo exacto de IVSS y RPE.</li>
                    <li>Ajusta en línea Horas Extras, Bonos o Deducciones adicionales y verifica el Neto a Pagar.</li>
                    <li>Marca <strong>"Generar asiento contable de nómina automáticamente"</strong> si deseas contabilizar el lote en el Libro Diario al aprobar.</li>
                    <li>Desde el lote generado puedes imprimir la <strong>Sábana de Nómina</strong> completa con firmas o exportarla a CSV.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">5.3. Bono de Alimentación (Cestaticket Socialista)</h3>
                <p><strong>Qué hace:</strong> Calcula el beneficio mensual equivalente a `$40 USD × Tasa BCV` y prorratea inasistencias injustificadas.</p>
                <p class="font-semibold text-slate-900">Cómo liquidarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Verifica que la tasa BCV esté actualizada en la barra superior.</li>
                    <li>En la tabla mensual, indica los días de <strong>Inasistencia</strong> (si los hubo): el sistema descuenta automáticamente la alícuota diaria (`Monto Mensual / 30`).</li>
                    <li>Guarda el lote e imprime la relación mensual para respaldo de pago.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">5.4. Recibos de Pago LOTTT (Individuales y Masivos)</h3>
                <p><strong>Qué hace:</strong> Genera los recibos legales de Nómina (Art. 106 LOTTT) y de Cestaticket (Art. 4 Parágrafo Primero) con montos en números y letras.</p>
                <p class="font-semibold text-slate-900">Cómo emitirlos:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Entra a <strong>4. Laboral → Recibos de Pago LOTTT</strong> y selecciona el lote de nómina o cestaticket.</li>
                    <li>Imprime el recibo de un trabajador puntual o pulsa <strong>"Imprimir Todos los Recibos del Lote"</strong> para obtenerlos todos en un solo PDF listos para firma.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 6: ADMINISTRACIÓN, ROLES, RESPALDO Y AUDITORÍA               -->
    <!-- ===================================================================== -->
    <section id="sec-admin" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-200">
            <div>
                <span class="text-xs font-mono font-bold uppercase text-slate-600">Capítulo 6</span>
                <h2 class="text-xl font-bold text-slate-900">
                    Administración y Seguridad: Roles, Usuarios, Respaldo BD y Auditoría
                </h2>
            </div>
            <span class="px-3 py-1 rounded-lg text-[11px] font-mono font-semibold bg-amber-50 text-amber-800 border border-amber-200 self-start">
                Acceso exclusivo para rol ADMIN (salvo consulta de este Manual)
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 text-xs leading-relaxed text-slate-700">
            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">6.1. Usuarios y Permisos por Rol</h3>
                <p><strong>Qué hace:</strong> Controla quién puede acceder al sistema y qué acciones tiene permitidas.</p>
                <ul class="list-disc pl-4 space-y-1">
                    <li><strong>Admin:</strong> Acceso total, incluyendo gestión de usuarios, respaldos de base de datos y auditoría del sistema.</li>
                    <li><strong>Contador:</strong> Operación contable, bancaria, tributaria y de nómina completa (crear, editar, conciliar, emitir comprobantes y cerrar).</li>
                    <li><strong>Asistente:</strong> Consulta de información, reportes e impresiones sin permisos para alterar configuraciones críticas o aprobar/eliminar cierres.</li>
                </ul>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <h3 class="font-bold text-sm text-slate-900">6.2. Respaldo y Restauración de Base de Datos</h3>
                <p><strong>Qué hace:</strong> Genera copias de seguridad completas (`.sql`) de toda la base de datos `juris_contable` y permite restaurarlas.</p>
                <p class="font-semibold text-slate-900">Cómo usarlo:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Ve a <strong>5. Administración → Respaldo Base de Datos</strong>.</li>
                    <li>Pulsa <strong>Generar Respaldo</strong> antes de hacer cierres anuales o cambios masivos y descarga el archivo `.sql` en un lugar seguro.</li>
                    <li>Si necesitas revertir un error grave, selecciona un respaldo guardado o sube el archivo `.sql` para restaurar.</li>
                </ol>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                <h3 class="font-bold text-sm text-emerald-900">6.3. Auditoría del Sistema (Bitácora Global)</h3>
                <p><strong>Qué hace:</strong> Registra automáticamente cada acción ejecutada en el sistema: <em>qué se hizo, quién lo hizo, en qué empresa, fecha/hora e IP</em>.</p>
                <p class="font-semibold text-slate-900">Cómo consultarla:</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Ingresa a <strong>5. Administración → Auditoría del Sistema</strong> (requiere rol `admin`).</li>
                    <li>Filtra por usuario, módulo, acción o rango de fechas para rastrear cualquier creación, edición, anulación o eliminación.</li>
                    <li>Pulsa <strong>Exportar CSV</strong> si necesitas entregar la bitácora como evidencia de control interno.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 7: DIRECTORIO DE REPORTES E IMPRESIÓN LIMPIA                 -->
    <!-- ===================================================================== -->
    <section id="sec-reportes" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="pb-4 mb-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="text-xs font-mono font-bold uppercase text-emerald-700">Capítulo 7</span>
                <h2 class="text-xl font-bold text-slate-900">
                    Directorio de Reportes del Sistema y Consejos de Impresión PDF
                </h2>
            </div>
            <div class="text-[11px] bg-emerald-50 text-emerald-900 border border-emerald-200 rounded-xl px-3 py-1.5">
                <strong>Tip PDF:</strong> Al imprimir desde Chrome o Edge, verifica que la opción <em>"Encabezados y pies de página"</em> esté desmarcada para evitar URLs en los bordes.
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-300 text-[10px] font-bold uppercase text-slate-600">
                        <th class="py-3 px-3">N°</th>
                        <th class="py-3 px-3">Nombre del Reporte Oficial</th>
                        <th class="py-3 px-3">Base Legal / Formato</th>
                        <th class="py-3 px-3">Ubicación en el Menú</th>
                        <th class="py-3 px-3">Formatos Disponibles</th>
                        <th class="py-3 px-3 text-right no-print">Acceso Directo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">01</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Catálogo del Plan de Cuentas</td>
                        <td class="py-2.5 px-3">VEN-NIF (4 Niveles)</td>
                        <td class="py-2.5 px-3">2. Contabilidad → Plan de Cuentas</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Pantalla / Impresión PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('plan_cuentas', 'index')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">02</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Libro Diario Oficial (Tabla Mercantil)</td>
                        <td class="py-2.5 px-3">Art. 34 Código de Comercio</td>
                        <td class="py-2.5 px-3">Libro Diario → <em>Registro Mercantil</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Hoja Foliada / PDF / CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'diarioPrint', ['formato' => 'detallado'])) ?>" target="_blank" class="text-emerald-700 font-bold hover:underline">Imprimir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">03</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Resumen Mensual de Diario por Cuenta</td>
                        <td class="py-2.5 px-3">Folio Sellado (Doble Subrayado)</td>
                        <td class="py-2.5 px-3">Libro Diario → <em>Resumen de Diario (Folio)</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Hoja Foliada / PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'diarioPrint', ['formato' => 'resumen'])) ?>" target="_blank" class="text-emerald-700 font-bold hover:underline">Imprimir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">04</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Mayor Analítico Resumido por Mes</td>
                        <td class="py-2.5 px-3">Folio Sellado (<code>MOVIMIENTO DEL MES</code>)</td>
                        <td class="py-2.5 px-3">Libro Mayor → <em>Formato Folio</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Hoja Foliada / PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'mayorPrint', ['formato' => 'clasico', 'agrupar_mes' => '1'])) ?>" target="_blank" class="text-emerald-700 font-bold hover:underline">Imprimir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">05</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Mayor Analítico Detallado por Asiento</td>
                        <td class="py-2.5 px-3">Art. 32 Código de Comercio</td>
                        <td class="py-2.5 px-3">Libro Mayor → <em>Detallado</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Hoja Foliada / PDF / CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'mayorPrint', ['formato' => 'clasico', 'agrupar_mes' => '0'])) ?>" target="_blank" class="text-emerald-700 font-bold hover:underline">Imprimir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">06</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Libro Mayor en Tabla Mercantil</td>
                        <td class="py-2.5 px-3">Cuadro Fiscal por Cuenta</td>
                        <td class="py-2.5 px-3">Libro Mayor → <em>Tabla Mercantil</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Hoja Foliada / PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'mayorPrint', ['formato' => 'tabla'])) ?>" target="_blank" class="text-emerald-700 font-bold hover:underline">Imprimir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">07</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Balance de Comprobación (8 Columnas)</td>
                        <td class="py-2.5 px-3">Saldos Anteriores, Mes y Finales</td>
                        <td class="py-2.5 px-3">Estados Financieros → <em>Comprobación</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">PDF / Excel CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'estados', ['tab' => 'comprobacion'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">08</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Estado de Resultados (Ganancias y Pérdidas)</td>
                        <td class="py-2.5 px-3">Ingresos - Costos - Gastos</td>
                        <td class="py-2.5 px-3">Estados Financieros → <em>Estado de Resultados</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">PDF / Excel CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'estados', ['tab' => 'resultados'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">09</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Balance General (Situación Financiera)</td>
                        <td class="py-2.5 px-3">Activo = Pasivo + Patrimonio</td>
                        <td class="py-2.5 px-3">Estados Financieros → <em>Balance General</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">PDF / Excel CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('contabilidad', 'estados', ['tab' => 'general'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">10</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Reporte de Conciliación Bancaria</td>
                        <td class="py-2.5 px-3">Doble Formato (Estándar y Excel)</td>
                        <td class="py-2.5 px-3">2. Contabilidad → Conciliación Bancaria</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Estándar PDF / Formato Excel</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('bancos', 'conciliar')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">11</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Relación de Operaciones en Divisas USD</td>
                        <td class="py-2.5 px-3">Control USD / BCV</td>
                        <td class="py-2.5 px-3">2. Contabilidad → Relación en Divisas USD</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Impresión PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('divisas', 'index')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">12</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Libro Auxiliar de Compras SENIAT</td>
                        <td class="py-2.5 px-3">Art. 75 Reglamento Ley IVA</td>
                        <td class="py-2.5 px-3">3. Tributario → Libros Compras y Ventas</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Horizontal PDF / Excel CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('tributario', 'libros', ['tab' => 'compras'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">13</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Libro Auxiliar de Ventas SENIAT</td>
                        <td class="py-2.5 px-3">Art. 76–77 Reglamento Ley IVA</td>
                        <td class="py-2.5 px-3">3. Tributario → Libros Compras y Ventas</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Horizontal PDF / Excel CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('tributario', 'libros', ['tab' => 'ventas'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">14</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Cuadro Resumen Art. 72 (Forma 30 IVA)</td>
                        <td class="py-2.5 px-3">Art. 72 Reglamento Ley IVA</td>
                        <td class="py-2.5 px-3">Libros → Pestaña <em>Resumen Art. 72</em></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">PDF / Incluido en CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('tributario', 'libros', ['tab' => 'resumen72'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">15</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Comprobante de Retención de IVA (14 dígitos)</td>
                        <td class="py-2.5 px-3">Providencia SNAT/2015/0049</td>
                        <td class="py-2.5 px-3">3. Tributario → Retenciones IVA / ISLR</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Vista Oficial Imprimible PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('tributario', 'retenciones', ['tab' => 'iva'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">16</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Comprobante de Retención de ISLR</td>
                        <td class="py-2.5 px-3">Decreto 1.808 (Art. 24)</td>
                        <td class="py-2.5 px-3">3. Tributario → Retenciones IVA / ISLR</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Vista Oficial Imprimible PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('tributario', 'retenciones', ['tab' => 'islr'])) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">17</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Matriz de Cumplimiento de Deberes Formales</td>
                        <td class="py-2.5 px-3">Control de Vencimientos y Soportes</td>
                        <td class="py-2.5 px-3">3. Tributario → Deberes Formales</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Impresión PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('deberes', 'index')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">18</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Antigüedad y Prestaciones Sociales</td>
                        <td class="py-2.5 px-3">Art. 142 LOTTT</td>
                        <td class="py-2.5 px-3">4. Laboral → Directorio Trabajadores</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Pantalla / Impresión</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('nomina', 'trabajadores')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">19</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Sábana General de Nómina Quincenal / Mensual</td>
                        <td class="py-2.5 px-3">LOTTT / IVSS / RPE / FAOV</td>
                        <td class="py-2.5 px-3">4. Laboral → Nómina Quincenal / Mes</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Sábana PDF / Excel CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('nomina', 'index')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">20</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Relación Mensual de Bono de Alimentación</td>
                        <td class="py-2.5 px-3">Ley Cestaticket Socialista</td>
                        <td class="py-2.5 px-3">4. Laboral → Bono de Alimentación</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Relación PDF / Excel CSV</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('nomina', 'cestaticket')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 font-mono font-bold">21</td>
                        <td class="py-2.5 px-3 font-semibold text-slate-900">Recibos de Pago Nómina y Cestaticket</td>
                        <td class="py-2.5 px-3">Art. 106 LOTTT / Art. 4 Cestaticket</td>
                        <td class="py-2.5 px-3">4. Laboral → Recibos de Pago LOTTT</td>
                        <td class="py-2.5 px-3 font-mono text-[11px]">Individual / Masivo PDF</td>
                        <td class="py-2.5 px-3 text-right no-print"><a href="<?= e(route_url('nomina', 'recibos')) ?>" class="text-emerald-700 font-bold hover:underline">Abrir →</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- CAPÍTULO 8: RUTINA DE CIERRE MENSUAL                                  -->
    <!-- ===================================================================== -->
    <section id="sec-cierre" class="bloque-manual bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="pb-4 mb-5 border-b border-slate-200">
            <span class="text-xs font-mono font-bold uppercase text-amber-700">Capítulo 8</span>
            <h2 class="text-xl font-bold text-slate-900">
                Lista de Chequeo: ¿Qué orden seguir cada quincena y cada fin de mes?
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-4 text-xs text-slate-700">
            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200">
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono font-bold text-[11px]">PASO 1 • DIARIO</span>
                <h3 class="font-bold text-slate-900 mt-2 mb-1">Cargar Compras y Ventas</h3>
                <p>Verifica la empresa activa en la barra superior, registra facturas en <strong>Libros de Compras y Ventas</strong> con asiento automático y emite las retenciones de IVA e ISLR.</p>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200">
                <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-mono font-bold text-[11px]">PASO 2 • DÍA 15 Y 30</span>
                <h3 class="font-bold text-slate-900 mt-2 mb-1">Procesar Nómina y Cestaticket</h3>
                <p>Actualiza la <strong>Tasa BCV</strong>, liquida la quincena en <strong>Nómina</strong> con asiento automático, procesa el <strong>Bono de Alimentación</strong> e imprime la sábana y recibos.</p>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200">
                <span class="px-2 py-0.5 rounded bg-teal-100 text-teal-800 font-mono font-bold text-[11px]">PASO 3 • BANCOS</span>
                <h3 class="font-bold text-slate-900 mt-2 mb-1">Conciliar Cuentas Bancarias</h3>
                <p>Importa el extracto en <strong>Enlace Bancario</strong>, ejecuta <strong>Auto-Conciliar</strong> en la mesa de conciliación, aprueba el cierre mensual e imprime el reporte.</p>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200">
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-mono font-bold text-[11px]">PASO 4 • SENIAT</span>
                <h3 class="font-bold text-slate-900 mt-2 mb-1">IVA y Deberes Formales</h3>
                <p>Revisa <strong>Resumen Art. 72 (Forma 30)</strong>, exporta los libros a Excel, y verifica en <strong>Deberes Formales</strong> que no existan renovaciones vencidas.</p>
            </div>

            <div class="tarjeta-manual p-4 rounded-xl bg-slate-50 border border-slate-200">
                <span class="px-2 py-0.5 rounded bg-sky-100 text-sky-800 font-mono font-bold text-[11px]">PASO 5 • CIERRE</span>
                <h3 class="font-bold text-slate-900 mt-2 mb-1">Estados, Folios y Respaldo</h3>
                <p>Registra ajustes en <strong>Libro Diario</strong>, valida <strong>Estados Financieros</strong>, imprime Diario y Mayor foliados y genera un <strong>Respaldo BD</strong>.</p>
            </div>
        </div>
    </section>

</div>

<script>
function filtrarSeccionesManual(termino) {
    const norm = (s) => (s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const q = norm(termino);
    const bloques = document.querySelectorAll('.bloque-manual');
    const aviso = document.getElementById('manualSinResultados');
    const lbl = document.getElementById('lblContadorResultadosManual');
    let seccionesVisibles = 0;

    bloques.forEach((sec) => {
        const tarjetas = sec.querySelectorAll('.tarjeta-manual');
        if (!q) {
            sec.style.display = '';
            tarjetas.forEach((t) => { t.style.display = ''; });
            seccionesVisibles++;
            return;
        }

        if (tarjetas.length > 0) {
            let tarjetasVisibles = 0;
            const tituloSeccion = norm(sec.querySelector('h2')?.textContent);
            const coincideTitulo = tituloSeccion.includes(q);
            tarjetas.forEach((t) => {
                const match = coincideTitulo || norm(t.textContent).includes(q);
                t.style.display = match ? '' : 'none';
                if (match) tarjetasVisibles++;
            });
            sec.style.display = tarjetasVisibles > 0 ? '' : 'none';
            if (tarjetasVisibles > 0) seccionesVisibles++;
        } else {
            const match = norm(sec.textContent).includes(q);
            sec.style.display = match ? '' : 'none';
            if (match) seccionesVisibles++;
        }
    });

    if (aviso) {
        aviso.classList.toggle('hidden', seccionesVisibles > 0);
    }
    if (lbl) {
        if (!q) {
            lbl.classList.add('hidden');
            lbl.textContent = '';
        } else {
            lbl.classList.remove('hidden');
            lbl.textContent = seccionesVisibles + ' capítulo' + (seccionesVisibles === 1 ? '' : 's') + ' encontrado' + (seccionesVisibles === 1 ? '' : 's');
        }
    }
}
</script>
