/*
 * Central de Importaciones — Seguimiento: qué hay importado por casino y día (tablas reales de cada
 * módulo, incluye lo subido desde las pestañas originales) + bitácora de lo subido por la central.
 */
window.CI = window.CI || {};

$(function () {
  'use strict';
  const CI = window.CI, C = CI.catalogo, D = window.CI_DATOS;
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const DIAS = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
  const monTxt = (id) => (id == C.ARS ? 'ARS' : id == C.USD ? 'USD' : '');
  const destinoTxt = (r) => {
    if (r.id_plataforma) { const p = D.plataformas.find((x) => x.id_plataforma == r.id_plataforma); return p ? p.nombre : 'plat. ' + r.id_plataforma; }
    if (r.id_casino) { const c = D.casinos.find((x) => x.id_casino == r.id_casino); return c ? c.nombre : r.id_casino; }
    return '';
  };

  let datos = null, mesCargado = null, tab = 'c' + (D.casinos[0] ? D.casinos[0].id_casino : 1), sucio = true;

  // Columnas de la grilla de un casino
  const COLS_CASINO = [
    { g: 'Máquinas', l: 'Cont. ARS', f: 'mtm_contador', m: 1 }, { g: 'Máquinas', l: 'Cont. USD', f: 'mtm_contador', m: 2 },
    { g: 'Máquinas', l: 'Prod. ARS', f: 'mtm_producido', m: 1 }, { g: 'Máquinas', l: 'Prod. USD', f: 'mtm_producido', m: 2 },
    { g: 'Máquinas', l: 'Benef. ARS', f: 'mtm_beneficio', m: 1 }, { g: 'Máquinas', l: 'Benef. USD', f: 'mtm_beneficio', m: 2 },
    { g: 'Mesas', l: 'Prod. ARS', f: 'mesas_producido', m: 1 }, { g: 'Mesas', l: 'Prod. USD', f: 'mesas_producido', m: 2 },
    { g: 'Mesas', l: 'Cierres ARS', f: 'mesas_cierres', m: 1 }, { g: 'Mesas', l: 'Cierres USD', f: 'mesas_cierres', m: 2 },
    { g: 'Otros', l: 'Bingo', f: 'bingo' }, { g: 'Otros', l: 'AE', f: 'ae_masiva' }, { g: 'Otros', l: 'Reg. DNI', f: 'registros_dni' },
  ];
  const conMoneda = (f) => ['mtm_contador', 'mtm_producido', 'mtm_beneficio', 'mesas_producido', 'mesas_cierres'].includes(f);

  // Índices: fuente|fecha|destino|moneda -> filas
  let idxModulo = {}, idxCentral = {};
  const k = (f, fecha, dest, m) => [f, fecha, dest, conMoneda(f) ? (m || '') : ''].join('|');
  function indexar() {
    idxModulo = {}; idxCentral = {};
    Object.keys(datos.fuentes).forEach((fuente) => {
      if (fuente === 'central') return;
      datos.fuentes[fuente].forEach((r) => {
        const dest = r.id_plataforma ? 'p' + r.id_plataforma : 'c' + r.id_casino;
        const key = k(fuente, r.fecha, dest, r.id_moneda);
        (idxModulo[key] = idxModulo[key] || []).push(r);
      });
    });
    datos.fuentes.central.forEach((r) => {
      const dest = r.id_plataforma ? 'p' + r.id_plataforma : 'c' + r.id_casino;
      const key = k(r.tipo, r.fecha, dest, r.id_moneda);
      (idxCentral[key] = idxCentral[key] || []).push(r);
    });
  }

  /* ---------- controles ---------- */
  $('#ciSegMes').val(D.hoy.substr(0, 7));
  function renderTabs() {
    const tabs = D.casinos.map((c) => ({ id: 'c' + c.id_casino, n: c.nombre })).concat([{ id: 'online', n: 'AE online (plataformas)' }]);
    $('#ciSegTabs').html(tabs.map((t) => `<button type="button" data-seg-tab="${t.id}" class="${t.id === tab ? 'active' : ''}">${esc(t.n)}</button>`).join(''));
  }
  $('#ciSegTabs').on('click', '[data-seg-tab]', function () { tab = $(this).data('seg-tab'); renderTabs(); renderGrilla(); });
  $('#ciSegMes').on('change', () => cargar(true));
  $('#ciSegRecargar').on('click', () => cargar(true));

  function cargar(forzar) {
    const mes = $('#ciSegMes').val() || D.hoy.substr(0, 7);
    if (!forzar && !sucio && mesCargado === mes) return renderGrilla();
    $('#ciSegGrilla').html('<div class="ci-vacio"><i class="fa fa-spinner fa-spin"></i> Cargando…</div>');
    $.ajax({ url: '/centralImportaciones/seguimiento', data: { mes }, dataType: 'json', global: false })
      .done((d) => { datos = d; mesCargado = mes; sucio = false; indexar(); renderGrilla(); })
      .fail((x) => $('#ciSegGrilla').html(`<div class="ci-vacio">No se pudo cargar el seguimiento (HTTP ${x.status}).</div>`));
  }

  /* ---------- grilla ---------- */
  function diasDelMes() {
    const out = [];
    const d = new Date(datos.desde + 'T00:00:00');
    while (d.toISOString().substr(0, 7) === datos.mes) {
      out.push(new Date(d));
      d.setDate(d.getDate() + 1);
    }
    return out;
  }
  const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

  function celda(fuente, fecha, dest, m) {
    const key = k(fuente, fecha, dest, m);
    const mod = idxModulo[key] || [], cen = idxCentral[key] || [];
    let txt = '<span class="no">·</span>';
    if (mod.length) {
      const val = mod.some((r) => +r.validado === 1 || +r.cerrado === 1);
      txt = fuente === 'ae_masiva' && mod.length > 1 ? `<span class="num">${mod.length}</span>`
        : `<span class="si ${val ? 'val' : ''}">✓${val ? '<sup>v</sup>' : ''}</span>`;
    }
    let pto = '';
    if (cen.length) pto = `<span class="pto ${cen[cen.length - 1].estado === 'error' ? 'err' : ''}"></span>`;
    return `<td data-key="${esc(key)}" title="${esc(fecha)}">${txt}${pto}</td>`;
  }

  function renderGrilla() {
    if (!datos) return;
    const dias = diasDelMes();
    let cols, dest;
    if (tab === 'online') {
      cols = D.plataformas.map((p) => ({ g: 'Carga masiva de AE por plataforma (día de carga)', l: p.nombre, f: 'ae_masiva', dest: 'p' + p.id_plataforma }));
    } else {
      cols = COLS_CASINO;
      dest = tab;
    }
    // Encabezado con grupos
    let gruposHtml = '<th rowspan="2">Día</th>', prev = null, span = 0;
    const cierraGrupo = () => { if (prev !== null) gruposHtml += `<th class="g" colspan="${span}">${esc(prev)}</th>`; };
    cols.forEach((c) => { if (c.g !== prev) { cierraGrupo(); prev = c.g; span = 0; } span++; });
    cierraGrupo();
    const subHtml = cols.map((c) => `<th>${esc(c.l)}</th>`).join('');

    const filas = dias.map((d) => {
      const f = iso(d), dow = d.getDay();
      const cls = (dow === 0 || dow === 6 ? 'finde ' : '') + (f > D.hoy ? 'futuro' : '');
      return `<tr class="${cls}"><td class="dia">${DIAS[dow]} ${String(d.getDate()).padStart(2, '0')}</td>` +
        cols.map((c) => celda(c.f, f, c.dest || dest, c.m)).join('') + '</tr>';
    }).join('');
    $('#ciSegGrilla').html(`<table class="ci-grilla"><thead><tr>${gruposHtml}</tr><tr>${subHtml}</tr></thead><tbody>${filas}</tbody></table>`);
  }

  // Detalle de una celda
  $('#ciSegGrilla').on('click', 'td[data-key]', function () {
    const key = $(this).data('key');
    const [fuente, fecha, dest, m] = key.split('|');
    const mod = idxModulo[key] || [], cen = idxCentral[key] || [];
    const def = C.TIPOS[fuente];
    const destTxt = dest[0] === 'p' ? destinoTxt({ id_plataforma: dest.substr(1) }) : destinoTxt({ id_casino: dest.substr(1) });
    let html = `<p><b>${esc(def ? def.etiqueta : fuente)}</b> · ${esc(destTxt)} · ${esc(fecha.split('-').reverse().join('/'))}${m ? ' · ' + monTxt(m) : ''}</p>`;
    if (mod.length) {
      html += '<p style="color:#15803d"><i class="fa fa-check"></i> Está importado en el sistema.</p><ul>' + mod.map((r) => {
        const partes = [];
        if (r.nombre) partes.push('archivo: ' + r.nombre);
        if (r.user_name) partes.push('usuario: ' + r.user_name);
        if (r.validado != null) partes.push(+r.validado === 1 ? 'validado' : 'sin validar');
        if (+r.cerrado === 1) partes.push('cerrado');
        if (r.nuevas != null) partes.push(`nuevas ${r.nuevas}, errores ${r.errores}`);
        return `<li>${esc(partes.join(' · ') || 'importado (el módulo no guarda el nombre del archivo)')}</li>`;
      }).join('') + '</ul>';
    } else {
      html += '<p style="color:#64748b">No hay importación en el sistema para esta celda.</p>';
    }
    if (cen.length) {
      // Bloques apilados (no tabla): los hashes son largos y el modal es angosto
      html += '<p style="margin-top:10px"><b>Subido por la central</b></p>' + cen.slice().reverse().map((r) => `
        <div class="ci-det-item">
          <div class="cab">
            <span class="ci-chip ${r.estado === 'ok' ? 'importado' : 'error'}">${r.estado === 'ok' ? 'OK' : 'Error'}</span>
            <span><i class="fa fa-clock-o"></i> ${esc(r.created_at)}</span>
            <span><i class="fa fa-user"></i> ${esc(r.user_name || '')}</span>
          </div>
          <div class="arch">${esc(r.nombre_archivo)}</div>
          <div class="ci-hash">MD5 calculado: ${esc(r.md5_calculado || '—')}</div>
          <div class="ci-hash">MD5 recibido: ${esc(r.md5_recibido || '—')}</div>
          ${r.mensaje ? `<div class="ci-msg ${r.estado === 'ok' ? '' : 'err'}" style="max-width:none">${esc(r.mensaje)}</div>` : ''}
        </div>`).join('');
    }
    if (def) html += `<p class="ci-sub" style="margin-top:8px">Pestaña original: <a href="${esc(def.pestania)}" target="_blank">${esc(def.pestania)}</a></p>`;
    CI.modal('Detalle', html, '<button class="ci-btn prim" data-dismiss="modal">Cerrar</button>');
  });

  /* ---------- bitácora ---------- */
  Object.keys(C.TIPOS).sort((a, b) => C.TIPOS[a].orden - C.TIPOS[b].orden).forEach((t) => {
    $('#ciBitTipo').append(`<option value="${t}">${esc(C.TIPOS[t].etiqueta)}</option>`);
  });
  let paginaBit = 1;
  function cargarBitacora(pagina) {
    paginaBit = pagina || 1;
    const filtros = {
      desde: $('#ciBitDesde').val(), hasta: $('#ciBitHasta').val(), tipo: $('#ciBitTipo').val(),
      estado: $('#ciBitEstado').val(), nombre: $('#ciBitNombre').val(), page: paginaBit, por_pagina: 25,
    };
    $.ajax({ type: 'POST', url: '/centralImportaciones/bitacora', data: filtros, dataType: 'json', global: false,
      headers: { 'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content') } })
      .done((p) => {
        $('#ciBitCuerpo').html(p.data.length ? p.data.map((r) => `<tr>
          <td style="white-space:nowrap">${esc(r.created_at)}</td><td>${esc(r.user_name)}</td>
          <td>${esc(C.TIPOS[r.tipo] ? C.TIPOS[r.tipo].corto : r.tipo)}</td>
          <td><div class="ci-nombre">${esc(r.nombre_archivo)}</div>${r.contenedor ? `<div class="ci-sub">${esc(r.contenedor)}</div>` : ''}</td>
          <td>${esc(destinoTxt(r))}</td><td>${esc(monTxt(r.id_moneda))}</td>
          <td style="white-space:nowrap">${esc(r.fecha_produccion ? r.fecha_produccion.split('-').reverse().join('/') : '')}</td>
          <td class="ci-hash" title="SHA-256: ${esc(r.sha256 || '')}">${esc(r.md5_calculado || '')}<br>${esc(r.md5_recibido || '')}</td>
          <td><span class="ci-chip ${r.estado === 'ok' ? 'importado' : 'error'}">${r.estado === 'ok' ? 'OK' : 'Error'}</span>
              <div class="ci-msg">${esc(r.mensaje || '')}</div></td></tr>`).join('')
          : '<tr><td colspan="9" class="ci-vacio">Sin registros.</td></tr>');
        $('#ciBitPag').html(`${p.total} registro(s) · página ${p.current_page} de ${Math.max(1, p.last_page)}
          <button class="ci-btn xs" data-pag="${p.current_page - 1}" ${p.current_page <= 1 ? 'disabled' : ''}>‹</button>
          <button class="ci-btn xs" data-pag="${p.current_page + 1}" ${p.current_page >= p.last_page ? 'disabled' : ''}>›</button>`);
      })
      .fail((x) => $('#ciBitCuerpo').html(`<tr><td colspan="9" class="ci-vacio">No se pudo cargar la bitácora (HTTP ${x.status}).</td></tr>`));
  }
  $('#ciBitBuscar').on('click', () => cargarBitacora(1));
  $('#ciBitNombre').on('keydown', (e) => { if (e.key === 'Enter') cargarBitacora(1); });
  $('#ciBitPag').on('click', '[data-pag]', function () { cargarBitacora(+$(this).data('pag')); });

  CI.seguimiento = {
    mostrar() { renderTabs(); cargar(false); cargarBitacora(paginaBit); },
    invalidar() { sucio = true; },
  };
});
