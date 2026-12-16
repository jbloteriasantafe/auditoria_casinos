/*
 * Central de Importaciones — envío de cada fila al endpoint ORIGINAL de su módulo.
 * El FormData es exactamente el que arma la pestaña original:
 *  - MTM:   public/js/seccionImportaciones.js (#btn-guardarImp)
 *  - Mesas: public/js/Importaciones/ImportacionDiaria.js (#btn-guardarDiario)
 *  - Bingo: public/js/Bingo/importacion.js (#btn-guardar, guarda_igual/motivo)
 *  - AE:    public/js/Autoexclusion/index.js (#btn-importar)
 *  - DNI:   resources/views/seccionRegistrosDNI.blade.php (form /registrosDNI/importar)
 *  - Maestro MTM: public/js/seccionMovimientos-Ingreso.js (#btn-carga-masiva)
 *
 * Devuelve siempre {ok, http, mensaje, mensajeBitacora, detalle[], requiereMotivo}.
 * mensajeBitacora NUNCA lleva datos personales (AE: solo conteos).
 */
window.CI = window.CI || {};

(function (CI) {
  'use strict';
  const C = CI.catalogo;

  const dmy = (iso) => (iso ? iso.split('-').reverse().join('/') : '');

  // Los archivos que salen de un ZIP no traen MIME; Registros DNI decide CSV/Excel por el MIME del cliente
  const MIME_POR_EXT = {
    csv: 'text/csv', txt: 'text/plain',
    xlsx: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    xls: 'application/vnd.ms-excel', ods: 'application/vnd.oasis.opendocument.spreadsheet',
  };
  function archivo(fila) {
    const tipo = fila.blob.type || MIME_POR_EXT[fila.ext] || 'text/plain';
    return new File([fila.blob], fila.nombre, { type: tipo });
  }

  function construirFormData(fila, extra) {
    const fd = new FormData();
    const add = (k, v) => fd.append(k, v == null ? '' : v);
    switch (fila.tipo) {
      case 'mtm_contador':
      case 'mtm_producido':
      case 'mtm_beneficio':
        add('id_casino', fila.id_casino);
        add('fecha', dmy(fila.fecha));
        add('fecha_iso', fila.fecha);
        add('id_tipo_moneda', fila.id_moneda);
        add('md5', fila.md5);
        fd.append('archivo', archivo(fila));
        break;
      case 'mesas_producido':
      case 'mesas_cierres':
        add('name', fila.nombre);
        add('fecha', fila.fecha);
        add('id_moneda', fila.id_moneda);
        add('id_casino', fila.id_casino);
        add('md5', fila.md5);
        fd.append('archivo', archivo(fila));
        break;
      case 'bingo':
        add('id_casino', fila.id_casino);
        add('guarda_igual', extra && extra.motivo ? 1 : 0);
        add('motivo', extra && extra.motivo ? extra.motivo : '');
        fd.append('archivo', archivo(fila));
        break;
      case 'ae_masiva':
        // casino positivo; plataforma como -id_plataforma (igual que #selectCasinoImportacion)
        add('id_casino', fila.id_plataforma ? -fila.id_plataforma : fila.id_casino);
        fd.append('archivo', archivo(fila));
        break;
      case 'registros_dni':
        add('id_casino', fila.id_casino);
        add('fecha_informado', fila.fecha);
        add('md5', fila.md5);
        fd.append('archivo', archivo(fila));
        break;
      case 'maquinas_masiva':
        fd.append('file', archivo(fila));
        add('id_casino', fila.id_casino);
        break;
      default:
        throw new Error('Tipo no soportado: ' + fila.tipo);
    }
    return fd;
  }

  // Aplana errores de validación de Laravel 5.4 ({campo: [msgs]}) y otros formatos
  function mensajesDeError(json) {
    if (!json) return [];
    if (typeof json === 'string') return [json];
    const out = [];
    if (json.mensaje) out.push(json.mensaje);
    if (json.error) out.push(...[].concat(json.error));
    const errores = json.errors || json;
    Object.keys(errores).forEach((k) => {
      if (['mensaje', 'error', 'url', 'errors', 'message'].includes(k)) return;
      const v = errores[k];
      if (Array.isArray(v)) out.push(...v.map(String));
      else if (typeof v === 'string') out.push(v);
    });
    if (!out.length && json.message) out.push(json.message);
    // Siempre texto: un objeto en la respuesta no puede romper la pantalla
    return out.map((m) => (typeof m === 'string' ? m : JSON.stringify(m)));
  }

  // Traducciones de los códigos propios de cada módulo
  function interpretarError(fila, xhr) {
    const json = xhr.responseJSON || (() => { try { return JSON.parse(xhr.responseText); } catch (e) { return null; } })();
    const r = { ok: false, http: xhr.status, detalle: [], requiereMotivo: false };

    if (xhr.status === 0) {
      r.mensaje = 'No se pudo enviar: falló la conexión o el navegador no pudo leer el archivo. Si se repite, quitá el archivo, volvé a agregarlo y revisá el Seguimiento antes de reintentar.';
      return r;
    }
    if (xhr.status === 351) { r.mensaje = (json && json.mensaje) || 'No tiene los permisos necesarios.'; return r; }
    if (fila.tipo === 'bingo' && json && json.importacion_cargada != null) {
      r.requiereMotivo = true;
      r.mensaje = 'Ya hay una importación de Bingo para esa fecha y casino.';
      return r;
    }
    let msgs = mensajesDeError(json);
    if (json && json.producido_validado !== undefined && !msgs.length) msgs = ['El Producido para esa fecha ya está validado y no se puede reimportar.'];
    if (json && json.existeRel) msgs = ['Hay relevamientos visados para esa fecha: no tiene permiso para reimportar contadores.'];
    if (json && json.archivo_valido !== undefined && fila.tipo === 'bingo') msgs.push('El archivo no corresponde al casino seleccionado.');
    if (!msgs.length) msgs = ['Error del servidor (HTTP ' + xhr.status + ')'];
    r.mensaje = msgs[0];
    r.detalle = msgs;
    return r;
  }

  function interpretarExito(fila, data) {
    const r = { ok: true, http: 200, detalle: [], requiereMotivo: false };
    switch (fila.tipo) {
      case 'mtm_contador':
      case 'mtm_producido':
      case 'mtm_beneficio': {
        const n = data && data.cantidad_registros != null ? data.cantidad_registros : '?';
        r.mensaje = `${n} registro(s) importados`;
        if (data && data.cant_mtm_forzadas) r.mensaje += ` · ${data.cant_mtm_forzadas} máquinas no reportaron`;
        if (fila.tipo === 'mtm_contador' && data && data.no_encontro && Object.keys(data.no_encontro).length) {
          r.detalle.push('Máquinas no encontradas en el maestro: ' + Object.values(data.no_encontro).join(', '));
        }
        break;
      }
      case 'ae_masiva': {
        // El controlador responde 200 con {error} si la importación se cayó entera (rollback)
        if (!data || data.error || !data.resumen) {
          return { ok: false, http: 200, mensaje: (data && data.error) || 'Respuesta inesperada del servidor.', detalle: [], requiereMotivo: false };
        }
        const s = data.resumen;
        const len = (a) => (a ? a.length : 0);
        r.mensaje = `Nuevas ${s.nuevas || 0} · previas ${s.previas || 0} · vigentes ${s.vigentes || 0} · cubiertas ${len(s.detalles_cubiertas)} · repetidas ${len(s.detalles_repetidas)} · errores ${data.errores || 0}`;
        // El detalle se muestra en pantalla (puede tener DNIs) pero NO va a la bitácora
        r.detalle = Object.values(data.detalle_errores || {}).slice(0, 200).map(String);
        break;
      }
      case 'bingo':
        r.mensaje = 'Relevamiento de bingo importado';
        break;
      case 'registros_dni':
        r.mensaje = (data && data.mensaje) || 'Registros DNI importados';
        break;
      default:
        r.mensaje = 'Importado';
    }
    r.mensajeBitacora = r.mensaje;
    return r;
  }

  // Tope de espera de un envío: los contadores grandes (LOAD DATA + recálculo de relevamientos) pueden tardar
  // varios minutos, pero un pedido nunca puede quedar colgado para siempre.
  const TIMEOUT_ENVIO_MS = 15 * 60 * 1000;
  CI.envioActual = null; // {xhr, fila, desde} del pedido en curso (para mostrar el tiempo y poder cortarlo)

  CI.enviar = function (fila, extra) {
    const def = C.TIPOS[fila.tipo];
    return new Promise((resolve) => {
      let fd;
      try { fd = construirFormData(fila, extra); } catch (e) {
        return resolve({ ok: false, http: null, mensaje: e.message, detalle: [] });
      }
      const desde = Date.now();
      const tam = fila.blob.size < 1048576 ? (fila.blob.size / 1024).toFixed(1) + ' KB' : (fila.blob.size / 1048576).toFixed(1) + ' MB';
      console.info('[Central] enviando', fila.nombre, '→', def.endpoint, tam);
      const xhr = $.ajax({
        type: 'POST',
        url: def.endpoint,
        data: fd,
        processData: false,
        contentType: false,
        cache: false,
        timeout: TIMEOUT_ENVIO_MS,
        global: false, // que el 351 no dispare la redirección de ajaxError.js: lo mostramos en la fila
        headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
        success: (data) => {
          let r;
          try {
            r = interpretarExito(fila, data);
          } catch (e) {
            // El servidor respondió OK pero la respuesta vino con un formato inesperado: se informa, no se cuelga
            console.error('[Central] respuesta OK con formato inesperado', fila.nombre, data, e);
            r = { ok: true, http: 200, detalle: [], requiereMotivo: false, mensaje: 'Importado (el servidor respondió OK; no se pudo leer el detalle)' };
            r.mensajeBitacora = r.mensaje;
          }
          console.info('[Central] respuesta', fila.nombre, r.ok ? 'OK' : 'ERROR', ((Date.now() - desde) / 1000).toFixed(1) + ' s', r.mensaje);
          resolve(r);
        },
        error: (x, estado) => {
          let r;
          try {
          if (estado === 'abort') {
            r = { ok: false, http: null, detalle: [], requiereMotivo: false,
              mensaje: 'Cancelado. El servidor puede haberlo terminado igual: revisá el Seguimiento antes de reintentar.' };
          } else if (estado === 'timeout') {
            r = { ok: false, http: null, detalle: [], requiereMotivo: false,
              mensaje: `El servidor no respondió en ${TIMEOUT_ENVIO_MS / 60000} minutos. Revisá el Seguimiento antes de reintentar.` };
          } else {
            r = interpretarError(fila, x);
          }
          } catch (e) {
            console.error('[Central] error con formato inesperado', fila.nombre, x && x.responseText, e);
            r = { ok: false, http: x ? x.status : null, detalle: [], requiereMotivo: false, mensaje: 'Error del servidor (HTTP ' + (x ? x.status : '?') + ')' };
          }
          r.mensaje = String(r.mensaje == null ? '' : r.mensaje);
          r.mensajeBitacora = r.mensaje;
          console.warn('[Central] error', fila.nombre, estado, x.status, ((Date.now() - desde) / 1000).toFixed(1) + ' s', r.mensaje);
          resolve(r);
        },
        complete: () => { if (CI.envioActual && CI.envioActual.xhr === xhr) CI.envioActual = null; },
      });
      CI.envioActual = { xhr, fila, desde };
    });
  };

  // Corta el pedido en curso (el navegador deja de esperarlo; el servidor puede terminarlo igual)
  CI.cancelarEnvio = function () {
    if (CI.envioActual) CI.envioActual.xhr.abort();
  };

  // Registro en la bitácora de la central (no bloquea: si falla, solo se avisa en consola)
  CI.registrarBitacora = function (fila, res) {
    const datos = {
      tipo: fila.tipo,
      nombre_archivo: fila.nombre.substring(0, 255),
      contenedor: fila.contenedor ? fila.contenedor.substring(0, 255) : '',
      tamanio: fila.blob.size,
      md5_calculado: fila.md5 || '',
      md5_recibido: fila.md5Recibido || '',
      sha256: fila.sha256 || '',
      id_casino: fila.tipo === 'ae_masiva' && fila.id_plataforma ? '' : (fila.id_casino || ''),
      id_plataforma: fila.tipo === 'ae_masiva' ? (fila.id_plataforma || '') : '',
      id_moneda: C.TIPOS[fila.tipo].campos.includes('moneda') ? (fila.id_moneda || '') : '',
      fecha_produccion: fila.fecha || '',
      estado: res.ok ? 'ok' : 'error',
      http_status: res.http == null ? '' : res.http,
      // Sin datos personales: se enmascara cualquier número con forma de DNI
      mensaje: String(res.mensajeBitacora || res.mensaje || '').replace(/\b\d{7,9}\b/g, '[dni]').substring(0, 4000),
    };
    Object.keys(datos).forEach((k) => { if (datos[k] === '') delete datos[k]; });
    return $.ajax({
      type: 'POST', url: '/centralImportaciones/registrar', data: datos, global: false,
      headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') },
    }).fail((x) => console.warn('No se pudo registrar en la bitácora', x));
  };
})(window.CI);
