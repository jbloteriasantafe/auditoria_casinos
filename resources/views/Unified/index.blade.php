@extends('includes.dashboard')
@section('headerLogo')
    <span class="etiquetaLogoMaquinas">@svg('maquinas', 'iconoMaquinas')</span>
@endsection

@section('estilos')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="/css/fileinput.css" media="all" rel="stylesheet" type="text/css" />
    <link href="/themes/explorer/theme.css" media="all" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="/css/lista-datos.css">
    <link rel="stylesheet" href="/css/paginacion.css">
    <link rel="stylesheet" href="/css/hyper_modal.css?v={{ filemtime(public_path('css/hyper_modal.css')) }}">
    <!-- CSS Inlined for reliability -->
    <style>
        /* --- HYPER-MODERN INLINE STYLES (DENSE MODE) --- */
        /* @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap'); */

        .modal-content {
            border-radius: 15px;
            /* Reduced from 20px */
            border: none;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            font-family: 'Inter', sans-serif;
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom: none;
            padding: 10px 20px;
            /* Reduced padding */
            border-radius: 15px 15px 0 0;
        }

        .modal-title {
            font-weight: 700;
            letter-spacing: 0.5px;
            font-size: 20px;
            color: white !important;
        }

        /* Smaller title */
        .close {
            color: white !important;
            opacity: 0.8;
            text-shadow: none;
            font-size: 24px;
            font-weight: 300;
            margin-top: -2px;
        }

        .modal-body {
            padding: 15px 25px;
            background-color: #f8fafc;
        }

        /* Reduced padding */
        .modal-footer {
            border-top: 1px solid #e2e8f0;
            padding: 10px 20px;
            background-color: #f8fafc;
            border-radius: 0 0 15px 15px;
        }

        /* Stepper (Restored Structure + Dense Mode) */
        .stepper-wrapper {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px;
            position: relative;
        }

        .stepper-wrapper::before {
            content: '';
            position: absolute;
            top: 14px;
            left: 0;
            width: 100%;
            height: 2px;
            background: #e2e8f0;
            z-index: 0;
        }

        .stepper-item {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            flex: 1;
            z-index: 1;
        }

        .step-counter {
            width: 30px;
            height: 30px;
            /* Dense but circular */
            border-radius: 50%;
            background: white;
            border: 2px solid #e2e8f0;
            color: #94a3b8;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 5px;
            transition: all 0.3s ease;
        }

        .step-name {
            font-size: 12px;
            color: #94a3b8;
            font-weight: 500;
        }

        .stepper-item.active .step-counter {
            border-color: #764ba2;
            background: #764ba2;
            color: white;
            box-shadow: 0 0 0 4px rgba(118, 75, 162, 0.2);
        }

        .stepper-item.active .step-name {
            color: #764ba2;
            font-weight: 700;
        }

        .stepper-item.completed .step-counter {
            border-color: #10b981;
            background: #10b981;
            color: white;
        }

        /* Inputs Compact */
        .form-group {
            margin-bottom: 12px;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            height: 36px;
            font-size: 13px;
            box-shadow: none;
        }

        label {
            color: #475569;
            font-weight: 600;
            margin-bottom: 4px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .row {
            margin-bottom: 0px;
        }

        /* Buttons Compact */
        .btn {
            border-radius: 8px;
            padding: 8px 20px;
            font-size: 13px;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
            box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.3);
            color: white !important;
            border: none !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            box-shadow: 0 4px 6px -1px rgba(118, 75, 162, 0.3);
            color: white !important;
            border: none !important;
        }

        /* Chat Bubbles */
        .burbuja-chat {
            border-radius: 15px;
            padding: 10px 15px;
            margin-bottom: 10px;
            max-width: 80%;
        }

        .burbuja-propia {
            background-color: #dcf8c6;
            float: right;
            clear: both;
        }

        .burbuja-ajena {
            background-color: #f1f0f0;
            float: left;
            clear: both;
        }

        /* Modern Dropzones */
        .dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            background-color: #f8fafc;
            transition: all 0.3s ease;
            position: relative;
            cursor: pointer;
        }

        .dropzone:hover {
            border-color: #764ba2;
            background-color: #f3f4f6;
            transform: translateY(-2px);
        }

        .dropzone label {
            display: block;
            margin-bottom: 10px;
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .dropzone .input-group {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
        }

        .dropzone .form-control {
            background: white;
            border: 1px solid #e2e8f0;
            height: 40px;
        }

        .dropzone .btn {
            padding: 8px 15px;
            border-radius: 0 8px 8px 0;
        }

        /* Wizard Step 2 — Responsive form layout */
        .wiz-label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            color: #374151;
            letter-spacing: 0.3px;
        }

        .wiz-field {
            margin-bottom: 20px;
        }

        .wiz-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .wiz-col {
            flex: 1 1 200px;
            min-width: 0;
        }

        @media (max-width: 576px) {
            .wiz-row {
                flex-direction: column;
                gap: 0;
            }

            .wiz-col {
                margin-bottom: 15px;
            }
        }
    </style>
    <script>
        // Global function called by Card Clicks
        function selectTaskType(type) {
            // Specify mode to backend/hidden input
            $('#selTipoTarea').val(type);

            // Highlight selected card
            $('.card-type').css('border-color', 'transparent').css('background', 'white');
            $('[onclick="selectTaskType(\'' + type + '\')"] .card-type').css('border-color', '#3b82f6').css('background', '#eff6ff');

            // Toggle Sections (Simple Show/Hide)
            if (type === 'MARKETING') {
                $('.section-marketing').show();
                $('.section-fiscalizacion').hide();

                // Required Logic (Disable hidden inputs so HTML5 validation ignores them)
                $('.section-fiscalizacion select').prop('disabled', true);
                $('.section-marketing select').prop('disabled', false);

            } else {
                $('.section-marketing').hide();
                $('.section-fiscalizacion').show();

                // Required Logic
                $('.section-marketing select').prop('disabled', true);
                $('.section-fiscalizacion select').prop('disabled', false);
            }

            // Show Wizard Step 1
            $('#step1Content').fadeIn();
        }
    </script>

    <style>
        /* === MODAL DETALLE TRAMITE === */
        #modalDetalleTramite .modal-body {
            padding: 0 !important;
            background: #f1f5f9;
        }

        #modalDetalleTramite .tab-content {
            padding: 20px;
        }

        /* Panel styles with visible borders */
        #modalDetalleTramite .panel {
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.06);
            margin-bottom: 15px;
            border-radius: 8px;
            overflow: hidden;
        }

        #modalDetalleTramite .panel-heading {
            padding: 12px 15px;
            font-weight: 600;
            font-size: 13px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            margin: 0;
            overflow: hidden;
        }

        #modalDetalleTramite .panel-body {
            padding: 15px;
            background: white;
            overflow: hidden;
        }

        /* Table in panels */
        #modalDetalleTramite .table {
            margin-bottom: 0;
        }

        #modalDetalleTramite .table td {
            padding: 8px 10px;
            border-color: #f1f5f9;
            word-break: break-word;
        }

        #modalDetalleTramite .table td:first-child {
            color: #64748b;
            font-size: 12px;
            white-space: nowrap;
        }

        /* Fix 2-column layout */
        #modalDetalleTramite .tab-pane>.row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        #modalDetalleTramite .col-md-7 {
            flex: 0 0 58.333%;
            max-width: 58.333%;
            padding: 0 10px;
        }

        #modalDetalleTramite .col-md-5 {
            flex: 0 0 41.667%;
            max-width: 41.667%;
            padding: 0 10px;
        }

        /* Adjuntos: cada tipo es su propio panel; sin efecto hover que mueva nada */
        #modalDetalleTramite .adjuntos-lista>.panel {
            margin-bottom: 10px;
            overflow: hidden;
        }

        /* Wizard paso 3: dropzones en grilla flex pareja con separación (Anexos ya no "se pasea") */
        #step3Content .row {
            display: flex;
            flex-wrap: wrap;
        }

        #step3Content .row>[class*="col-"] {
            margin-bottom: 15px;
            display: flex;
        }

        #step3Content .dropzone {
            width: 100%;
        }

        /* Nombre de archivo más legible */
        #modalDetalleTramite .adjuntos-lista .nombre-archivo {
            max-width: 280px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: inline-block;
            vertical-align: middle;
            font-size: 12px;
        }

        /* Comment area */
        #modalDetalleTramite .comentarios-lista {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px;
            background: #fafafa;
            min-height: 80px;
        }

        #modalDetalleTramite .input-comentario {
            border-radius: 20px !important;
            padding-left: 15px;
            border: 1px solid #e2e8f0;
        }

        #modalDetalleTramite .btn-enviar-comentario {
            border-radius: 0 20px 20px 0 !important;
        }

        /* Timeline styling */
        #modalDetalleTramite .timeline-movimientos {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px;
            background: #fafafa;
        }

        #modalDetalleTramite .timeline-movimientos>div {
            font-size: 12px;
            padding: 8px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        #modalDetalleTramite .timeline-movimientos>div:last-child {
            border-bottom: none;
        }

        /* ===== Calendario de eventos ===== */
        #modalCalendarioEventos .modal-content { border-radius:10px; overflow:hidden; border:none; }
        #modalCalendarioEventos .modal-body { background:#fff; padding:18px 22px 20px; }
        .cal-ev-toolbar { display:flex; flex-wrap:wrap; align-items:center; gap:14px 18px; padding-bottom:14px; border-bottom:1px solid #eef2f7; }
        /* Pestañas como control segmentado */
        .cal-ev-seg { display:inline-flex; list-style:none; margin:0; padding:3px; background:#f1f5f9; border-radius:10px; }
        .cal-ev-seg li a { display:block; padding:6px 14px; border-radius:8px; color:#64748b; font-size:13px; font-weight:500;
            text-decoration:none; transition:all .15s; }
        .cal-ev-seg li a:hover { color:#334155; }
        .cal-ev-seg li.active a { background:#fff; color:#4f46e5; box-shadow:0 1px 3px rgba(15,23,42,.12); }
        .cal-ev-seg li a i { margin-right:4px; }
        /* Navegación */
        .cal-ev-nav { display:flex; align-items:center; gap:6px; }
        .cal-ev-icon-btn, .cal-ev-hoy { height:32px; border:1px solid #e2e8f0; background:#fff; color:#475569; border-radius:8px;
            font-size:13px; transition:all .15s; outline:none; }
        .cal-ev-icon-btn { width:32px; padding:0; }
        .cal-ev-hoy { padding:0 14px; font-weight:500; }
        .cal-ev-icon-btn:hover, .cal-ev-hoy:hover { background:#f8fafc; border-color:#cbd5e1; color:#1e293b; }
        .cal-ev-titulo { font-size:17px; font-weight:600; color:#1e293b; margin-left:8px; white-space:nowrap; }
        /* Filtros */
        .cal-ev-filtros { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-left:auto; }
        .cal-ev-select { height:34px; display:inline-flex; align-items:center; gap:8px; padding:0 12px; border:1px solid #e2e8f0; background:#fff;
            border-radius:17px; color:#334155; font-size:13px; outline:none; transition:all .15s; max-width:300px; }
        .cal-ev-select:hover, .open > .cal-ev-select { border-color:#a5b4fc; box-shadow:0 0 0 3px rgba(99,102,241,.12); }
        .cal-ev-select > i:first-child { color:#6366f1; }
        #calEvRecursoLabel { overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
        .cal-ev-select-caret { color:#94a3b8; }
        .cal-ev-badge { background:#6366f1; color:#fff; border-radius:9px; font-size:11px; font-weight:600; padding:1px 7px; }
        .cal-ev-recursos-menu { width:300px; padding:0; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 10px 30px rgba(15,23,42,.15);
            margin-top:6px; overflow:hidden; }
        .cal-ev-rec-head { padding:10px; border-bottom:1px solid #f1f5f9; background:#fafbfc; }
        .cal-ev-rec-search { position:relative; }
        .cal-ev-rec-search i { position:absolute; left:10px; top:9px; color:#94a3b8; font-size:12px; }
        .cal-ev-rec-search input { width:100%; height:30px; border:1px solid #e2e8f0; border-radius:7px; padding:0 10px 0 28px; font-size:13px; outline:none; }
        .cal-ev-rec-search input:focus { border-color:#a5b4fc; box-shadow:0 0 0 3px rgba(99,102,241,.12); }
        .cal-ev-rec-acciones { display:flex; gap:6px; margin-top:8px; }
        .cal-ev-rec-acciones button { flex:1; height:26px; border:1px solid #e2e8f0; background:#fff; border-radius:6px; font-size:12px; color:#475569; }
        .cal-ev-rec-acciones button:hover { background:#eef2ff; border-color:#c7d2fe; color:#4338ca; }
        .cal-ev-rec-lista { max-height:300px; overflow-y:auto; padding:4px 0; }
        .cal-ev-rec-item { display:flex !important; align-items:center; gap:9px; margin:0; padding:7px 14px; font-size:13px; font-weight:normal !important;
            text-transform:none !important; letter-spacing:normal !important; color:#334155; cursor:pointer; }
        .cal-ev-rec-item:hover { background:#f8fafc; }
        .cal-ev-rec-item input { display:none; }
        .cal-ev-rec-check { width:16px; height:16px; flex:0 0 16px; border:1.5px solid #cbd5e1; border-radius:4px; display:flex; align-items:center;
            justify-content:center; font-size:10px; color:#fff; transition:all .12s; }
        .cal-ev-rec-check i { opacity:0; }
        .cal-ev-rec-item input:checked + .cal-ev-rec-check { background:#6366f1; border-color:#6366f1; }
        .cal-ev-rec-item input:checked + .cal-ev-rec-check i { opacity:1; }
        .cal-ev-rec-item .cal-tl-dot { margin-right:0; }
        .cal-ev-rec-tipo { margin-left:auto; font-size:10px; color:#94a3b8; text-transform:uppercase; letter-spacing:.04em; }
        .cal-ev-rec-vacio { padding:14px; text-align:center; color:#94a3b8; font-size:12px; }
        /* Chips de rama */
        .cal-ev-chip { margin:0; cursor:pointer; text-transform:none !important; letter-spacing:normal !important; font-weight:normal !important; }
        .cal-ev-chip input { display:none; }
        .cal-ev-chip span { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 14px; border-radius:17px; font-size:13px;
            font-weight:500; border:1px solid #e2e8f0; background:#fff; color:#94a3b8; transition:all .15s; user-select:none; }
        .cal-ev-chip span i { font-size:11px; width:0; overflow:hidden; transition:width .15s; }
        .cal-ev-chip:hover span { border-color:#cbd5e1; color:#64748b; }
        .cal-ev-chip-mkt input:checked + span { background:#eff6ff; border-color:#93c5fd; color:#1d4ed8; }
        .cal-ev-chip-fisc input:checked + span { background:#ecfdf5; border-color:#6ee7b7; color:#047857; }
        .cal-ev-chip input:checked + span i { width:11px; }
        .cal-tl-dot { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:6px; vertical-align:middle; }
        .cal-tl2 { display:flex; min-height:260px; max-height:65vh; overflow-y:auto; overflow-x:hidden; border:1px solid #e2e8f0; border-radius:6px;
            user-select:none; transition:opacity .15s; }
        .cal-tl2.cargando { opacity:.6; }
        .cal-tl2-left { flex:0 0 190px; position:sticky; left:0; z-index:4; background:#fff; border-right:1px solid #cbd5e1; }
        .cal-tl2-view { flex:1 1 0; min-width:0; position:relative; overflow-x:clip; cursor:grab; touch-action:pan-y; }
        .cal-tl2-view.arrastrando { cursor:grabbing; }
        .cal-tl2-view.arrastrando .cal-tl2-ev { cursor:grabbing; }
        .cal-tl2-track { position:relative; min-height:100%; will-change:transform;
            background-image:linear-gradient(to right, #eef2f7 1px, transparent 1px); background-size:36px 100%; }
        .cal-tl2-track.snap { transition:transform .25s ease-out; }
        .cal-tl2-head { position:sticky; top:0; z-index:3; height:54px; background:#f8fafc; border-bottom:1px solid #cbd5e1; }
        .cal-tl2-corner { display:flex; align-items:flex-end; padding:0 8px 8px; font-weight:600; font-size:12px; z-index:5; }
        .cal-tl2-meses { position:relative; height:20px; border-bottom:1px solid #e2e8f0; }
        .cal-tl2-mes { position:absolute; top:0; padding:2px 6px; font-size:12px; font-weight:600; color:#334155; white-space:nowrap;
            border-left:2px solid #94a3b8; }
        .cal-tl2-mes.arrastrado { border-left-color:transparent; }
        .cal-tl2-dias { position:relative; height:34px; }
        .cal-tl2-dia { position:absolute; top:0; width:36px; height:34px; text-align:center; font-size:12px; line-height:1.15; padding-top:3px; }
        .cal-tl2-dia small { display:block; font-size:10px; color:#94a3b8; }
        .cal-tl2-dia.finde { background:#eef2f7; color:#64748b; }
        .cal-tl2-dia.hoy { background:#fef3c7; font-weight:700; }
        .cal-tl2-dia.inicio-mes { border-left:2px solid #94a3b8; }
        .cal-tl2-cols { position:absolute; top:54px; bottom:0; left:0; right:0; pointer-events:none; }
        .cal-tl2-col { position:absolute; top:0; bottom:0; width:36px; }
        .cal-tl2-col.finde { background:rgba(148,163,184,.10); }
        .cal-tl2-col.hoy { background:rgba(251,191,36,.15); border-left:2px solid #f59e0b; }
        .cal-tl2-col.inicio-mes { border-left:2px solid #cbd5e1; }
        .cal-tl2-recurso { display:flex; align-items:center; padding:0 8px; font-size:12px; border-bottom:1px solid #e2e8f0; overflow:hidden; }
        .cal-tl2-nombre { overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
        .cal-tl2-fila { position:relative; border-bottom:1px solid #e2e8f0; }
        .cal-tl2-ev { position:absolute; height:22px; line-height:22px; color:#fff; font-size:11px; padding-right:6px; border-radius:4px;
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis; cursor:pointer; box-shadow:0 1px 2px rgba(0,0,0,.15); z-index:1; }
        .cal-tl2-ev:hover { filter:brightness(1.1); box-shadow:0 2px 6px rgba(0,0,0,.25); }
        .cal-tl2-ev.corte-ini { border-top-left-radius:0; border-bottom-left-radius:0; }
        .cal-tl2-ev.corte-fin { border-top-right-radius:0; border-bottom-right-radius:0; }
        .cal-tl2-vacio { padding:20px; color:#94a3b8; text-align:center; }
        .cal-tl2-ayuda { margin-top:6px; font-size:11px; color:#94a3b8; text-align:right; }
        .cal-ev-leyenda { display:flex; flex-wrap:wrap; gap:6px; }
        #calEvMes .fc-toolbar .fc-left { max-width:calc(100% - 200px); }
        .cal-ev-ley-item { display:inline-flex; align-items:center; padding:3px 10px; border-radius:12px; background:#f8fafc;
            border:1px solid #eef2f7; font-size:12px; color:#475569; }
        #calEvMes .fc-event { cursor:pointer; font-size:11px; border-radius:4px; padding:1px 3px; }
        #calEvMes .fc-toolbar { margin-bottom:10px; }
        #calEvMes .fc-button-group { display:inline-flex; padding:3px; background:#f1f5f9; border-radius:9px; }
        #calEvMes .fc-button { height:28px; border:none; background:transparent; box-shadow:none; text-shadow:none; color:#64748b;
            border-radius:7px !important; padding:0 12px; font-size:12px; font-weight:500; text-transform:capitalize; }
        #calEvMes .fc-button.fc-state-active { background:#fff; color:#4f46e5; box-shadow:0 1px 3px rgba(15,23,42,.12); }
        #calEvMes .fc-head th, #calEvMes .fc-day-header { background:#f8fafc; color:#64748b; font-weight:500; font-size:12px; padding:6px 0;
            text-transform:capitalize; }
        #calEvMes .fc-unthemed td, #calEvMes .fc-unthemed th, #calEvMes .fc-unthemed thead { border-color:#eef2f7; }
        #calEvMes .fc-today { background:#fffbeb !important; }
        #calEvMes .fc-day-number { color:#475569; font-size:12px; padding:4px 6px; }
        #calEvMes .fc-list-heading td { background:#f8fafc; }
        #calEvMes .fc-list-item-time { color:#64748b; white-space:nowrap; }
    </style>
@endsection

@section('contenidoVista')

    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Gestión Unificada de Notas y Solicitudes</h4>
                </div>
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3">
                            @if(!in_array($nivelEstado, ['funcionario1', 'funcionario2']))
                                <button id="btn-nueva-nota" class="btn btn-success" type="button" data-toggle="modal"
                                    data-target="#modalNuevaNota">
                                    <i class="fa fa-plus"></i> Nueva Nota
                                </button>
                            @endif
                        </div>
                        <div class="col-md-9 text-right">
                            @if(!empty($esSuperusuario))
                                <a href="http://10.1.120.9/eventos_casinos/eventos.php" target="_blank" class="btn btn-default"
                                    style="border-radius:8px;">
                                    Click acá para ver notas previas al 24/4/2026
                                </a>
                            @endif
                            <button id="btnCalendarioEventos" class="btn btn-default" type="button"
                                style="border-radius:8px;">
                                <i class="fa fa-calendar"></i> Calendario de eventos
                            </button>
                            @if(!empty($puedeExportar))
                                <div class="btn-group" style="margin-right:8px;">
                                    <button class="btn btn-default dropdown-toggle" type="button" data-toggle="dropdown"
                                        style="border-radius:8px;">
                                        <i class="fa fa-download"></i> Exportar <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a href="#" id="btnExportPdf"><i class="fa fa-file-pdf-o text-danger"></i> Exportar
                                                PDF</a></li>
                                        <li><a href="#" id="btnExportExcel"><i class="fa fa-file-excel-o text-success"></i>
                                                Exportar Excel</a></li>
                                    </ul>
                                </div>
                            @endif
                            @if(!empty($puedeGestionarMails))
                                <button class="btn btn-default" type="button" data-toggle="modal"
                                    data-target="#modalGestionMails" style="border-radius:8px;">
                                    <i class="fa fa-envelope-o"></i> Gestionar envío de mails
                                </button>
                            @endif
                        </div>
                    </div>
                    <br>
                    <!-- TOOLBAR (Search & Quick Filters) -->
                    <div class="row" style="margin-bottom: 0; display:flex; align-items:center;">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                                <input type="text" class="form-control" id="inpBusqueda"
                                    placeholder="Buscar por Nro de Nota, Título o Nro de Aprobación...">
                            </div>
                        </div>
                        <div class="col-md-7" style="padding-left:15px;">
                            <button class="btn btn-sm btn-default btn-quick-filter" data-filter="clubes"
                                style="margin-right:4px; border-radius:15px; padding:4px 14px;"><i
                                    class="fa fa-shield"></i> Clubes</button>
                            <button class="btn btn-sm btn-default btn-quick-filter" data-filter="hoy"
                                style="margin-right:4px; border-radius:15px; padding:4px 14px;"><i
                                    class="fa fa-calendar-check-o"></i> Hoy</button>
                            <button class="btn btn-sm btn-default btn-quick-filter" data-filter="proximos"
                                style="margin-right:4px; border-radius:15px; padding:4px 14px;"><i
                                    class="fa fa-clock-o"></i> Próximos</button>
                            <button class="btn btn-sm btn-default btn-quick-filter" data-filter="por_vencer"
                                style="margin-right:4px; border-radius:15px; padding:4px 14px;"><i
                                    class="fa fa-exclamation-triangle"></i> Por vencer (7 días)</button>
                            @if(isset($muestraVerTodo) && $muestraVerTodo)
                                <button class="btn btn-sm btn-default btn-quick-filter" data-filter="ver_todo"
                                    style="margin-right:4px; border-radius:15px; padding:4px 14px;"><i class="fa fa-eye"></i>
                                    Ver todo</button>
                            @endif
                            <button class="btn btn-sm btn-quick-filter" data-filter="reset"
                                style="border-radius:15px; padding:4px 14px; background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:#fff; border:none;"><i
                                    class="fa fa-refresh"></i> Limpiar</button>
                        </div>
                    </div>

                    <!-- Hidden filter selects (used by gridState) -->
                    <div style="display:none;">
                        <select id="selFiltroCasino">
                            <option value="">-</option>
                            @foreach($casinos as $c)
                                <option value="{{ $c->es_plataforma ? 'p_' . $c->id_plataforma : $c->id_casino }}">
                                    {{ $c->nombre }}
                                </option>
                            @endforeach
                        </select>
                        <select id="selFiltroRama">
                            <option value="">-</option>
                            <option value="MKT">Marketing</option>
                            @if(empty($esJuegoResponsable))
                                <option value="FISC">Fiscalización</option>
                            @endif
                        </select>
                        <select id="selFiltroEstado">
                            <option value="">-</option>
                            @foreach($estados as $est)
                                <option value="{{ $est->descripcion }}">{{ $est->descripcion }}</option>
                            @endforeach
                        </select>
                        <input type="date" id="inpFechaDesde">
                        <input type="date" id="inpFechaHasta">
                    </div>

                    <!-- Active filters indicator -->
                    <div id="activeFiltersBar" style="display:none; margin-bottom:10px;">
                        <span style="font-size:12px; color:#64748b; margin-right:8px;"><i class="fa fa-filter"></i> Filtros
                            activos:</span>
                        <span id="activeFilterTags"></span>
                    </div>
                    <br>
                    <!-- TABLE CONTAINER (Partial View) -->
                    <div id="divTablaNotas">
                        @include('Unified.tabla_notas')
                    </div>
                    <div id="herramientasPaginacion" class="row zonaPaginacion"></div>
                    <div id="herramientasPaginacion2" class="row zonaPaginacion"></div>

                    <!-- CALENDAR CONTAINER -->
                    <div id="divCalendarioNotas"
                        style="display:none; background:white; padding:20px; border:1px solid #ddd;"></div>

                    <!-- DRAWER (Off-Canvas Details) - DISABLED -->
                    <div id="drawer-right" class="drawer-right"
                        style="position:fixed; top:0; right:-500px; width:500px; height:100%; background:white; z-index:9999; box-shadow:-2px 0 5px rgba(0,0,0,0.2); transition:right 0.3s; padding:20px; overflow-y:auto; display: none;">
                        <button type="button" class="close" id="btnCloseDrawer" style="font-size: 30px;">&times;</button>
                        <div id="drawer-content">
                            <!-- Content loaded via AJAX -->
                        </div>
                    </div>
                    <div id="drawer-backdrop"
                        style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.3); z-index:9998;">
                    </div>

                    <!-- Custom Context Menu -->
                    <ul id="custom-context-menu" class="dropdown-menu" role="menu"
                        style="display:none; position:fixed; z-index:10000; width: 200px; box-shadow: 2px 2px 10px rgba(0,0,0,0.2);">
                        <li><a href="#" class="ctx-action" data-action="ver"><i class="fa fa-eye"></i> Ver Detalle</a></li>
                        <li><a href="#" class="ctx-action" data-action="descargar-todo"><i class="fa fa-download"></i>
                                Descargar Todo</a></li>
                        @if($puedeEliminarNotas)
                            <li class="divider"></li>
                            <li><a href="#" class="ctx-action text-danger" data-action="eliminar"><i class="fa fa-trash"></i>
                                    Eliminar</a></li>
                        @endif
                    </ul>

                    <!-- Bulk Actions Toolbar (Floating) -->
                    <div id="bulkToolbar"
                        style="display:none; position:fixed; bottom:20px; left:50%; transform:translateX(-50%); background:white; padding:10px 20px; border-radius:30px; box-shadow:0 10px 25px rgba(0,0,0,0.2); z-index:9990; align-items:center; gap:15px; border:1px solid #e2e8f0;">
                        <span style="font-weight:600; color:#475569; font-size:13px;"><span id="bulkCount">0</span>
                            Seleccionados</span>
                        <div style="height:20px; width:1px; background:#e2e8f0;"></div>
                        @if($puedeEliminarNotas)<button class="btn btn-danger btn-sm" id="btnBulkDelete"
                            style="border-radius:20px; padding:5px 15px;"><i class="fa fa-trash"></i>
                        Eliminar</button>@endif
                        <button class="btn btn-default btn-sm" id="btnBulkCancel"
                            style="border-radius:20px; border:none; color:#94a3b8;"><i class="fa fa-times"></i></button>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalNuevaNota" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
        data-backdrop="static">
        <div class="modal-dialog modal-lg" role="document" style="width: 60%;">
            <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.2);">
                <div class="modal-header"
                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 15px 15px 0 0; padding: 20px 30px;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"
                        style="color:white; opacity:0.8;"><span aria-hidden="true">&times;</span></button>
                    <h3 class="modal-title" id="myModalLabel" style="font-weight: 600;">Iniciar Nuevo Trámite</h3>
                </div>
                <div class="modal-body" style="padding: 40px 50px; background-color: #fcfcfc;">

                    <!-- CIRCULAR PROGRESS (Hyper-Modern) -->
                    <div class="circular-progress-container">
                        <div class="stepper-line">
                            <div class="stepper-progress-fill" id="progressFill"></div>
                        </div>

                        <!-- Steps Circles -->
                        <div class="stepper-circle active" id="stepIndicator0" style="left: 0%;">
                            <i class="fa fa-hand-pointer"></i>
                        </div>
                        <div class="stepper-circle" id="stepIndicator1" style="left: 25%;">
                            1
                        </div>
                        <div class="stepper-circle" id="stepIndicator2" style="left: 50%;">
                            2
                        </div>
                        <div class="stepper-circle" id="stepIndicator3" style="left: 75%;">
                            <i class="fa fa-paperclip"></i>
                        </div>
                        <div class="stepper-circle" id="stepIndicator4" style="left: 100%;">
                            <i class="fa fa-flag-checkered"></i>
                        </div>
                    </div>

                    <form id="frmNuevaNota" style="padding-bottom: 20px; padding-left: 30px; padding-right: 30px;">
                        {{ csrf_field() }}
                        <input type="hidden" name="id_grupo_existente" id="idGrupoExistente" value="">

                        <!-- STEP 0: TYPE SELECTION (CARDS) -->
                        <div id="step0Content">
                            <h4 class="text-center" style="margin-bottom:30px; font-weight:300; color:#64748b;">Seleccione
                                el tipo de trámite que desea inscribir</h4>
                            <div class="row" style="display:flex; justify-content:center; gap:20px;">

                                <!-- Card Marketing -->
                                <div class="col-md-5" style="cursor:pointer; display:flex;"
                                    onclick="selectTaskType('MARKETING')">
                                    <div class="panel panel-default card-type"
                                        style="border-radius:15px; border:2px solid transparent; transition:all 0.3s; text-align:center; padding:30px; width:100%; display:flex; flex-direction:column;">
                                        <div
                                            style="background:#eff6ff; width:80px; height:80px; border-radius:50%; margin:0 auto 20px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                            <i class="fa fa-bullhorn fa-3x" style="color:#3b82f6;"></i>
                                        </div>
                                        <h4 style="font-weight:700; color:#1e293b;">Marketing / Publicidad</h4>
                                        <p class="text-muted" style="text-align:left;">Gestión de eventos, promociones y
                                            pautas publicitarias.</p>
                                    </div>
                                </div>

                                @if(empty($esJuegoResponsable))
                                    <!-- Card Fiscalización / Aspectos Técnicos -->
                                    <div class="col-md-5" style="cursor:pointer; display:flex;"
                                        onclick="selectTaskType('FISCALIZACION')">
                                        <div class="panel panel-default card-type"
                                            style="border-radius:15px; border:2px solid transparent; transition:all 0.3s; text-align:center; padding:30px; width:100%; display:flex; flex-direction:column;">
                                            <div
                                                style="background:#f0fdf4; width:80px; height:80px; border-radius:50%; margin:0 auto 20px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                                <i class="fa fa-cogs fa-3x" style="color:#10b981;"></i>
                                            </div>
                                            <h4 style="font-weight:700; color:#1e293b;">Aspectos Técnicos</h4>
                                            <p class="text-muted" style="text-align:left; margin-bottom:10px;">
                                                <strong style="color:#1e293b;">CASINOS FÍSICOS:</strong>
                                                Altas/Bajas/Modificaciones de MTM, Cambios de juegos, Promociones y Torneos sin
                                                publicidad, Mesas, Bingo, etc.
                                            </p>
                                            <p class="text-muted" style="text-align:left; margin-bottom:0;">
                                                <strong style="color:#1e293b;">PLATAFORMAS JOL:</strong>
                                                Altas/Bajas/modificaciones varias de Juegos.
                                            </p>
                                        </div>
                                    </div>
                                @endif

                            </div>
                            <input type="hidden" name="tipo_tarea" id="selTipoTarea">
                        </div>

                        <!-- STEP 1: GENERAL DATA -->
                        <div id="step1Content" style="display:none; max-width: 95%; margin: 0 auto;">
                            <h4 class="step-title">Datos Administrativos</h4>
                            <div class="row">
                                <!-- Compressed Row 1: Nota / Año / Casino -->
                                <div class="col-md-4">
                                    <label>Nro. Nota * <i class="fa fa-question-circle text-muted" data-toggle="tooltip"
                                            title="Número que figura en la carátula física del expediente o nota."></i></label>
                                    <input type="text" class="form-control" name="nro_nota" id="inpNroNota" required
                                        placeholder="Ej: 1540">
                                </div>
                                <div class="col-md-3">
                                    <label>Año * <i class="fa fa-question-circle text-muted" data-toggle="tooltip"
                                            title="Año de emisión de la nota."></i></label>
                                    <input type="number" class="form-control" name="anio" id="inpAnio"
                                        value="{{ date('Y') }}" required>
                                </div>
                                <div class="col-md-5">
                                    <label>Casino/Plataforma * <i class="fa fa-question-circle text-muted"
                                            data-toggle="tooltip"
                                            title="Casino o plataforma al que afecta este trámite."></i></label>
                                    <select class="form-control" id="selCasino" required>
                                        @foreach($casinos as $c)
                                            <option value="{{ $c->es_plataforma ? $c->id_plataforma : $c->id_casino }}"
                                                data-es-plataforma="{{ $c->es_plataforma ? '1' : '0' }}"
                                                data-es-deportiva="{{ !empty($c->es_deportiva) ? '1' : '0' }}"
                                                data-nombre="{{ $c->nombre }}">{{ $c->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="id_casino" id="hidCasinoId">
                                    <input type="hidden" name="id_plataforma" id="hidPlataformaId">
                                </div>
                            </div>

                        </div>
                </div>

                <!-- STEP 2: CLASSIFICATIONS & DATES -->
                <div id="step2Content"
                    style="display:none; max-width: 95%; margin: 0 auto; padding: 15px 10px; box-sizing: border-box;">
                    <h4 style="margin-bottom: 25px;">Clasificación y Fechas</h4>

                    <!-- TIPO SOLICITUD (MARKETING) -->
                    <div class="section-marketing wiz-field">
                        <label class="wiz-label">Tipo Solicitud * <i class="fa fa-question-circle text-muted"
                                data-toggle="tooltip"
                                title="Define si es una pauta publicitaria o un evento presencial."></i></label>
                        <select class="form-control" name="tipo_solicitud" id="selTipoSolicitud">
                            <option value="PUBLICIDAD">Publicidad / Evento / Promo</option>
                        </select>
                    </div>

                    {{-- 'Tipo Evento (MKT)' eliminado de la UI (borrado lógico).
                    La columna id_tipo_evento se mantiene en BD y se guarda
                    como NULL en notas MKT nuevas. --}}

                    <!-- CATEGORÍA (MKT) -->
                    <div class="section-marketing wiz-field">
                        <label class="wiz-label">Categoría (MKT) *</label>
                        <select class="form-control" name="id_categoria_mkt" id="selCategoriaMKT">
                            <option value="">-- Seleccione --</option>
                            @foreach($categorias as $c)
                                @if($c->tipo_tarea == 'MKT')
                                    <option value="{{ $c->id }}">{{ $c->descripcion }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <!-- TIPO EVENTO (FISCALIZACIÓN) -->
                    <div class="section-fiscalizacion" style="display:none;">
                        <div class="wiz-field">
                            <label class="wiz-label">Tipo Evento (Técnico) *</label>
                            <select class="form-control" name="id_tipo_evento_fisc" id="selTipoEventoFISC">
                                <option value="">-- Seleccione --</option>
                                @foreach($tipos_evento as $t)
                                    @if($t->tipo_tarea == 'FISC')
                                        <option value="{{ $t->id }}" data-contexto="{{ $t->contexto ?? 'todos' }}">
                                            {{ $t->descripcion }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- TÍTULO -->
                    <div class="wiz-field">
                        <label class="wiz-label">Título / Asunto * <i class="fa fa-question-circle text-muted"
                                data-toggle="tooltip" title="Breve descripción identificatoria del trámite."></i></label>
                        <input type="text" class="form-control" name="titulo" id="inpTitulo" required maxlength="255">
                    </div>

                    <!-- FECHA PRETENDIDA DE APROBACIÓN (solo MKT) -->
                    <div class="section-marketing wiz-field">
                        <label class="wiz-label">Fecha Pretendida de Aprobación</label>
                        <input type="date" class="form-control wiz-date-click" name="fecha_pretendida_aprobacion"
                            id="inpFechaPretendida">
                    </div>

                    <!-- FECHA PROPUESTA DE REALIZACIÓN (solo FISC) -->
                    <div class="section-fiscalizacion wiz-field">
                        <label class="wiz-label">Fecha propuesta de realización</label>
                        <input type="date" class="form-control wiz-date-click" name="fecha_propuesta_realizacion"
                            id="inpFechaPropuestaReal">
                    </div>

                    <!-- COMPARTIR CON ADMINISTRADOR (solo MKT; oculto para plataformas de apuestas deportivas) -->
                    <div class="section-marketing wiz-field" id="secCompartirAdmin">
                        <label
                            style="display:inline-flex; align-items:center; cursor:pointer; font-weight:normal; gap:8px;">
                            <input type="checkbox" name="compartir_administrador" id="chkCompartirAdmin" value="1"
                                style="width:18px; height:18px; cursor:pointer;">
                            <span style="font-size:13px;">¿Involucra a sala de Casino Físico?</span>
                        </label>
                    </div>

                    <!-- INVOLUCRA CLUBES / CAMISETAS (solo MKT; aplica a cualquier casino/plataforma) -->
                    <div class="section-marketing wiz-field" id="secInvolucraClubes">
                        <label
                            style="display:inline-flex; align-items:center; cursor:pointer; font-weight:normal; gap:8px;">
                            <input type="checkbox" name="involucra_clubes" id="chkInvolucraClubes" value="1"
                                style="width:18px; height:18px; cursor:pointer;">
                            <span style="font-size:13px;">¿Involucra clubes/camisetas?</span>
                        </label>
                    </div>

                    <!-- FECHAS -->
                    <div class="wiz-row">
                        <div class="wiz-col">
                            <label class="wiz-label">Fecha Inicio * <i class="fa fa-question-circle text-muted"
                                    data-toggle="tooltip" title="Cuándo comienza la vigencia."></i></label>
                            <input type="date" class="form-control wiz-date-click" name="fecha_inicio_evento"
                                id="inpFechaInicio">
                        </div>
                        <div class="wiz-col">
                            <label class="wiz-label" id="lblFechaFin">Fecha Fin * <i
                                    class="fa fa-question-circle text-muted" data-toggle="tooltip"
                                    title="Cuándo finaliza la vigencia."></i></label>
                            <input type="date" class="form-control wiz-date-click" name="fecha_fin_evento" id="inpFechaFin">
                        </div>
                    </div>

                    {{-- 'Fecha Referencia' eliminada de la UI (borrado lógico).
                    La columna fecha_referencia (nullable) sigue en BD y los
                    7 registros históricos que la tienen se preservan. --}}

                    <!-- RELACIÓN CON NOTA ANTERIOR -->
                    <div style="margin-top: 10px; margin-bottom: 20px;">
                        <hr style="margin-top: 10px; margin-bottom: 15px;">
                        <h5 style="color:#64748b; margin-bottom: 15px;"><i class="fa fa-link"></i> Relacionar con Nota
                            Anterior <small class="text-muted">(opcional)</small></h5>
                        <div style="background:#f8fafc; padding:15px; border-radius:10px; border: 1px solid #e2e8f0;">
                            <input type="hidden" name="id_grupo_padre" id="hidIdGrupoPadre" value="">
                            <div id="notaPadreSeleccionada" style="display:none; margin-bottom:10px;">
                                <div
                                    style="display:flex; align-items:center; gap:10px; background:#ede9fe; padding:10px 15px; border-radius:8px; border:1px solid #c4b5fd;">
                                    <i class="fa fa-link" style="color:#7c3aed; font-size:16px;"></i>
                                    <div style="flex:1;">
                                        <strong id="lblNotaPadreNro" style="color:#5b21b6;"></strong>
                                        <span id="lblNotaPadreTitulo" style="color:#6b7280; margin-left:8px;"></span>
                                        <small id="lblNotaPadreCasino" class="text-muted" style="margin-left:8px;"></small>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-danger" id="btnQuitarNotaPadreWizard"
                                        title="Quitar relación">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <div id="buscadorNotaPadre">
                                <div style="position: relative;">
                                    <input type="text" class="form-control" id="inpBuscarNotaPadre"
                                        placeholder="Buscar por número o título..." autocomplete="off">
                                    <div id="resultadosBusquedaPadre" class="list-group"
                                        style="position:absolute; top:100%; left:0; right:0; z-index:10000; max-height:220px; overflow-y:auto; display:none; box-shadow:0 10px 20px rgba(0,0,0,0.15);">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- INVOLUCRA JUEGOS (solo MKT; oculto para plataformas de apuestas deportivas) -->
                    <div class="section-marketing wiz-field" id="secInvolucraJuegos" style="margin-top: 10px;">
                        <label
                            style="display:inline-flex; align-items:center; cursor:pointer; font-weight:normal; gap:8px;">
                            <input type="checkbox" name="involucra_juegos" id="chkInvolucraJuegos" value="1"
                                style="width:18px; height:18px; cursor:pointer;">
                            <span style="font-size:13px;">¿Involucra Juegos? <i class="fa fa-question-circle text-muted"
                                    data-toggle="tooltip"
                                    title="Marque si esta nota de marketing está asociada a juegos online, máquinas, islas, mesas o bingo."></i></span>
                        </label>
                    </div>

                    <!-- ASSETS (Previously Step 1) -->
                    <div id="secActivosAsociados" style="margin-top:30px; display:none; padding-bottom: 20px;">
                        <hr>
                        <h5 style="color:#64748b; margin-bottom: 15px;">Activos Asociados <i
                                class="fa fa-question-circle text-muted" data-toggle="tooltip"
                                title="Seleccione máquinas, islas o mesas relacionadas."></i></h5>
                        <div class="row"
                            style="background:#f8fafc; padding:20px; border-radius:10px; border: 1px solid #e2e8f0;">
                            <div class="col-md-4">
                                <select class="form-control" id="selTipoActivo">
                                    <!-- JS Fill -->
                                </select>
                            </div>
                            <div class="col-md-6" style="position: relative;">
                                <input type="text" id="inpIdActivo" class="form-control" placeholder="Buscar..."
                                    autocomplete="off">
                                <input type="hidden" id="hidIdActivo">
                                <div id="resultadosBusqueda" class="list-group"
                                    style="position: absolute; top: 100%; left: 15px; right: 15px; z-index: 10000; max-height: 200px; overflow-y: auto; display: none; box-shadow: 0px 10px 20px rgba(0,0,0,0.15);">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-primary btn-block" id="btnAgregarActivo"
                                    style="padding:6px;">Agregar</button>
                            </div>
                            <!-- Carga masiva: pegar lista de IDs o códigos -->
                            <div class="col-md-12" style="margin-top:8px;">
                                <a href="javascript:void(0)" id="wizToggleMasiva" style="font-size:12px;"><i
                                        class="fa fa-list"></i> Pegar lista (varios IDs o códigos)</a>
                                <div id="wizMasivaWrap" style="display:none; margin-top:6px;">
                                    <textarea id="wizMasivaText" class="form-control" rows="4"
                                        placeholder="Un ID o código por línea (o separados por coma)."
                                        style="font-size:12px;"></textarea>
                                    <button type="button" class="btn btn-info btn-sm" id="wizBtnResolverMasiva"
                                        style="margin-top:6px;"><i class="fa fa-magic"></i> Resolver y agregar</button>
                                    <div id="wizMasivaReporte" style="margin-top:6px; font-size:12px;"></div>
                                </div>
                            </div>
                        </div>
                        <table class="table table-condensed table-striped" id="tablaActivos"
                            style="margin-top:5px; font-size:12px;">
                            <thead>
                                <tr>
                                    <th>Tipo</th>
                                    <th>ID</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <!-- Spacer explicitly for bottom margin -->
                    <div style="height: 50px; width: 100%; clear: both;"></div>

                </div>

                <!-- STEP 3: ADJUNTOS (Nueva Estructura) -->
                <div id="step3Content" style="display:none; max-width: 95%; margin: 0 auto; padding-bottom: 30px;">
                    <input type="hidden" id="hidIdNotaFisc" name="id_nota_fisc">
                    <input type="hidden" id="hidIdNotaMkt" name="id_nota_mkt">

                    <!-- =====================================================
                                             MKT UPLOADS (Marketing)
                                        ====================================================== -->
                    <div class="section-marketing" style="margin-bottom: 30px;">
                        <h5
                            style="color: #3b82f6; border-bottom: 2px solid #3b82f6; padding-bottom: 8px; margin-bottom: 20px;">
                            <i class="fa fa-bullhorn"></i> Adjuntos Marketing (MKT)
                        </h5>

                        <div class="row">
                            <!-- Solicitud Concesionario MKT -->
                            <div class="col-md-4">
                                <div class="dropzone"
                                    style="border: 2px dashed #3b82f6; border-radius: 10px; padding: 15px; text-align: center; min-height: 120px;">
                                    <label style="font-weight: 600; color: #1e40af;"><i class="fa fa-file-pdf-o"></i>
                                        Solicitud Concesionario</label>
                                    <input id="adjuntoSolicitud" name="adjuntoSolicitud[]" type="file" class="form-control"
                                        accept=".pdf,.zip" multiple style="margin-top:10px;">
                                    <small class="text-muted">PDF o ZIP · podés elegir varios</small>
                                </div>
                            </div>
                            <!-- Diseño MKT -->
                            <div class="col-md-4">
                                <div class="dropzone"
                                    style="border: 2px dashed #3b82f6; border-radius: 10px; padding: 15px; text-align: center; min-height: 120px;">
                                    <label style="font-weight: 600; color: #1e40af;"><i class="fa fa-image"></i> Adjunto
                                        Diseño</label>
                                    <input id="adjuntoDisenio" name="adjuntoDisenio[]" type="file" class="form-control"
                                        accept=".pdf,.zip" multiple style="margin-top:10px;">
                                    <small class="text-muted">PDF, ZIP · podés elegir varios</small>
                                </div>
                            </div>
                            <!-- Bases y Condiciones MKT -->
                            <div class="col-md-4">
                                <div class="dropzone"
                                    style="border: 2px dashed #3b82f6; border-radius: 10px; padding: 15px; text-align: center; min-height: 120px;">
                                    <label style="font-weight: 600; color: #1e40af;"><i class="fa fa-file-text-o"></i> Bases
                                        y Condiciones</label>
                                    <input id="adjuntoBases" name="adjuntoBases[]" type="file" class="form-control"
                                        accept=".pdf,.doc,.docx,.zip" multiple style="margin-top:10px;">
                                    <small class="text-muted">PDF, DOC, DOCX, ZIP · podés elegir varios</small>
                                </div>
                            </div>
                            <!-- Anexos MKT (múltiples) -->
                            <div class="col-md-4">
                                <div class="dropzone"
                                    style="border: 2px dashed #64748b; border-radius: 10px; padding: 15px; text-align: center; min-height: 120px;">
                                    <label style="font-weight: 600; color: #475569;"><i class="fa fa-paperclip"></i>
                                        Anexos</label>
                                    <input id="adjuntoAnexosMkt" name="adjuntoAnexosMkt[]" type="file" class="form-control"
                                        multiple style="margin-top:10px;">
                                    <small class="text-muted">Uno o varios archivos</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- =====================================================
                                             FISC UPLOADS (Fiscalización)
                                        ====================================================== -->
                    <div class="section-fiscalizacion" style="display:none; margin-bottom: 30px;">
                        <h5
                            style="color: #10b981; border-bottom: 2px solid #10b981; padding-bottom: 8px; margin-bottom: 20px;">
                            <i class="fa fa-gavel"></i> Adjuntos Fiscalización (FISC)
                        </h5>

                        <div class="row">
                            <!-- Solicitud Concesionario FISC -->
                            <div class="col-md-6">
                                <div class="dropzone"
                                    style="border: 2px dashed #10b981; border-radius: 10px; padding: 15px; text-align: center; min-height: 120px;">
                                    <label style="font-weight: 600; color: #047857;"><i class="fa fa-file-pdf-o"></i>
                                        Solicitud Concesionario</label>
                                    <input id="adjuntoSolicitudFisc" name="adjuntoSolicitudFisc[]" type="file"
                                        class="form-control" accept=".pdf,.zip" multiple style="margin-top:10px;">
                                    <small class="text-muted">PDF o ZIP · podés elegir varios</small>
                                </div>
                            </div>
                            <!-- Archivos Varios FISC -->
                            <div class="col-md-6">
                                <div class="dropzone"
                                    style="border: 2px dashed #10b981; border-radius: 10px; padding: 15px; text-align: center; min-height: 120px;">
                                    <label style="font-weight: 600; color: #047857;"><i class="fa fa-archive"></i> Archivos
                                        Varios</label>
                                    <input id="adjuntoVarios" name="adjuntoVarios[]" type="file" class="form-control"
                                        accept=".zip,.rar,.pdf,.doc,.docx,.xlsx" multiple style="margin-top:10px;">
                                    <small class="text-muted">Podés elegir varios archivos</small>
                                </div>
                            </div>
                            <!-- Anexos FISC (múltiples) -->
                            <div class="col-md-6">
                                <div class="dropzone"
                                    style="border: 2px dashed #64748b; border-radius: 10px; padding: 15px; text-align: center; min-height: 120px;">
                                    <label style="font-weight: 600; color: #475569;"><i class="fa fa-paperclip"></i>
                                        Anexos</label>
                                    <input id="adjuntoAnexosFisc" name="adjuntoAnexosFisc[]" type="file"
                                        class="form-control" multiple style="margin-top:10px;">
                                    <small class="text-muted">Uno o varios archivos</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- =====================================================
                                             INFORME TÉCNICO (Común - opcional, instancia posterior)
                                        ====================================================== -->
                    <div class="section-informe"
                        style="display:none; margin-top: 20px; padding-top: 20px; border-top: 1px dashed #cbd5e1;">
                        <h5
                            style="color: #f59e0b; border-bottom: 2px solid #f59e0b; padding-bottom: 8px; margin-bottom: 20px;">
                            <i class="fa fa-clipboard"></i> Informe Técnico (Opcional)
                        </h5>
                        <div class="row">
                            <div class="col-md-6 section-marketing">
                                <div class="dropzone"
                                    style="border: 2px dashed #f59e0b; border-radius: 10px; padding: 15px; text-align: center;">
                                    <label style="font-weight: 600; color: #d97706;"><i class="fa fa-file-text"></i> Informe
                                        Técnico (MKT)</label>
                                    <input id="adjuntoInformeMkt" name="adjuntoInformeMkt[]" type="file"
                                        class="form-control" accept=".pdf,.doc,.docx" multiple style="margin-top:10px;">
                                </div>
                            </div>
                            <div class="col-md-6 section-fiscalizacion" style="display:none;">
                                <div class="dropzone"
                                    style="border: 2px dashed #f59e0b; border-radius: 10px; padding: 15px; text-align: center;">
                                    <label style="font-weight: 600; color: #d97706;"><i class="fa fa-file-text"></i> Informe
                                        Técnico (FISC)</label>
                                    <input id="adjuntoInformeFisc" name="adjuntoInformeFisc[]" type="file"
                                        class="form-control" accept=".pdf,.doc,.docx" multiple style="margin-top:10px;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 4: SUMMARY (Merged) -->
                <div id="step4Content" style="display:none; max-width: 95%; margin: 0 auto; padding-bottom: 20px;">
                    <h4 class="text-center" style="margin-bottom:20px; font-weight:700; color:#475569;">Resumen de la
                        Solicitud</h4>
                    <div class="alert alert-success text-center" style="margin-top: 15px; margin-bottom: 0;">
                        <i class="fa fa-info-circle"></i> Verifique que todos los datos sean correctos antes de confirmar.
                    </div>
                </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger btn-sm" data-dismiss="modal"><i class="fa fa-times"></i>
                    Cancelar</button>
                <div style="float: right;">
                    <button type="button" class="btn btn-default btn-wizard-prev" style="display:none;"
                        onclick="wizardPrev()">Atrás</button>

                    <!-- NEW COLLAB BUTTON -->
                    <button type="button" class="btn btn-collab" id="btnSolicitarMkt"
                        style="display:none; margin-right: 10px;" onclick="solicitarMarketing()">
                        <i class="fa fa-paper-plane"></i> Solicitar a MKT
                    </button>

                    <button type="button" class="btn btn-success btn-wizard-next" onclick="wizardNext()">Siguiente</button>
                    <button type="button" class="btn btn-success btn-wizard-finish" onclick="wizardFinish()"
                        style="display:none;">Confirmar <i class="fa fa-check"></i></button>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- MODAL: AGREGAR ADJUNTOS A NOTA EXISTENTE -->
    <div class="modal fade" id="modalAgregarAdjuntos" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header"
                    style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border-radius: 12px 12px 0 0;">
                    <button type="button" class="close" data-dismiss="modal" style="color: white;">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-paperclip"></i> Agregar Adjuntos - <span
                            id="labelTipoRama"></span></h4>
                </div>
                <div class="modal-body" style="overflow-y: auto; max-height: calc(80vh - 120px);">
                    <form id="frmAgregarAdjuntos" enctype="multipart/form-data">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" id="adjNotaId" name="id_nota">
                        <input type="hidden" id="adjTipoRama" name="tipo_rama">

                        <!-- Estado actual de archivos -->
                        <div id="adjuntosActuales"
                            style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-bottom: 20px;">
                            <span class="text-muted"><i class="fa fa-spinner fa-spin"></i> Cargando estado de
                                archivos...</span>
                        </div>

                        <!-- Campos MKT -->
                        <div id="adjCamposMkt" style="display:none;">
                            <h5 style="color: #3b82f6; margin-bottom: 15px;"><i class="fa fa-bullhorn"></i> Adjuntos
                                Marketing</h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fa fa-file-pdf-o"></i> Solicitud Concesionario</label>
                                        <input type="file" name="adjuntoSolicitud[]" class="form-control" accept=".pdf,.zip"
                                            multiple>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fa fa-image"></i> Diseño</label>
                                        <input type="file" name="adjuntoDisenio[]" class="form-control"
                                            accept=".pdf,.zip" multiple>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fa fa-file-text-o"></i> Bases y Condiciones</label>
                                        <input type="file" name="adjuntoBases[]" class="form-control"
                                            accept=".pdf,.doc,.docx,.zip" multiple>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label><i class="fa fa-paperclip"></i> Anexos</label>
                                        <input type="file" name="adjuntoAnexos[]" class="form-control" multiple>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Campos FISC -->
                        <div id="adjCamposFisc" style="display:none;">
                            <h5 style="color: #10b981; margin-bottom: 15px;"><i class="fa fa-gavel"></i> Adjuntos
                                Fiscalización</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fa fa-file-pdf-o"></i> Solicitud Concesionario</label>
                                        <input type="file" name="adjuntoSolicitud[]" class="form-control" accept=".pdf,.zip"
                                            multiple>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fa fa-archive"></i> Archivos Varios</label>
                                        <input type="file" name="adjuntoVarios[]" class="form-control"
                                            accept=".zip,.rar,.pdf,.doc,.docx,.xlsx" multiple>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fa fa-paperclip"></i> Anexos</label>
                                        <input type="file" name="adjuntoAnexos[]" class="form-control" multiple>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Informe Técnico (común) -->
                        <div class="row" style="margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccc;">
                            <div class="col-md-12">
                                <h5 style="color: #f59e0b;"><i class="fa fa-clipboard"></i> Informe Técnico (Opcional)</h5>
                                <input type="file" name="adjuntoInforme[]" class="form-control" accept=".pdf,.doc,.docx"
                                    multiple>
                            </div>
                        </div>
                    </form>

                    <!-- Timeline de Movimientos -->
                    <div style="margin-top: 25px; padding-top: 15px; border-top: 2px solid #eee;">
                        <h5><i class="fa fa-history"></i> Historial de Adjuntos</h5>
                        <div id="timelineAdjuntos" style="max-height: 200px; overflow-y: auto;">
                            <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Cargando historial...
                            </p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" id="btnGuardarAdjuntos">
                        <i class="fa fa-upload"></i> Subir Adjuntos
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Agregar Nota de Aprobación -->
    <div class="modal fade" id="modalNotaAprobacion" tabindex="-1" role="dialog" style="z-index: 1060;">
        <div class="modal-dialog" role="document" style="max-width: 520px;">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header"
                    style="background: linear-gradient(135deg, #059669 0%, #047857 100%); color: white; border-radius: 12px 12px 0 0;">
                    <button type="button" class="close" data-dismiss="modal" style="color: white;">&times;</button>
                    <h4 class="modal-title" id="tituloModalNotaAprobacion"><i class="fa fa-check-circle"></i> Agregar Nota
                        de Aprobación</h4>
                </div>
                <div class="modal-body">
                    <form id="frmNotaAprobacion" enctype="multipart/form-data">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" id="aprobacionGrupoId" name="id_grupo">
                        <input type="hidden" id="aprobacionTipoRama" name="tipo_rama" value="">
                        <input type="hidden" id="aprobacionEditId" name="edit_id" value="">

                        <!-- Botonera de selección de rama (estilo wizard principal) -->
                        <label style="margin-bottom: 10px;">Seleccione la rama</label>
                        <div class="row" style="margin-bottom: 15px;">
                            <div class="col-md-6" style="cursor:pointer;">
                                <div class="btn-rama-aprobacion" data-rama="MKT"
                                    style="border-radius:15px; border:2px solid transparent; transition:all 0.3s; text-align:center; padding:20px; background:white;">
                                    <div
                                        style="background:#eff6ff; width:60px; height:60px; border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
                                        <i class="fa fa-bullhorn" style="font-size:24px; color:#3b82f6;"></i>
                                    </div>
                                    <strong style="display:block; font-size:14px; font-weight:700; color:#1e293b;">Marketing
                                        / Publicidad</strong>
                                </div>
                            </div>
                            @if(empty($esJuegoResponsable))
                                <div class="col-md-6" style="cursor:pointer;">
                                    <div class="btn-rama-aprobacion" data-rama="FISC"
                                        style="border-radius:15px; border:2px solid transparent; transition:all 0.3s; text-align:center; padding:20px; background:white;">
                                        <div
                                            style="background:#f0fdf4; width:60px; height:60px; border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
                                            <i class="fa fa-cogs" style="font-size:24px; color:#10b981;"></i>
                                        </div>
                                        <strong
                                            style="display:block; font-size:14px; font-weight:700; color:#1e293b;">Fiscalización
                                            / Técnico</strong>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Tipo de documento + número + año (oculto hasta seleccionar rama) -->
                        <div id="aprobacionDatosWrap" style="display: none;">
                            <input type="hidden" id="aprobacionTipoDocumento" name="tipo_documento" value="">
                            <label style="margin-bottom: 8px;">Tipo de documento</label>
                            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                                <div class="btn-tipo-documento" data-tipo="NOTA"
                                    style="flex:1; cursor:pointer; text-align:center; padding:10px 8px; border-radius:8px; background:white; border:2px solid transparent; transition: all 0.2s;">
                                    <div
                                        style="width:32px; height:32px; margin:0 auto 5px; border-radius:50%; background:#fef3c7; display:flex; align-items:center; justify-content:center;">
                                        <i class="fa fa-file-alt" style="font-size:14px; color:#d97706;"></i>
                                    </div>
                                    <strong style="display:block; font-size:11px; color:#333;">Nota</strong>
                                </div>
                                <div class="btn-tipo-documento" data-tipo="DISPOSICION"
                                    style="flex:1; cursor:pointer; text-align:center; padding:10px 8px; border-radius:8px; background:white; border:2px solid transparent; transition: all 0.2s;">
                                    <div
                                        style="width:32px; height:32px; margin:0 auto 5px; border-radius:50%; background:#e0e7ff; display:flex; align-items:center; justify-content:center;">
                                        <i class="fa fa-gavel" style="font-size:14px; color:#4f46e5;"></i>
                                    </div>
                                    <strong style="display:block; font-size:11px; color:#333;">Disposición</strong>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Número</label>
                                        <input type="text" id="aprobacionNumeroDoc" name="numero_documento"
                                            class="form-control" placeholder="Ej: 001">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Año</label>
                                        <input type="text" id="aprobacionAnioDoc" name="anio_documento" class="form-control"
                                            value="{{ date('Y') }}">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group" id="aprobacionArchivoWrap">
                                <label><i class="fa fa-file-pdf-o"></i> Archivos (puede seleccionar varios)</label>
                                <input type="file" name="archivos_aprobacion[]" id="inputAprobacionArchivos"
                                    class="form-control" accept=".pdf,.doc,.docx,.zip" multiple>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-success" id="btnGuardarNotaAprobacion">
                        <i class="fa fa-upload"></i> Subir
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- =====================================================
                     MODAL: DETALLE/EDITAR TRÁMITE
                     ===================================================== -->
    <div class="modal fade" id="modalDetalleTramite" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document" style="width: 90%; max-width: 1100px;">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
                <!-- Header -->
                <div class="modal-header" id="modalDetalleHeader"
                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px;">
                    <button type="button" class="close" data-dismiss="modal"
                        style="color: white; opacity: 1; font-size: 28px;">&times;</button>
                    <div>
                        <h4 class="modal-title" style="margin: 0; font-weight: 600;">
                            <i class="fa fa-folder-open"></i> <span id="detalleHeaderTitulo">Cargando...</span>
                        </h4>
                        <div style="margin-top: 8px; font-size: 13px; opacity: 0.9;">
                            <span id="detalleHeaderMeta"></span>
                        </div>
                    </div>
                </div>

                <div class="modal-body" style="padding: 0;">
                    <!-- Tabs -->
                    <ul class="nav nav-tabs" id="detalleTabs"
                        style="background: #f8fafc; padding: 10px 20px 0; margin: 0; border-bottom: 2px solid #e5e7eb;">
                        <li class="active" id="tabGrupoLi">
                            <a href="#tabGrupo" data-toggle="tab" style="font-weight: 600;">
                                <i class="fa fa-folder"></i> Grupo
                            </a>
                        </li>
                        <li id="tabMktLi">
                            <a href="#tabMkt" data-toggle="tab" style="font-weight: 600; color: #3b82f6;">
                                <i class="fa fa-bullhorn"></i> Marketing
                            </a>
                        </li>
                        <li id="tabFiscLi">
                            <a href="#tabFisc" data-toggle="tab" style="font-weight: 600; color: #10b981;">
                                <i class="fa fa-gavel"></i> Fiscalización
                            </a>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content" style="padding: 20px; max-height: 70vh; overflow-y: auto;">

                        <!-- TAB: GRUPO -->
                        <div class="tab-pane fade in active" id="tabGrupo">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="panel panel-default" style="border-radius: 8px;">
                                        <div class="panel-heading"
                                            style="background: #667eea !important; color: white !important; border-radius: 8px 8px 0 0;">
                                            <i class="fa fa-info-circle"></i> Información del Grupo
                                        </div>
                                        <div class="panel-body" id="grupoInfoPanel">
                                            <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i>
                                                Cargando...</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="panel panel-default" style="border-radius: 8px;">
                                        <div class="panel-heading"
                                            style="background: #f59e0b !important; color: white !important; border-radius: 8px 8px 0 0;">
                                            <i class="fa fa-tasks"></i> Resumen de Notas
                                        </div>
                                        <div class="panel-body" id="grupoResumenPanel">
                                            <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i>
                                                Cargando...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notas Relacionadas -->
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="panel panel-default" style="border-radius: 8px;">
                                        <div class="panel-heading"
                                            style="background: #7c3aed !important; color: white !important; border-radius: 8px 8px 0 0;">
                                            <i class="fa fa-link"></i> Notas Relacionadas
                                            @if(!in_array($nivelEstado, ['funcionario1', 'funcionario2']))
                                                <button class="btn btn-xs btn-default pull-right btn-vincular-nota"
                                                    style="margin-top: -3px;">
                                                    <i class="fa fa-plus"></i> Vincular
                                                </button>
                                            @endif
                                        </div>
                                        <div class="panel-body" id="grupoRelacionPanel" style="padding: 10px;">
                                            <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i>
                                                Cargando...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notas de Aprobación -->
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="panel panel-default" style="border-radius: 8px;">
                                        <div class="panel-heading"
                                            style="background: #059669 !important; color: white !important; border-radius: 8px 8px 0 0;">
                                            <i class="fa fa-check-circle"></i> Notas de Aprobación
                                            @if($nivelEstado === 'admin')
                                                <button class="btn btn-xs btn-default pull-right btn-agregar-nota-aprobacion"
                                                    style="margin-top: -3px;">
                                                    <i class="fa fa-plus"></i> Agregar
                                                </button>
                                            @endif
                                        </div>
                                        <div class="panel-body" id="grupoAprobacionPanel">
                                            <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i>
                                                Cargando...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB: MARKETING -->
                        <div class="tab-pane fade" id="tabMkt">
                            <div id="mktContenido">
                                <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Cargando datos de
                                    Marketing...</p>
                            </div>
                        </div>

                        <!-- TAB: FISCALIZACION -->
                        <div class="tab-pane fade" id="tabFisc">
                            <div id="fiscContenido">
                                <p class="text-muted text-center"><i class="fa fa-spinner fa-spin"></i> Cargando datos de
                                    Fiscalización...</p>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer" style="background: #f8fafc; border-top: 2px solid #e5e7eb;">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fa fa-times"></i> Cerrar
                    </button>
                    <button type="button" class="btn btn-primary" id="btnGuardarDetalle" style="display: none;">
                        <i class="fa fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Template para contenido de nota (MKT o FISC) -->
    @verbatim
        <script type="text/template" id="templateNotaDetalle">
                            <div class="nota-detalle-content" data-nota-id="{{id}}" data-tipo-rama="{{tipo_rama}}" data-id-casino="{{id_casino}}" data-id-plataforma="{{id_plataforma}}">
                            <div class="row">
                                <!-- Columna Izquierda: Datos y Máquinas/Islas (panel ancho) -->
                                <div class="col-md-7">
                                    <!-- Datos Generales -->
                                    <div class="panel panel-default" style="border-radius: 8px; margin-bottom: 15px;">
                                        <div class="panel-heading" style="background: {{color}} !important; color: white !important; border-radius: 8px 8px 0 0;">
                                            <i class="fa fa-file-text"></i> Datos de la Nota
                                            <button class="btn btn-xs btn-default pull-right btn-editar-nota" data-id="{{id}}" style="margin-top: -3px;">
                                                <i class="fa fa-pencil"></i> Editar
                                            </button>
                                        </div>
                                        <div class="panel-body">
                                            <table class="table table-condensed" style="margin-bottom: 0;">
                                                <tr><td style="width: 140px;"><strong>Nro Nota:</strong></td><td><span class="editable" data-field="nro_nota_ing">{{nro_nota}}</span> <small class="text-muted">/ <span class="editable" data-field="anio">{{anio}}</span></small></td></tr>
                                                <tr><td><strong>Casino/Plataforma:</strong></td><td>{{casino}}</td></tr>
                                                <tr><td><strong>Tipo Solicitud:</strong></td><td>{{tipo_solicitud}}</td></tr>
                                                <tr class="row-tipo-evento"><td><strong>Tipo Evento:</strong></td><td><span class="editable" data-field="id_tipo_evento" data-value="{{id_tipo_evento}}">{{tipo_evento}}</span></td></tr>
                                                <tr class="row-categoria"><td><strong>Categoría:</strong></td><td><span class="editable" data-field="id_categoria" data-value="{{id_categoria}}">{{categoria}}</span></td></tr>
                                                <tr><td><strong>Descripción:</strong></td><td><span class="editable" data-field="descripcion">{{descripcion}}</span></td></tr>
                                                <tr><td><strong>Fecha Inicio:</strong></td><td><span class="editable" data-field="fecha_inicio">{{fecha_inicio}}</span></td></tr>
                                                <tr><td><strong>Fecha Fin:</strong></td><td><span class="editable" data-field="fecha_fin">{{fecha_fin}}</span></td></tr>
                                                <tr class="row-fecha-pretendida"><td><strong>Fecha Est. Aprob.:</strong></td><td><span class="editable" data-field="fecha_pretendida_aprobacion">{{fecha_pretendida_aprobacion}}</span></td></tr>
                                                <tr class="row-fecha-propuesta"><td><strong>Fecha prop. realiz.:</strong></td><td><span class="editable" data-field="fecha_propuesta_realizacion">{{fecha_propuesta_realizacion}}</span></td></tr>
                                                <tr class="row-compartir-admin"><td><strong>Compartir Admin.:</strong></td><td><span class="editable editable-toggle" data-field="compartir_administrador" data-value="{{compartir_administrador}}">{{compartir_administrador_label}}</span></td></tr>
                                                <tr class="row-involucra-clubes"><td><strong>Clubes/Camisetas:</strong></td><td><span class="editable editable-toggle" data-field="involucra_clubes" data-value="{{involucra_clubes}}">{{involucra_clubes_label}}</span></td></tr>
                                                <tr><td><strong>Estado:</strong></td><td><span class="editable" data-field="estado" data-value="{{estado}}"><span class="label" style="{{estadoStyle}}">{{estado}}</span></span></td></tr>
                                                <tr><td><strong>Creado:</strong></td><td>{{created_at}}</td></tr>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- Máquinas / Islas Asociadas (panel, columna izquierda — más ancho para los botones) -->
                                    <div class="panel panel-default panel-activos-wrap" style="border-radius: 8px; margin-bottom: 15px;">
                                        <div class="panel-heading" style="background: #8b5cf6 !important; color: white !important; border-radius: 8px 8px 0 0;">
                                            <div><i class="fa fa-desktop"></i> <strong class="activos-titulo">Máquinas / Islas Asociadas</strong> <span class="activos-contador" style="display:inline-block; background:rgba(255,255,255,0.28); color:#fff; font-weight:700; font-size:12px; padding:1px 9px; border-radius:10px; margin-left:4px;">{{activosCount}}</span></div>
                                            <div style="margin-top:8px; display:flex; gap:6px; flex-wrap:wrap;">
                                                <button class="btn btn-xs btn-toggle-add-activo" data-id="{{id}}" style="background:#fff; color:#8b5cf6; border:none; border-radius:6px; font-weight:600; padding:4px 12px; box-shadow:0 1px 2px rgba(0,0,0,0.15);" onmouseover="this.style.background='#f3e8ff'" onmouseout="this.style.background='#fff'">
                                                    <i class="fa fa-plus"></i> Agregar
                                                </button>
                                                <button class="btn btn-xs btn-export-activos" data-id="{{id}}" data-formato="xlsx" style="background:rgba(255,255,255,0.18); color:#fff; border:1px solid rgba(255,255,255,0.45); border-radius:6px; font-weight:600; padding:4px 11px;" onmouseover="this.style.background='rgba(255,255,255,0.32)'" onmouseout="this.style.background='rgba(255,255,255,0.18)'" title="Exportar máquinas/juegos a Excel">
                                                    <i class="fa fa-file-excel-o"></i> Excel
                                                </button>
                                                <button class="btn btn-xs btn-export-activos" data-id="{{id}}" data-formato="csv" style="background:rgba(255,255,255,0.18); color:#fff; border:1px solid rgba(255,255,255,0.45); border-radius:6px; font-weight:600; padding:4px 11px;" onmouseover="this.style.background='rgba(255,255,255,0.32)'" onmouseout="this.style.background='rgba(255,255,255,0.18)'" title="Exportar máquinas/juegos a CSV">
                                                    <i class="fa fa-file-text-o"></i> CSV
                                                </button>
                                            </div>
                                        </div>
                                        <div class="panel-body" style="padding: 0;">
                                            <div class="activos-add-form" data-nota-id="{{id}}" data-casino-id="{{id_casino}}" data-plataforma-id="{{id_plataforma}}" style="display:none; padding:10px; background:#f8fafc; border-bottom:1px solid #e2e8f0;">
                                                <select class="form-control det-sel-tipo-activo" style="margin-bottom:8px;">
                                                    <option value="MTM">Máquina (MTM)</option>
                                                    <option value="ISLA">Isla (todas las MTM)</option>
                                                    <option value="MESA">Mesa de Paño</option>
                                                    <option value="BINGO">Bingo</option>
                                                </select>
                                                <div class="input-group det-input-wrap">
                                                    <input type="text" class="form-control det-inp-activo" placeholder="Nro admin de la máquina..." autocomplete="off">
                                                    <input type="hidden" class="det-hid-activo">
                                                    <span class="input-group-btn">
                                                        <button class="btn btn-primary det-btn-agregar-activo"><i class="fa fa-plus"></i> Agregar a lista</button>
                                                    </span>
                                                </div>
                                                <div class="det-resultados-busqueda list-group" style="position:fixed; z-index:99999; max-height:250px; overflow-y:auto; display:none; box-shadow:0 8px 30px rgba(0,0,0,0.25); border:1px solid #ccc; background:#fff;"></div>

                                                <!-- Carga masiva: pegar lista de IDs o códigos -->
                                                <div style="margin-top:8px; border-top:1px dashed #e2e8f0; padding-top:8px;">
                                                    <a href="javascript:void(0)" class="det-toggle-masiva" style="font-size:12px;"><i class="fa fa-list"></i> Pegar lista (varios IDs o códigos)</a>
                                                    <div class="det-masiva-wrap" style="display:none; margin-top:6px;">
                                                        <textarea class="form-control det-masiva-text" rows="4" placeholder="Un ID o código por línea (o separados por coma). Ej:&#10;4011086&#10;4006001" style="font-size:12px;"></textarea>
                                                        <button class="btn btn-info btn-sm det-btn-resolver-masiva" style="margin-top:6px;"><i class="fa fa-magic"></i> Resolver y agregar</button>
                                                        <div class="det-masiva-reporte" style="margin-top:6px; font-size:12px;"></div>
                                                    </div>
                                                </div>

                                                <div class="det-pendientes-lista" style="margin-top:8px;"></div>
                                                <div class="det-pendientes-actions" style="display:none; margin-top:8px; text-align:right; border-top:1px solid #e2e8f0; padding-top:8px;">
                                                    <span class="det-pendientes-count text-muted" style="float:left; line-height:30px; font-size:12px;"></span>
                                                    <button class="btn btn-default btn-sm det-btn-cancelar-activos" style="margin-right:5px;"><i class="fa fa-times"></i> Cancelar</button>
                                                    <button class="btn btn-success btn-sm det-btn-confirmar-activos"><i class="fa fa-check"></i> Confirmar</button>
                                                </div>
                                            </div>
                                            <div class="activos-lista-detalle">
                                                {{activosHtml}}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Archivos Adjuntos: panel general + un panel por cada tipo adentro -->
                                    <div class="panel panel-default" style="border-radius: 8px; margin-bottom: 15px;">
                                        <div class="panel-heading" style="background: #6b7280 !important; color: white !important; border-radius: 8px 8px 0 0;">
                                            <i class="fa fa-paperclip"></i> Archivos Adjuntos
                                        </div>
                                        <div class="panel-body" style="padding: 10px;">
                                            <div class="adjuntos-lista">{{adjuntosHtml}}</div>
                                        </div>
                                    </div>

                                </div>

                                <!-- Columna Derecha: Comentarios, Historial -->
                                <div class="col-md-5">
                                    <!-- Comentarios (oculto para casinos/plataformas) -->
    @endverbatim
                @if(isset($puedeVerComentarios) && $puedeVerComentarios)
                    @verbatim
                        <div class="panel panel-default panel-comentarios-wrap" style="border-radius: 8px; margin-bottom: 15px;">
                            <div class="panel-heading" style="background: #ec4899 !important; color: white !important; border-radius: 8px 8px 0 0;">
                                <i class="fa fa-comments"></i> Comentarios
                            </div>
                            <div class="panel-body" style="padding: 10px;">
                                <div class="comentarios-lista" data-id="{{id}}" style="max-height: 200px; overflow-y: auto; margin-bottom: 10px;">
                                    {{comentariosHtml}}
                                </div>
                                <div class="input-group">
                                    <input type="text" class="form-control input-comentario" placeholder="Escribir comentario..." data-id="{{id}}">
                                    <span class="input-group-btn">
                                        <button class="btn btn-default btn-enviar-comentario" data-id="{{id}}" style="border:1px solid #ccc;">
                                            <i class="fa fa-paper-plane" style="color:#ec4899;"></i>
                                        </button>
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endverbatim
                @endif
                @verbatim

                            <!-- Historial -->
                            <div class="panel panel-default" style="border-radius: 8px; margin-bottom: 15px;">
                                <div class="panel-heading" style="background: #374151 !important; color: white !important; border-radius: 8px 8px 0 0;">
                                    <i class="fa fa-history"></i> Historial de Movimientos
                                </div>
                                <div class="panel-body" style="padding: 10px; max-height: 250px; overflow-y: auto;">
                                    <div class="timeline-movimientos">{{historialHtml}}</div>
                                </div>
                            </div>

                        </div>
                    </div>
                    </div>
                    </script>
                @endverbatim

    @if(!empty($esSuperusuario) && empty($esFuncionario))
        {{-- Botón discreto (superusuarios NO funcionarios): log global de movimientos del módulo --}}
        <button type="button" id="btnLogGlobalMov" title="Log global de movimientos" data-toggle="modal"
            data-target="#modalLogGlobalMov"
            style="position:fixed; bottom:8px; right:10px; z-index:1030; background:transparent; border:none; color:#bbb; font-size:11px; padding:2px 6px; cursor:pointer;"
            onmouseover="this.style.color='#666';" onmouseout="this.style.color='#bbb';">
            <i class="fa fa-history"></i> log
        </button>

        {{-- Modal: log global de movimientos (orden cronológico) --}}
        <div class="modal fade" id="modalLogGlobalMov" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document" style="width:92%; max-width:1150px;">
                <div class="modal-content">
                    <div class="modal-header"
                        style="background:#2c3e50; color:#fff; border-top-left-radius:6px; border-top-right-radius:6px;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"
                            style="color:#fff; opacity:0.9; text-shadow:none;"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" style="color:#fff;"><i class="fa fa-history"></i> Log global de movimientos</h4>
                        <small id="logGlobalMovInfo" style="color:#cbd5e1;">Todos los movimientos del módulo, del más reciente
                            al más antiguo.</small>
                    </div>
                    <div class="modal-body">
                        {{-- Filtros --}}
                        <div class="row" style="margin-bottom:10px;">
                            <div class="col-md-4" style="margin-bottom:6px;">
                                <input type="text" id="logFiltroQ" class="form-control input-sm"
                                    placeholder="Buscar: nota, título, usuario, comentario…">
                            </div>
                            <div class="col-md-2" style="margin-bottom:6px;">
                                <select id="logFiltroRama" class="form-control input-sm">
                                    <option value="">Rama: todas</option>
                                    <option value="MKT">Marketing</option>
                                    <option value="FISC">Fiscalización</option>
                                </select>
                            </div>
                            <div class="col-md-3" style="margin-bottom:6px;">
                                <select id="logFiltroAccion" class="form-control input-sm">
                                    <option value="">Acción: todas</option>
                                </select>
                            </div>
                            <div class="col-md-3" style="margin-bottom:6px;">
                                <div class="input-group input-group-sm" title="Rango de fechas">
                                    <input type="date" id="logFiltroDesde" class="form-control input-sm"
                                        style="padding:2px 4px;">
                                    <span class="input-group-addon">a</span>
                                    <input type="date" id="logFiltroHasta" class="form-control input-sm"
                                        style="padding:2px 4px;">
                                </div>
                            </div>
                        </div>

                        <div style="max-height:60vh; overflow-y:auto; border:1px solid #eee; border-radius:4px;">
                            <div id="logGlobalMovLoading" class="text-center text-muted" style="padding:20px; display:none;">
                                <i class="fa fa-spinner fa-spin"></i> Cargando…
                            </div>
                            <table class="table table-striped table-condensed" style="font-size:12px; margin-bottom:0; table-layout:fixed; width:100%; word-wrap:break-word;">
                                <thead>
                                    <tr>
                                        <th style="width:12%;">Fecha</th>
                                        <th style="width:13%;">Usuario</th>
                                        <th style="width:17%;">Nota</th>
                                        <th style="width:14%;">Casino/Plat.</th>
                                        <th style="width:6%;">Rama</th>
                                        <th style="width:16%;">Acción</th>
                                        <th style="width:22%;">Comentario</th>
                                    </tr>
                                </thead>
                                <tbody id="logGlobalMovBody"></tbody>
                            </table>
                        </div>

                        {{-- Paginación --}}
                        <div class="row" style="margin-top:10px; align-items:center;">
                            <div class="col-md-4">
                                <select id="logPerPage" class="form-control input-sm" style="width:auto; display:inline-block;">
                                    <option value="25">25 / pág.</option>
                                    <option value="50" selected>50 / pág.</option>
                                    <option value="100">100 / pág.</option>
                                    <option value="200">200 / pág.</option>
                                </select>
                            </div>
                            <div class="col-md-8 text-right">
                                <button type="button" id="logBtnPrev" class="btn btn-default btn-sm"><i
                                        class="fa fa-chevron-left"></i></button>
                                <span id="logPagInfo" style="margin:0 8px; font-size:12px; color:#555;">—</span>
                                <button type="button" id="logBtnNext" class="btn btn-default btn-sm"><i
                                        class="fa fa-chevron-right"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Calendario de vigencia de eventos (por casino/plataforma) --}}
    <div class="modal fade" id="modalCalendarioEventos" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document" style="width:95%; max-width:1600px;">
            <div class="modal-content">
                <div class="modal-header" style="background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:.9;">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-calendar"></i> Calendario de eventos</h4>
                </div>
                <div class="modal-body">
                    <div class="cal-ev-toolbar">
                        <ul class="cal-ev-seg">
                            <li class="active"><a href="#calEvTabTimeline" data-toggle="tab"><i class="fa fa-align-left"></i> Línea de tiempo</a></li>
                            <li><a href="#calEvTabMes" data-toggle="tab" id="calEvTabMesLink"><i class="fa fa-calendar-o"></i> Calendario</a></li>
                        </ul>
                        <div class="cal-ev-nav">
                            <button type="button" class="cal-ev-icon-btn" id="calEvPrev" title="Anterior"><i class="fa fa-chevron-left"></i></button>
                            <button type="button" class="cal-ev-hoy" id="calEvHoy">Hoy</button>
                            <button type="button" class="cal-ev-icon-btn" id="calEvNext" title="Siguiente"><i class="fa fa-chevron-right"></i></button>
                            <span id="calEvTitulo" class="cal-ev-titulo"></span>
                        </div>
                        <div class="cal-ev-filtros">
                            <div class="dropdown" id="calEvRecursoDrop">
                                <button type="button" class="cal-ev-select dropdown-toggle" data-toggle="dropdown">
                                    <i class="fa fa-building"></i>
                                    <span id="calEvRecursoLabel">Todos los casinos</span>
                                    <span id="calEvRecursoBadge" class="cal-ev-badge" style="display:none;"></span>
                                    <i class="fa fa-angle-down cal-ev-select-caret"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right cal-ev-recursos-menu" id="calEvRecursoMenu">
                                    <div class="cal-ev-rec-head">
                                        <div class="cal-ev-rec-search">
                                            <i class="fa fa-search"></i>
                                            <input type="text" id="calEvRecursoBuscar" placeholder="Buscar casino o plataforma..." autocomplete="off">
                                        </div>
                                        <div class="cal-ev-rec-acciones">
                                            <button type="button" data-accion="todos"><i class="fa fa-check-square-o"></i> Todos</button>
                                            <button type="button" data-accion="ninguno"><i class="fa fa-eraser"></i> Limpiar</button>
                                        </div>
                                    </div>
                                    <div class="cal-ev-rec-lista" id="calEvRecursoLista"></div>
                                </div>
                            </div>
                            <label class="cal-ev-chip cal-ev-chip-mkt">
                                <input type="checkbox" class="calEvRama" value="MKT" checked>
                                <span><i class="fa fa-check"></i> Marketing</span>
                            </label>
                            @if(empty($esJuegoResponsable))
                                <label class="cal-ev-chip cal-ev-chip-fisc">
                                    <input type="checkbox" class="calEvRama" value="FISC" checked>
                                    <span><i class="fa fa-check"></i> Fiscalización</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="tab-content" style="padding-top:14px;">
                        <div class="tab-pane active" id="calEvTabTimeline">
                            <div id="calEvTimeline"></div>
                        </div>
                        <div class="tab-pane" id="calEvTabMes">
                            <div id="calEvLeyenda" class="cal-ev-leyenda"></div>
                            <div id="calEvMes"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('tituloDeAyuda')
    <h3 class="modal-title" style="color: #fff;">| Notas Unificadas</h3>
@endsection
@section('contenidoAyuda')
    <div class="col-md-12">
        <p>Gestión de notas para Fiscalización y Marketing.</p>
    </div>
@endsection

@section('scripts')
    <!-- JS Manual para Wizard -->
    <script>
        var PUEDE_ELIMINAR = {{ $puedeEliminar ? 'true' : 'false' }};
        var PUEDE_BORRAR_DOCS = {{ !empty($puedeBorrarDocs) ? 'true' : 'false' }};
        var NIVEL_ESTADO = '{{ $nivelEstado }}';
        var ROL_VISTA = '{{ $rolVista ?? "all" }}';
        // Solo juego_responsable no ve NUNCA la rama FISC (los funcionarios sí pueden verla).
        var OCULTA_FISC = {{ (isset($rolVista) && $rolVista === 'juego_responsable') ? 'true' : 'false' }};
        // "APROBADO - NOTA/DISPOSICION" solo lo pueden poner Superusuario o Despacho.
        var PUEDE_APROBAR_NOTA = {{ !empty($puedeAprobarNota) ? 'true' : 'false' }};
        var ESTADO_APROBADO_NOTA = 'APROBADO - NOTA/DISPOSICION';
        var PUEDE_VER_COMENTARIOS = {{ (isset($puedeVerComentarios) && $puedeVerComentarios) ? 'true' : 'false' }};
        var MUESTRA_VER_TODO = {{ (isset($muestraVerTodo) && $muestraVerTodo) ? 'true' : 'false' }};
        var CURRENT_USER_ID = {{ session('id_usuario', 0) }};
        // Concesionario/casino: puede editar/borrar SUS notas solo en estado CARGA INICIAL.
        var ES_CONCESIONARIO = {{ (isset($esConcesionario) && $esConcesionario) ? 'true' : 'false' }};
        var ESTADO_CARGA_INICIAL = '{{ \App\Models\NotaEstado::CARGA_INICIAL }}';
        var OPCIONES_TIPO_EVENTO = {
            MKT: [
                @foreach($tipos_evento as $t)
                    @if($t->tipo_tarea == 'MKT')
                        { id: {{ $t->id }}, nombre: '{{ addslashes($t->descripcion) }}' },
                    @endif
                @endforeach
                ],
            FISC: [
                @foreach($tipos_evento as $t)
                    @if($t->tipo_tarea == 'FISC')
                        { id: {{ $t->id }}, nombre: '{{ addslashes($t->descripcion) }}', contexto: '{{ $t->contexto ?? 'todos' }}' },
                    @endif
                @endforeach
                ]
        };
        var OPCIONES_CATEGORIA = {
            MKT: [
                @foreach($categorias as $c)
                    @if($c->tipo_tarea == 'MKT')
                        { id: {{ $c->id }}, nombre: '{{ addslashes($c->descripcion) }}' },
                    @endif
                @endforeach
                ],
            FISC: []
        };
        var OPCIONES_ESTADO = [
            @foreach($estados as $est)
                { descripcion: '{{ $est->descripcion }}', color: '{{ $est->color }}' },
            @endforeach
            ];
        // Colores de TODOS los estados (también deshabilitados) para pintar el badge de notas que quedaron en uno.
        var COLORES_ESTADO = {!! json_encode(\App\Models\NotaEstado::pluck('color', 'descripcion')) !!};
        var TRANSICIONES_ESTADO = {
            funcionario1: {
                @foreach(\App\Models\NotaEstado::transicionesFuncionario1() as $desde => $destinos)
                                                            '{{ $desde }}': [{!! collect($destinos)->map(function ($d) {
                    return "'" . $d . "'"; })->implode(',') !!}],
                @endforeach
                },
        funcionario2: {
            @foreach(\App\Models\NotaEstado::transicionesFuncionario2() as $desde => $destinos)
                '{{ $desde }}': [{!! collect($destinos)->map(function ($d) {
                return "'" . $d . "'"; })->implode(',') !!}],
            @endforeach
                },
        regular: {
            @foreach(\App\Models\NotaEstado::transicionesRegular() as $desde => $destinos)
                '{{ $desde }}': [{!! collect($destinos)->map(function ($d) {
                return "'" . $d . "'"; })->implode(',') !!}],
            @endforeach
                },
        juego_responsable: {
            @foreach(\App\Models\NotaEstado::transicionesJuegoResponsable() as $desde => $destinos)
                '{{ $desde }}': [{!! collect($destinos)->map(function ($d) {
                return "'" . $d . "'"; })->implode(',') !!}],
            @endforeach
                }
            };
        var TOTAL_GRUPOS_INICIAL = {{ $totalGrupos }};
    </script>
    <script src="/js/paginacion.js"></script>
    <script src="/js/unified_wizard.js?v={{ filemtime(public_path('js/unified_wizard.js')) }}"></script>
    <script>window.ESADMIN_MAILS = {{ !empty($esAdminMails) ? 'true' : 'false' }};</script>
    <script src="/js/notas_mails.js?v={{ filemtime(public_path('js/notas_mails.js')) }}"></script>
    <script>
        window.CAL_EV_RECURSOS = {!! json_encode($casinos->map(function ($c) {
            return ['id' => $c->es_plataforma ? 'p_' . $c->id_plataforma : (string) $c->id_casino, 'nombre' => $c->nombre, 'plataforma' => (bool) $c->es_plataforma];
        })->values()) !!};
    </script>
    <script src="/js/notas_calendario.js?v={{ filemtime(public_path('js/notas_calendario.js')) }}"></script>
    <script>
        /* Espaciado wizard paso 2 - inline para evitar cache */
        $(function () {
            $(document).on('shown.bs.modal', '#modalNuevaNota, #modalNuevoTramite', function () {
                setTimeout(function () { _fixStep2Spacing(); }, 200);
            });
            var _origNext = window.wizardNext;
            var _fixStep2Spacing = function () {
                /* Spacing is now handled by wiz-* CSS classes — no JS overrides needed */
            };
            /* Observer: detectar cuando step2Content se hace visible */
            var obs = new MutationObserver(function () {
                if ($('#step2Content').is(':visible')) _fixStep2Spacing();
            });
            var target = document.getElementById('step2Content');
            if (target) obs.observe(target, { attributes: true, attributeFilter: ['style'] });

            /* Abrir calendario al clickear en cualquier parte del input date */
            $(document).on('click', 'input[type="date"]', function () { this.showPicker(); });
        });
    </script>

    <!-- SortableJS -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script> -->

    <!-- ============================================
                 MODAL: SELECTOR DE PDFs PARA ANOTAR
            ============================================ -->
    <div class="modal fade" id="modalSelectorPdfs" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header"
                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 12px 12px 0 0;">
                    <button type="button" class="close" data-dismiss="modal" style="color: white;">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-file-pdf-o"></i> Seleccionar PDF para Anotar</h4>
                </div>
                <div class="modal-body" id="listaPdfsDisponibles" style="min-height: 200px;">
                    <div class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================
                 MODAL: EDITOR DE ANOTACIONES (FULLSCREEN)
            ============================================ -->
    <div class="modal fade" id="modalEditorAnotaciones" tabindex="-1" role="dialog" data-backdrop="static">
        <div class="modal-dialog" role="document" style="width: 95%; max-width: none; height: 95%; margin: 20px auto;">
            <div class="modal-content" style="height: 100%; border-radius: 8px;">
                <div class="modal-header" style="background: #2c3e50; color: white; padding: 10px 20px;">
                    <button type="button" class="close" id="btnCerrarEditor" style="color: white;">&times;</button>
                    <h4 class="modal-title" id="editorTitulo"><i class="fa fa-pencil"></i> Editor de Anotaciones</h4>
                </div>
                <div class="modal-body" id="editorContent" style="padding: 0; height: calc(100% - 110px); display: flex;">
                    <!-- PDF Canvas (izquierda) -->
                    <div
                        style="flex: 1; background: #34495e; overflow: auto; display: flex; flex-direction: column; position: relative;">
                        <div
                            style="padding: 8px 15px; background: #2c3e50; flex-shrink: 0; position: sticky; top: 0; z-index: 10;">
                            <!-- Fila 1: Herramientas + Navegación + Guardar -->
                            <div style="display:flex; align-items:center; justify-content:center; gap:8px; flex-wrap:wrap;">
                                <div class="btn-group" id="grupoHerramientas">
                                    <button id="btnSelect" class="btn btn-sm btn-default btn-tool active"
                                        title="Seleccionar">
                                        <i class="fa fa-hand-pointer"></i>
                                    </button>
                                    <button id="btnArrow" class="btn btn-sm btn-default btn-tool" title="Dibujar Flecha">
                                        <i class="fa fa-long-arrow-alt-right"></i>
                                    </button>
                                    <button id="btnRect" class="btn btn-sm btn-default btn-tool" title="Dibujar Rectángulo">
                                        <i class="far fa-square"></i>
                                    </button>
                                    <button id="btnComment" class="btn btn-sm btn-warning btn-tool"
                                        title="Agregar Comentario">
                                        <i class="far fa-comment"></i>
                                    </button>
                                </div>
                                <button id="btnDeleteSelected" class="btn btn-sm btn-danger"
                                    title="Eliminar figura seleccionada (Supr)">
                                    <i class="fa fa-trash"></i>
                                </button>
                                <div class="btn-group">
                                    <button id="btnPrevPage" class="btn btn-sm btn-default"><i
                                            class="fa fa-chevron-left"></i></button>
                                    <button class="btn btn-sm btn-default" disabled id="pageInfo">Página 1 de 1</button>
                                    <button id="btnNextPage" class="btn btn-sm btn-default"><i
                                            class="fa fa-chevron-right"></i></button>
                                </div>
                                <button id="btnGuardarTodo" class="btn btn-sm btn-success">
                                    <i class="fa fa-save"></i> Guardar
                                </button>
                            </div>

                            <!-- Fila 2: Versión + Comparar -->
                            <div
                                style="display:flex; align-items:center; justify-content:center; gap:12px; flex-wrap:wrap; margin-top:8px; border-top:1px solid rgba(255,255,255,0.1); padding-top:8px; min-height:36px;">

                                <!-- Vista SIN comparación -->
                                <div id="layoutSinComparar" style="display:flex; align-items:center; gap:10px;">
                                    <span id="contenedorVersiones" style="display:none; align-items:center; gap:5px;">
                                        <i class="fa fa-history" style="color:#bdc3c7;"></i>
                                        <select id="selectVersion" class="form-control input-sm"
                                            style="width:210px;"></select>
                                    </span>
                                    <button type="button" id="btnSubirNuevaVersion" class="btn btn-xs btn-success"
                                        title="Subir nueva versión de este archivo" style="white-space:nowrap;">
                                        <i class="fa fa-upload"></i> Subir nueva versión
                                    </button>
                                    <input type="file" id="inputNuevaVersion" style="display:none;"
                                        accept=".pdf">
                                    <label class="text-muted"
                                        style="margin:0; font-weight:normal; cursor:pointer; display:flex; align-items:center; gap:5px; white-space:nowrap;">
                                        <input type="checkbox" id="check-comparar"> Comparar versiones
                                    </label>
                                </div>

                                <!-- Vista CON comparación activa -->
                                <div id="layoutComparando"
                                    style="display:none; align-items:center; gap:10px; flex-wrap:wrap; justify-content:center;">
                                    <div style="display:flex; flex-direction:column; align-items:center; gap:2px;">
                                        <small class="text-muted">Versión actual</small>
                                        <span id="labelVersionActual" class="label label-default"
                                            style="max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:inline-block;">—</span>
                                    </div>

                                    <div style="display:flex; flex-direction:column; align-items:center; gap:2px;">
                                        <div style="display:flex; align-items:center; gap:4px;">
                                            <small class="text-muted">Actual</small>
                                            <input type="range" id="slider-opacidad" min="0" max="100" step="1" value="50"
                                                style="width:100px;">
                                            <small class="text-muted">Comparado</small>
                                        </div>
                                        <small class="text-muted" id="slider-opacidad-label">50%</small>
                                    </div>

                                    <div style="display:flex; flex-direction:column; align-items:center; gap:2px;">
                                        <small class="text-muted">Comparando con</small>
                                        <select id="select-comparar" class="form-control input-sm"
                                            style="width:210px;"></select>
                                    </div>

                                    <button id="btnCancelarComparar" class="btn btn-xs btn-default"
                                        title="Salir de comparación">
                                        <i class="fa fa-times"></i> Salir
                                    </button>
                                </div>

                            </div>
                        </div>


                        <div
                            style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px; background: #34495e;">
                            <div id="canvasContainer" style="position: relative; box-shadow: 0 4px 8px rgba(0,0,0,0.3);">
                                <canvas id="pdfCanvas"></canvas>
                                <!-- Onion skin layer -->
                                <div class="onion-layer"
                                    style="position: absolute; top: 0; left: 0; pointer-events: none; display: none; opacity: 0.5; z-index: 5;">
                                    <canvas id="onionCanvas"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Panel de comentarios (derecha) - anotaciones PDF, visible para todos -->
                    <div
                        style="width: 350px; background: #ecf0f1; border-left: 2px solid #bdc3c7; display: flex; flex-direction: column;">
                        <div style="padding: 15px; background: #f39c12; color: white;">
                            <h4 style="margin: 0;">
                                <i class="fa fa-comments"></i> Comentarios
                            </h4>
                        </div>
                        <div id="listaComentarios" style="flex: 1; overflow-y: auto; padding: 10px;">
                            <!-- Los comentarios se cargarán aquí -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para nuevo comentario (anotaciones PDF, visible para todos) -->
    <div class="modal fade" id="modalNuevoComentario" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background: #f39c12; color: white;">
                    <button type="button" class="close" data-dismiss="modal" style="color: white;">&times;</button>
                    <h4 class="modal-title">
                        <i class="fa fa-comment"></i> Nuevo Comentario
                        <span class="badge" id="comentarioNumero" style="background: white; color: #f39c12;">1</span>
                    </h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Mensaje:</label>
                        <textarea id="comentarioMensaje" class="form-control" rows="4"
                            placeholder="Escribe tu observación aquí..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-warning" id="btnGuardarComentario">
                        <i class="fa fa-save"></i> Guardar Comentario
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .pdf-selector-item:hover {
            background-color: #f8f9fa !important;
            transform: translateX(5px);
        }

        .comentario-item {
            background: white;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .comentario-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .comentario-header .badge {
            font-size: 14px;
            padding: 4px 8px;
        }

        .comentario-body {
            padding: 8px 0;
            color: #2c3e50;
        }

        .comentario-footer {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #ecf0f1;
        }

        .comentario-respuestas {
            margin-top: 10px;
            margin-left: 20px;
        }

        .respuesta-item {
            background: #f8f9fa;
            padding: 8px;
            border-left: 3px solid #3498db;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .btn-tool.active {
            background-color: #3498db !important;
            color: white !important;
        }
    </style>

    <style>
        .btn-edit-dest:hover {
            background: #27ae60 !important;
        }
    </style>
    <!-- ===================== MODAL CONFIRMAR ACOPLE / RAMA DUPLICADA ===================== -->
    <div class="modal fade" id="modalWizardAcople" tabindex="-1" role="dialog" data-backdrop="static">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border-radius:15px; border:none; box-shadow:0 15px 35px rgba(0,0,0,0.2);">
                <div id="wizardAcopleHeader" class="modal-header"
                    style="color:white; border-radius:15px 15px 0 0; padding:15px 25px;">
                    <button type="button" class="close" data-dismiss="modal"
                        style="color:white; opacity:0.9;"><span>&times;</span></button>
                    <h4 class="modal-title" style="font-weight:600;" id="wizardAcopleTitle"></h4>
                </div>
                <div class="modal-body" style="padding:20px 25px; background:#f8fafc;" id="wizardAcopleBody"></div>
                <div class="modal-footer" style="border-top:1px solid #e2e8f0; padding:12px 25px;" id="wizardAcopleFooter">
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== MODAL GESTIÓN DE MAILS ===================== -->
    <div class="modal fade" id="modalGestionMails" tabindex="-1" role="dialog" data-backdrop="static">
        <div class="modal-dialog modal-lg" role="document" style="width:70%;">
            <div class="modal-content" style="border-radius:15px; border:none; box-shadow:0 15px 35px rgba(0,0,0,0.2);">
                <div class="modal-header"
                    style="background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:white; border-radius:15px 15px 0 0; padding:15px 25px;">
                    <button type="button" class="close" data-dismiss="modal"
                        style="color:white; opacity:0.8;"><span>&times;</span></button>
                    <h4 class="modal-title" style="font-weight:600;"><i class="fa fa-envelope"></i> Gestión de Envío de
                        Mails</h4>
                </div>
                <div class="modal-body" style="padding:20px 30px; background:#f8fafc;">

                    <!-- Selector tipo cards (igual que fisc/mkt) -->
                    <div style="margin-bottom:15px;">
                        <h5 style="margin:0 0 15px; font-weight:700; color:#2c3e50;"><i class="fa fa-users"></i> Seleccione
                            a quién notificar</h5>
                        <div class="row" style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                            @if(!empty($esAdminMails))
                                <div class="col-xs-3" style="cursor:pointer;" onclick="seleccionarCatMail('auditoria')">
                                    <div class="panel panel-default card-cat-mail" data-cat="auditoria"
                                        style="border-radius:12px; border:2px solid transparent; text-align:center; padding:15px 10px; transition:all 0.3s; margin:0;">
                                        <div
                                            style="background:#eff6ff; width:50px; height:50px; border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
                                            <i class="fa fa-balance-scale fa-2x" style="color:#3b82f6;"></i>
                                        </div>
                                        <h5 style="font-weight:700; color:#1e293b; margin:0; font-size:13px;">Auditoría /
                                            Despacho</h5>
                                    </div>
                                </div>
                            @endif
                            <div class="col-xs-3" style="cursor:pointer;" onclick="seleccionarCatMail('casino')">
                                <div class="panel panel-default card-cat-mail" data-cat="casino"
                                    style="border-radius:12px; border:2px solid transparent; text-align:center; padding:15px 10px; transition:all 0.3s; margin:0;">
                                    <div
                                        style="background:#fef3c7; width:50px; height:50px; border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
                                        <i class="fa fa-building fa-2x" style="color:#f59e0b;"></i>
                                    </div>
                                    <h5 style="font-weight:700; color:#1e293b; margin:0; font-size:13px;">Casino /
                                        Plataforma</h5>
                                </div>
                            </div>
                            <div class="col-xs-3" style="cursor:pointer;" onclick="seleccionarCatMail('aviso_aprobaciones')">
                                <div class="panel panel-default card-cat-mail" data-cat="aviso_aprobaciones"
                                    style="border-radius:12px; border:2px solid transparent; text-align:center; padding:15px 10px; transition:all 0.3s; margin:0;">
                                    <div
                                        style="background:#e0e7ff; width:50px; height:50px; border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
                                        <i class="fa fa-check-circle fa-2x" style="color:#4f46e5;"></i>
                                    </div>
                                    <h5 style="font-weight:700; color:#1e293b; margin:0; font-size:13px;">Aviso de Aprobaciones</h5>
                                </div>
                            </div>
                            @if(!empty($esAdminMails))
                                <div class="col-xs-3" style="cursor:pointer;" onclick="seleccionarCatMail('funcionario1')">
                                    <div class="panel panel-default card-cat-mail" data-cat="funcionario1"
                                        style="border-radius:12px; border:2px solid transparent; text-align:center; padding:15px 10px; transition:all 0.3s; margin:0;">
                                        <div
                                            style="background:#f0fdf4; width:50px; height:50px; border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
                                            <i class="fa fa-user-tie fa-2x" style="color:#10b981;"></i>
                                        </div>
                                        <h5 style="font-weight:700; color:#1e293b; margin:0; font-size:13px;">Funcionario 1</h5>
                                    </div>
                                </div>
                                <div class="col-xs-3" style="cursor:pointer;" onclick="seleccionarCatMail('funcionario2')">
                                    <div class="panel panel-default card-cat-mail" data-cat="funcionario2"
                                        style="border-radius:12px; border:2px solid transparent; text-align:center; padding:15px 10px; transition:all 0.3s; margin:0;">
                                        <div
                                            style="background:#fdf2f8; width:50px; height:50px; border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
                                            <i class="fa fa-user-tie fa-2x" style="color:#ec4899;"></i>
                                        </div>
                                        <h5 style="font-weight:700; color:#1e293b; margin:0; font-size:13px;">Funcionario 2</h5>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Panel que aparece al elegir categoría -->
                    <div id="panelDestinatarios" style="display:none;">
                        <h5 style="margin:0 0 15px; color:#2c3e50; font-weight:700;" id="tituloCatMail"></h5>

                        <!-- TRANSICIONES de esta categoría -->
                        <div style="margin-bottom:20px;">
                            <div
                                style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                <span style="font-weight:600; font-size:13px; color:#475569;" id="tituloTransiciones"><i class="fa fa-exchange"></i>
                                    Transiciones que envían mail</span>
                                @if(!empty($esAdminMails))
                                    <button class="btn btn-xs btn-primary" id="btnNuevaTransicion"
                                        style="border-radius:15px; padding:3px 12px;">
                                        <i class="fa fa-plus"></i> Agregar
                                    </button>
                                @endif
                            </div>
                            <div id="panelNuevaTransicion"
                                style="display:none; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px; margin-bottom:8px;">
                                <div class="row">
                                    <div class="col-md-4 trans-field-origen">
                                        <label style="font-size:11px;">Estado Origen</label>
                                        <select class="form-control" id="selTransOrigen">
                                            <option value="0">AL CREAR</option>
                                            @foreach($estados as $e)
                                                <option value="{{ $e->id }}">{{ $e->descripcion }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label style="font-size:11px;" id="lblTransDestino">Estado Destino</label>
                                        <select class="form-control" id="selTransDestino">
                                            @foreach($estados as $e)
                                                <option value="{{ $e->id }}">{{ $e->descripcion }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2 trans-field-tipo">
                                        <label style="font-size:11px;">Tipo de</label>
                                        <select class="form-control" id="selTransTipoEvento" style="font-size:12px;">
                                            <option value="0">Todos</option>
                                            <optgroup label="Marketing">
                                                {{-- -1 = centinela: solo notas con el tilde "¿Involucra clubes/camisetas?" --}}
                                                <option value="-1">Clubes / Camisetas</option>
                                                @foreach($tiposEventoMkt ?? [] as $te)
                                                    <option value="{{ $te->id }}">{{ $te->descripcion }}</option>
                                                @endforeach
                                            </optgroup>
                                            <optgroup label="Fiscalización">
                                                @foreach($tiposEventoFisc ?? [] as $te)
                                                    <option value="{{ $te->id }}">{{ $te->descripcion }}</option>
                                                @endforeach
                                            </optgroup>
                                        </select>
                                    </div>
                                    <div class="col-md-2" style="padding-top:22px;">
                                        <button class="btn btn-success btn-sm" id="btnGuardarTransicion"
                                            style="border-radius:8px; width:100%;"><i class="fa fa-check"></i></button>
                                    </div>
                                </div>
                            </div>
                            <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                                <table class="table table-hover" id="tablaTransiciones"
                                    style="margin:0; font-size:13px; table-layout:fixed; width:100%;">
                                    <colgroup>
                                        <col class="col-t-origen" style="width:33%;">
                                        <col class="col-t-arrow" style="width:5%;">
                                        <col class="col-t-destino" style="width:33%;">
                                        <col class="col-t-tipo" style="width:19%;">
                                        <col class="col-t-acc" style="width:10%;">
                                    </colgroup>
                                    <thead style="background:#f1f5f9;">
                                        <tr>
                                            <th style="padding:8px 15px;" class="trans-th-origen">Estado Origen</th>
                                            <th style="padding:8px 15px; text-align:center;" class="trans-th-arrow"></th>
                                            <th style="padding:8px 15px;" id="thTransDestino">Estado Destino</th>
                                            <th style="padding:8px 15px;" class="trans-th-tipo">Tipo de</th>
                                            <th style="padding:8px 15px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyTransiciones"></tbody>
                                </table>
                            </div>
                        </div>

                        <hr style="border-color:#e2e8f0; margin:15px 0;">

                        <!-- DESTINATARIOS de esta categoría -->
                        <div>
                            <div
                                style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                                <span style="font-weight:600; font-size:13px; color:#475569;"><i
                                        class="fa fa-envelope-o"></i> Destinatarios</span>
                                <button class="btn btn-xs btn-primary" id="btnNuevoDestinatario"
                                    style="border-radius:15px; padding:3px 12px;">
                                    <i class="fa fa-plus"></i> Agregar
                                </button>
                            </div>
                            <div id="panelNuevoDestinatario"
                                style="display:none; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px; margin-bottom:8px;">
                                <div class="row">
                                    <div class="col-md-3" id="divDestCasino" style="display:none;">
                                        <label style="font-size:11px;">Casino/Plataforma</label>
                                        <select class="form-control" id="selDestCasino">
                                            @if(!empty($esAdminMails))
                                                <option value="0">— Todos —</option>
                                            @endif
                                            @foreach($casinos as $c)
                                                <option
                                                    value="{{ $c->es_plataforma ? 'p_' . $c->id_plataforma : 'c_' . $c->id_casino }}">
                                                    {{ $c->nombre }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3" id="colDestNombre">
                                        <label style="font-size:11px;">Nombre</label>
                                        <input type="text" class="form-control" id="inpDestNombre"
                                            placeholder="Ej: Juan Pérez">
                                    </div>
                                    <div class="col-md-4" id="colDestEmail">
                                        <label style="font-size:11px;">Email</label>
                                        <input type="email" class="form-control" id="inpDestEmail"
                                            placeholder="correo@ejemplo.com">
                                    </div>
                                    <div class="col-md-2" style="padding-top:22px;">
                                        <button class="btn btn-success btn-sm" id="btnGuardarDestinatario"
                                            style="border-radius:8px; width:100%;"><i class="fa fa-check"></i>
                                            Guardar</button>
                                    </div>
                                </div>
                                <input type="hidden" id="hidDestId" value="">
                            </div>
                            <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
                                <table class="table table-hover"
                                    style="margin:0; font-size:13px; table-layout:fixed; width:100%;">
                                    <colgroup id="colgroupDest">
                                        <col style="width:30%;">
                                        <col style="width:35%;">
                                        <col style="width:25%;" class="col-dest-casino">
                                        <col style="width:10%;">
                                    </colgroup>
                                    <thead style="background:#f1f5f9;">
                                        <tr>
                                            <th style="padding:8px 15px;" class="th-dest-casino">Casino/Plataforma</th>
                                            <th style="padding:8px 15px;">Nombre</th>
                                            <th style="padding:8px 15px;">Email</th>
                                            <th style="padding:8px 15px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyDestinatarios">
                                        <tr>
                                            <td colspan="3" class="text-center text-muted" style="padding:20px;">Seleccione
                                                una categoría</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer" style="border-radius:0 0 15px 15px; background:#f8fafc;">
                    <button type="button" class="btn btn-default" data-dismiss="modal"
                        style="border-radius:8px;">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- PDF.js y Fabric.js - carga diferida (solo al abrir anotaciones) -->
    <script src="/js/notas_anotaciones.js?v={{ filemtime(public_path('js/notas_anotaciones.js')) }}"></script>
    <script src="/js/notas_versiones_v2.js?v={{ filemtime(public_path('js/notas_versiones_v2.js')) }}"></script>


    <!-- FullCalendar v3 (Compatible with jQuery) -->
    <!-- Commented out to prevent timeout/lag
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/fullcalendar.min.css" />
            <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/fullcalendar.min.js"></script>
            <script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/locale/es.js"></script>
            -->

    @if(!empty($esSuperusuario) && empty($esFuncionario))
        {{-- Log global de movimientos (superusuarios NO funcionarios): carga al abrir el modal --}}
        <script>
            (function () {
                function escapeHtml(s) {
                    return String(s == null ? '' : s)
                        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                }
                function ramaBadge(r) {
                    if (r === 'MKT') return '<span class="label label-primary">MKT</span>';
                    if (r === 'FISC') return '<span class="label label-success">FISC</span>';
                    return '';
                }

                var logPage = 1;
                var logTotalPaginas = 1;
                var logAccionesCargadas = false;
                var logDebounce = null;

                function cargarLog() {
                    var $body = $('#logGlobalMovBody');
                    var $loading = $('#logGlobalMovLoading');
                    var $info = $('#logGlobalMovInfo');
                    var params = {
                        page: logPage,
                        per_page: $('#logPerPage').val(),
                        q: $.trim($('#logFiltroQ').val()),
                        rama: $('#logFiltroRama').val(),
                        accion: $('#logFiltroAccion').val(),
                        desde: $('#logFiltroDesde').val(),
                        hasta: $('#logFiltroHasta').val()
                    };
                    $body.empty();
                    $loading.show();
                    $('#logBtnPrev, #logBtnNext').prop('disabled', true);

                    $.getJSON('/notas-unificadas/log-global', params)
                        .done(function (res) {
                            $loading.hide();
                            if (!res || !res.success) {
                                $body.html('<tr><td colspan="7" class="text-center text-danger">No se pudo cargar el log.</td></tr>');
                                return;
                            }
                            // Poblar acciones una sola vez
                            if (!logAccionesCargadas && res.acciones) {
                                var $acc = $('#logFiltroAccion');
                                for (var k = 0; k < res.acciones.length; k++) {
                                    $acc.append('<option value="' + escapeHtml(res.acciones[k]) + '">' + escapeHtml(res.acciones[k]) + '</option>');
                                }
                                logAccionesCargadas = true;
                            }

                            logTotalPaginas = res.total_paginas || 1;
                            logPage = res.page || 1;

                            var movs = res.movimientos || [];
                            if (!movs.length) {
                                $body.html('<tr><td colspan="7" class="text-center text-muted">Sin movimientos para el filtro.</td></tr>');
                            } else {
                                var html = '';
                                for (var i = 0; i < movs.length; i++) {
                                    var m = movs[i];
                                    html += '<tr>' +
                                        '<td style="white-space:nowrap;">' + escapeHtml(m.fecha) + '</td>' +
                                        '<td>' + escapeHtml(m.usuario) + '</td>' +
                                        '<td style="white-space:normal;"><b>' + escapeHtml(m.nro_nota) + '</b>' +
                                        (m.titulo ? '<br><small class="text-muted">' + escapeHtml(m.titulo) + '</small>' : '') + '</td>' +
                                        '<td>' + escapeHtml(m.casino) + '</td>' +
                                        '<td>' + ramaBadge(m.rama) + '</td>' +
                                        '<td>' + escapeHtml(m.accion) + '</td>' +
                                        '<td>' + escapeHtml(m.comentario) + '</td>' +
                                        '</tr>';
                                }
                                $body.html(html);
                            }

                            $info.text(res.total + ' movimientos en total, del más reciente al más antiguo.');
                            $('#logPagInfo').text('Página ' + logPage + ' de ' + logTotalPaginas);
                            $('#logBtnPrev').prop('disabled', logPage <= 1);
                            $('#logBtnNext').prop('disabled', logPage >= logTotalPaginas);
                        })
                        .fail(function () {
                            $loading.hide();
                            $body.html('<tr><td colspan="7" class="text-center text-danger">Error de conexión.</td></tr>');
                        });
                }

                // Cambiar filtro vuelve a página 1
                function recargarDesdeFiltro() {
                    logPage = 1;
                    cargarLog();
                }

                $('#modalLogGlobalMov').on('shown.bs.modal', function () {
                    logPage = 1;
                    cargarLog();
                });
                $('#logFiltroRama, #logFiltroAccion, #logFiltroDesde, #logFiltroHasta, #logPerPage').on('change', recargarDesdeFiltro);
                $('#logFiltroQ').on('input', function () {
                    clearTimeout(logDebounce);
                    logDebounce = setTimeout(recargarDesdeFiltro, 350);
                });
                $('#logBtnPrev').on('click', function () {
                    if (logPage > 1) { logPage--; cargarLog(); }
                });
                $('#logBtnNext').on('click', function () {
                    if (logPage < logTotalPaginas) { logPage++; cargarLog(); }
                });
            })();
        </script>
    @endif
@endsection