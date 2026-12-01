@extends('includes.dashboard')
@section('headerLogo')
<span class="etiquetaLogoMaquinas">@svg('maquinas', 'iconoMaquinas')</span>
@endsection

<?php
$puede_manejar_papel = false;//Deshabilitado por ahora $usuario->es_superusuario || $usuario->es_administrador;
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
//DGCyB (id_plataforma fijo) lo puede cargar cualquiera que cargue AEs, no exige aym_ae_plataformas
$puede_alta_plataformas_especiales = $usuario->es_superusuario || $usuario->tienePermiso('agregar_ae') || $usuario->tienePermiso('modificar_ae') || $usuario->tienePermiso('aym_ae_plataformas');
$NOMBRE_NUEVA_RESOLUCION = env('NOMBRE_NUEVA_RESOLUCION','494');
$FECHA_FIN_R983 = env('FECHA_FIN_R983','2026-09-09')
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

select[readonly]  {
  pointer-events: none;
}
select[disabled]  {
  pointer-events: none;
}
</style>
@endsection

@section('contenidoVista')
<div class="col-xl-2">
  <div class="row">
    @if($puede_agregar)
    <div class="col-xl-12 col-md-4">
      <a href="" id="btn-agregar-ae" style="text-decoration: none;">
        <div class="panel panel-default panelBotonNuevo">
          <center>
            <img class="imgNuevo" src="/img/logos/logo_autoexclusion.png">
          </center>
          <div class="backgroundNuevo"></div>
          <div class="row">
            <div class="col-xs-12">
              <center>
                <h5 class="txtLogo">+</h5>
                <h4 class="txtNuevo">Agregar Autoexcluido</h4>
              </center>
            </div>
          </div>
        </div>
      </a>
    </div>
    @endif
    @if($puede_ver_formularios)
    <div class="col-xl-12 col-md-4">
      <a href="" id="btn-ver-formularios-ae" style="text-decoration: none;">
        <div class="panel panel-default panelBotonNuevo">
            <center>
              <img class="imgNuevo" src="/img/logos/relevamientos_white.png">
            </center>
            <div class="backgroundNuevo"></div>
            <div class="row">
              <div class="col-xs-12">
                <center>
                  <h5 class="txtLogo">+</h5>
                  <h4 class="txtNuevo">Ver formularios de autoexclusión</h4>
                </center>
              </div>
            </div>
        </div>
      </a>
    </div>
    @endif
    @if($puede_descargar)
    <div class="col-xl-12 col-md-4">
      <a href="" id="btn-descargar-ae" style="text-decoration: none;width: 100%;">
        <div class="panel panel-default panelBotonNuevo">
          <center>
            <img class="imgNuevo" src="/img/logos/CSV_white.png">
          </center>
          <div class="backgroundNuevo"></div>
          <div class="row">
            <div class="col-xs-12">
              <center>
                <h5 class="txtLogo" style="font-size: 165px !important;">↓</h5>
                <h4 class="txtNuevo"><br>DESCARGAR AEs</h4>
              </center>
            </div>
          </div>
        </div>
      </a>
      @if($puede_ver_logs_descargas)
      <a href="/autoexclusion/logsDescarga" target="_blank"rel="noopener noreferrer" style="text-decoration: none;">
        <div class="panel panel-default" style="text-align: center;">
          <span style="width: 100%;">
            <i class="fa fa-fw fa-search"></i> VER LOGS DE DESCARGA
          </span>
        </div>
      </a>
      @endif
    </div>
    @endif
    
    @if($puede_agregar)
    <div class="col-xl-12 col-md-4">
      <a href="" id="btn-importar-masivo" style="text-decoration: none;">
        <div class="panel panel-default panelBotonNuevo">
          <center>
            <img class="imgNuevo" src="/img/logos/CSV_white.png">
          </center>
          <div class="backgroundNuevo"></div>
          <div class="row">
            <div class="col-xs-12">
              <center>
                <h5 class="txtLogo">+</h5>
                <h4 class="txtNuevo">Carga Masiva</h4>
              </center>
            </div>
          </div>
        </div>
      </a>
      @if($usuario->es_superusuario)
      <a href="#" data-lcae-abrir style="text-decoration: none;">
        <div class="panel panel-default" style="text-align: center;">
          <span style="width: 100%;">
            <i class="fa fa-fw fa-history"></i> VER LOGS DE CARGA
          </span>
        </div>
      </a>
      @endif
    </div>
    @endif
  </div>
</div>

<div class="col-xl-10">
  @component('Components/FiltroTabla')
  
  @slot('titulo')
  AUTOEXCLUIDOS
  @endslot
  
  @slot('target_buscar')
  /autoexclusion/buscarAutoexcluidos
  @endslot
  
  @slot('filtros')
  <div class="row">
    <div class="col-md-2">
      <h5>Nombres</h5>
      <input name="nombres" class="form-control" id="buscadorNombres" value=""/>
    </div>
    <div class="col-md-2">
      <h5>Apellido</h5>
      <input name="apellido" class="form-control" id="buscadorApellido" value=""/>
    </div>
    <div class="col-md-2">
      <h5>DNI</h5>
      <input name="dni" class="form-control" id="buscadorDni" value="{{$dni}}"/>
    </div>
    <div class="col-md-2">
      <h5>Correo</h5>
      <input name="correo" class="form-control" id="buscadorCorreo" value=""/>
    </div>
    <div class="col-md-2">
      <h5>Estado</h5>
      <select name="estado" id="buscadorEstado" class="form-control selectEstado">
        <option selected="" value="">- Todos los estados -</option>
        @foreach ($estados_autoexclusion as $estado)
          <option value="{{$estado->id_nombre_estado}}">{{$estado->descripcion}}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <h5>Casino</h5>
      <select name="casino" id="buscadorCasino" class="form-control selectCasinos" data-js-setear-plataforma="#selectEscondidoPlataforma">
        <option value="">-Todos los Casinos-</option>
        @foreach ($casinos as $casino)
        <option value="{{$casino->id_casino}}">{{$casino->nombre}}</option>
        @endforeach
        @foreach ($plataformas as $p)
        <option value="" data-id_plataforma="{{$p->id_plataforma}}">{{$p->nombre}}</option>
        @endforeach
        @foreach ($plataformas_deportivas as $p)
        <option value="" data-id_plataforma="{{$p->id_plataforma}}">{{$p->nombre}}</option>
        @endforeach
        @foreach ($plataformas_especiales as $p)
        <option value="" data-id_plataforma="{{$p->id_plataforma}}">{{$p->nombre}}</option>
        @endforeach
      </select>
      <select name="plataforma" id="selectEscondidoPlataforma" class="form-control" style="display: none;">
        <option value=""></option>
        @foreach ($plataformas as $p)
        <option value="{{$p->id_plataforma}}">{{$p->nombre}}</option>
        @endforeach
        @foreach ($plataformas_deportivas as $p)
        <option value="{{$p->id_plataforma}}">{{$p->nombre}}</option>
        @endforeach
        @foreach ($plataformas_especiales as $p)
        <option value="{{$p->id_plataforma}}">{{$p->nombre}}</option>
        @endforeach
      </select>
    </div>
  </div>
  <div class="row">
    <h5>Desde</h5>
    <div class="col-md-3">
      <h5>Fecha autoexclusión</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_autoexclusion_d"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha renovación</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_renovacion_d"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha vencimiento</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_vencimiento_d"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha cierre definitivo</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_cierre_definitivo_d"'])
      @endcomponent
    </div>
  </div>
  <div class="row">
    <h5>Hasta</h5>
    <div class="col-md-3">
      <h5>Fecha autoexclusión</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_autoexclusion_h"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha renovación</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_renovacion_h"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha vencimiento</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_vencimiento_h"'])
      @endcomponent
    </div>
    <div class="col-md-3">
      <h5>Fecha cierre definitivo</h5>
      @component('Components/inputFecha',['attrs' => 'name="fecha_cierre_definitivo_h"'])
      @endcomponent
    </div>
  </div>
  @if($puede_manejar_papel)
  <div class="row">
    <div class="col-md-3">
      <h5>PAPEL DESTRUIDO</h5>
      <select name="papel_destruido" class="form-control">
        <option value="">- TODOS -</option>
        <option value="SI">SI</option>
        <option value="NO">NO</option>
      </select>
    </div>
  </div>
  @endif
  <div class="col-md-5">&nbsp;</div>{{-- OFFSET PARA QUE EL BUSCAR QUEDE EN EL MEDIO --}}
  @endslot
  
  @slot('cabecera')
  <tr>
    <th>CASINO</th>
    <th>DNI</th>
    <th>APELLIDO</th>
    <th>NOMBRES</th>
    <th class="smalltext">RES.</th>
    <th class="smalltext">ESTADO</th>
    <th class="smalltext" data-js-sortable="ae_estado.fecha_ae" data-js-state="desc">F. AE</th>
    <th class="smalltext">F. RENOV</th>
    <th class="smalltext">F. VENC</th>
    <th class="smalltext">F. CIERRE</th>
    <th style="flex: 2;">ACCIONES</th>
    @if($puede_manejar_papel)
    <th>PAPEL</th>
    @endif
  </tr>
  @endslot
  
  @slot('molde')
  <tr class="filaBusqueda">
    <td class="casino_plataforma"></td>
    <td class="dni"></td>
    <td class="apellido"></td>
    <td class="nombres"></td>
    <td class="resolucion smalltext"></td>
    <td class="estado smalltext"></td>
    <td class="fecha_ae smalltext"></td>
    <td class="fecha_renovacion smalltext"></td>
    <td class="fecha_vencimiento smalltext"></td>
    <td class="fecha_cierre_ae smalltext"></td>
    <td class="acciones" style="flex: 2;">
      <button id="btnVerMas" class="btn btn-info info" type="button" value="" title="VER MÁS" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-search-plus"></i>
      </button>
      @if($usuario->es_superusuario)
      <button id="btnHistorialAE" class="btn btn-info info" type="button" value="" title="HISTORIAL DE CARGA" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-history"></i>
      </button>
      @endif
      @if($puede_modificar)
      <button id="btnCambiarEstado" class="btn btn-info info" type="button" value="" title="" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw"></i>
      </button>
      @if($usuario->es_superusuario)
      <button id="btnEditarSuperusuario" class="btn btn-info info" type="button" value="" title="EDITAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-pencil-alt"></i>
      </button>
      @else
      <button id="btnEditarPendientes" class="btn btn-info info" type="button" value="" title="EDITAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-pencil-alt"></i>
      </button>
      @endif
      @endif
      @if($puede_subir_archivos)
      <a tabindex="0" id="btnSubirArchivos" class="btn btn-info info" role="button" value="" title="SUBIR ARCHIVOS" data-toggle="popover" data-html="true" data-trigger="focus" data-placement="left"
         data-content="">
        <i class="fa fa-fw fa-folder-open"></i>
      </a>
      @endif
      @if($puede_agregar)
      <button id="btnGenerarSolicitudAutoexclusion" class="btn btn-info info" type="button" value="" title="GENERAR SOLICITUD AE" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="far fa-fw fa-file-alt"></i>
      </button>
      <button id="btnGenerarConstanciaReingreso" class="btn btn-info imprimir" type="button" value="" title="GENERAR CONSTANCIA DE REINGRESO" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-print"></i>
      </button>
      <button id="btnGenerarSolicitudFinalizacion" class="btn btn-info imprimir" type="button" value="" title="GENERAR SOLICITUD DE FINALIZACION" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-print"></i>
      </button>
      @endif      
      @if($puede_borrar)
      <button id="btnEliminar" class="btn btn-info info" type="button" value="" title="ELIMINAR" data-toggle="tooltip" data-placement="top" data-delay="{'show':'300', 'hide':'100'}">
        <i class="fa fa-fw fa-trash"></i>
      </button>
      @endif
    </td>
    @if($puede_manejar_papel)
    <td style="flex: 0.8;">
      <button class="btn btn-info btnDestruirPapel" title="DESTRUIR PAPEL" data-papel-destruido="0">
        <i class="fa fa-indent" style="transform: rotate(67deg);"></i>
      </button>
      <a data-papel-destruido="-1" class="pop" data-content="ERROR -1" rel="popover" data-trigger="hover" data-placement="left">
        <i class="fa fa-ban hover-pointer" style="color: orange;"></i>
      </a>
      <a data-papel-destruido="0" class="pop" data-content="ERROR 0" rel="popover" data-trigger="hover" data-placement="left">
        <i class="fa fa-times hover-pointer" style="color: #FF1744;"></i>
      </a>
      <a data-papel-destruido="1" class="pop" data-content="ERROR 1" rel="popover" data-trigger="hover" data-placement="left">
        <i class="fa fa-check hover-pointer" style="color: #00C853;"></i>
      </a>
    </td>
    @endif
  </tr>
  @endslot
  
  @endcomponent
</div> <!-- col-xs-10 -->

@if($puede_manejar_papel)
<div hidden>
  <div data-js-molde-popover-papel data-papel-destruido="-1">
    <p>AE ONLINE // SIN PAPELES</p>
    <p>Ultima modificación: <span class="modificado">YYYY-MM-DD HH:mm:SS USUARIO</span></p>
  </div>
  <div data-js-molde-popover-papel data-papel-destruido="0">
    <p>PAPELES SIN DESTRUIR</p>
    <p>Ultima modificación: <span class="modificado">YYYY-MM-DD HH:mm:SS USUARIO</span></p>
  </div>
  <div data-js-molde-popover-papel data-papel-destruido="1">
    <p>PAPELES DESTRUIDOS</p>
    <p>Ultima modificación: <span class="modificado">YYYY-MM-DD HH:mm:SS USUARIO</span></p>
    <p>Destruido: <span class="destruido">YYYY-MM-DD HH:mm:SS USUARIO</span></p>
  </div>
</div>
@endif

@if($puede_agregar)
<!-- MODAL AGREGAR AE-->
<div class="modal fade" id="modalAgregarAE" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="font-family: Roboto-Black; background-color: #00695c; color: #fff">
        <button type="button" class="close" data-dismiss="modal"><i class="fa fa-times"></i></button>
        <button id="btn-minimizar" type="button" class="close" data-toggle="collapse" data-minimizar="true" data-target="#colapsado" style="position:relative; right:20px; top:5px"><i class="fa fa-minus"></i></button>
        <h3 class="modal-title" id="myModalLabel">| AGREGAR AUTOEXCLUIDO</h3>
      </div>
      <div id="colapsado" class="collapse in">
        <div class="modal-body modal-Cuerpo">
          <form id="frmAgregarAE"  class="form-horizontal" novalidate=" method="post"" enctype="multipart/form-data">
            <div class="form-group error">
              <div class="col-lg-12">
                <div id="columna" class="row">
                  <div class="page step1">
                    <div class="col-lg-6">
                      <h5>NÚMERO DE DOCUMENTO</h5>
                      <input id="nro_dni" type="text" class="form-control"  placeholder="" value="" required>
                    </div>
                    <div class="col-lg-3">
                      <h5>ES:</h5>
                      <select id="es_autoexclusion" class="form-control" value="1" required>
                        <option default selected value="1">AUTOEXCLUSIÓN</option>
                        <option value="0">EXCLUSIÓN</option>
                      </select>
                    </div>
                  </div>
                  <div class="page">
                    <div class="col-lg-12">
                      <h6>Datos Personales</h6>
                    </div>
                    <div class="step2">
                      <div class="col-lg-6">
                        <h5>APELLIDO</h5>
                        <input id="apellido" type="text" class="form-control"  placeholder="" value="" required alpha data-size="100">
                      </div>
                      <div class="col-lg-6">
                        <h5>NOMBRES</h5>
                        <input id="nombres" type="text" class="form-control"  placeholder="" value="" required alpha data-size="100">
                      </div>
                      <div class="col-lg-6">
                        <h5>FECHA DE NACIMIENTO</h5>
                        <div class="input-group date" id="dtpFechaNacimiento" data-date-format="yyyy-mm-dd" data-link-format="yyyy-mm-dd">
                          <input type="text" class="form-control" placeholder="Fecha de nacimiento" id="fecha_nacimiento" autocomplete="off" data-original-title="" title="" required>
                          <span id="input-times-nacimiento" class="input-group-addon" style="border-left:none;cursor:pointer;"><i class="fa fa-times"></i></span>
                          <span id="input-calendar-nacimiento" class="input-group-addon" style="cursor:pointer;"><i class="fa fa-calendar"></i></span>
                        </div>
                      </div>
                      <div class="col-lg-3">
                        <h5>SEXO</h5>
                        <select id="id_sexo" class="form-control"  required>
                          <option selected="" value="">Seleccionar Valor</option>
                          <option value="0">Masculino</option>
                          <option value="1">Femenino</option>
                          <option value="-1">Otro</option>
                        </select>
                      </div>
                      <div class="col-lg-3">
                        <h5>ESTADO CIVIL</h5>
                        <select id="id_estado_civil" class="form-control selectEstadoCivil" name="id_estado_civil" required disabled>
                          @foreach ($estados_civiles as $estado_civil)
                            <option id="{{$estado_civil->id_estado_civil}}" value="{{$estado_civil->id_estado_civil}}">{{$estado_civil->descripcion}}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-lg-6">
                        <h5>DOMICILIO</h5>
                        <input id="domicilio" type="text" class="form-control"  placeholder="" value="">
                      </div>
                      <div class="col-lg-6">
                        <h5>NRO. DOMICILIO</h5>
                        <input id="nro_domicilio" type="text" class="form-control"  placeholder="" value="" numeric data-size="100">
                      </div>
                      <div class="col-lg-6">
                        <h5>PISO</h5>
                        <input id="piso" type="text" class="form-control"  placeholder="" value="" data-size="5">
                      </div>
                      <div class="col-lg-6">
                        <h5>DEPARTAMENTO</h5>
                        <input id="dpto" type="text" class="form-control"  placeholder="" value="" data-size="5">
                      </div>
                      <div class="col-lg-6">
                        <h5>PROVINCIA</h5>
                        <input id="nombre_provincia" type="text" class="form-control"  placeholder="" value="" required data-size="200">
                      </div>
                      <div class="col-lg-6">
                        <h5>LOCALIDAD</h5>
                        <input id="nombre_localidad" class="form-control"  type="text" class="form-control"  placeholder="" value="" required data-size="200">
                      </div>
                      <div class="col-lg-6">
                        <h5>CÓDIGO POSTAL</h5>
                        <input id="codigo_postal" type="text" class="form-control"  placeholder="" value="" data-size="10">
                      </div>
                      <div class="col-lg-6">
                        <h5>TELEFONO</h5>
                        <input id="telefono" type="text" class="form-control" placeholder="" value="" required numeric data-size="100">
                      </div>
                      <div class="col-lg-6">
                        <h5>EMAIL</h5>
                        <input id="correo" type="text" class="form-control"  placeholder="" value="" email data-size="100">
                      </div>
                      <div class="col-lg-6">
                        <h5>OCUPACIÓN</h5>
                        <select id="id_ocupacion" class="form-control" required disabled>
                            @foreach($ocupaciones as $ocupacion)
                            <option value="{{$ocupacion->id_ocupacion}}">{{$ocupacion->nombre}}</option>
                            @endforeach
                        </select>
                      </div>
                      <div class="col-lg-6">
                        <h5>CAPACITACIÓN</h5>
                        <select id="id_capacitacion" class="form-control" required disabled>
                          @foreach ($capacitaciones as $capacitacion)
                            <option id="{{$capacitacion->id_capacitacion}}" value="{{$capacitacion->id_capacitacion}}">{{$capacitacion->descripcion}}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                    <div class="col-lg-12">
                        <h6>Datos Persona de Contacto</h6>
                    </div>
                    <div class="col-lg-6">
                      <h5>NOMBRE Y APELLIDO</h5>
                      <input id="nombre_apellido" type="text" class="form-control"  placeholder="" value="" data-size="200">
                    </div>
                    <div class="col-lg-6">
                      <h5>DOMICILIO</h5>
                      <input id="domicilio_vinculo" type="text" class="form-control"  placeholder="" value="" data-size="200">
                    </div>
                    <div class="col-lg-6">
                      <h5>PROVINCIA</h5>
                      <input id="nombre_provincia_vinculo" type="text" class="form-control"  placeholder="" value="" data-size="200">
                    </div>
                    <div class="col-lg-6">
                      <h5>LOCALIDAD</h5>
                      <input id="nombre_localidad_vinculo" type="text" class="form-control"  placeholder="" value="" data-size="200">
                    </div>
                    <div class="col-lg-6">
                      <h5>TELEFONO</h5>
                      <input id="telefono_vinculo"  type="text" class="form-control"  placeholder="" value="" data-size="200">
                    </div>
                    <div class="col-lg-6">
                      <h5>VINCULO</h5>
                      <input id="vinculo" type="text" class="form-control"  placeholder="" value="" data-size="200">
                    </div>
                  </div>
                  <div class="page">
                    <div class="step3">
                      <div class="col-lg-12">
                        <div class="col-lg-4">
                          <h5>Resolucion</h5>
                          <input id="resolucion" type="text" class="form-control"  placeholder="" value="" required readonly>
                        </div>
                        <div class="col-lg-4">
                          <h5>Primera Autoexclusión</h5>
                          <select id="primer_ae" class="form-control" required readonly>
                            <option value="">N/A</option>
                            <option value="1">SI</option>
                            <option value="0">NO</option>
                          </select>
                        </div>
                      </div>
                      <div class="col-lg-6">
                        <h5>CASINO</h5>
                        <select id="id_casino" class="form-control" required>
                          <option selected="" value="">- Seleccione un casino -</option>
                          @foreach($casinos_usuario as $casino)
                          <option data-tipo="casino" value="{{$casino->id_casino}}">{{$casino->nombre}}</option>
                          @endforeach
                          @foreach ($plataformas_usuario as $p)
                          <option data-tipo="plataforma" id="-{{$p->id_plataforma}}" value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                          @endforeach
                          @foreach ($plats_deportivas_alta as $p)
                          <option data-tipo="plataforma_aadd" id="-{{$p->id_plataforma}}" value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                          @endforeach
                          @if($puede_alta_plataformas_especiales)
                          @foreach ($plataformas_especiales as $p)
                          <option data-tipo="plataforma_esp" id="-{{$p->id_plataforma}}" value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                          @endforeach
                          @endif
                        </select>
                      </div>
                      <div class="col-lg-6">
                        <h5>ESTADO</h5>
                        <select id="id_estado" class="form-control" required>
                          @if(count($estados_elegibles) > 1)
                            <option selected="" value="" required>- Seleccione un estado -</option>
                            @foreach ($estados_elegibles as $estado)
                            <option id="{{$estado->id_nombre_estado}}" value="{{$estado->id_nombre_estado}}">{{$estado->descripcion}}</option>
                            @endforeach
                          @elseif(count($estados_elegibles) == 1)
                            @foreach ($estados_elegibles as $estado)
                            <option selected id="{{$estado->id_nombre_estado}}" value="{{$estado->id_nombre_estado}}">{{$estado->descripcion}}</option>
                            @endforeach
                          @else
                            <option selected="" value="" required>- Seleccione un estado -</option>
                          @endif
                        </select>
                      </div>
                      <div class="col-lg-12">
                        <h5>FECHA AUTOEXCLUSIÓN</h5>
                        <div class="input-group date" id="dtpFechaAutoexclusionEstado" data-date-format="yyyy-mm-dd" data-link-format="yyyy-mm-dd">
                          <input style="text-align: center;" type="text" class="form-control" placeholder="Fecha de autoexclusion" id="fecha_autoexlusion" autocomplete="off" data-original-title="" title="" required>
                          <span id="input-times" class="input-group-addon" style="border-left:none;cursor:pointer;"><i class="fa fa-times"></i></span>
                          <span id="input-calendar" class="input-group-addon" style="cursor:pointer;"><i class="fa fa-calendar"></i></span>
                        </div>
                      </div>
                      <div class="col-lg-12">
                        <h5>FECHA REVOCACION</h5>
                        <div class="input-group date" id="dtpFechaRevocacion" data-date-format="yyyy-mm-dd" data-link-format="yyyy-mm-dd">
                          <input style="text-align: center;" type="text" class="form-control" placeholder="Fecha de revocación" id="fecha_revocacion_ae" autocomplete="off" data-original-title="" title="" required>
                          <span id="input-times" class="input-group-addon" style="border-left:none;cursor:pointer;"><i class="fa fa-times"></i></span>
                          <span id="input-calendar" class="input-group-addon" style="cursor:pointer;"><i class="fa fa-calendar"></i></span>
                        </div>
                      </div>
                      <div class="col-lg-6">
                        <h5>PERMITIR RENOVACIÓN DESDE</h5>
                        <input id="fecha_renovacion" type="text" class="form-control" placeholder="" value="" disabled="" required>
                      </div>
                      <div class="col-lg-6">
                        <h5>VENCIMIENTO 1° PERIODO</h5>
                        <input id="fecha_vencimiento_periodo"type="text" class="form-control"  placeholder="" value="" disabled="" required>
                      </div>
                      <div class="col-lg-6">
                        <h5>FECHA CIERRE MINIMA</h5>
                        <input id="fecha_cierre_minima" type="text" class="form-control"  placeholder="" value="" disabled="" required>
                      </div>
                      <div class="col-lg-6">
                        <h5>AÑOS ADICIONALES</h5>
                        <input id="años_adicionales" type="number" class="form-control"  placeholder="" value="" required>
                      </div>
                      <div class="col-lg-12">
                        <h5>FECHA CIERRE DEFINITIVO</h5>
                        <input style="text-align: center;" id="fecha_cierre_definitivo" type="text" class="form-control"  placeholder="" value="" disabled="" required>
                      </div>
                      <div class="col-lg-12">
                        <h5>ALCANCE INTERJURISDICCIONAL</h5>
                        <select style="text-align: center;" id="alcance_interjurisdiccional" type="text" class="form-control"  placeholder="" value="" required>
                          <option value="">- SELECCIONE -</option>
                          <option value="1">SI CONSIENTO</option>
                          <option value="0">NO CONSIENTO</option>
                        </select>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-lg-6">
                        <h5>FOTO #1</h5>
                        <div>
                          <a href="" target="_blank">FOTO1.PDF</a>
                          <button type="button" class="sacarArchivo btn btn-link"><i class="fa fa-times"></i></button>
                        </div>
                        <input id="foto1" type="file">
                      </div>
                      <div class="col-lg-6">
                        <h5>FOTO #2</h5>
                        <div>
                          <a href="" target="_blank">FOTO2.PDF</a>
                          <button type="button" class="sacarArchivo btn btn-link"><i class="fa fa-times"></i></button>
                        </div>
                        <input id="foto2" data-borrado="false" type="file">
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-lg-6">
                        <h5>SCAN DNI</h5>
                        <div>
                          <a href="" target="_blank">DNI.PDF</a>
                          <button type="button" class="sacarArchivo btn btn-link"><i class="fa fa-times"></i></button>
                        </div>
                        <input id="scan_dni" data-borrado="false" type="file">
                      </div>
                      <div class="col-lg-6">
                        <h5>SOLICITUD AUTOEXCLUSIÓN</h5>
                        <div>
                          <a href="" target="_blank">SOLAE.PDF</a>
                          <button type="button" class="sacarArchivo btn btn-link"><i class="fa fa-times"></i></button>
                        </div>
                        <input id="solicitud_autoexclusion" data-borrado="false" type="file">
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-lg-6">
                        <h5>SOLICITUD DE FINALIZACIÓN</h5>
                        <div>
                          <a href="" target="_blank">SOLFIN.PDF</a>
                          <button type="button" class="sacarArchivo btn btn-link"><i class="fa fa-times"></i></button>
                        </div>
                        <input id="solicitud_revocacion" data-borrado="false" type="file">
                      </div>
                      <div class="col-lg-6">
                        <h5>CARATULA</h5>
                        <div>
                          <a href="" target="_blank">CARATULA.PDF</a>
                          <button type="button" class="sacarArchivo btn btn-link"><i class="fa fa-times"></i></button>
                        </div>
                        <input id="caratula" data-borrado="false" type="file">
                      </div>
                    </div>
                  </div>

                  <div class="page">
                    <div class="col-lg-12 no_esconder">
                      <h6>Encuesta <span style="font-size: 12px">(OPCIONAL)</span></h6>
                      <div {{($usuario->es_superusuario || $usuario->es_administrador)? '' : 'hidden'}}>
                        Hace encuesta
                        <input type="checkbox" class="form-check-input" id="hace_encuesta" checked >
                      </div>
                    </div>
                    <div class="col-lg-3">
                      <h5>JUEGO PREFERIDO</h5>
                      <select id="juego_preferido" class="form-control">
                        <option value="">- Seleccione un juego -</option>
                        @foreach($juegos as $juego)
                        <option value="{{$juego->id_juego_preferido}}">{{$juego->nombre}}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-lg-3">
                      <h5>F. DE ASISTENCIA</h5>
                      <select id="id_frecuencia_asistencia" class="form-control">
                        <option selected="" value="">- Seleccione un valor -</option>
                        @foreach($frecuencias as $frecuencia)
                        <option value="{{$frecuencia->id_frecuencia}}">{{$frecuencia->nombre}}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-lg-3">
                      <h5>VECES</h5>
                      <input id="veces" type="text" class="form-control"  placeholder="" value="">
                    </div>
                    <div class="col-lg-3">
                      <h5>TIEMPO JUGANDO (HS)</h5>
                      <input id="tiempo_jugado" type="text" class="form-control"  placeholder="" value="">
                    </div>
                    <div class="col-lg-6">
                      <h5>¿ES SOCIO DEL CLUB DE JUGADORES?</h5>
                        <select id="socio_club_jugadores" class="form-control">
                          <option selected="" value="">- Seleccione una opción -</option>
                          <option value="SI">SI</option>
                          <option value="NO">NO</option>
                        </select>
                    </div>
                    <div class="col-lg-6">
                      <h5>¿CONOCE LAS PLATAFORMAS DE JUEGO ONLINE?</h5>
                        <select id="conoce_plataformas" class="form-control">
                          <option selected="" value="">- Seleccione una opción -</option>
                          <option value="SI">SI</option>
                          <option value="NO">NO</option>
                        </select>
                    </div>
                    <div class="col-lg-6">
                      <h5>¿UTILIZA LAS PLATAFORMAS DE JUEGO ONLINE?</h5>
                        <select id="utiliza_plataformas" class="form-control">
                          <option selected="" value="">- Seleccione una opción -</option>
                          <option value="SI">SI</option>
                          <option value="NO">NO</option>
                        </select>
                    </div>
                    <div class="col-lg-6">
                      <h5>¿CONOCE EL PROGRAMA JUEGO RESPONSABLE?</h5>
                      <select id="juego_responsable" class="form-control">
                        <option selected="" value="">- Seleccione una opción -</option>
                        <option value="SI">SI</option>
                        <option value="NO">NO</option>
                      </select>
                    </div>
                    <div class="col-lg-6">
                      <h5>¿DECISIÓN POR PROBLEMAS DE AUTOCONTROL?</h5>
                      <select id="autocontrol_juego" class="form-control">
                        <option selected="" value="">- Seleccione una opción -</option>
                        <option value="SI">SI</option>
                        <option value="NO">NO</option>
                      </select>
                    </div>
                    <div class="col-lg-6">
                      <h5>¿CÓMO ASISTE?</h5>
                      <select id="como_asiste" class="form-control">
                        <option selected="" value="">- Seleccione una opción -</option>
                        <option value="0">SOLO</option>
                        <option value="1">ACOMPAÑADO</option>
                      </select>
                    </div>
                    <div class="col-lg-6">
                      <h5>¿DESEA RECIBIR INFORMACIÓN SOBRE JR?</h5>
                      <select id="recibir_informacion" class="form-control">
                        <option selected="" value="">- Seleccione una opción -</option>
                        <option value="SI">SI</option>
                        <option value="NO">NO</option>
                      </select>
                    </div>
                    <div class="col-lg-6">
                      <h5>¿MEDIO DE RECEPCIÓN?</h5>
                      <input id="medio_recepcion" type="text" class="form-control"  placeholder="" value="" data-size="100">
                    </div>
                    <div class="col-lg-12">
                      <h5>OBSERVACIONES</h5>
                      <textarea id="observaciones" class="form-control" placeholder="" value="" data-size="1000"></textarea>
                    </div>
                  </div>
                </div>
                <span id="alerta_sesion" class="alertaSpan"></span>
              </div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <div style="text-align:center;margin-top:20px;">
            <span id="one" class="step"></span>
            <span class="step"></span>
            <span class="step"></span>
            <span class="step"></span>
          </div>
          <button type="button" class="btn btn-successAceptar" id="btn-prev">ANTERIOR</button>
          <button type="button" class="btn btn-successAceptar" id="btn-next">SIGUIENTE</button>
          <button type="button" class="btn btn-successAceptar" id="btn-guardar" value="nuevo">ENVIAR</button>
          <button type="button" class="btn btn-default" id="btn-cancelar" data-dismiss="modal" aria-label="Close">CANCELAR</button>
          <input type="hidden" id="id_sesion" value="0">
          <input type="hidden" id="es_superusuario" value="{{$usuario->es_superusuario ? 1 : 0}}">
          <input type="hidden" id="nombre_usuario" value="{{$usuario->nombre}}">
          <input type="hidden" id="estado_original_id" value="">
          <input type="hidden" id="estado_original_texto" value="">
        </div>
      </div>
    </div>
  </div>
</div>
@endif

<div class="modal fade" id="modalVerMas" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header modalVerMas" style="font-family: Roboto-Black; background-color: #4FC3F7; color: #fff">
        <button type="button" class="close" data-dismiss="modal"><i class="fa fa-times"></i></button>
        <button id="btn-minimizar" type="button" class="close" data-toggle="collapse" data-minimizar="true" data-target="#colapsado" style="position:relative; right:20px; top:5px"><i class="fa fa-minus"></i></button>
        <h3 class="modal-title">| VER MÁS</h3>
      </div>
      <div id="colapsado" class="collapse in">
        <div class="modal-body">
          <form id="frmAutoExcluido" class="form-horizontal" novalidate="">
            <div class="infoDatosPersonales">
              <h6>Datos personales</h6>
              <div class="row">
                <div class="col-lg-6">
                  <h5>APELLIDO</h5>
                  <input id="infoApellido" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>NOMBRES</h5>
                  <input id="infoNombres" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>FECHA DE NACIMIENTO</h5>
                  <input id="infoFechaNacimiento" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>DNI</h5>
                  <input id="infoDni" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>SEXO</h5>
                  <select id="infoSexo" class="form-control" disabled>
                    <option selected="" value="">No ingresado</option>
                    <option value="0">Masculino</option>
                    <option value="1">Femenino</option>
                    <option value="-1">Otro</option>
                  </select>
                </div>
                <div class="col-lg-6">
                  <h5>ESTADO CIVIL</h5>
                  <select id="infoEstadoCivil" class="form-control" disabled>
                    <option selected="" value="">No ingresado</option>
                    @foreach ($estados_civiles as $estado_civil)
                    <option id="{{$estado_civil->id_estado_civil}}" value="{{$estado_civil->id_estado_civil}}">{{$estado_civil->descripcion}}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>DOMICILIO</h5>
                  <input id="infoDomicilio" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>NRO. DOMICILIO</h5>
                  <input id="infoNroDomicilio" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>PROVINCIA</h5>
                  <input id="infoProvincia" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>LOCALIDAD</h5>
                  <input id="infoLocalidad" class="form-control" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>TELEFONO</h5>
                  <input id="infoTelefono" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>EMAIL</h5>
                  <input id="infoEmail" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>OCUPACIÓN</h5>
                  <select id="infoOcupacion" class="form-control" disabled>
                    <option selected="" value="">No ingresado</option>
                    @foreach($ocupaciones as $ocupacion)
                    <option value="{{$ocupacion->id_ocupacion}}">{{$ocupacion->nombre}}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-lg-6">
                  <h5>CAPACITACIÓN</h5>
                  <select id="infoCapacitacion" class="form-control" disabled>
                    <option selected="" value="">No ingresado</option>
                    @foreach ($capacitaciones as $capacitacion)
                    <option id="{{$capacitacion->id_capacitacion}}" value="{{$capacitacion->id_capacitacion}}">{{$capacitacion->descripcion}}</option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>
            <br>
            <div class="infoDatosContacto">
              <h6>Datos persona de contacto</h6>
              <div class="row">
                <div class="col-lg-6">
                  <h5>NOMBRE Y APELLIDO</h5>
                  <input id="infoNombreApellidoVinculo" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>DOMICILIO</h5>
                  <input id="infoDomiclioVinculo" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>PROVINCIA</h5>
                  <input id="infoProvinciaVinculo" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>LOCALIDAD</h5>
                  <input id="infoLocalidadVinculo" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>TELÉFONO</h5>
                  <input id="infoTelefonoVinculo" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>VÍNCULO</h5>
                  <input id="infoVinculo" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
            </div>
            <br>
            <div class="infoEstadoAutoexclusion">
              <h6>Información de estado de la autoexclusión</h6>
              <div class="row">
                <div class="col-lg-6">
                  <h5>CASINO</h5>
                  <select id="infoCasino" class="form-control selectCasinos" disabled>
                    <option value="0">Todos los Casinos</option>
                    @foreach ($casinos as $casino)
                    <option id="{{$casino->id_casino}}" value="{{$casino->id_casino}}">{{$casino->nombre}}</option>
                    @endforeach
                    @foreach ($plataformas as $p)
                    <option id="-{{$p->id_plataforma}}" value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                    @endforeach
                    @foreach ($plataformas_deportivas as $p)
                    <option id="-{{$p->id_plataforma}}" value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                    @endforeach
                    @foreach ($plataformas_especiales as $p)
                    <option id="-{{$p->id_plataforma}}" value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-lg-6">
                  <h5>ESTADO</h5>
                  <select id="infoEstado" class="form-control selectEstado" disabled>
                    <option selected="" value="">No ingresado</option>
                    @foreach ($estados_autoexclusion as $estado)
                    <option id="{{$estado->id_nombre_estado}}" value="{{$estado->id_nombre_estado}}">{{$estado->descripcion}}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>RESOLUCIÓN</h5>
                  <input id="infoResolucion" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>PRIMERA AUTOEXCLUSIÓN</h5>
                  <input id="infoPrimerAE" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>FECHA AUTOEXCLUSIÓN</h5>
                  <input id="infoFechaAutoexclusion" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>VENCIMIENTO 1° PERÍODO</h5>
                  <input id="infoFechaVencimiento" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-4">
                  <h5>FECHA CIERRE MÍNIMA</h5>
                  <input id="infoFechaCierreMinima" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-4">
                  <h5>AÑOS ADICIONALES</h5>
                  <input id="infoAñosAdicionales" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-4">
                  <h5>ALCANCE INTERJURISDICCIONAL</h5>
                  <select id="infoAlcanceInterjurisdiccional" class="form-control" placeholder="" value="" required disabled>
                    <option value="">-</option>
                    <option value="1">Sí</option>
                    <option value="0">NO</option>
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>PERMITIR RENOVACIÓN DESDE</h5>
                  <input id="infoFechaRenovacion" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
                <div class="col-lg-6">
                  <h5>FECHA CIERRE DEFINITIVO</h5>
                  <input id="infoFechaCierreDefinitivo" type="text" class="form-control" placeholder="" value="" required disabled>
                </div>
              </div>
            </div>
            <br>
            <div class="archivosImportados">
              <h6>Archivos importados</h6>
              <div class="row">
                <div class="col-lg-6">
                  <h5>FOTO #1</h5>
                  <button type="button" data-tipo="foto1" class="btn btn-default btn-ver-mas" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver el archivo correspondiente a Foto #1</button>
                </div>
                <div class="col-lg-6">
                  <h5>FOTO #2</h5>
                  <button type="button" data-tipo="foto2" class="btn btn-default btn-ver-mas" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver el archivo correspondiente a Foto #2</button>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>SCAN DNI</h5>
                  <button type="button" data-tipo="scandni" class="btn btn-default btn-ver-mas" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver el archivo correspondiente al scan DNI</button>
                </div>
                <div class="col-lg-6">
                  <h5>SOLICITUD AUTOEXCLUSIÓN</h5>
                  <button type="button" data-tipo="solicitud_ae" class="btn btn-default btn-ver-mas" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver el archivo correspondiente a la SAE</button>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>SOLICITUD DE FINALIZACIÓN</h5>
                  <button type="button" data-tipo="solicitud_revocacion" class="btn btn-default btn-ver-mas" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver el archivo correspondiente a la SAE</button>
                </div>
                <div class="col-lg-6">
                  <h5>CARATULA</h5>
                  <button type="button" data-tipo="caratula" class="btn btn-default btn-ver-mas" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver el archivo correspondiente a la SAE</button>
                </div>
              </div>
            </div>
            <br>
            <div class="infoEncuesta">
              <h6>Encuesta</h6>
              <div class="row">
                <div class="col-lg-3">
                  <h5>JUEGO PREFERIDO</h5>
                  <select id="infoJuegoPreferido" class="form-control" disabled>
                    <option value="">No ingresado</option>
                    @foreach($juegos as $juego)
                    <option value="{{$juego->id_juego_preferido}}">{{$juego->nombre}}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-lg-3">
                  <h5>F. DE ASISTENCIA</h5>
                  <select id="infoFrecuenciaAsistencia" class="form-control" disabled>
                    <option selected="" value="">No ingresado</option>
                    @foreach($frecuencias as $frecuencia)
                    <option value="{{$frecuencia->id_frecuencia}}">{{$frecuencia->nombre}}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-lg-3">
                  <h5>VECES</h5>
                  <input id="infoVeces" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
                <div class="col-lg-3">
                  <h5>TIEMPO JUGANDO (HS)</h5>
                  <input id="infoTiempoJugado" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>¿ES SOCIO DEL CLUB DE JUGADORES?</h5>
                  <input id="infoSocioClubJugadores" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
                <div class="col-lg-6">
                  <h5>¿CONOCE EL PROGRAMA JUEGO RESPONSABLE?</h5>
                  <input id="infoJuegoResponsable" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>¿CONOCE LAS PLATAFORMAS DE JUEGO ONLINE?</h5>
                  <input id="infoConocePlataformas" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
                <div class="col-lg-6">
                  <h5>¿UTILIZA LAS PLATAFORMAS DE JUEGO ONLINE?</h5>
                  <input id="infoUtilizaPlataformas" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>¿DECISIÓN POR PROBLEMAS DE AUTOCONTROL?</h5>
                  <input id="infoAutocontrol" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
                <div class="col-lg-6">
                  <h5>¿CÓMO ASISTE?</h5>
                  <select id="infoComoAsiste" class="form-control" disabled>
                    <option selected="" value="">No ingresado</option>
                    <option value="0">SOLO</option>
                    <option value="1">ACOMPAÑADO</option>
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-6">
                  <h5>¿DESEA RECIBIR INFORMACIÓN SOBRE JR?</h5>
                  <input id="infoRecibirInformacion" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
                <div class="col-lg-6">
                  <h5>¿MEDIO DE RECEPCIÓN?</h5>
                  <input id="infoMedioRecepcion" type="text" class="form-control" placeholder="" value="" disabled>
                </div>
              </div>
              <div class="row">
                <div class="col-lg-12">
                  <h5>OBSERVACIONES</h5>
                  <input id="infoObservaciones" class="form-control" placeholder="" value="" disabled>
                </div>
              </div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button id="btn-salir" type="button" class="btn btn-default" >SALIR</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!--MODAL SUBIR SOLICITUD AE -->
<div class="modal fade" id="modalSubirArchivo" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog" style="width: 400px;">
    <div class="modal-content">
      <div class="modal-header modalNuevo" style="background-color: #00695c;">
        <button type="button" class="close" data-dismiss="modal"><i class="fa fa-times"></i></button>
        <button id="btn-minimizarCrear" type="button" class="close" data-toggle="collapse" data-minimizar="true" data-target="#colapsadoCrear" style="position:relative; right:20px; top:5px"><i class="fa fa-minus"></i></button>
        <h3 class="modal-title" id="myModalLabel">| SUBIR ARCHIVO</h3>
      </div>
      <div id="colapsadoCrear" class="collapse in">
        <div class="modal-body modalCuerpo">
          <div class="row">
            <div class="col-md-12">
              <h5>NÚMERO DE DOCUMENTO</h5>
              <input type="text" class="form-control nro_dni" placeholder="" value="" required disabled>
              <br>
            </div>
            <div class="col-md-12">
              <label for="archivoSubir" class="dropzone" id="dropzoneAutoexclusion" style="border: 3px dashed #00695c; border-radius: 12px; padding: 30px; text-align: center; background-color: #f8fafc; min-height: 220px; transition: all 0.3s ease; display: flex; flex-direction: column; justify-content: center; align-items: center; cursor: pointer; width: 100%; margin: 0;">
                 <i class="fa fa-cloud-upload" style="font-size: 3em; color: #00695c; margin-bottom: 10px;"></i>
                 <span class="tipo_archivo" style="font-weight: 600; color: #00695c; font-size: 1.3em;">ARCHIVO</span>
                 <span id="filenameDisplay" style="color:#64748b; font-size: 15px; margin-top: 10px;">Arrastre el archivo aquí o haga click en Seleccionar Archivo</span>
                 <input type="file" id="archivoSubir" class="archivo" style="display: none;">
              </label>
              <br>
            </div>
          </div>
        </div>
</br>
        <div class="modal-footer">
          <button type="button" class="btn btn-successAceptar" id="btn-subir-archivo">SUBIR ARCHIVO</button>
          <button type="button" class="btn btn-default" data-dismiss="modal">CANCELAR</button>
        </div>
      </div>
    </div>
  </div>
</div>

@if($puede_ver_formularios)
<!--MODAL VER FORMULARIOS AE -->
<div class="modal fade" id="modalFormulariosAE" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="font-family: Roboto-Black; background-color: #00695c; color: #fff">
        <button type="button" class="close" data-dismiss="modal"><i class="fa fa-times"></i></button>
        <button id="btn-minimizar" type="button" class="close" data-toggle="collapse" data-minimizar="true" data-target="#colapsado" style="position:relative; right:20px; top:5px"><i class="fa fa-minus"></i></button>
        <h3 class="modal-title" id="myModalLabel">| VER FORMULARIOS DE AUTOEXCLUSIÓN</h3>
      </div>
      <div id="colapsado" class="collapse in">
        <div class="modal-body">
          <hr>
          <?php 
            $hasta = $FECHA_FIN_R983;
            $desde = \DateTimeImmutable::createFromFormat('Y-m-d',$hasta)->modify('+1 day')->format('Y-m-d'); 
          ?>
          <h6>DESDE {{$desde}}</h6>
          <div class="row">
            <div class="col-lg-6">
              <h5>RVE N° {{$NOMBRE_NUEVA_RESOLUCION}}</h5>
              <button id="7" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver la RVE N° {{$NOMBRE_NUEVA_RESOLUCION}}</button>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-6">
              <h5>Formulario AU</h5>
              <button id="8" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #4FC3F7 !important; color: white; font-weight: bold;" >Click aquí para ver el Formulario AU</button>
            </div>
          </div>
          <hr>
          <h6>HASTA {{$hasta}}</h6>
          <div class="row">
            <div class="col-lg-6">
              <h5>Carátula AU 1°</h5>
              <button id="1" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #888d8f !important; color: white; font-weight: bold;" >Click aquí para ver la Carátula AU 1°</button>
            </div>
            <div class="col-lg-6">
              <h5>Carátula AU 2°</h5>
              <button id="2" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #888d8f !important; color: white; font-weight: bold;" >Click aquí para ver la Carátula AU 2°</button>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-6">
              <h5>Formulario AU 1°</h5>
              <button id="3" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #888d8f !important; color: white; font-weight: bold;" >Click aquí para ver el Formulario AU 1°</button>
            </div>
            <div class="col-lg-6">
              <h5>Formulario AU 2°</h5>
              <button id="4" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #888d8f  !important; color: white; font-weight: bold;" >Click aquí para ver el Formulario AU 2°</button>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-6">
                <h5>Formulario Finalización AU</h5>
                <button id="5" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #888d8f  !important; color: white; font-weight: bold;" >Click aquí para ver el Formulario Finalización AU</button>
            </div>
            <div class="col-lg-6">
              <h5>RVE N°983</h5>
              <button id="6" type="button" class="btn btn-default btn-ver-formulario" style="width:419px; background-color: #888d8f  !important; color: white; font-weight: bold;" >Click aquí para ver la RVE N°983</button>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" id="btn-salir" data-dismiss="modal" aria-label="Close">SALIR</button>
        </div>
      </div>
    </div>
  </div>
</div>
@endif

@if($puede_agregar)
<!-- MODAL IMPORTAR MASIVO -->
<div class="modal fade" id="modalImportarMasivo" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" style="font-family: Roboto-Black; background-color: #00695c; color: #fff">
        <button type="button" class="close" data-dismiss="modal"><i class="fa fa-times"></i></button>
        <button id="btn-minimizar-importar" type="button" class="close" data-toggle="collapse" data-minimizar="true" data-target="#colapsadoImportar" style="position:relative; right:20px; top:5px"><i class="fa fa-minus"></i></button>
        <h3 class="modal-title" id="myModalLabel">| CARGA MASIVA</h3>
      </div>
      <div id="colapsadoImportar" class="collapse in">
        <div class="modal-body modal-Cuerpo">
            <div class="row">
                <div class="col-md-12">
                    <h5>CASINO / PLATAFORMA</h5>
                    <select id="selectCasinoImportacion" class="form-control">
                        <option value="">- Seleccione -</option>
                           <?php
                            $cas_creacion = $usuario->es_superusuario? $casinos : $usuario->casinos;
                            $plats_creacion = $usuario->tienePermiso('aym_ae_plataformas')? $plataformas : [];
                          ?>
                          @foreach($cas_creacion as $casino)
                          <option value="{{$casino->id_casino}}">{{$casino->nombre}}</option>
                          @endforeach
                          @foreach ($plats_creacion as $p)
                          <option value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                          @endforeach
                          @foreach ($plats_deportivas_alta as $p)
                          <option value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                          @endforeach
                          @if($puede_alta_plataformas_especiales)
                          @foreach ($plataformas_especiales as $p)
                          <option value="-{{$p->id_plataforma}}">{{$p->nombre}}</option>
                          @endforeach
                          @endif
                    </select>
                </div>
            </div>
            <br>
            <div class="row">
                <div class="col-md-12">
                    <h5>ARCHIVO (CSV / EXCEL)</h5>
                    <div class="input-group">
                        <input id="archivoImportacionText" type="text" class="form-control" placeholder="Seleccione un archivo..." readonly onclick="$('#archivoImportacion').click();">
                        <span class="input-group-btn">
                            <label class="btn btn-info fileinput-button" style="background-color: #007bff; border-color: #007bff; color: white;">
                                <span>Examinar</span>
                                <input id="archivoImportacion" type="file" name="archivoImportacion" style="display: none;" onchange="$('#archivoImportacionText').val($(this).val().replace(/C:\\fakepath\\/i, ''))" accept=".csv, .xlsx, .xls">
                            </label>
                        </span>
                    </div>
                </div>
            </div>
            <br>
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
const FECHA_FIN_R983 = "{!! env('FECHA_FIN_R983','2026-09-09') !!}";
const NOMBRE_NUEVA_RESOLUCION = "{!! env('NOMBRE_NUEVA_RESOLUCION','494') !!}";
</script>
<script type="text/javascript" src="/js/noprint.js?1"></script> 

<script src="/js/Autoexclusion/index.js?17" type="module"  charset="utf-8"></script>
@if($usuario->es_superusuario)
@include('Autoexclusion.logCargas')
@endif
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
