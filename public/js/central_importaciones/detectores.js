/*
 * Central de Importaciones — detección de tipo/casino/moneda/fecha de cada archivo.
 *
 * Orden: 1) nombre según el Estándar común  2) contenido (parsers portados de las pestañas
 * originales, sin tocarlas)  3) nombres viejos conocidos  4) manual.
 * Si nombre y contenido se contradicen, NO se elige: la fila queda para resolver a mano.
 *
 * Fuentes portadas:
 *  - MTM: public/js/seccionImportaciones.js (procesarDatosContador/Producidos/Beneficios)
 *  - Mesas: headers de Mesas\Importaciones\ImportadorController@importarDiario / importarCierres
 *  - Bingo: Bingo\ImportacionController@fechaArchivo / guardarImportacion
 *  - AE: Autoexclusion\AutoexclusionController@importarMasivo (alias de columnas)
 *  - Registros DNI: RegistrosDNIController@importar (header fecha_nac;mayor_edad;edad;timestamp)
 *  - Maestro MTM: LectorCSVController::reconocerColumnas
 */
window.CI = window.CI || {};

(function (CI) {
  'use strict';
  const C = CI.catalogo;
  const KB64 = 64 * 1024;

  /* ---------- lectura ---------- */
  async function decodificar(blob) {
    const ab = await blob.arrayBuffer();
    const utf = new TextDecoder('utf-8').decode(ab);
    // Si hay caracteres inválidos en UTF-8 lo más probable es Windows-1252 (headers con N°, ñ, tildes)
    return utf.indexOf('\uFFFD') >= 0 ? new TextDecoder('windows-1252').decode(ab) : utf;
  }

  // cabeza = primeros 64KB, cola = últimos 64KB (texto). Para planillas, la primera hoja como CSV.
  async function leerMuestra(blob, ext) {
    if (['xlsx', 'xls', 'ods'].includes(ext)) {
      if (typeof XLSX === 'undefined' || blob.size > 20 * 1024 * 1024) return { cabeza: '', cola: '', planilla: true };
      try {
        const wb = XLSX.read(await blob.arrayBuffer(), { type: 'array', sheetRows: 40 });
        const csv = XLSX.utils.sheet_to_csv(wb.Sheets[wb.SheetNames[0]], { FS: ';' });
        return { cabeza: csv, cola: csv, planilla: true };
      } catch (e) {
        return { cabeza: '', cola: '', planilla: true };
      }
    }
    if (blob.size <= 2 * KB64) {
      const t = await decodificar(blob);
      return { cabeza: t, cola: t, planilla: false };
    }
    const cabeza = await decodificar(blob.slice(0, KB64));
    let cola = await decodificar(blob.slice(blob.size - KB64));
    cola = cola.substring(cola.indexOf('\n') + 1); // primera línea de la cola puede venir cortada
    return { cabeza, cola, planilla: false };
  }

  const lineas = (t) => t.replace(/\r\n?/g, '\n').split('\n');
  const noVacias = (t) => lineas(t).filter((l) => l.trim().length > 0);
  const limpiarHeader = (l) => l.replace(/^\uFEFF/, '').split(/[;,]/).map((c) => c.trim().replace(/^"|"$/g, '').toLowerCase());
  const esDMY = (s) => /^\d{1,2}\/\d{1,2}\/\d{4}/.test((s || '').trim());
  const dmyAIso = (s) => { const p = s.trim().substring(0, 10).split('/'); return C.utils.fdmy(p[0], p[1], p[2]); };

  /* ---------- endpoints existentes de MTM para resolver casino/moneda por nro_admin ---------- */
  const cacheAjax = {};
  function getJSON(url) {
    if (!cacheAjax[url]) {
      cacheAjax[url] = new Promise((res) => {
        $.ajax({ url, global: false, dataType: 'json', timeout: 30000, success: (d) => res(d), error: () => res(null) }); // nunca deja la fila en "Detectando…"
      });
    }
    return cacheAjax[url];
  }
  async function monedaDe(id_casino, nro_admin) {
    const m = await getJSON(`/importaciones/getMoneda/${id_casino}/${encodeURIComponent(nro_admin)}`);
    return m && m.id_tipo_moneda ? +m.id_tipo_moneda : null;
  }
  async function casinosDe(nro_admin) {
    const c = await getJSON(`/importaciones/getCasinos/${encodeURIComponent(nro_admin)}`);
    return c ? Object.values(c).map((x) => +x) : [];
  }

  /* ---------- 1) Estándar común ---------- */
  function porEstandar(nombre) {
    const m = nombre.match(C.REGEX_ESTANDAR);
    if (!m) return null;
    const op = m[1].toUpperCase(), ambito = m[2].toUpperCase(), fam = m[3].toUpperCase(), tipo = m[4].toUpperCase();
    const periodo = m[5], moneda = m[6] ? m[6].toUpperCase() : null;
    const r = { fuente: 'estándar', avisos: [] };

    if (tipo === 'PAQUETE') return { ...r, no: 'no_reconocido' };
    if (ambito === 'ONLINE' && fam !== 'AE') return { ...r, no: 'online' };
    if (fam === 'JOL' || fam === 'AADD' || fam === 'AUDITORIA') return { ...r, no: 'online' };

    const dest = C.ESTANDAR_FISICO[fam + '_' + tipo];
    if (!dest) return { ...r, avisos: ['Tipo del estándar no contemplado: ' + fam + '_' + tipo] };
    if (typeof dest === 'object') return { ...r, no: dest.no };
    r.tipo = dest;

    if (C.CASINOS[op]) r.id_casino = C.CASINOS[op];
    else if (dest === 'ae_masiva' && C.PLATAFORMAS_AE[op]) r.id_plataforma = C.PLATAFORMAS_AE[op];
    if (moneda) r.id_moneda = C.MONEDAS[moneda];

    if (/--/.test(periodo)) {               // intervalo desde--hasta: se toma el fin (fecha de corte)
      r.fecha = periodo.split('--')[1];
      r.avisos.push('Período ' + periodo + ' (se toma la fecha final)');
    } else if (periodo.length === 7) {      // AAAA-MM
      r.fecha = periodo + '-01';
    } else {
      r.fecha = periodo;
    }
    return r;
  }

  /* ---------- 3) Nombres viejos ---------- */
  function porLegado(nombre) {
    for (const regla of C.LEGADO) {
      const m = nombre.match(regla.re);
      if (m) return { fuente: 'nombre', avisos: [], ...regla.f(m) };
    }
    return null;
  }
  function monedaPorNombre(nombre) {
    for (const r of C.MONEDA_EN_NOMBRE) if (r.re.test(nombre)) return r.id;
    return null;
  }

  /* ---------- 2) Contenido ---------- */
  async function porContenido(muestra) {
    const cab = muestra.cabeza;
    if (!cab) return null;
    const ls = lineas(cab);
    const h = limpiarHeader(ls[0] || '');
    const r = { fuente: 'contenido', avisos: [] };

    // Mesas producido (ImportadorController@importarDiario)
    if (h[0] === 'juego' && /mesa/.test(h[1] || '') && h.includes('drop')) return { ...r, tipo: 'mesas_producido', id_casino: 3 };
    if (h[0] === 'mesa' && /^nro/.test(h[1] || '') && h.includes('billetes_drop')) {
      return { ...r, tipo: 'mesas_producido' }; // CME vs CSF no figura en el contenido
    }
    // Mesas cierres
    if (h[0] === 'nro_admin' && h[1] === 'cod_juego') return { ...r, tipo: 'mesas_cierres' };
    // Registros DNI
    if (h.includes('fecha_nac') && h.includes('mayor_edad')) return { ...r, tipo: 'registros_dni' };
    // Autoexclusión (alias de AutoexclusionController@importarMasivo)
    if (h.some((c) => ['nro_dni', 'dni', 'documento'].includes(c)) && h.some((c) => /^fecha_ae/.test(c) || c === 'estado' || c === 'apellido')) {
      r.tipo = 'ae_masiva';
      if (h.some((c) => /a.os_adicionales/.test(c)) || h.includes('alcance_interjurisdiccional')) {
        r.avisos.push('Formato AE físico (RVE 494)');
      }
      return r;
    }
    // Maestro de máquinas (LectorCSVController::reconocerColumnas): solo sugiere el tipo, casino siempre manual
    const hLimpio = h.map((c) => c.toUpperCase().replace(/[^A-Z%]/g, ''));
    const sinAdmin = ['NINT', 'NINTERNO', 'NADMIN', 'NROADMIN', 'ADMIN', 'ADM', 'NROADM'];
    if (hLimpio.some((c) => sinAdmin.includes(c)) && hLimpio.some((c) => ['MARCA', 'MODELO', 'ISLA', 'NROSERIE', 'SERIE', 'MARCAMODELO'].includes(c))) {
      return { ...r, tipo: 'maquinas_masiva', avisos: ['Maestro de máquinas: elegir el casino a mano'] };
    }

    if (muestra.planilla) return null;

    // ---- MTM (seccionImportaciones.js) ----
    // Producido CME/CSF: línea 2 con 32 columnas, col0 = casino, col2 = yyyymmdd
    const c2 = (ls[2] || '').split(';');
    if (c2.length === 32 && (c2[0] === '1' || c2[0] === '2')) {
      r.tipo = 'mtm_producido';
      r.id_casino = +c2[0];
      r.fecha = C.utils.f8(c2[2]);
      const aux = (ls[0] || '').split(';')[1] || '';
      const nro_admin = aux.substring(2);
      if (nro_admin) { r.id_moneda = await monedaDe(r.id_casino, nro_admin); r.maquinaMoneda = nro_admin; }
      r.avisos.push('Este archivo también carga el beneficio del día (fila CTR)');
      return r;
    }
    // Producido Rosario: línea 2 con 4 columnas, fecha dd/mm/yyyy en col0, nro_admin en línea 6
    if (c2.length === 4 && esDMY(c2[0])) {
      r.tipo = 'mtm_producido';
      r.id_casino = 3;
      r.fecha = dmyAIso(c2[0]);
      const aux = (ls[6] || '').split(';')[1] || '';
      const nro_admin = aux.substring(0, aux.length - 2);
      if (nro_admin) { r.id_moneda = await monedaDe(3, nro_admin); r.maquinaMoneda = nro_admin; }
      return r;
    }
    // Contadores: 16 columnas = Rosario (fecha manual), 18 = CME/CSF (fecha en última col de línea 1)
    const c0 = (ls[0] || '').split(';');
    if (c0.length === 16) {
      r.tipo = 'mtm_contador';
      r.id_casino = 3;
      const nro_admin = ((ls[2] || '').split(';')[1] || '').slice(0, 4);
      if (nro_admin) { r.id_moneda = await monedaDe(3, nro_admin); r.maquinaMoneda = nro_admin; }
      r.sinFecha = true; // el archivo de Rosario no trae la fecha (hoy también es manual)
      return r;
    }
    if (c0.length === 18) {
      r.tipo = 'mtm_contador';
      const c1 = (ls[1] || '').split(';');
      if (c1.length >= 18) {
        const ymd = c1[c1.length - 1].trim().split('/');
        if (ymd.length === 3) r.fecha = ymd.join('-');
        const nro_admin = c1[3];
        const casinos = (await casinosDe(nro_admin)).filter((c) => c !== 3);
        if (casinos.length === 1) {
          r.id_casino = casinos[0];
          r.id_moneda = await monedaDe(casinos[0], nro_admin);
          r.maquinaMoneda = nro_admin;
        } else if (!casinos.length) {
          r.maquinaFueraMaestro = nro_admin; // el aviso se arma al final, con lo que siga faltando
        } else if (casinos.length > 1) {
          r.avisos.push('La máquina ' + nro_admin + ' existe en CME y CSF: elegir el casino');
        }
      }
      return r;
    }
    // Beneficios CME/CSF: filas CTR "NNN_yyyymmdd..." (14 columnas) — puede ser el generado mensual
    const cola = noVacias(muestra.cola);
    const ult = (cola[cola.length - 1] || '').split(';');
    if (ult.length === 14 && /^\d+_\d{8}/.test(ult[1])) {
      const p = ult[1].split('_');
      r.tipo = 'mtm_beneficio';
      r.id_casino = parseInt(p[0], 10);
      r.fecha = C.utils.f8(p[1]); // fecha de corte: último día del archivo
      return r;
    }
    // Beneficio Rosario: la fila length-6 tiene 8 columnas con fecha dd/mm/yyyy
    if (cola.length > 8) {
      const f = (cola[cola.length - 6] || '').split(';');
      if (f.length === 8 && esDMY(f[0])) {
        r.tipo = 'mtm_beneficio';
        r.id_casino = 3;
        r.fecha = dmyAIso(f[0]); // fecha de corte del acumulado (última fila antes de Total)
        return r;
      }
    }
    // Bingo: primera fila, última columna = fecha dd/mm/yyyy. 20 columnas = CME/CSF, 19 = Rosario
    const b0 = (ls[0] || '').split(';').map((s) => s.trim());
    if ((b0.length === 19 || b0.length === 20) && esDMY(b0[b0.length - 1])) {
      r.tipo = 'bingo';
      r.fecha = dmyAIso(b0[b0.length - 1]);
      if (b0.length === 19) r.id_casino = 3;
      return r;
    }
    return null;
  }

  /* ---------- 4) Carpeta (al soltar/elegir una carpeta entera) ---------- */
  const sinTildes = (t) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  // ruta relativa ("importaciones contadores mtm/csf/usd") -> {tipo?, id_casino?, id_moneda?}
  // Si la ruta nombra dos casinos o dos monedas distintas, ese dato se ignora.
  function porRuta(ruta) {
    if (!ruta) return null;
    const P = C.RUTA_PISTAS;
    const palabras = new Set();
    sinTildes(ruta).split('/').forEach((seg) => {
      seg.split(/[^a-z0-9]+/).filter(Boolean).forEach((w) => palabras.add(w));
      palabras.add(seg.replace(/[^a-z0-9]/g, '')); // "santa fe" -> "santafe", "registros dni" -> "registrosdni"
    });
    const unico = (mapa) => {
      const vals = new Set([...palabras].filter((w) => mapa[w] != null).map((w) => mapa[w]));
      return vals.size === 1 ? [...vals][0] : null;
    };
    const hay = (grupo) => P.tipo[grupo].some((w) => palabras.has(w));
    let tipo = null;
    if (hay('mesas') && hay('cierre')) tipo = 'mesas_cierres';
    else if (hay('mesas') && hay('producido')) tipo = 'mesas_producido';
    else if (hay('contador')) tipo = 'mtm_contador';
    else if (hay('bingo')) tipo = 'bingo';
    else if (hay('ae')) tipo = 'ae_masiva';
    else if (hay('dni')) tipo = 'registros_dni';
    else if (hay('beneficio') && !hay('producido')) tipo = 'mtm_beneficio';
    else if (hay('producido') && !hay('beneficio') && !hay('mesas')) tipo = 'mtm_producido';
    const r = { tipo, id_casino: unico(P.casino), id_moneda: unico(P.moneda) };
    return (r.tipo || r.id_casino || r.id_moneda) ? r : null;
  }

  /* ---------- combinación ---------- */
  const CAMPOS = ['tipo', 'id_casino', 'id_plataforma', 'id_moneda', 'fecha'];

  // Fecha "suelta" en un nombre de archivo: dd-mm-yyyy, yyyy-mm-dd (también con _ o .) o yyyymmdd. Solo fechas válidas.
  function fechaSueltaEnNombre(nombre) {
    const ok = (y, m, d) => {
      const dt = new Date(Date.UTC(+y, +m - 1, +d));
      return +y >= 2000 && +y <= 2099 && dt.getUTCMonth() === +m - 1 && dt.getUTCDate() === +d
        ? `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}` : null;
    };
    let m;
    if ((m = nombre.match(/(?:^|\D)(\d{4})[-_.](\d{1,2})[-_.](\d{1,2})(?!\d)/))) return ok(m[1], m[2], m[3]);
    if ((m = nombre.match(/(?:^|\D)(\d{1,2})[-_.](\d{1,2})[-_.](\d{4})(?!\d)/))) return ok(m[3], m[2], m[1]);
    if ((m = nombre.match(/(?:^|\D)(20\d{2})(\d{2})(\d{2})(?!\d)/))) return ok(m[1], m[2], m[3]);
    return null;
  }

  // archivo: {nombre, blob}. Devuelve {tipo, id_casino, id_plataforma, id_moneda, fecha, no, avisos[], muestra}
  CI.detectar = async function (archivo) {
    const nombre = archivo.nombre;
    const ext = (nombre.split('.').pop() || '').toLowerCase();
    const out = { tipo: null, id_casino: null, id_plataforma: null, id_moneda: null, fecha: null, no: null, avisos: [], muestra: null,
      fechaNombre: null, fechaContenido: null }; // si difieren: la fecha del nombre no coincide con la del contenido

    if (C.EXT_NO_IMPORTABLE[ext]) { out.no = C.EXT_NO_IMPORTABLE[ext]; return out; }
    if (/ReporteLoteria/i.test(nombre)) { out.no = 'conserva'; return out; }

    const est = porEstandar(nombre);
    if (est && est.no) { out.no = est.no; return out; }
    const leg = est ? null : porLegado(nombre);
    if (leg && leg.no) { out.no = leg.no; return out; }
    const porNombre = est || leg;

    const muestra = await leerMuestra(archivo.blob, ext);
    out.muestra = muestra;
    let cont = null;
    try { cont = await porContenido(muestra); } catch (e) { out.avisos.push('No se pudo leer el contenido: ' + e.message); }

    // Primero lo del nombre (estándar o viejo), después completa el contenido
    for (const fuente of [porNombre, cont]) {
      if (!fuente) continue;
      for (const k of CAMPOS) if (out[k] == null && fuente[k] != null) out[k] = fuente[k];
      out.avisos.push(...(fuente.avisos || []));
    }
    // Validación cruzada nombre vs contenido: si se contradicen, no se elige
    let choqueMoneda = false;
    if (porNombre && cont) {
      const choques = [];
      if (porNombre.tipo && cont.tipo && porNombre.tipo !== cont.tipo) {
        choques.push(`tipo (nombre: ${C.TIPOS[porNombre.tipo].corto}, contenido: ${C.TIPOS[cont.tipo].corto})`);
        out.tipo = null;
      }
      if (porNombre.id_casino && cont.id_casino && porNombre.id_casino !== cont.id_casino) {
        choques.push('casino'); out.id_casino = null;
      }
      if (porNombre.id_moneda && cont.id_moneda && porNombre.id_moneda !== cont.id_moneda) {
        const mon = (id) => (id == C.ARS ? 'ARS' : 'USD');
        choques.push(`moneda (nombre: ${mon(porNombre.id_moneda)}, contenido: ${mon(cont.id_moneda)}` +
          (cont.maquinaMoneda ? ` según la máquina ${cont.maquinaMoneda} del maestro` : '') + ')');
        out.id_moneda = null; choqueMoneda = true;
      }
      if (porNombre.fecha && cont.fecha && porNombre.fecha !== cont.fecha) {
        out.fechaNombre = porNombre.fecha; out.fechaContenido = cont.fecha;
        // Bingo: el servidor siempre usa la fecha del contenido (la elegida no se envía), así que se muestra
        // esa y la bandeja lo marca como peligro y pide confirmación. El resto: se elige a mano.
        if (out.tipo === 'bingo') out.fecha = cont.fecha;
        else { choques.push(`fecha (nombre: ${porNombre.fecha}, contenido: ${cont.fecha})`); out.fecha = null; }
      }
      if (choques.length) out.avisos.unshift('Nombre y contenido no coinciden en: ' + choques.join(', ') + '. Elegir a mano.');
    }
    // Respaldo: el nombre no está en el catálogo (o no trae fecha reconocida) pero tiene una fecha suelta
    // que no coincide con la del contenido. Se queda la del contenido; la bandeja lo marca como peligro.
    if (!(porNombre && porNombre.fecha) && cont && cont.fecha) {
      const fn = fechaSueltaEnNombre(nombre);
      if (fn && fn !== cont.fecha) { out.fechaNombre = fn; out.fechaContenido = cont.fecha; }
    }
    // Carpeta: solo completa lo que falta; si contradice a nombre/contenido, no se elige (se avisa)
    const rut = porRuta(archivo.ruta);
    if (rut) {
      const mon = (id) => (id == C.ARS ? 'ARS' : 'USD');
      const txt = {
        tipo: (v) => C.TIPOS[v].corto,
        id_casino: (v) => { const c = (window.CI_DATOS && CI_DATOS.casinos || []).find((x) => x.id_casino == v); return c ? c.nombre : 'casino ' + v; },
        id_moneda: mon,
      };
      const completados = [], choquesCarpeta = [];
      for (const k of ['tipo', 'id_casino', 'id_moneda']) {
        if (rut[k] == null) continue;
        if (k === 'id_casino' && out.id_plataforma) continue; // AE de una plataforma online: la carpeta no le asigna casino
        const delArchivo = (porNombre && porNombre[k] != null) ? porNombre[k] : (cont && cont[k] != null ? cont[k] : null);
        // El tipo de la carpeta es la pista más gruesa (ej. "producido mesas de paño" trae también los CIERRE):
        // si el archivo ya define el tipo por nombre/contenido, manda el archivo y no se marca contradicción.
        if (k === 'tipo' && delArchivo != null) continue;
        if (delArchivo != null && delArchivo !== rut[k]) {
          let d = `la carpeta dice ${txt[k](rut[k])} y el archivo ${txt[k](delArchivo)}`;
          if (k === 'id_moneda' && cont && cont.maquinaMoneda && cont.id_moneda === delArchivo) d += ` (según la máquina ${cont.maquinaMoneda} del maestro)`;
          choquesCarpeta.push(d);
          out[k] = null;
          if (k === 'id_moneda') choqueMoneda = true;
        } else if (out[k] == null && delArchivo == null) {
          out[k] = rut[k];
          completados.push(txt[k](rut[k]));
        }
      }
      if (choquesCarpeta.length) out.avisos.unshift('Carpeta y archivo no coinciden: ' + choquesCarpeta.join('; ') + '. Elegir a mano.');
      if (completados.length) out.avisos.push('Completado por la carpeta: ' + completados.join(', '));
    }
    if (cont && cont.sinFecha && !out.fecha) out.avisos.push('Contador Rosario: el archivo no trae la fecha, elegirla a mano');
    if (cont && cont.maquinaFueraMaestro) {
      const faltan = [!out.id_casino && 'casino', !out.id_moneda && 'moneda'].filter(Boolean);
      if (faltan.length) out.avisos.push('La máquina ' + cont.maquinaFueraMaestro + ' no está en el maestro: elegir ' + faltan.join(' y '));
    }
    // Pista de moneda por palabras del nombre, solo si no hubo contradicción (si la hubo, se elige a mano)
    if (out.id_moneda == null && !choqueMoneda && out.tipo && C.TIPOS[out.tipo].campos.includes('moneda')) {
      out.id_moneda = monedaPorNombre(nombre);
    }
    if (!out.tipo && !porNombre && !cont && !rut) {
      if (['csv', 'txt', 'xlsx', 'xls', 'ods'].includes(ext)) out.avisos.push('No se reconoció: elegir el tipo a mano');
      else out.no = 'no_reconocido';
    }
    return out;
  };

  CI.leerTextoCompleto = decodificar;
})(window.CI);
