@extends('includes.dashboard')
@section('headerLogo')
    <span class="etiquetaLogoMaquinas">@svg('maquinas', 'iconoMaquinas')</span>
@endsection

@section('estilos')
    <style>
        .ci { padding:6px 4px 40px; color:#1e293b; }
        .ci-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:12px; }
        .ci-head h3 { margin:0; font-weight:600; font-size:22px; }
        .ci-head h3 i { color:#6366f1; margin-right:6px; }
        .ci-head small { color:#64748b; font-size:12px; display:block; margin-top:2px; }
        .ci-tabs { display:inline-flex; padding:3px; background:#f1f5f9; border-radius:10px; }
        .ci-tabs button { height:32px; border:none; background:transparent; color:#64748b; border-radius:8px; padding:0 14px; font-size:13px; font-weight:500; }
        .ci-tabs button.active { background:#fff; color:#4f46e5; box-shadow:0 1px 3px rgba(15,23,42,.12); }
        .ci-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px; margin-bottom:14px; }

        /* Dropzone */
        .ci-drop { border:2px dashed #c7d2fe; border-radius:12px; background:#f8faff; padding:26px 16px; text-align:center; color:#475569; cursor:pointer; transition:all .15s; }
        .ci-drop.over { background:#eef2ff; border-color:#6366f1; }
        .ci-drop i { font-size:30px; color:#6366f1; display:block; margin-bottom:6px; }
        .ci-drop b { color:#1e293b; }
        .ci-drop small { display:block; color:#94a3b8; margin-top:4px; }

        /* Toolbar */
        .ci-toolbar { display:flex; flex-wrap:wrap; align-items:center; gap:8px 10px; margin-bottom:10px; }
        .ci-toolbar .sep { flex:1; }
        .ci-toolbar select, .ci-toolbar input { height:32px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:13px; background:#fff; color:#334155; }
        .ci-btn { height:32px; border:1px solid #e2e8f0; background:#fff; color:#334155; border-radius:8px; padding:0 12px; font-size:13px; font-weight:500; white-space:nowrap; }
        .ci-btn:hover { border-color:#a5b4fc; }
        .ci-btn.prim { background:#4f46e5; border-color:#4f46e5; color:#fff; }
        .ci-btn.prim:hover { background:#4338ca; }
        .ci-btn:disabled { opacity:.5; cursor:not-allowed; }
        .ci-btn.xs { height:26px; padding:0 8px; font-size:12px; }
        .ci-resumen { font-size:12px; color:#64748b; }
        .ci-resumen b { color:#1e293b; }

        /* Tabla bandeja */
        .ci-tabla-wrap { overflow-x:auto; }
        table.ci-tabla { width:100%; border-collapse:separate; border-spacing:0; font-size:12.5px; }
        .ci-tabla th { background:#f8fafc; color:#64748b; font-weight:600; text-transform:uppercase; font-size:11px; letter-spacing:.3px; padding:8px; border-bottom:1px solid #e2e8f0; white-space:nowrap; position:sticky; top:0; }
        .ci-tabla td { padding:7px 8px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
        .ci-tabla tr.grupo td { background:#f8fafc; font-weight:600; color:#475569; font-size:12px; padding:6px 8px; }
        .ci-tabla select, .ci-tabla input { height:28px; border:1px solid #e2e8f0; border-radius:6px; padding:0 6px; font-size:12px; background:#fff; max-width:190px; }
        .ci-tabla input.hash { width:150px; font-family:monospace; font-size:11px; }
        .ci-tabla .falta { border-color:#fca5a5; background:#fff7f7; }
        .ci-nombre { font-weight:600; color:#1e293b; word-break:break-all; min-width:170px; max-width:300px; }
        table.ci-tabla.ancha { min-width:1050px; } /* solo bandeja/bitácora: scrollean de costado en pantallas angostas */
        /* Detalle de celda (modal) */
        .ci-det-item { border:1px solid #e2e8f0; border-radius:8px; padding:8px 10px; margin-bottom:8px; }
        .ci-det-item .cab { display:flex; flex-wrap:wrap; align-items:center; gap:6px 12px; font-size:12px; color:#475569; }
        .ci-det-item .arch { font-weight:600; color:#1e293b; word-break:break-all; margin:4px 0 2px; }
        .ci-det-item .ci-hash { word-break:break-all; }
        #ciModal .ci-tabla-wrap { max-width:100%; }
        .ci-sub { color:#94a3b8; font-size:11px; }
        .ci-avisos { margin:3px 0 0; padding:0; list-style:none; }
        .ci-avisos li { font-size:11px; color:#b45309; }
        .ci-avisos li.info { color:#64748b; }
        .ci-hash { font-family:monospace; font-size:11px; color:#475569; }
        .ci-hash.ok { color:#15803d; } .ci-hash.mal { color:#b91c1c; }
        .ci-chip { display:inline-block; border-radius:10px; padding:2px 9px; font-size:11px; font-weight:600; white-space:nowrap; }
        .ci-chip.listo { background:#dcfce7; color:#166534; }
        .ci-chip.incompleto { background:#fef3c7; color:#92400e; }
        .ci-chip.bloqueado, .ci-chip.error { background:#fee2e2; color:#991b1b; }
        .ci-chip.conflicto { background:#ffedd5; color:#9a3412; }
        .ci-chip.importando, .ci-chip.detectando, .ci-chip.encola { background:#e0e7ff; color:#3730a3; }
        .ci-chip.importado { background:#4f46e5; color:#fff; }
        .ci-chip.noimporta, .ci-chip.duplicado, .ci-chip.descartado { background:#f1f5f9; color:#64748b; }
        .ci-msg { font-size:11px; color:#475569; margin-top:3px; max-width:320px; }
        .ci-msg.err { color:#b91c1c; }
        .ci-detalle { font-size:11px; color:#64748b; max-height:90px; overflow:auto; margin:3px 0 0; padding-left:16px; }
        .ci-vacio { text-align:center; color:#94a3b8; padding:24px; }
        .ci-huerfanos { margin-top:10px; font-size:12px; }
        .ci-huerfanos .item { display:flex; align-items:center; gap:8px; padding:4px 0; }

        /* Progreso */
        .ci-progreso { display:none; align-items:center; gap:10px; margin:6px 0 10px; font-size:12px; color:#475569; }
        .ci-progreso .barra { flex:1; height:8px; background:#e2e8f0; border-radius:4px; overflow:hidden; }
        .ci-progreso .barra div { height:100%; background:#6366f1; width:0; transition:width .2s; }

        /* Seguimiento */
        .ci-seg-ctrl { display:flex; flex-wrap:wrap; align-items:center; gap:10px; margin-bottom:12px; }
        .ci-seg-ctrl input[type=month] { height:32px; border:1px solid #e2e8f0; border-radius:8px; padding:0 8px; font-size:13px; }
        .ci-seg-tabs { display:inline-flex; flex-wrap:wrap; gap:4px; }
        .ci-seg-tabs button { height:30px; border:1px solid #e2e8f0; background:#fff; color:#475569; border-radius:15px; padding:0 12px; font-size:12px; font-weight:500; }
        .ci-seg-tabs button.active { background:#4f46e5; border-color:#4f46e5; color:#fff; }
        table.ci-grilla { border-collapse:separate; border-spacing:0; font-size:12px; width:100%; }
        .ci-grilla th { background:#f8fafc; color:#475569; font-weight:600; font-size:11px; padding:5px 4px; text-align:center; border-bottom:1px solid #e2e8f0; border-right:1px solid #f1f5f9; white-space:nowrap; }
        .ci-grilla th.g { border-bottom:1px solid #e2e8f0; text-transform:uppercase; letter-spacing:.3px; color:#64748b; }
        .ci-grilla td { text-align:center; padding:4px; border-bottom:1px solid #f1f5f9; border-right:1px solid #f8fafc; cursor:pointer; position:relative; }
        .ci-grilla td.dia { text-align:left; font-weight:600; color:#334155; white-space:nowrap; cursor:default; padding-left:8px; }
        .ci-grilla tr.finde td.dia { color:#94a3b8; }
        .ci-grilla tr.futuro td { opacity:.35; }
        .ci-grilla tr:hover td { background:#fafbff; }
        .ci-grilla .si { color:#16a34a; font-weight:700; }
        .ci-grilla .si.val { color:#15803d; }
        .ci-grilla .no { color:#e2e8f0; }
        .ci-grilla .num { color:#16a34a; font-weight:600; }
        .ci-grilla .pto { position:absolute; top:3px; right:3px; width:6px; height:6px; border-radius:50%; background:#6366f1; }
        .ci-grilla .pto.err { background:#ef4444; }
        .ci-leyenda { font-size:11px; color:#64748b; margin-top:8px; display:flex; flex-wrap:wrap; gap:14px; }
        .ci-leyenda .pto { display:inline-block; width:7px; height:7px; border-radius:50%; background:#6366f1; margin-right:4px; }
        .ci-leyenda .pto.err { background:#ef4444; }
        .ci-pag { display:flex; justify-content:flex-end; align-items:center; gap:8px; margin-top:8px; font-size:12px; color:#64748b; }
        .ci-modal-pre { max-height:420px; overflow:auto; background:#0f172a; color:#e2e8f0; font-size:11px; padding:10px; border-radius:8px; white-space:pre; }
    </style>
@endsection

@section('contenidoVista')
    <div class="ci">
        <div class="ci-head">
            <div>
                <h3><i class="fa fa-inbox"></i> Central de Importaciones</h3>
                <small>Soltá todos los archivos juntos: cada uno se envía al importador de su módulo (Máquinas, Mesas, Bingo, AE, Registros DNI), igual que desde su pestaña.</small>
            </div>
            <div class="ci-tabs">
                <button type="button" class="active" data-ci-tab="bandeja"><i class="fa fa-upload"></i> Bandeja</button>
                <button type="button" data-ci-tab="seguimiento"><i class="fa fa-calendar-check-o"></i> Seguimiento</button>
            </div>
        </div>

        {{-- ===================== BANDEJA ===================== --}}
        <div data-ci-panel="bandeja">
            <div class="ci-card">
                {{-- Inputs fuera de #ciDrop: adentro, su click burbujeaba a la zona y abría el selector de archivos --}}
                <input type="file" id="ciInput" multiple style="display:none">
                <input type="file" id="ciInputCarpeta" webkitdirectory directory multiple style="display:none">
                <div class="ci-drop" id="ciDrop">
                    <i class="fa fa-cloud-upload"></i>
                    <b>Arrastrá acá archivos o carpetas</b> o hacé click para elegir archivos
                    <div style="margin-top:8px"><button type="button" class="ci-btn xs" id="ciElegirCarpeta"><i class="fa fa-folder-open-o"></i> Elegir carpeta</button></div>
                    <small>CSV, TXT, XLSX/XLS/ODS, ZIP (se descomprimen) y sus .md5 (se emparejan solos por nombre).
                        Si subís una carpeta, su ruta (ej. <i>csf/usd</i>) se usa para completar casino, moneda y tipo.</small>
                </div>
            </div>

            <div class="ci-card">
                <div class="ci-toolbar">
                    <select id="ciFiltroTipo"><option value="">Todos los tipos</option></select>
                    <select id="ciFiltroEstado">
                        <option value="">Todos los estados</option>
                        <option value="listo">Listos</option>
                        <option value="pendiente">Requieren atención</option>
                        <option value="importado">Importados</option>
                        <option value="error">Con error</option>
                        <option value="noimporta">No se importan</option>
                    </select>
                    <span class="ci-resumen" id="ciResumen"></span>
                    <span class="sep"></span>
                    <button type="button" class="ci-btn" id="ciGenerarBeneficio" style="display:none" title="Arma el beneficio mensual CME/CSF con la fila CTR de cada producido de la bandeja (como generar_beneficio_sfemel.html)"><i class="fa fa-magic"></i> Generar beneficio mensual</button>
                    <button type="button" class="ci-btn" id="ciLimpiar" title="Quita de la bandeja los importados, descartados y los que no se importan"><i class="fa fa-eraser"></i> Limpiar</button>
                    <button type="button" class="ci-btn prim" id="ciImportarTodos" disabled><i class="fa fa-play"></i> Importar todos los listos</button>
                </div>
                <div class="ci-progreso" id="ciProgreso">
                    <span id="ciProgresoTxt"></span>
                    <div class="barra"><div></div></div>
                    <button type="button" class="ci-btn xs" id="ciCancelar">Cancelar lo pendiente</button>
                </div>
                <div class="ci-tabla-wrap">
                    <table class="ci-tabla ancha">
                        <thead>
                        <tr>
                            <th>Archivo</th><th>Tipo</th><th>Casino / plataforma</th><th>Moneda</th><th>Fecha</th><th>Hash MD5</th><th>Estado</th><th></th>
                        </tr>
                        </thead>
                        <tbody id="ciCuerpo">
                        <tr><td colspan="8" class="ci-vacio">Todavía no hay archivos en la bandeja.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="ci-huerfanos" id="ciHuerfanos"></div>
            </div>
        </div>

        {{-- ===================== SEGUIMIENTO ===================== --}}
        <div data-ci-panel="seguimiento" style="display:none">
            <div class="ci-card">
                <div class="ci-seg-ctrl">
                    <input type="month" id="ciSegMes">
                    <div class="ci-seg-tabs" id="ciSegTabs"></div>
                    <span class="sep" style="flex:1"></span>
                    <button type="button" class="ci-btn xs" id="ciSegRecargar"><i class="fa fa-refresh"></i> Actualizar</button>
                </div>
                <div class="ci-tabla-wrap" id="ciSegGrilla"><div class="ci-vacio">Cargando…</div></div>
                <div class="ci-leyenda">
                    <span><span class="si" style="color:#16a34a;font-weight:700">✓</span> importado en el sistema (incluye lo subido desde las pestañas originales)</span>
                    <span><b style="color:#15803d">✓</b><sup>v</sup> validado / cerrado</span>
                    <span><span class="pto"></span>subido por la central</span>
                    <span><span class="pto err"></span>la central registró un error</span>
                    <span>Fechas = fecha de producción (el contador CME/CSF se muestra en la fecha del archivo). AE = día de carga.</span>
                </div>
            </div>

            <div class="ci-card">
                <div class="ci-toolbar">
                    <b style="font-size:13px">Bitácora de la central</b>
                    <span class="sep"></span>
                    <input type="date" id="ciBitDesde" title="Subido desde">
                    <input type="date" id="ciBitHasta" title="Subido hasta">
                    <select id="ciBitTipo"><option value="">Todos los tipos</option></select>
                    <select id="ciBitEstado"><option value="">Todos</option><option value="ok">OK</option><option value="error">Error</option></select>
                    <input type="text" id="ciBitNombre" placeholder="Nombre de archivo">
                    <button type="button" class="ci-btn xs" id="ciBitBuscar"><i class="fa fa-search"></i> Buscar</button>
                </div>
                <div class="ci-tabla-wrap">
                    <table class="ci-tabla ancha">
                        <thead><tr><th>Subido</th><th>Usuario</th><th>Tipo</th><th>Archivo</th><th>Casino / plat.</th><th>Mon.</th><th>Fecha prod.</th><th>MD5 calc. / recibido</th><th>Resultado</th></tr></thead>
                        <tbody id="ciBitCuerpo"></tbody>
                    </table>
                </div>
                <div class="ci-pag" id="ciBitPag"></div>
            </div>
        </div>
    </div>

    {{-- Modal genérico --}}
    <div class="modal fade" id="ciModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" id="ciModalTitulo"></h4>
                </div>
                <div class="modal-body" id="ciModalCuerpo"></div>
                <div class="modal-footer" id="ciModalPie"></div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="/js/lib/spark-md5.js"></script>
    <script src="/js/lib/xlsx.min.js"></script>
    <script>
        window.CI_DATOS = {
            casinos: {!! json_encode($casinos) !!},
            plataformas: {!! json_encode($plataformas) !!},
            monedas: {!! json_encode($monedas) !!},
            hoy: '{{ date('Y-m-d') }}'
        };
    </script>
    @foreach(['lib_zip_sha256', 'catalogo', 'detectores', 'adaptadores', 'bandeja', 'seguimiento'] as $js)
        <script src="/js/central_importaciones/{{ $js }}.js?v={{ filemtime(public_path('js/central_importaciones/'.$js.'.js')) }}"></script>
    @endforeach
@endsection
