@extends('includes.dashboard')
@section('headerLogo')
<span class="etiquetaLogoMaquinas">@svg('maquinas', 'iconoMaquinas')</span>
@endsection

<?php
$puede_manejar_papel = $usuario->es_superusuario;//$usuario->es_superusuario || $usuario->tienePermiso('modificar_ae');
$puede_agregar   = $usuario->es_superusuario || $usuario->tienePermiso('agregar_ae') || $usuario->tienePermiso('aym_ae_plataformas');
$puede_modificar = $usuario->es_superusuario || $usuario->tienePermiso('modificar_ae') || $usuario->tienePermiso('aym_ae_plataformas');
$puede_ver_formularios = $puede_agregar || $puede_modificar;
$puede_descargar = $usuario->es_superusuario || $usuario->tienePermiso('descargar_aes');
$puede_borrar    = $usuario->es_superusuario || $usuario->tienePermiso('borrar_ae');
$puede_ver_logs_descargas = $usuario->es_superusuario || $usuario->tienePermiso('logs_descargar_aes');
$puede_subir_archivos = $puede_agregar;
//Las plataformas de apuestas deportivas no cuelgan de ningún casino, así que no se pueden filtrar
//por plataforma_tiene_casino como las online: se muestran todas o ninguna según el permiso.
$plats_deportivas_alta = $usuario->tienePermiso('aym_ae_plataformas')? $plataformas_deportivas : [];
$NOMBRE_NUEVA_RESOLUCION = collect($catalog['resolucion_desde_hasta'])->filter(function($v,$k){
  return count($v) > 0 && $v[1] === null;
})->keys()->first();
assert($NOMBRE_NUEVA_RESOLUCION !== null, "No se encontro la ultima resolución");
?>

@section('estilos')

<link rel="stylesheet" href="/css/paginacion.css?v=2.0">
<link rel="stylesheet" href="/css/lista-datos.css">
<link rel="stylesheet" href="/css/bootstrap-datetimepicker.min.css">
<link href="/css/fileinput.css" media="all" rel="stylesheet" type="text/css"/>
<link href="/themes/explorer/theme.css" media="all" rel="stylesheet" type="text/css"/>
<link rel="stylesheet" href="/css/animacionCarga.css">

<style>
.page {
    display: none;
}
.active {
    display: inherit;
}
.easy-autocomplete{
  width:initial!important
}

/* Make circles that indicate the steps of the form: */
.step {
  height: 15px;
  width: 15px;
  margin: 0 2px;
  background-color: #bbbbbb;
  border: none;
  border-radius: 50%;
  display: inline-block;
  opacity: 0.5;
}

/* Mark the active step: */
.step.actived {
  opacity: 1;
}

/* Mark the steps that are finished and valid: */
.step.finish {
  background-color: #4CAF50;
}

.smalltext {
  font-size: 97%;
}
input[required], select[required]{
  background: #f0f6ff
}
.hover-pointer:hover{
  cursor: pointer;
}

/* ---- Resultado de la carga masiva: un color por categoría ---- */
.bloque-resultado{
  border-left: 5px solid;
  border-radius: 4px;
  padding: 8px 12px;
  margin-bottom: 8px;
}
.bloque-resultado h5{
  margin: 0 0 6px 0;
  font-weight: bold;
  font-size: 14px;
}
.bloque-resultado ul{
  font-size: 12px;
  margin-bottom: 0;
  padding-left: 20px;
  max-height: 140px;
  overflow-y: auto;
}
.bloque-verde   { border-color:#2e7d32; background:#e8f5e9; color:#1b5e20; }
.bloque-azul    { border-color:#0288d1; background:#e1f5fe; color:#01579b; }
.bloque-amarillo{ border-color:#f9a825; background:#fff8e1; color:#8a6100; }
.bloque-rojo    { border-color:#c62828; background:#ffebee; color:#b71c1c; }
.bloque-verde .badge   { background-color:#2e7d32; }
.bloque-azul .badge    { background-color:#0288d1; }
.bloque-amarillo .badge{ background-color:#f9a825; }
.bloque-rojo .badge    { background-color:#c62828; }
</style>
@endsection

@section('contenidoVista')
<div class="col-xl-12">
  @component('Components/FiltroTabla')
  
  @slot('titulo')
  AUTOEXCLUIDOS
  <div style="display: flex;padding-top: 1rem;">
    @if($puede_agregar)
    <button data-js-click-nuevo-ae="" class="btn btn-primary" type="button" value="" title="NUEVO" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      <i class="fa fa-fw fa-plus"></i>
      NUEVO
    </button>
    @endif


    @if($puede_agregar)
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
    <button data-js-click-mostrar-modal="[data-js-modal-carga-masiva]" class="btn btn-primary" type="button" value="" title="CARGA MASICA" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      <i class="fa fa-fw fa-arrow-up"></i>
      CARGA MASIVA
    </button>

    @if($puede_ver_logs_descargas)
    <a type="btn" class="btn btn-link" href="/autoexclusion/logsCarga" target="_blank" title="LOGS CARGA" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      <i class="fa fa-fw fa-search"></i>
      LOGS
    </a>
    @endif

    @endif
    
    @if($puede_descargar)
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
    <button data-js-click-descargar="/autoexclusion/descargar" class="btn btn-secondary" type="button" value="" title="DESCARGAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      <i class="fa fa-fw fa-arrow-down"></i>
      DESCARGAR
    </button>

    @if($puede_ver_logs_descargas)
    <a type="btn" class="btn btn-link" href="/autoexclusion/logsDescarga" target="_blank" title="LOGS DESCARGA" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      <i class="fa fa-fw fa-search"></i>
      LOGS
    </a>
    @endif

    @endif


    @if($puede_ver_formularios)
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
    <button data-js-click-mostrar-modal="[data-js-modal-formularios]" class="btn btn-info" type="button" value="" title="VER FORMULARIOS" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      <i class="far fa-fw fa-file-alt"></i>
      FORMULARIOS
    </button>
    @endif

    @if($usuario->es_superusuario)
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
    <button data-js-click-forzar-actualizacion="/autoexclusion/forzarActualizacion" class="btn btn-secondary" type="button" value="" title="DESCARGAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      <i class="fa fa-retweet"></i>
      FORZAR ACTUALIZACIÓN
    </button>
    @endif
  </div>
  @endslot
  
  @slot('target_buscar')
  /autoexclusion/buscarAutoexcluidos
  @endslot
  
  @slot('filtros')
  <div class="row">
    <div class="col-md-2">
      <h5>Resolucion</h5>
      <select name="estado_resolucion" class="form-control" value="">
        @foreach($catalog['estado_resolucion'] as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$text}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Alcance Interjuris.</h5>
      <select name="estado_alcance_interjurisdiccional" class="form-control" value="">
        @foreach($catalog['estado_alcance_interjurisdiccional'] as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$text}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Primera Autoexclusión</h5>
      <select name="es_primer_ae" class="form-control" value="">
        @foreach($catalog['es_primer_ae'] as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$text}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Eliminada</h5>
      <select name="deleted" class="form-control">
        @foreach($catalog['deleted'] as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$text}}</option>
        @endforeach
      </select>
    </div>
  </div>
  <div class="row">
    <div class="col-md-2">
      <h5>Nombres</h5>
      <input name="nombres" class="form-control" value=""/>
    </div>
    <div class="col-md-2">
      <h5>Apellidos</h5>
      <input name="apellidos" class="form-control" value=""/>
    </div>
    <div class="col-md-2">
      <h5>DNI</h5>
      <input name="nro_dni" class="form-control" value="{{$dni}}"/>
    </div>
    <div class="col-md-2">
      <h5>Correo</h5>
      <input name="email" class="form-control" value=""/>
    </div>
  </div>
  <div class="row">
    <div class="col-md-2">
      <h5>Estado</h5>
      <select name="estado" class="form-control">
        @foreach($catalog['estado'] as $text => $val)
        <option  {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$text}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Origen</h5>
      <select name="origen" class="form-control">
        @foreach($origen as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$frontend_origen_map[$text] ?? $text}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Tipo Origen</h5>
      <select name="tipo_origen" class="form-control">
        @foreach($tipo_origen as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$text}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Administración</h5>
      <select name="administracion" class="form-control">
        @foreach($administracion as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$text}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Operador</h5>
      <select class="form-control" name="operador"  data-readonly='[{"modo": "VER"}]'>
        @foreach(($catalog['operador'] ?? []) as $text => $val)
        <option {{$loop->first? 'selected' : ''}} value="{{$val}}">{{$frontend_origen_map[$text] ?? $text}}</option>
        @endforeach
      </select>
    </div>
  </div>
  <div class="row">
    <h5>Desde</h5>
    <div class="col-md-3">
      <h5>Fecha autoexclusión</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_desde"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha finalizable (5 meses)</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_finalizable_desde"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha vencimiento (6 meses)</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_finalizable_vencimiento_desde"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha Vencimiento</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_vencimiento_desde"'])
      @endcomponent
    </div>
  </div>
  <div class="row">
    <h5>Hasta</h5>
    <div class="col-md-3">
      <h5>&nbsp;</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_hasta"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>&nbsp;</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_finalizable_hasta"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>&nbsp;</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_finalizable_vencimiento_hasta"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>&nbsp;</h5>
      @component('Components/inputFecha',['attrs' => 'name="estado_fecha_vencimiento_hasta"'])
      @endcomponent
    </div>
  </div>
  @if($puede_manejar_papel)
  <div class="row">
    <div class="col-md-3">
      <h5>PAPEL DESTRUIDO</h5>
      <select name="papel_destruido" class="form-control">
        @foreach($catalog['papel_destruido'] as $text => $val)
        <option value="{{$val}}" {{$val === ""? 'selected default' : ''}}>{{$text}}</option>
        @endforeach
      </select>
    </div>
  </div>
  @endif
  <div class="col-md-5">&nbsp;</div>{{-- OFFSET PARA QUE EL BUSCAR QUEDE EN EL MEDIO --}}
  @endslot
  
  @slot('cabecera')
  <tr>
    <th data-js-sortable="id_autoexclusion">AE</th>
    <th data-js-sortable="origen">ORIGEN</th>
    <th data-js-sortable="tipo_origen">TIPO</th>
    <th data-js-sortable="administracion" title="ADMINISTRACIÓN">ADM.</th>
    <th data-js-sortable="operador" title="OPERADOR">OP.</th>
    <th data-js-sortable="nro_dni">DNI</th>
    <th data-js-sortable="apellidos">APELLIDOS</th>
    <th data-js-sortable="nombres">NOMBRES</th>
    <th class="smalltext" data-js-sortable="estado_resolucion">RES.</th>
    <th class="smalltext" data-js-sortable="estado">ESTADO</th>
    <th class="smalltext" data-js-sortable="estado_fecha" data-js-state="desc">F. AE</th>
    <th class="smalltext">F. FIN</th>
    <th class="smalltext">F. FIN. VENC.</th>
    <th class="smalltext">F. VENC.</th>
    <th style="flex: 2;">ACCIONES</th>
    @if($puede_manejar_papel)
    <th>PAPEL</th>
    @endif
  </tr>
  @endslot
  
  @slot('molde')
  <?php $administracion_exclusivo = $usuario->es_superusuario? '': 'data-administracion-exclusivo'; ?>
  <tr class="filaBusqueda">
    <td class="id_autoexclusion"></td>
    <td class="origen"></td>
    <td class="tipo_origen"></td>
    <td class="administracion"></td>
    <td class="operador"></td>
    <td class="nro_dni"></td>
    <td class="apellidos"></td>
    <td class="nombres"></td>
    <td class="estado_resolucion smalltext"></td>
    <td class="estado smalltext"></td>
    <td class="estado_fecha smalltext"></td>
    <td class="estado_fecha_finalizable	smalltext"></td>
    <td class="estado_fecha_finalizable_vencimiento smalltext"></td>
    <td class="estado_fecha_vencimiento	smalltext"></td>
    <td class="acciones" style="flex: 2;">
      <button data-js-click-ver-ae="/autoexclusion/obtenerConHistorial" class="btn btn-info info" type="button" value="" title="VER MÁS" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-search-plus"></i>
      </button>
      
      @if($puede_modificar)
      <button {{ $administracion_exclusivo }} data-js-click-cambiar-estado='{"url": "/autoexclusion/cambiarEstado","de": "Vigente", "a": "Fin. por AE"}' data-visible='{"estado": "Vigente","estado_transicionable": "Fin. por AE","deleted": 0}' class="btn btn-info info" type="button" value="" title="FINALIZAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-ban"></i>
      </button>
      <button {{ $administracion_exclusivo }} data-js-click-cambiar-estado='{"url": "/autoexclusion/cambiarEstado","de": "Pendiente de val.", "a": "Vigente"}' data-visible='{"estado": "Pendiente de val.","estado_transicionable": "Vigente","deleted": 0}' data-estado-visible="" class="btn btn-info info" type="button" value="" title="'VALIDAR'" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-check"></i>
      </button>
      @endif

      @if($usuario->es_superusuario)
      <button data-visible='{"deleted": 0}' data-js-click-editar-ae="/autoexclusion/obtenerConHistorial" class="btn btn-info info" type="button" value="" title="EDITAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-pencil-alt"></i>
      </button>
      @elseif($puede_modificar)
      <button {{ $administracion_exclusivo }} data-visible='{"deleted": 0, "estado": "Pendiente de val."}' data-js-click-editar-ae="/autoexclusion/obtenerConHistorial" class="btn btn-info info" type="button" value="" title="EDITAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-pencil-alt"></i>
      </button>
      @endif

      @if($puede_subir_archivos)
      <a data-visible='{"deleted": 0}' {{@$usuario->es_superusuario? '' : 'data-administracion-exclusivo'}} data-js-click-mostrar-popover-adjuntar class="btn btn-info info" role="button" value="" title="SUBIR ARCHIVOS" tabindex="0" data-toggle="popover" data-html="true" data-trigger="focus" data-placement="left" data-content="">
        <i class="fa fa-fw fa-folder-open"></i>
      </a>
      @endif
      @if($puede_agregar)
      <button data-visible='{"deleted": 0}' data-js-click-generar-pdf="/autoexclusion/generarSolicitudAutoexclusion" class="btn btn-info info" type="button" value="" title="GENERAR SOLICITUD AE" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="far fa-fw fa-file-alt"></i>
      </button>
      <button {{ $administracion_exclusivo }} data-visible='{"deleted": 0,"estado": "Vencido"}' data-js-click-generar-pdf="/autoexclusion/generarConstanciaReingreso" class="btn btn-info imprimir" type="button" value="" title="GENERAR CONSTANCIA DE REINGRESO" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-print"></i>
      </button>
      <button {{ $administracion_exclusivo }} data-visible='{"deleted": 0,"estado": "Fin. por AE","es_primer_ae": 1,"estado_resolucion": "983"}' data-js-click-generar-pdf="/autoexclusion/generarSolicitudFinalizacionAutoexclusion" class="btn btn-info imprimir" type="button" value="" title="GENERAR SOLICITUD DE FINALIZACION" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-print"></i>
      </button>
      @endif      
      @if($puede_borrar)
      <button data-visible='{"deleted": 0}' data-js-click-eliminar-deseliminar-ae="/autoexclusion/eliminar" class="btn btn-info info" type="button" value="" title="ELIMINAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-trash"></i>
      </button>
      <button data-visible='{"deleted": 1}' data-js-click-eliminar-deseliminar-ae="/autoexclusion/deseliminar" class="btn btn-info info" type="button" value="" title="DESELIMINAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-undo"></i>
      </button>
      @endif
    </td>
    @if($puede_manejar_papel)
    <td style="flex: 0.8;">
      <a {{ $administracion_exclusivo }} data-visible='{"deleted": 0}' data-js-click-mostrar-popover-papel-destruido="-1"                      class="btn btn-info" role="button" value="" title="SIN PAPELES"        tabindex="0" data-toggle="popover" data-html="true" data-trigger="focus" data-placement="left" data-content="">
        <i class="fa fa-ban hover-pointer" style="color: orange !important;"></i>
      </a>
      <a {{ $administracion_exclusivo }} data-visible='{"deleted": 0}' data-js-click-mostrar-popover-papel-destruido="0" data-administracion-exclusivo class="btn btn-info" role="button" value="" title="PAPEL NO DESTRUIDO" tabindex="0" data-toggle="popover" data-html="true" data-trigger="focus" data-placement="left" data-content="">
        <i class="fa fa-indent" style="transform: rotate(67deg);"></i>
      </a>
      <a {{ $administracion_exclusivo }} data-visible='{"deleted": 0}' data-js-click-mostrar-popover-papel-destruido="1"                       class="btn btn-info" role="button" value="" title="PAPEL DESTRUIDO"    tabindex="0" data-toggle="popover" data-html="true" data-trigger="focus" data-placement="left" data-content="">
        <i class="fa fa-check hover-pointer" style="color: #00C853 !important;"></i>
      </a>
    </td>
    @endif
  </tr>
  @endslot
  
  @endcomponent
</div> <!-- col-xs-10 -->

@if($puede_subir_archivos)
{{-- Lo pongo en php normal para que no se rompa el syntax highlight --}}
<style>
  <?php foreach(($catalog['importaciones'] ?? []) as $text => $val): ?>
    .popover-importaciones[data-css-<?=$val?>="0"] [data-css-<?=$val?>] {
      display: none;
    }
  <?php endforeach; ?>
</style>

<div hidden>
  <?php
      $replaceString = [
        'id_autoexclusion' => uniqid('@'),
        'nro_dni' => uniqid('@')
      ];
      $IMPORTACIONES_RENAME = [
        'Foto1' => 'Foto #1',
        'Foto2' => 'Foto #2',
        'Solicitud Ae' => 'Solicitud AE',
        'Solicitud Revocacion' => 'Solicitud Finalización',
        'Scandni' => 'Scan DNI'
      ];
    ?>
  <div class="popover-importaciones" data-molde-popover-importar data-replace-str="{{ json_encode($replaceString) }}"
      @foreach(($catalog['importaciones'] ?? []) as $text => $val)
      data-css-{{$val}}="0"
      @endforeach
  >
    <ul style="text-align: center;">
      @foreach(($catalog['importaciones'] ?? []) as $text => $val)
        <?php
        $retext = $IMPORTACIONES_RENAME[$text] ?? $text;
        $subir_archivo = [
          "tipo_archivo" => str_replace("importacion_","",$val),
          "nro_dni" => $replaceString['nro_dni'],
          "id_autoexclusion" => $replaceString['id_autoexclusion'],
          "titulo" => $retext
        ];
        ?>
      <li>
        <a data-js-click-subir-archivo="{{ json_encode($subir_archivo) }}">{{$retext}}</a>
        <span style="color: #00C853;" data-css-{{$val}}> ✔</span>
      </li>
      @endforeach
    </ul>
  </div>
</div>
@endif

@if($puede_manejar_papel)
<div hidden>
  <?php
    $replaceString = [
      'id_autoexclusion' => uniqid('@'),
      'papel_destruido_at' => uniqid('@'),
      'papel_destruido_by' => uniqid('@')
    ];
    $je_replaceString = json_encode($replaceString);
  ?>
  <div data-molde-popover-papel="-1" data-replace-str="{{ $je_replaceString }}">
    <p>AE ONLINE</p>
  </div>
  <div data-molde-popover-papel="0" data-replace-str="{{ $je_replaceString }}">
    <button class="btn btn-link" type="button" data-js-click-destruir-papel="/autoexclusion/destruirPapel" value="{{ json_encode(['id_autoexclusion' => $replaceString['id_autoexclusion']]) }}" title="DESTRUIR PAPEL" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
      DESTRUIR
      <i class="fa fa-fw fa-trash"></i>
    </button>
  </div>
  <div data-molde-popover-papel="1" data-replace-str="{{ $je_replaceString }}">
    <p>Destruido: <span class="destruido">{{$replaceString['papel_destruido_at']}} {{$replaceString['papel_destruido_by']}}</span></p>
  </div>
</div>
@endif

<style>
  .modalProcesando {
    z-index: 9999 !important;
  }
</style>
@component('Components/modal',[
  'clases_modal' => 'modalProcesando',
  'attrs_modal' => 'data-js-modal-procesando',
  'estilo_cabecera' => 'font-family: Roboto-Black; background-color:  #E37400;'
])
  @slot('titulo')
    PROCESANDO
  @endslot
  @slot('cuerpo')
    <h6 class="mensaje" style="color:#000000; font-size: 32px !important; text-align:center !important">
      <i class="fa fa-spinner fa-spin"></i>
    </h6>
  @endslot
  @slot('salir')
  @endslot
@endcomponent


<style>
  .tabs {
    --fondo: white;
    --gradiente: rgb(235,235,235);
    --gradiente-fondo-inicio: rgba(180,180,180,1);
    --gradiente-fondo-fin: rgba(180,180,180,0);
    --borde-tab: rgb(221, 221, 221);
    --borde-tab-seleccionado: orange;
    --texto-tab-seleccionado: #555;
    width: 100%;
    display: flex;
    margin-bottom: 10px;
    background: linear-gradient(0deg, var(--gradiente-fondo-inicio) 0%, var(--gradiente-fondo-fin) 100%);
  }
  .tabs > div {
    flex: 1;
    margin: 0;
    padding: 0;
  }
  .tabs a {
    padding: 15px 10px;
    font-family:Roboto-condensed;
    font-size:20px;
    background: white;
    display: inline-block;
    width: 100%;
    height: 100%;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid var(--borde-tab);
    border-top-left-radius: 2em;
    border-top-right-radius: 2em;
  }
  .tabs a.active {
    color: var(--texto-tab-seleccionado);
    cursor: default;
    border-color: var(--borde-tab-seleccionado);
    border-bottom: none;
  }
  .tabs a:not(.active):not(:hover) {
    background-image:  linear-gradient(135deg, var(--gradiente) 25%, transparent 25%), linear-gradient(225deg, var(--gradiente) 25%, transparent 25%), linear-gradient(45deg, var(--gradiente) 25%, transparent 25%), linear-gradient(315deg, var(--gradiente) 25%, #ffffff 25%);
    background-position:  3px 0, 3px 0, 0 0, 0 0;
    background-size: 3px 3px;
    background-repeat: repeat;
    background-color: var(--fondo);
  }

  .VerCargarAE select[readonly],
  .VerCargarAE input[type="file"][readonly] {
    pointer-events: none;
  }
  .VerCargarAE select {
    text-align: center;
  }

  .VerCargarAE .data-css-required:not[disabled]:not([readonly]) {
    background: #ebf3ff;
    border-width: 2px;
  }

  .VerCargarAE .alerta[data-js-tab]{
    border-color: #EF5350;
    border-width: 3px;
  }
</style>
@component('Components/modal',[
  'clases_modal' => 'VerCargarAE',
  'attrs_modal' => 'data-js-modal-ver-cargar-ae',
  'estilo_cabecera' => 'background-color: #6dc7be;',
  'grande' => 80,
])
  @slot('titulo')
  <span data-mostrar='[{"modo": "VER"}]'>VER AUTOEXCLUIDO</span>
  <span data-mostrar='[{"modo": "NUEVO"}]'>NUEVO AUTOEXCLUIDO</span>
  <span data-mostrar='[{"modo": "EDITAR"}]'>MODIFICAR AUTOEXCLUIDO</span>
  @endslot
  @slot('cuerpo')
  <div style="padding-bottom: 1rem;width: 100%;display: flex;align-items: center;justify-content: flex-end;" data-mostrar='[{"modo": "VER"}]'>
    <h5 style="width: 15rem;text-align: right;">Version&nbsp;</h5>
    <select class="form-control" data-js-select-historial style="width: 15rem;">
    </select>
  </div>
  <form style="display: flex;flex-direction: column;">
    <div class="tabs" data-js-tabs>
      <div>
        <!-- Datos principales de autoexclusión -->
        <!-- Los demas tabs se muestran cuando se tiene una resolución cargada -->
        <a data-js-tab="[data-js-modal-ver-cargar-ae] [data-autoexclusion]" tabindex="0">Autoexclusión</a>
      </div>
      <div>
        <a data-js-tab="[data-js-modal-ver-cargar-ae] [data-datos]" tabindex="0" data-mostrar='[{"resolucion": "494"},{"resolucion": "983"},{"resolucion": "EXCLUSIÓN"}]'>Datos</a>
      </div>
      <div>
        <a data-js-tab="[data-js-modal-ver-cargar-ae] [data-importacion]" tabindex="0" data-mostrar='[{"resolucion": "494"},{"resolucion": "983"},{"resolucion": "EXCLUSIÓN"}]'>Adjuntos</a>
      </div>
      <div>
        <a data-js-tab="[data-js-modal-ver-cargar-ae] [data-contacto]" tabindex="0" data-mostrar='[{"resolucion": "983"}]'>Contacto</a>
      </div>
      <div>
        <a data-js-tab="[data-js-modal-ver-cargar-ae] [data-encuesta]" tabindex="0" data-mostrar='[{"resolucion": "983"}]'>Encuesta</a>
      </div>
    </div>
    <div class="pestaña" data-autoexclusion>
      <div class="col-md-12">
        <?php 
        $todas_las_resoluciones = json_encode(
          collect(array_values($catalog['estado_resolucion']))->filter()->map(function($r){
            return ['resolucion' => ($r.'')];
          })->values()->toArray()
        );
        ?>
        <div class="col-md-3">
          <h5>DNI</h5>
          @if($usuario->es_superusuario)
          <input data-js-change-aproximar-fecha_nacimiento class="form-control" name="nro_dni" data-js-change-calcular-fechas='autoexclusion/calcularFechas' data-readonly='[{"modo": "VER"}]'>
          @else
          <input data-js-change-aproximar-fecha_nacimiento class="form-control" name="nro_dni" data-js-change-calcular-fechas='autoexclusion/calcularFechas' data-readonly='[{"modo": "VER"},{"modo": "EDITAR"}]'>
          @endif
        </div>
        <div class="col-md-3">
          <h5>Fecha</h5>
          @component('Components/inputFecha',[
            'attrs' => "name='estado_fecha' data-js-change-calcular-fechas='autoexclusion/calcularFechas'",
            'form_group_attrs' => 'data-readonly=\'[{"modo": "VER"}]\' style="padding: 0 !important;margin: 0 !important;"'
          ])
          @endcomponent
        </div>
      </div>
      <div class="col-md-12">
        <div class="col-md-3">
          <h5>Origen</h5>
          <select class="form-control" name="origen"  data-readonly='[{"modo": "*"}]'>
            @foreach($catalog['origen'] as $text => $val)
            @continue(empty($val))
            <option value="{{$val}}">{{$frontend_origen_map[$text] ?? $text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <h5>Tipo Origen</h5>
          <select class="form-control" name="tipo_origen"  data-readonly='[{"modo": "VER"}]' data-js-change-set-es_autoexclusion="[name='es_autoexclusion']">
            <?php 
              $elegibles = $usuario->es_superusuario? $tipo_origen : ['Timbó' => 'Timbó','Orden Judicial' => 'Orden Judicial'];
              $default = count($elegibles) >= 1? array_values($elegibles)[0] : null;
            ?>
            @foreach($tipo_origen as $text => $val)
            <?php 
              $es_autoexclusion = $val == 'Orden Judicial'? 0 : 1; 
            ?>
            @if(empty($val))
            <option  {{$default === null? 'default selected' : ''}} data-es_autoexclusion="{{$es_autoexclusion}}" value="">- SELECCIONE -</option>
            @else
            <option {{array_key_exists($text,$elegibles)? '' :'disabled'}} {{$val === $default? 'default selected' : ''}} data-es_autoexclusion="{{$es_autoexclusion}}" value="{{$val}}">{{$text}}</option>
            @endif
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <h5>Administracion</h5>
          <select class="form-control" name="administracion"  data-readonly='[{"modo": "VER"}]'>
            <?php 
              $elegibles = $usuario->es_superusuario? $administracion : array_intersect_key($administracion, $casinos_usuario);
              $default = count($elegibles) >= 1? array_values($elegibles)[0] : null;
            ?>
            @foreach($administracion as $text => $val)
            @if(empty($val))
            <option value="" {{$default === null? 'default selected' : ''}}>- SELECCIONE -</option>
            @else
            <option {{array_key_exists($text,$elegibles)? '' :'disabled'}} {{$val === $default? 'default selected' : ''}} value="{{$val}}">{{$text}}</option>
            @endif
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <h5>Operador</h5>
          <?php 
            $elegibles = $usuario->es_superusuario? $catalog['operador'] : ['N/A' =>'N/A'];
            $default = count($elegibles) >= 1? array_values($elegibles)[0] : null;
          ?>
          <select class="form-control" name="operador"  data-readonly='[{"modo": "VER"}]'>
            @foreach(($catalog['operador'] ?? []) as $text => $val)
            @if(empty($val))
            <option value="" {{$default === null? 'default selected' : ''}}>- SELECCIONE -</option>
            @else
            <option {{array_key_exists($text,$elegibles)? '' :'disabled'}} {{$val === $default? 'default selected' : ''}} value="{{$val}}">{{$text}}</option>
            @endif
            @endforeach
          </select>
        </div>
        <div hidden>
          <input name="es_autoexclusion" class="form-control" data-js-change-calcular-fechas='autoexclusion/calcularFechas' data-readonly='[{"modo":"*"}]'>
          <input name="id_autoexclusion" class="form-control" data-readonly='[{"modo":"*"}]'>
          <input name="id_autoexcluido" class="form-control" data-readonly='[{"modo":"*"}]'>
        </div>
      </div>
      <div class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;" data-mostrar={{$todas_las_resoluciones}}>
        <div class="col-md-4">
          <h5>Resolución</h5>
          <select class="form-control" name="estado_resolucion" data-readonly='[{"modo": "*"}]' style="text-align: center;">
            @foreach($catalog['estado_resolucion'] as $text => $val)
            @continue($val === "")
            <option value="{{$val}}">{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Estado</h5>
          <select class="form-control" name="estado" 
            @if($usuario->es_superusuario)
            data-readonly='[{"modo": "VER"}]'
            @else
            data-readonly='[{"modo": "*"}]'
            @endif

            style="text-align: center;">
            @foreach($catalog['nombre_estado'] as $text => $val)
            <?php $disabled = (!$usuario->es_superusuario && $val != 'Pendiente de val.')? 'disabled' : ''?>
            <option value="{{$val}}" {{$disabled}}> {{$text}} </option>
            @endforeach
          </select>
        </div>
      </div>
      <div data-mostrar='[{"resolucion": "983"},{"resolucion": "EXCLUSIÓN"}]' class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;">
        <div class="col-md-12"  >
          <h5 data-mostrar='[{"resolucion": "983"}]'>Res. 983</h5>
          <h5 data-mostrar='[{"resolucion": "EXCLUSIÓN"}]'>EXCLUSIÓN</h5>
        </div>
        <div class="col-md-3" data-mostrar='[{"resolucion": "983"}]'>
          <h5>Primera autoexclusión</h5>
          <select class="form-control" name="es_primer_ae" data-readonly='[{"modo": "*"}]'>
            @foreach($catalog['es_primer_ae'] as $text => $val)
            @continue($val === "")
            <option value="{{$val}}">{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3" data-mostrar='[{"resolucion": "983"}]'>
          <h5>Fecha Finalizable</h5>
          <input class="form-control" name="estado_fecha_finalizable" data-readonly='[{"modo": "*"}]'>
        </div>
        <div class="col-md-3">
          <h5>Fecha Finalizado</h5>
          @component('Components/inputFecha',[
            'attrs' => "name='estado_fecha_finalizacion' data-js-change-calcular-fechas='autoexclusion/calcularFechas'",
            'form_group_attrs' => 'data-readonly=\'[{"modo": "VER"}]\' style="padding: 0 !important;margin: 0 !important;"'
          ])
          @endcomponent
        </div>
        <div class="col-md-3" data-mostrar='[{"resolucion": "983"}]'>
          <h5>Fecha Finalizable Vencimiento</h5>
          <input class="form-control" name="estado_fecha_finalizable_vencimiento" data-readonly='[{"modo": "*"}]'>
        </div>
      </div>
      <div data-mostrar='[{"resolucion": "494"}]' class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;">
        <div class="col-md-12">
          <h5>Res. 494</h5>
        </div>
        <div class="col-md-4">
          <h5>Alcance Interjurisdiccional</h5>
          <select class="form-control" name="estado_alcance_interjurisdiccional" style="text-align: center;" data-readonly='[{"modo": "VER"}]'>
            @foreach($catalog['estado_alcance_interjurisdiccional'] as $text => $val)
            @if($val === '')
            <option value="{{$val}}" default selected>- SELECCIONE -</option>
            @else
            <option value="{{$val}}">{{$text}}</option>
            @endif
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Fecha Vencimiento (1 año)</h5>
          <input class="form-control" name="estado_fecha_vencimiento_minima" data-readonly='[{"modo": "*"}]'>
        </div>
        <div class="col-md-4">
          <h5>Años adicionales</h5>
          <input class="form-control" name="estado_años_adicionales" data-js-change-calcular-fechas="autoexclusion/calcularFechas" data-readonly='[{"modo": "VER"}]'>
        </div>
      </div>
      <div class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;" data-mostrar={{$todas_las_resoluciones}}>
        <div class="col-md-6">
          <h5>Fecha Vencimiento</h5>
          <input class="form-control" name="estado_fecha_vencimiento" data-readonly='[{"modo": "*"}]'>
        </div>
      </div>
      <div class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;" data-mostrar='[{"modo": "VER"}]'>
        <div class="col-md-12">
          <h5>Auditoria</h5>
        </div>
        <div class="col-md-6">
          <h5>Creado / Ultima modificación</h5>
          <div style="display: flex;">
            <input class="form-control" name="created_origen" data-readonly='[{"modo": "*"}]' style="flex: 1;">
            <input class="form-control" name="created_user" data-readonly='[{"modo": "*"}]' style="flex: 1;">
            <input class="form-control" name="created_at" data-readonly='[{"modo": "*"}]' style="flex: 1;">
          </div>
        </div>
        <div class="col-md-6" data-mostrar='[{"deleted": "1"}]'>
          <h5>Borrado / Reemplazado</h5>
          <div style="display: flex;">
            <input name="deleted" hidden>
            <input class="form-control" name="deleted_origen" data-readonly='[{"modo": "*"}]' style="flex: 1;">
            <input class="form-control" name="deleted_user" data-readonly='[{"modo": "*"}]' style="flex: 1;">
            <input class="form-control" name="deleted_at" data-readonly='[{"modo": "*"}]' style="flex: 1;">
          </div>
        </div>
      </div>
    </div>
    <div class="pestaña" data-datos data-mostrar='[{"resolucion": "494"},{"resolucion": "983"},{"resolucion": "EXCLUSIÓN"}]'>
      <div class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;">
        <div class="col-md-4">
          <h5>Nombres</h5>
          <input class="form-control data-css-required" name="nombres" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Apellidos</h5>
          <input class="form-control data-css-required" name="apellidos" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Fecha Nacimiento</h5>
          @component('Components/inputFecha',[
            'class' => 'data-css-required',
            'attrs' => "name='fecha_nacimiento'",
            'form_group_attrs' => 'data-readonly=\'[{"modo": "VER"}]\' style="padding: 0 !important;margin: 0 !important;"'
          ])
          @endcomponent
        </div>
        <div class="col-md-4">
          <h5>Sexo</h5>
          <select class="form-control data-css-required" name="sexo" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['sexo'] as $text => $val)
            <option value="{{$val}}" {{empty($val)? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Telefono</h5>
          <input class="form-control" name="telefono" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Correo</h5>
          <input class="form-control" name="correo" data-readonly='[{"modo": "VER"}]'>
        </div>
      </div>
      <div class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;">
        <div class="col-md-4">
          <h5>Provincia</h5>
          <input class="form-control data-css-required" name="nombre_provincia" data-autocomplete-provincia data-js-change-set-autocomplete='[name="nombre_localidad"]' data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Localidad</h5>
          <input class="form-control data-css-required" name="nombre_localidad" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Cod. Postal</h5>
          <input class="form-control" name="codigo_postal" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Domicilio</h5>
          <input class="form-control" name="domicilio" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>N° Dom</h5>
          <input class="form-control" name="nro_domicilio" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Piso</h5>
          <input class="form-control" name="piso" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Departamento</h5>
          <input class="form-control" name="dpto" data-readonly='[{"modo": "VER"}]'>
        </div>
      </div>
      <div class="col-md-12" style="border-top: 1px solid lightgray;margin-top: 1em;">
        <div class="col-md-4">
          <h5>Ocupacion</h5>
          <select class="form-control" name="ocupacion" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['ocupacion'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Estado Civil</h5>
          <select class="form-control" name="estado_civil" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['estado_civil'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Capacitacion</h5>
          <select class="form-control" name="capacitacion" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['capacitacion'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
      </div>
    </div>
    <div class="pestaña" data-importacion data-mostrar='[{"resolucion": "494"},{"resolucion": "983"},{"resolucion": "EXCLUSIÓN"}]'>
      <?php $i_idx = 0; ?>
      @foreach($catalog['importaciones'] as $text => $val)
      <?php 
        $begin_parent_div = (($i_idx)%3) == 0; 
        $end_parent_div = (($i_idx)%3) == 2; 
      ?>
      @if($begin_parent_div)
      <div class="col-md-12">
      @endif
        <div class="col-md-4">
          <h5>{{$text}} </h5>
          <div display: flex;>
            <input class="form-control" name="{{$val}}" type="file" accept=".pdf, image/jpeg, image/png, image/webp" data-readonly='[{"modo": "VER"}]'>
            <a href="/autoexclusion/importacion" target="_blank" data-file-external-link="{{$val}}">FILENAME.EXT</a>
            <a href="TOFILL" target="_blank" data-file-internal-link="{{$val}}">FILENAME.EXT</a>
            <button class="btn btn-link" type="button" title="BORRAR" data-js-click-file-clear="{{$val}}"><i class="fa fa-fw fa-times" style="color: red !important;"></i></button>
          </div>
        </div>
      @if($end_parent_div)
      </div>
      @endif
      <?php $i_idx++;?>
      @endforeach
    </div>
    <div class="pestaña" data-contacto data-mostrar='[{"resolucion": "983"}]'>
      <div class="col-md-4">
        <h5>Vinculo</h5>
        <input class="form-control" name="contacto_vinculo" data-readonly='[{"modo": "VER"}]'>
      </div>
      <div class="col-md-4">
        <h5>Nombre y Apellido</h5>
        <input class="form-control" name="contacto_nombre_apellido" data-readonly='[{"modo": "VER"}]'>
      </div>
      <div class="col-md-4">
        <h5>Provincia</h5>
        <input class="form-control" name="contacto_nombre_provincia" data-autocomplete-provincia data-js-change-set-autocomplete='[name="contacto_nombre_localidad"]' data-readonly='[{"modo": "VER"}]'>
      </div>
      <div class="col-md-4">
        <h5>Localidad</h5>
        <input class="form-control" name="contacto_nombre_localidad" data-readonly='[{"modo": "VER"}]'>
      </div>
      <div class="col-md-4">
        <h5>Domicilio</h5>
        <input class="form-control" name="contacto_domicilio" data-readonly='[{"modo": "VER"}]'>
      </div>
      <div class="col-md-4">
        <h5>Telefono</h5>
        <input class="form-control" name="contacto_telefono" data-readonly='[{"modo": "VER"}]'>
      </div>
    </div>
    <div class="pestaña" data-encuesta data-mostrar='[{"resolucion": "983"}]'>
      <div class="col-md-12">
        <div class="col-md-4">
          <h5>Encuesta</h5>
          <select class="form-control" data-js-change-cambia-modal name="encuesta" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta'] as $text => $val)
            <option value="{{$val}}" {!! $val? '' : 'default selected' !!}>{{$text}}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="col-md-12" data-mostrar='[{"encuesta": "1"}]'>
        <div class="col-md-4">
          <h5>Frecuencia de Asistencia</h5>
          <select class="form-control" name="encuesta_frecuencia_asistencia" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['frecuencia_asistencia'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Veces</h5>
          <input name="encuesta_veces" type="number" class="form-control" data-readonly='[{"modo": "VER"}]'>
        </div>
        <div class="col-md-4">
          <h5>Tiempo Jugado (HS)</h5>
          <input name="encuesta_tiempo_jugado" type="number" class="form-control" data-readonly='[{"modo": "VER"}]'>
        </div>
      </div>
      <div class="col-md-12" data-mostrar='[{"encuesta": "1"}]'>
        <div class="col-md-4">
          <h5>Juego Preferido</h5>
          <select class="form-control" name="encuesta_juego_preferido" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['juego_preferido'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Club Jugadores</h5>
          <select class="form-control" name="encuesta_club_jugadores" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta_club_jugadores'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Conoce Plataformas</h5>
          <select class="form-control" name="encuesta_conoce_plataformas" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta_conoce_plataformas'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="col-md-12" data-mostrar='[{"encuesta": "1"}]'>
        <div class="col-md-4">
          <h5>Utiliza Plataformas</h5>
          <select class="form-control" name="encuesta_utiliza_plataformas" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta_utiliza_plataformas'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Por problemas de autocontrol</h5>
          <select class="form-control" name="encuesta_autocontrol_juego" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta_autocontrol_juego'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <h5>Conoce sobre Juego Responsable</h5>
          <select class="form-control" name="encuesta_juego_responsable" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta_juego_responsable'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="col-md-12" data-mostrar='[{"encuesta": "1"}]'>
        <div class="col-md-4">
          <h5>Recibir mas información</h5>
          <select class="form-control" name="encuesta_recibir_informacion" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta_recibir_informacion'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4" data-mostrar='[{"encuesta": "1"}]'>
          <h5>¿Como asiste?</h5>
          <select class="form-control" name="encuesta_como_asiste" data-readonly='[{"modo": "VER"}]' style="text-align: center;">
            @foreach($catalog['encuesta_como_asiste'] as $text => $val)
            <option value="{{$val}}" {{($val=='NC' || $val == 'No Contesta')? 'default selected' : ''}}>{{$text}}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="col-md-12" data-mostrar='[{"encuesta": "1"}]'>
        <h5>Observación</h5>
        <textarea class="form-control" name="encuesta_observacion" style="width: 100%;margin: 0;resize: vertical;" data-readonly='[{"modo": "VER"}]'></textarea>
      </div>
    </div>
  </form>
  @endslot
  @slot('pie')
  @if($puede_agregar || $puede_modificar)
  <button class="btn btn-successAceptar" type="button" data-js-click-enviar="/autoexclusion/guardar" data-mostrar='[{"modo": "NUEVO"},{"modo": "EDITAR"}]'>GUARDAR</button>
  @endif
  @endslot
@endcomponent

@if($puede_subir_archivos)

@component('Components/modal',[
  'clases_modal' => 'SubirArchivo',
  'attrs_modal' => 'data-js-modal-subir-archivo',
  'estilo_cabecera' => 'background-color: #00695c;',
  'grande' => 30,
])
  @slot('titulo')
  SUBIR ARCHIVO
  @endslot
  @slot('cuerpo')
  <form class="row">
    <div class="col-md-12">
      <h5>NÚMERO DE DOCUMENTO</h5>
      <input type="text" class="form-control" name="nro_dni" placeholder="" value="" required readonly>
    </div>
    <div class="col-md-12" hidden>
      <input type="text" class="form-control" name="tipo_archivo" placeholder="" value="" required readonly>
    </div>
    <div class="col-md-12" hidden>
      <input type="text" class="form-control" name="id_autoexclusion" placeholder="" value="" required readonly>
    </div>
    <div class="col-md-12">
      <br>
    </div>
    <div class="col-md-12">
      <?php $idArchivoSubir = uniqid(); ?>
      <label for="{{$idArchivoSubir}}" class="dropzone" data-js-dropzone style="border: 3px dashed #00695c; border-radius: 12px; padding: 30px; text-align: center; background-color: #f8fafc; min-height: 220px; transition: all 0.3s ease; display: flex; flex-direction: column; justify-content: center; align-items: center; cursor: pointer; width: 100%; margin: 0;">
        <i class="fa fa-cloud-upload" style="font-size: 3em; color: #00695c; margin-bottom: 10px;"></i>
        <span class="tipo_archivo" style="font-weight: 600; color: #00695c; font-size: 1.3em;">ARCHIVO</span>
        <span id="filenameDisplay" style="color:#64748b; font-size: 15px; margin-top: 10px;">Arrastre el archivo aquí o haga click en Seleccionar Archivo</span>
        <input id="{{$idArchivoSubir}}" type="file" accept=".pdf, image/jpeg, image/png, image/webp" name="archivo" class="archivo" style="display: none;">
      </label>
    </div>
  </form>
  @endslot
  @slot('pie')
  <button type="button" class="btn btn-successAceptar" data-js-click-enviar-archivo="autoexclusion/subirArchivo">SUBIR ARCHIVO</button>
  @endslot
@endcomponent

@endif

@if($puede_ver_formularios)

<?php 
  //Para generalizar esto hay que agregar un MVC de formularios por resolución en la API-Autoexclusiones
  $hasta = $catalog['resolucion_desde_hasta']['983'][1];
  $desde = $catalog['resolucion_desde_hasta'][$NOMBRE_NUEVA_RESOLUCION][0];
?>

<style>
  .modalFormularios .cuerpo button {
    width: 100%;
    background-color: #4FC3F7 !important; 
    color: white; 
    font-weight: bold;
    text-wrap: wrap;
    overflow-wrap: break-word;
  }
  .modalFormularios .cuerpo button.deprecado {
    background-color: #888d8f  !important;
  }
</style>
@component('Components/modal',[
  'clases_modal' => 'modalFormularios',
  'attrs_modal' => 'data-js-modal-formularios',
  'estilo_cabecera' => 'background-color: #00695c;',
  'grande' => 60,
])
  @slot('titulo')
  FORMULARIOS DE AUTOEXCLUSIÓN
  @endslot
  @slot('cuerpo')
  <div class="cuerpo row">
    <div class="col-lg-12">
      <div class="col-lg-12">&nbsp;</div>
      <div class="col-lg-12"><h6>DESDE {{$desde}}</h6></div>
    </div>
    <div class="col-lg-12">
      <div class="col-lg-6">
        <h5>RVE N° {{$NOMBRE_NUEVA_RESOLUCION}}</h5>
        <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R494" type="button" class="btn btn-default">Click aquí para ver la RVE N° {{$NOMBRE_NUEVA_RESOLUCION}}</button>
      </div>
    </div>
    <div class="col-lg-12">
      <div class="col-lg-6">
        <h5>Formulario AU</h5>
        <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R494F" type="button" class="btn btn-default">Click aquí para ver el Formulario AU</button>
      </div>
    </div>
    <hr>
    <div class="col-lg-12">
      <div class="col-lg-12">&nbsp;</div>
      <div class="col-lg-12"><h6>HASTA {{$hasta}}</h6></div>
    </div>
    <div class="col-lg-12">
      <div class="col-lg-6">
        <h5>Carátula AU 1°</h5>
        <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R983C1" type="button" class="btn btn-default deprecado">Click aquí para ver la Carátula AU 1°</button>
      </div>
      <div class="col-lg-6">
        <h5>Carátula AU 2°</h5>
        <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R983C2" type="button" class="btn btn-default deprecado">Click aquí para ver la Carátula AU 2°</button>
      </div>
    </div>
    <div class="col-lg-12">
      <div class="col-lg-6">
        <h5>Formulario AU 1°</h5>
        <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R983F1" type="button" class="btn btn-default deprecado">Click aquí para ver el Formulario AU 1°</button>
      </div>
      <div class="col-lg-6">
        <h5>Formulario AU 2°</h5>
        <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R983F2" type="button" class="btn btn-default deprecado">Click aquí para ver el Formulario AU 2°</button>
      </div>
    </div>
    <div class="col-lg-12">
      <div class="col-lg-6">
          <h5>Formulario Finalización AU</h5>
          <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R983Finalizacion" type="button" class="btn btn-default deprecado">Click aquí para ver el Formulario Finalización AU</button>
      </div>
      <div class="col-lg-6">
        <h5>RVE N°983</h5>
        <button data-js-click-ver-formulario="/autoexclusion/mostrarFormulario/R983" type="button" class="btn btn-default deprecado">Click aquí para ver la RVE N°983</button>
      </div>
    </div>
  </div>
  @endslot
@endcomponent
@endif

@if($puede_agregar)
@component('Components/modal',[
  'clases_modal' => 'modalImportarMasivo',
  'attrs_modal' => 'data-js-modal-carga-masiva',
  'estilo_cabecera' => 'background-color: #00695c;',
  'grande' => 40,
])
  @slot('titulo')
  CARGA MASIVA
  @endslot
  @slot('cuerpo')
  <form class="row" data-seleccion-archivo-form>
    <div class="col-md-12">
      <h5>CASINO / PLATAFORMA</h5>
      <select name="origen" class="form-control">
        @foreach($catalog['origen'] as $text => $val)
        @if($val === '')
        <option value="{{$val}}">- SELECCIONE -</option>
        @else
        <option value="{{$val}}">{{$frontend_origen_map[$text] ?? $text}}</option>
        @endif
        @endforeach
      </select>
    </div>
    <div class="col-md-12">
      <h5>ARCHIVO</h5>
      <div class="input-group">
        <input name="filename" type="text" class="form-control" placeholder="Seleccione un archivo..." readonly data-js-click-trigger-click='[name="file"]'>
        <span class="input-group-btn">
          <label class="btn btn-info fileinput-button" style="background-color: #007bff; border-color: #007bff; color: white;">
            <span>Examinar</span>
            <input name="file" type="file" name="archivoImportacion" style="display: none;" data-js-change-set-filename='[name="filename"]' accept=".csv, .xlsx, .xls">
          </label>
        </span>
      </div>
    </div>
  </form>
  @endslot
@endcomponent

<!-- MODAL IMPORTAR MASIVO -->
<div class="modal fade" id="modalImportarMasivo" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog">
    <div class="modal-content">
      <div id="colapsadoImportar" class="collapse in">
        <div class="modal-body modal-Cuerpo">
            <div id="mensajeExitoImportacion" hidden>
                <div style="max-height: 400px; overflow-y: auto;">
                    <p style="font-weight: bold; font-size: 16px;">Importación finalizada.</p>
                    <!-- VERDE: entraron y son personas nuevas -->
                    <div id="detalleNuevas" class="bloque-resultado bloque-verde" hidden>
                        <h5>Nuevas autoexclusiones (<span class="badge">0</span>)</h5>
                        <ul></ul>
                    </div>
                    <!-- AZUL: entraron, pero la persona ya tenía una AE previa -->
                    <div id="detallePrevias" class="bloque-resultado bloque-azul" hidden>
                        <h5>Con autoexclusión previa (<span class="badge">0</span>)</h5>
                        <ul></ul>
                    </div>
                    <!-- AMARILLO: no ingresaron (el rojo queda reservado para errores) -->
                    <div id="detalleVigentes" class="bloque-resultado bloque-amarillo" hidden>
                        <h5>NO ingresaron: ya tienen autoexclusión vigente (<span class="badge">0</span>)</h5>
                        <ul></ul>
                    </div>
                    <div id="detalleCubiertas" class="bloque-resultado bloque-amarillo" hidden>
                        <h5>NO ingresaron: la persona ya estaba cubierta por una AE previa (<span class="badge">0</span>)</h5>
                        <ul></ul>
                    </div>
                    <div id="detalleRepetidas" class="bloque-resultado bloque-amarillo" hidden>
                        <h5>NO ingresaron: fecha repetida (<span class="badge">0</span>)</h5>
                        <ul></ul>
                    </div>
                </div>
            </div>
             <div id="mensajeErrorImportacion" hidden>
                <div class="alert alert-danger">
                    <p></p>
                     <ul id="listaErroresImportacion" style="max-height: 100px; overflow-y: auto;"></ul>
                </div>
            </div>
             <div id="loadingImportacion" hidden style="text-align: center;">
                <i class="fa fa-spinner fa-spin" style="font-size: 40px; color: #6dc7be;"></i>
                <p>Procesando...</p>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-successAceptar" id="btn-importar">IMPORTAR</button>
          <button type="button" class="btn btn-default" id="btn-cerrar-importar" data-dismiss="modal">CANCELAR</button>
        </div>
      </div>
    </div>
  </div>
</div>
@endif

@if($puede_modificar)
<!-- MODAL CONFIRMACION ESTADO -->
<div class="modal fade" id="modalConfirmacionEstado" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="font-family: Roboto-Black; background-color: #d9534f; color: #fff">
        <button type="button" class="close" data-dismiss="modal"><i class="fa fa-times"></i></button>
        <button id="btn-minimizar-alerta" type="button" class="close" data-toggle="collapse" data-minimizar="true" data-target="#colapsadoAlerta" style="position:relative; right:20px; top:5px"><i class="fa fa-minus"></i></button>
        <h3 class="modal-title" id="myModalLabel">| ADVERTENCIA</h3>
      </div>
      <div id="colapsadoAlerta" class="collapse in">
        <div class="modal-body modal-Cuerpo">
          <div class="row">
            <div class="col-md-12">
              <h5 style="color:#d9534f; font-size: 16px;">¿Seguro que desea continuar?</h5>
              <p style="font-size: 14px;">Este cambio de estado se está realizando fuera de término.</p>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-danger" id="btn-confirmar-estado">ACEPTAR</button>
          <button type="button" class="btn btn-default" id="btn-cancelar-estado" data-dismiss="modal">CANCELAR</button>
        </div>
      </div>
    </div>
  </div>
</div>
@endif

@component('Components/modalEliminar')
@endcomponent

<meta name="_token" content="{!! csrf_token() !!}" />
@endsection

@section('tituloDeAyuda')
<h3 class="modal-title2" style="color: #fff;">| SESIONES</h3>
@endsection
@section('contenidoAyuda')
<div class="col-md-12">
  <h5>Tarjeta de Sesiones</h5>
  <p>
    Agregar nuevos autoexluidos, revocar autoexclusiones, ver listado y estados.
</div>
@endsection

@section('scripts')
<!-- JavaScript paginacion -->
<script src="/js/paginacion.js" charset="utf-8"></script>
<!-- JavaScript personalizado -->

<script language="javascript">
var noPrint=true;
var noCopy=false;
var noScreenshot=true;
var autoBlur=true;
var noSelect=false;

const NOMBRE_NUEVA_RESOLUCION = "{!! env('NOMBRE_NUEVA_RESOLUCION','494') !!}";
const IDENTITY = "{!! $identity !!}";
const FECHA_API = "{!! $catalog['time']['FECHA'] !!}";
const CASINOS = {!! json_encode($casinos) !!};
const PLATAFORMAS = {!! json_encode($plataformas) !!};
const PLATAFORMAS_DEPORTIVAS = {!! json_encode($plataformas_deportivas) !!};
const CASINOS_USUARIO = {!! json_encode($casinos_usuario) !!};
const PLATAFORMAS_USUARIO = {!! json_encode($plataformas_usuario) !!};
const PLATAFORMAS_DEPORTIVAS_USUARIO = {!! json_encode($plataformas_deportivas_usuario) !!};
const IMPORTACIONES = {!! json_encode($catalog['importaciones'] ?? ((object)[])) !!};
const ESTADOS = {!! json_encode(array_keys($catalog['nombre_estado'] ?? [])) !!};
const USER = "{!! $usuario->user_name !!}";

function flipSimpleObject(obj) {
  const flipped = {};
  for (const [key, value] of Object.entries(obj)) {
    flipped[value] = key;
  }
  return flipped;
}

const ORIGENES = {
  ...flipSimpleObject(CASINOS),
  ...flipSimpleObject(PLATAFORMAS_DEPORTIVAS),
  ...flipSimpleObject(PLATAFORMAS)
};

const ORIGENES_USUARIO = {
  ...flipSimpleObject(CASINOS_USUARIO),
  ...flipSimpleObject(PLATAFORMAS_DEPORTIVAS_USUARIO),
  ...flipSimpleObject(PLATAFORMAS_USUARIO)
};

</script>
<script type="text/javascript" src="/js/noprint.js?1"></script> 

<script src="/js/Autoexclusion/index.js?14" type="module"  charset="utf-8"></script>
<!-- JS file -->
<script src="/js/Autoexclusion/EasyAutocomplete/jquery.easy-autocomplete.min.js"></script>
<!-- CSS file -->
<link rel="stylesheet" href="/js/Autoexclusion/EasyAutocomplete/easy-autocomplete.min.css">
<!-- Custom input Bootstrap -->
<script src="/js/fileinput.min.js" type="text/javascript"></script>
<script src="/js/locales/es.js" type="text/javascript"></script>
<script src="/themes/explorer/theme.js" type="text/javascript"></script>
<!-- DateTimePicker JavaScript -->
<script type="text/javascript" src="/js/bootstrap-datetimepicker.js" charset="UTF-8"></script>
<script type="text/javascript" src="/js/bootstrap-datetimepicker.es.js" charset="UTF-8"></script>
@endsection
