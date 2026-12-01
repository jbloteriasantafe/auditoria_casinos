{{-- Log de cargas de Autoexclusión (solo superusuarios). Solo lectura. Mismo estilo que el log global de Notas Unificadas. --}}
<style>
  #modalLogCargasAE .nav-tabs > li > a { padding: 6px 14px; font-size: 13px; }
  #modalLogCargasAE table, #modalDetalleLogAE table { font-size: 12px; margin-bottom: 0; }
  #modalLogCargasAE tbody tr.clickeable { cursor: pointer; }
  #modalLogCargasAE tbody tr.clickeable:hover td { background: #e3f2fd !important; }
  .lcae-badge { display:inline-block; padding:1px 7px; border-radius:10px; font-size:11px; font-weight:bold; white-space:nowrap; color:#fff; }
  .lcae-importacion_masiva { background:#8e44ad; }
  .lcae-alta_individual    { background:#2980b9; }
  .lcae-adjunto            { background:#16a085; }
  .lcae-api                { background:#d35400; }
  .lcae-sin_registro       { background:#95a5a6; }
  .lcae-evento { border-left:3px solid #4FC3F7; padding:6px 10px; margin-bottom:8px; background:#fafafa; }
  .lcae-evento.Alta { border-left-color:#27ae60; }
  .lcae-evento.Eliminación { border-left-color:#c0392b; }
  .lcae-evento .cab { font-size:12px; margin-bottom:3px; }
  .lcae-evento table td { padding:1px 6px !important; border:none !important; }
  .lcae-evento .campo { color:#777; width:190px; }
  .lcae-evento .antes { color:#c0392b; text-decoration:line-through; }
  .lcae-evento .despues { color:#27ae60; font-weight:bold; }
</style>

<div class="modal fade" id="modalLogCargasAE" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document" style="width:94%; max-width:1300px;">
    <div class="modal-content">
      <div class="modal-header" style="background:#2c3e50; color:#fff; border-top-left-radius:6px; border-top-right-radius:6px;">
        <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:0.9; text-shadow:none;"><span>&times;</span></button>
        <h4 class="modal-title" style="color:#fff;"><i class="fa fa-history"></i> Log de cargas de autoexcluidos</h4>
        <small id="lcaeInfo" style="color:#cbd5e1;">Quién cargó cada AE, por qué vía y con qué archivo.</small>
      </div>
      <div class="modal-body">
        <ul class="nav nav-tabs" style="margin-bottom:10px;">
          <li class="active"><a href="#" data-lcae-tab="altas"><i class="fa fa-user"></i> Por AE cargado</a></li>
          <li><a href="#" data-lcae-tab="cargas"><i class="fa fa-file-alt"></i> Por operación / archivo</a></li>
        </ul>

        <div class="row" style="margin-bottom:10px;">
          <div class="col-md-3" style="margin-bottom:6px;">
            <input type="text" id="lcaeQ" class="form-control input-sm" placeholder="Buscar: DNI, apellido, archivo, usuario…">
          </div>
          <div class="col-md-2" style="margin-bottom:6px;">
            <select id="lcaeUsuario" class="form-control input-sm"><option value="">Usuario: todos</option></select>
          </div>
          <div class="col-md-2" style="margin-bottom:6px;">
            <select id="lcaeOrigen" class="form-control input-sm">
              <option value="">Origen: todos</option>
              <option value="importacion_masiva">Carga masiva</option>
              <option value="alta_individual">Carga manual</option>
              <option value="api">API</option>
              <option value="adjunto" data-solo-tab="cargas">Adjunto</option>
              <option value="sin_registro" data-solo-tab="altas">Sin registro</option>
            </select>
          </div>
          <div class="col-md-2" style="margin-bottom:6px;" data-solo-tab="altas">
            <select id="lcaeLugar" class="form-control input-sm"><option value="">Casino/Plat.: todos</option></select>
          </div>
          <div class="col-md-3" style="margin-bottom:6px;">
            <div class="input-group input-group-sm" title="Rango de fechas de carga">
              <input type="date" id="lcaeDesde" class="form-control input-sm" style="padding:2px 4px;">
              <span class="input-group-addon">a</span>
              <input type="date" id="lcaeHasta" class="form-control input-sm" style="padding:2px 4px;">
            </div>
          </div>
        </div>

        <div style="max-height:60vh; overflow-y:auto; border:1px solid #eee; border-radius:4px;">
          <div id="lcaeLoading" class="text-center text-muted" style="padding:20px; display:none;"><i class="fa fa-spinner fa-spin"></i> Cargando…</div>
          <table class="table table-striped table-condensed" style="table-layout:fixed; width:100%; word-wrap:break-word;">
            <thead id="lcaeHead"></thead>
            <tbody id="lcaeBody"></tbody>
          </table>
        </div>

        <div class="row" style="margin-top:10px;">
          <div class="col-md-6">
            <select id="lcaePerPage" class="form-control input-sm" style="width:auto; display:inline-block;">
              <option value="25">25 / pág.</option>
              <option value="50" selected>50 / pág.</option>
              <option value="100">100 / pág.</option>
              <option value="200">200 / pág.</option>
            </select>
            <small class="text-muted" style="margin-left:8px;">"Sin registro" = la operación es anterior al registro detallado; no se sabe por qué vía entró.</small>
          </div>
          <div class="col-md-6 text-right">
            <button type="button" id="lcaePrev" class="btn btn-default btn-sm"><i class="fa fa-chevron-left"></i></button>
            <span id="lcaePagInfo" style="margin:0 8px; font-size:12px;"></span>
            <button type="button" id="lcaeNext" class="btn btn-default btn-sm"><i class="fa fa-chevron-right"></i></button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Detalle: historial de un AE o los AEs de una carga masiva --}}
<div class="modal fade" id="modalDetalleLogAE" tabindex="-1" role="dialog" style="z-index:1060;">
  <div class="modal-dialog modal-lg" role="document" style="width:85%; max-width:1050px;">
    <div class="modal-content">
      <div class="modal-header" style="background:#34495e; color:#fff; border-top-left-radius:6px; border-top-right-radius:6px;">
        <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:0.9; text-shadow:none;"><span>&times;</span></button>
        <h4 class="modal-title" id="lcaeDetTitulo" style="color:#fff;"></h4>
        <small id="lcaeDetSub" style="color:#cbd5e1;"></small>
      </div>
      <div class="modal-body" id="lcaeDetBody" style="max-height:72vh; overflow-y:auto;"></div>
    </div>
  </div>
</div>

<script>
(function(){
  var tab = 'altas', page = 1, debounce = null, filtrosCargados = false;

  function esc(s){ return $('<div>').text(s == null ? '' : String(s)).html(); }
  var ETIQUETAS = {
    nro_dni:'DNI', apellido:'Apellido', nombres:'Nombres', fecha_nacimiento:'Fecha de nacimiento', id_sexo:'Sexo',
    domicilio:'Domicilio', nro_domicilio:'Nro. domicilio', piso:'Piso', dpto:'Dpto', codigo_postal:'Código postal',
    nombre_localidad:'Localidad', nombre_provincia:'Provincia', telefono:'Teléfono', correo:'Correo',
    id_ocupacion:'Ocupación', id_capacitacion:'Capacitación', id_estado_civil:'Estado civil',
    id_nombre_estado:'Estado', fecha_ae:'Fecha AE', resolucion:'Resolución', id_casino:'Casino', id_plataforma:'Plataforma',
    'años_adicionales':'Años adicionales', alcance_interjurisdiccional:'Alcance interjurisdiccional',
    fecha_vencimiento:'Fecha vencimiento', fecha_renovacion:'Fecha renovación', fecha_cierre_ae:'Fecha cierre AE',
    fecha_cierre_minima:'Fecha cierre mínima', fecha_revocacion_ae:'Fecha revocación', es_autoexclusion:'Es autoexclusión',
    id_usuario:'Usuario', papel_destruido_id_usuario:'Papel destruido por', papel_destruido_datetime:'Papel destruido el',
    foto1:'Foto 1', foto2:'Foto 2', scandni:'Scan DNI', solicitud_ae:'Solicitud AE', solicitud_revocacion:'Solicitud revocación', caratula:'Carátula',
    nombre_apellido:'Nombre y apellido (contacto)', vinculo:'Vínculo'
  };
  function etiqueta(c){ return ETIQUETAS[c] || c; }

  //'dd/mm/aaaa hh:mm:ss' => día y hora en dos piezas que no se parten por dentro
  function fechaHtml(f){
    var p = String(f || '').split(' ');
    return '<span style="white-space:nowrap;">' + esc(p[0]) + '</span> <span style="white-space:nowrap;" class="text-muted">' + esc(p[1] || '') + '</span>';
  }
  function badge(cod, txt){ return '<span class="lcae-badge lcae-' + esc(cod) + '">' + esc(txt) + '</span>'; }

  var COLS = {
    altas:  ['Fecha carga','Usuario','DNI','Apellido, nombre','Casino/Plat.','Fecha AE','Estado actual','Origen','Archivo'],
    cargas: ['Fecha','Usuario','Origen','Casino/Plat.','Archivo / DNI','Resultado','IP']
  };
  var ANCHOS = {
    altas:  ['11%','11%','8%','17%','11%','7%','9%','12%','14%'],
    cargas: ['12%','12%','10%','12%','22%','24%','8%']
  };

  function pintarHead(){
    var h = '<tr>';
    for(var i = 0; i < COLS[tab].length; i++) h += '<th style="width:' + ANCHOS[tab][i] + ';">' + COLS[tab][i] + '</th>';
    $('#lcaeHead').html(h + '</tr>');
    $('[data-solo-tab]').each(function(){
      var visible = $(this).attr('data-solo-tab') == tab;
      if(this.tagName == 'OPTION') $(this).prop('disabled', !visible).toggle(visible);
      else $(this).toggle(visible);
    });
    var $o = $('#lcaeOrigen');
    if($o.find('option:selected').prop('disabled')) $o.val('');
  }

  function filaAlta(d){
    var origen = badge(d.origen, d.origen_txt);
    var archivo = d.archivo ? '<a href="#" class="lcae-ver-masivo" data-id="' + d.id_carga + '" title="Ver todos los AEs de este archivo">' + esc(d.archivo) + '</a>' : '';
    return '<tr class="' + (d.id_autoexcluido ? 'clickeable' : '') + '" data-ae="' + (d.id_autoexcluido || '') + '"' + (d.existe ? '' : ' style="opacity:.6;"') + '>' +
      '<td>' + fechaHtml(d.fecha) + '</td>' +
      '<td>' + esc(d.usuario) + (d.ip ? '<br><small class="text-muted">' + esc(d.ip) + '</small>' : '') + '</td>' +
      '<td><b>' + esc(d.nro_dni) + '</b></td>' +
      '<td>' + esc(d.nombre) + '</td>' +
      '<td>' + esc(d.lugar) + '</td>' +
      '<td>' + esc(d.fecha_ae) + '</td>' +
      '<td>' + esc(d.estado) + '</td>' +
      '<td>' + origen + '</td>' +
      '<td>' + archivo + '</td></tr>';
  }

  function filaCarga(d){
    var resultado = esc(d.resultado);
    if(d.origen == 'importacion_masiva'){
      resultado += (d.cant_aes === null)
        ? '<br><small class="text-muted">No se registró qué AEs entraron</small>'
        : '<br><a href="#" class="lcae-ver-masivo" data-id="' + d.id_carga + '"><i class="fa fa-list"></i> ver ' + d.cant_aes + ' AEs cargados</a>';
    }
    var detalle = esc(d.detalle);
    if(d.id_autoexcluido) detalle = '<a href="#" class="lcae-ver-historial" data-ae="' + d.id_autoexcluido + '">' + detalle + '</a>';
    return '<tr>' +
      '<td>' + fechaHtml(d.fecha) + '</td>' +
      '<td>' + esc(d.usuario) + '</td>' +
      '<td>' + badge(d.origen, d.origen_txt) + '</td>' +
      '<td>' + esc(d.lugar) + '</td>' +
      '<td>' + detalle + '</td>' +
      '<td>' + resultado + '</td>' +
      '<td><small>' + esc(d.ip) + '</small></td></tr>';
  }

  function cargar(){
    var $body = $('#lcaeBody'), ncols = COLS[tab].length;
    var params = {
      page: page, per_page: $('#lcaePerPage').val(),
      q: $.trim($('#lcaeQ').val()), id_usuario: $('#lcaeUsuario').val(),
      origen: $('#lcaeOrigen').val(), desde: $('#lcaeDesde').val(), hasta: $('#lcaeHasta').val()
    };
    if(tab == 'altas') params.lugar = $('#lcaeLugar').val();
    $body.empty(); $('#lcaeLoading').show(); $('#lcaePrev, #lcaeNext').prop('disabled', true);

    $.getJSON('/autoexclusion/logCargas/' + tab, params).done(function(res){
      $('#lcaeLoading').hide();
      if(!res || !res.success){ $body.html('<tr><td colspan="' + ncols + '" class="text-center text-danger">No se pudo cargar el log.</td></tr>'); return; }
      if(!filtrosCargados && res.usuarios){
        var $u = $('#lcaeUsuario');
        res.usuarios.forEach(function(u){ $u.append('<option value="' + esc(u.id_usuario) + '">' + esc(u.nombre) + '</option>'); });
        (res.lugares || []).forEach(function(l){ $('#lcaeLugar').append('<option value="' + esc(l.id) + '">' + esc(l.nombre) + '</option>'); });
        filtrosCargados = !!res.lugares;
      }
      var filas = res.data || [];
      $body.html(filas.length ? filas.map(tab == 'altas' ? filaAlta : filaCarga).join('')
                              : '<tr><td colspan="' + ncols + '" class="text-center text-muted">Sin resultados para el filtro.</td></tr>');
      $('#lcaeInfo').text(res.total + (tab == 'altas' ? ' AEs cargados' : ' operaciones registradas') + ', del más reciente al más antiguo.');
      $('#lcaePagInfo').text('Página ' + res.page + ' de ' + Math.max(1, res.total_paginas));
      $('#lcaePrev').prop('disabled', res.page <= 1);
      $('#lcaeNext').prop('disabled', res.page >= res.total_paginas);
    }).fail(function(xhr){
      $('#lcaeLoading').hide();
      $body.html('<tr><td colspan="' + ncols + '" class="text-center text-danger">' + (xhr.status == 403 ? 'No autorizado.' : 'Error de conexión.') + '</td></tr>');
    });
  }

  function recargar(){ page = 1; cargar(); }

  /* ---------- Detalle ---------- */

  function abrirDetalle(titulo, sub){
    $('#lcaeDetTitulo').html(titulo); $('#lcaeDetSub').text(sub || '');
    $('#lcaeDetBody').html('<div class="text-center text-muted" style="padding:20px;"><i class="fa fa-spinner fa-spin"></i> Cargando…</div>');
    $('#modalDetalleLogAE').modal('show');
  }

  function verHistorial(id_ae){
    abrirDetalle('<i class="fa fa-history"></i> Historial del AE', '');
    $.getJSON('/autoexclusion/logCargas/historial/' + id_ae).done(function(res){
      if(!res || !res.success){ $('#lcaeDetBody').html('<p class="text-danger">' + esc(res && res.msg || 'No se pudo cargar.') + '</p>'); return; }
      $('#lcaeDetTitulo').html('<i class="fa fa-history"></i> DNI ' + esc(res.ae.nro_dni) + ' — ' + esc(res.ae.nombre));
      $('#lcaeDetSub').text('AE #' + res.ae.id_autoexcluido + (res.ae.eliminado ? ' (eliminado)' : '') + ' · del más reciente al más antiguo');
      var h = '';

      if(res.cargas.length){
        h += '<h5><b>Operaciones registradas</b></h5><table class="table table-condensed table-bordered" style="margin-bottom:14px;"><thead><tr><th>Fecha</th><th>Usuario</th><th>Origen</th><th>Archivo</th><th>IP</th></tr></thead><tbody>';
        res.cargas.forEach(function(c){
          var arch = c.archivo ? (c.tipo_archivo ? esc(c.tipo_archivo) + ': ' : '') + esc(c.archivo) : '';
          if(c.origen == 'importacion_masiva') arch = '<a href="#" class="lcae-ver-masivo" data-id="' + c.id_carga + '">' + arch + '</a>';
          h += '<tr><td>' + esc(c.fecha) + '</td><td>' + esc(c.usuario) + '</td><td>' + badge(c.origen, c.origen_txt) + '</td><td>' + arch + '</td><td><small>' + esc(c.ip) + '</small></td></tr>';
        });
        h += '</tbody></table>';
      }

      if(res.otros_mismo_dni.length){
        h += '<p style="font-size:12px;"><b>Otros AEs con el mismo DNI:</b> ' + res.otros_mismo_dni.map(function(o){
          return '<a href="#" class="lcae-ver-historial" data-ae="' + o.id_autoexcluido + '">#' + o.id_autoexcluido + ' (' + esc(o.fecha_ae) + ', ' + esc(o.lugar) + (o.eliminado ? ', eliminado' : '') + ')</a>';
        }).join(' · ') + '</p>';
      }

      h += '<h5><b>Cambios registrados</b></h5>';
      if(!res.eventos.length) h += '<p class="text-muted">Sin registros en el log.</p>';
      res.eventos.forEach(function(e){
        h += '<div class="lcae-evento ' + esc(e.accion) + '"><div class="cab"><b>' + esc(e.accion) + '</b> · ' + esc(e.tabla) +
             ' — <span class="text-muted">' + esc(e.fecha) + '</span> por <b>' + esc(e.usuario) + '</b></div>';
        if(e.campos.length){
          h += '<table>';
          e.campos.forEach(function(c){
            var val = (e.accion == 'Modificación' && c.antes !== null)
              ? '<span class="antes">' + esc(c.antes) + '</span> → <span class="despues">' + esc(c.valor) + '</span>'
              : (e.accion == 'Modificación' ? '<span class="despues">' + esc(c.valor) + '</span>' : esc(c.valor));
            h += '<tr><td class="campo" title="' + esc(c.campo) + '">' + esc(etiqueta(c.campo)) + '</td><td>' + val + '</td></tr>';
          });
          h += '</table>';
        }
        h += '</div>';
      });
      $('#lcaeDetBody').html(h);
    }).fail(function(){ $('#lcaeDetBody').html('<p class="text-danger">Error de conexión.</p>'); });
  }

  function verMasivo(id_carga){
    abrirDetalle('<i class="fa fa-file-alt"></i> Carga masiva', '');
    $.getJSON('/autoexclusion/logCargas/masivo/' + id_carga).done(function(res){
      if(!res || !res.success){ $('#lcaeDetBody').html('<p class="text-danger">' + esc(res && res.msg || 'No se pudo cargar.') + '</p>'); return; }
      $('#lcaeDetTitulo').html('<i class="fa fa-file-alt"></i> ' + esc(res.archivo));
      $('#lcaeDetSub').text(res.fecha + ' · ' + res.usuario + ' · ' + res.lugar);
      var r = res.resumen;
      var h = '<p><b>' + r.nuevas + '</b> nuevas · <b>' + r.previas + '</b> previas · <b>' + r.salteadas + '</b> salteadas · <b>' + r.errores + '</b> errores</p>';
      if(!res.registrado) h += '<div class="alert alert-info" style="padding:6px 10px; font-size:12px;">Esta carga es anterior al registro detallado: no quedó guardado qué AEs entraron.</div>';
      if(res.ids_recortados) h += '<div class="alert alert-warning" style="padding:6px 10px; font-size:12px;">La lista de AEs no entró en el log y no se guardó.</div>';
      h += '<table class="table table-condensed table-striped"><thead><tr><th>#AE</th><th>DNI</th><th>Apellido, nombre</th><th>Nacimiento</th><th>Fecha AE</th><th>Estado actual</th></tr></thead><tbody>';
      if(!res.aes.length) h += '<tr><td colspan="6" class="text-muted text-center">' + (res.registrado ? 'No entró ningún AE con esta carga.' : 'Sin registro.') + '</td></tr>';
      res.aes.forEach(function(a){
        h += '<tr><td><a href="#" class="lcae-ver-historial" data-ae="' + a.id_autoexcluido + '">' + a.id_autoexcluido + '</a></td><td><b>' + esc(a.nro_dni) + '</b></td><td>' + esc(a.nombre) + '</td><td>' + esc(a.fecha_nacimiento) + '</td><td>' + esc(a.fecha_ae) + '</td><td>' + esc(a.estado) + '</td></tr>';
      });
      h += '</tbody></table>';
      if(res.errores_detalle.length){
        h += '<h5><b>Errores</b></h5><ul style="font-size:12px;">' + res.errores_detalle.map(function(e){ return '<li>' + esc(e) + '</li>'; }).join('') + '</ul>';
      }
      $('#lcaeDetBody').html(h);
    }).fail(function(){ $('#lcaeDetBody').html('<p class="text-danger">Error de conexión.</p>'); });
  }

  /* ---------- Eventos ---------- */

  $(document).on('click', '[data-lcae-abrir]', function(e){ e.preventDefault(); $('#modalLogCargasAE').modal('show'); });
  $('#modalLogCargasAE').on('shown.bs.modal', function(){ pintarHead(); recargar(); });
  $('[data-lcae-tab]').on('click', function(e){
    e.preventDefault();
    $('[data-lcae-tab]').parent().removeClass('active'); $(this).parent().addClass('active');
    tab = $(this).attr('data-lcae-tab'); pintarHead(); recargar();
  });
  $('#lcaeUsuario, #lcaeOrigen, #lcaeLugar, #lcaeDesde, #lcaeHasta, #lcaePerPage').on('change', recargar);
  $('#lcaeQ').on('input', function(){ clearTimeout(debounce); debounce = setTimeout(recargar, 400); });
  $('#lcaePrev').on('click', function(){ if(page > 1){ page--; cargar(); } });
  $('#lcaeNext').on('click', function(){ page++; cargar(); });

  $(document).on('click', '#lcaeBody tr.clickeable', function(e){
    if($(e.target).closest('a').length) return;
    verHistorial($(this).attr('data-ae'));
  });
  $(document).on('click', '.lcae-ver-historial', function(e){ e.preventDefault(); verHistorial($(this).attr('data-ae')); });
  $(document).on('click', '.lcae-ver-masivo', function(e){ e.preventDefault(); e.stopPropagation(); verMasivo($(this).attr('data-id')); });
  //Botón por fila del listado principal de AEs
  $(document).on('click', '#btnHistorialAE', function(e){ e.preventDefault(); verHistorial($(this).val()); });

  //Modal sobre modal: que el de abajo no pierda el scroll al cerrar el de arriba
  $('#modalDetalleLogAE').on('hidden.bs.modal', function(){ if($('.modal.in').length) $('body').addClass('modal-open'); });
})();
</script>
