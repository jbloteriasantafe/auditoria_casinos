/*
 * Central de Importaciones — Bandeja.
 * Se sueltan archivos (sueltos o en ZIP), se emparejan con sus .md5, se detecta a dónde va cada uno,
 * el usuario completa lo que falte y se importan (de a uno, en serie) contra el endpoint original.
 */
window.CI = window.CI || {};

$(function () {
  'use strict';
  const CI = window.CI, C = CI.catalogo, D = window.CI_DATOS;
  const TIPOS = C.TIPOS;
  // Título del recuadro verde del encabezado (igual que el resto de las pantallas)
  $('.tituloSeccionPantalla').text('Importador Central');

  const filas = [];   // archivos importables (o no) de la bandeja
  const hashes = [];  // archivos .md5 / .txt con un hash
  let secuencia = 1;
  let cola = null;    // {pendientes:[], total, hechas, cancelada}
  // Las importaciones de a una también van en serie: contadores/producidos/mesas usan LOAD DATA sobre
  // tablas temporales compartidas y dos envíos simultáneos podrían pisarse.
  let cadena = Promise.resolve();
  let enCadena = 0;

  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const tamTxt = (b) => (b < 1024 ? b + ' B' : b < 1048576 ? (b / 1024).toFixed(0) + ' KB' : (b / 1048576).toFixed(1) + ' MB');
  const casinoNombre = (id) => { const c = D.casinos.find((x) => x.id_casino == id); return c ? c.nombre : id; };
  const platNombre = (id) => { const p = D.plataformas.find((x) => x.id_plataforma == id); return p ? p.nombre : id; };
  const monedaTxt = (id) => (id == C.ARS ? 'ARS' : id == C.USD ? 'USD' : '');
  const extDe = (n) => (n.includes('.') ? n.split('.').pop().toLowerCase() : '');
  const sinExt = (n) => (n.includes('.') ? n.substring(0, n.lastIndexOf('.')) : n);

  /* ===================== ingreso ===================== */
  const $drop = $('#ciDrop'), $input = $('#ciInput');
  const $inputCarpeta = $('#ciInputCarpeta');
  $drop.on('click', (e) => { if (!$(e.target).closest('#ciElegirCarpeta').length) $input.click(); });
  $('#ciElegirCarpeta').on('click', (e) => { e.stopPropagation(); $inputCarpeta.click(); });
  $input.on('change', function () { agregar(Array.from(this.files)); this.value = ''; });
  // <input webkitdirectory>: cada archivo trae su ruta relativa ("prueba/bingo/csf/092926.csv")
  $inputCarpeta.on('change', function () {
    agregar(Array.from(this.files).map((f) => ({ file: f, ruta: (f.webkitRelativePath || '').split('/').slice(0, -1).join('/') })));
    this.value = '';
  });
  // Se puede soltar en CUALQUIER parte de la pantalla de la bandeja (no solo en el recuadro):
  // si no, al errarle por poco el navegador abre el archivo o no hace nada.
  const enBandeja = () => $('[data-ci-panel="bandeja"]').is(':visible');
  $(document).on('dragover dragenter', (e) => { if (!enBandeja()) return; e.preventDefault(); $drop.addClass('over'); });
  $(document).on('dragleave dragend', (e) => { if (!e.originalEvent.relatedTarget) $drop.removeClass('over'); });
  $(document).on('drop', (e) => {
    if (!enBandeja()) return;
    e.preventDefault();
    $drop.removeClass('over');
    recibirSoltado(e.originalEvent.dataTransfer);
  });

  // Todo lo que hay en dataTransfer se lee SINCRÓNICAMENTE (después de un await el navegador lo vacía):
  // carpetas -> se recorren; archivos -> getAsFile(); enlaces (adjuntos arrastrados desde un webmail) -> se intentan bajar.
  async function recibirSoltado(dt) {
    const carpetas = [], archivos = [], enlaces = [];
    const tipos = Array.from(dt.types || []);
    Array.from(dt.items || []).forEach((it) => {
      const en = it.webkitGetAsEntry ? it.webkitGetAsEntry() : null;
      if (en && en.isDirectory) carpetas.push(en);
      else if (it.kind === 'file') { const f = it.getAsFile(); if (f) archivos.push(f); }
    });
    if (!archivos.length && !carpetas.length) archivos.push(...Array.from(dt.files || []));
    if (!archivos.length && !carpetas.length) {
      // Chrome: "DownloadURL" = "mime:nombre:url"; resto: text/uri-list
      const dl = dt.getData('DownloadURL');
      if (dl) { const m = dl.match(/^[^:]*:([^:]*):(.+)$/); if (m) enlaces.push({ nombre: m[1], url: m[2] }); }
      (dt.getData('text/uri-list') || '').split(/\r?\n/).map((u) => u.trim()).filter((u) => u && !u.startsWith('#')).forEach((u) => {
        if (!enlaces.some((x) => x.url === u)) enlaces.push({ nombre: decodeURIComponent(u.split('?')[0].split('/').pop() || 'adjunto'), url: u });
      });
    }
    const lista = archivos.map((f) => ({ file: f, ruta: '' }));
    if (carpetas.length) lista.push(...await leerEntradas(carpetas));
    // Thunderbird (Linux) solo arma el archivo cuando se arrastra UN adjunto; con varios llegan referencias
    // (file://, imap://, mailbox://) que la página no puede leer. Se avisa que vayan de a uno.
    if (enlaces.length && enlaces.every((l) => /^(file|imap|mailbox|news|snews):/i.test(l.url))) {
      avisoSoltado(`Llegaron ${enlaces.length} adjuntos juntos y el mail no entrega los archivos cuando se arrastran varios a la vez.`,
        'Arrastralos <b>de a uno</b>: cada uno se suma a la bandeja y los .md5 se emparejan solos con su archivo.');
      if (lista.length) agregar(lista);
      return;
    }
    if (enlaces.length) {
      const fallidos = [];
      for (const l of enlaces) {
        try {
          const r = await fetch(l.url, { credentials: 'include' });
          if (!r.ok) throw new Error('HTTP ' + r.status);
          lista.push({ file: new File([await r.blob()], l.nombre), ruta: '' });
        } catch (err) { fallidos.push(l.nombre + ' (enlace ' + l.url.split(':')[0] + ')'); }
      }
      if (fallidos.length) avisoSoltado('Llegó un enlace y no el archivo, y no se pudo bajar (' + fallidos.join(', ') + ').');
    }
    if (lista.length) agregar(lista);
    else if (!enlaces.length && tipos.some((t) => /x-moz/i.test(t))) {
      avisoSoltado('El mail no entregó los archivos (pasa cuando se arrastran varios adjuntos a la vez).',
        'Arrastralos <b>de a uno</b>: cada uno se suma a la bandeja y los .md5 se emparejan solos con su archivo.');
    } else if (!enlaces.length) avisoSoltado('No llegó ningún archivo (se recibió: ' + (tipos.join(', ') || 'nada') + ').');
  }

  function avisoSoltado(motivo, comoSeguirHtml) {
    modal('No se pudieron agregar los archivos',
      `<p>${esc(motivo)}</p><p>${comoSeguirHtml || 'Guardá los adjuntos en una carpeta (o usá "descargar todos" del mail, que baja un ZIP) y arrastrá esos archivos, la carpeta o el ZIP. También podés usar los botones para elegirlos.'}</p>`,
      '<button class="ci-btn prim" data-dismiss="modal">Aceptar</button>');
  }

  // Recorre carpetas soltadas (FileSystemEntry) de forma recursiva -> [{file, ruta}]
  async function leerEntradas(entradas, ruta) {
    const out = [];
    for (const en of entradas) {
      if (en.isFile) {
        const file = await new Promise((res, rej) => en.file(res, rej));
        out.push({ file, ruta: ruta || '' });
      } else if (en.isDirectory) {
        const lector = en.createReader();
        let hijos = [], lote;
        do { // readEntries devuelve de a ~100: hay que llamarlo hasta que venga vacío
          lote = await new Promise((res, rej) => lector.readEntries(res, rej));
          hijos = hijos.concat(lote);
        } while (lote.length);
        out.push(...await leerEntradas(hijos, ruta ? ruta + '/' + en.name : en.name));
      }
    }
    return out;
  }

  // archivos: File[] (sueltos) o [{file, ruta}] (de una carpeta)
  async function agregar(archivos) {
    for (const a of archivos) {
      const f = a.file || a;
      // Copia en memoria: Firefox guarda solo una REFERENCIA al archivo en disco y lo lee recién al enviarlo.
      // Si para entonces el archivo ya no está (temporal de Thunderbird) o cambió, el envío falla como
      // "error de red" sin llegar al servidor. Con la copia, el envío no depende más del disco.
      let copia;
      try {
        copia = new File([await f.arrayBuffer()], f.name, { type: f.type || '' });
      } catch (e) {
        console.warn('[Central] no se pudo leer', f.name, e);
        nuevaFila(f.name, new Blob([]), null, { no: 'no_reconocido',
          avisos: ['No se pudo leer el archivo (¿se movió, se borró o era un temporal del mail?). Volvé a agregarlo.'] }, { ruta: a.ruta || '' });
        continue;
      }
      await agregarUno(f.name, copia, null, a.ruta || '');
    }
    emparejar();
    render();
  }

  async function agregarUno(nombre, blob, contenedor, ruta) {
    const ext = extDe(nombre);
    if (ext === 'zip') {
      try {
        const internos = await CI.zip.leer(blob);
        for (const a of internos) {
          // Lo que sale de un ZIP hereda la carpeta del ZIP más su carpeta interna
          const rutaInterna = (a.ruta || '').split('/').slice(0, -1).join('/');
          await agregarUno(a.nombre, a.blob, contenedor ? contenedor + ' › ' + nombre : nombre, [ruta, rutaInterna].filter(Boolean).join('/'));
        }
      } catch (e) {
        nuevaFila(nombre, blob, contenedor, { no: 'no_reconocido', avisos: ['No se pudo abrir el ZIP: ' + e.message] }, { ruta });
      }
      return;
    }
    // ¿Es un archivo de hash? (.md5 siempre; .txt solo si es chico y contiene solo un hash)
    if (ext === 'md5' || (ext === 'txt' && blob.size < 400)) {
      const texto = (await blob.text()).trim();
      const h = interpretarHash(texto);
      if (h || ext === 'md5') {
        hashes.push(Object.assign({ id: secuencia++, nombre, contenedor, ruta: ruta || '', hash: null, nombreReferido: null, aviso: null, asignadoA: null, ignorado: false }, h || {}));
        return;
      }
    }
    nuevaFila(nombre, blob, contenedor, null, { ruta: ruta || '' });
  }

  // Contenido de un .md5/.txt recibido -> {hash, nombreReferido, aviso} o null.
  //  - "hash" o "hash  nombre" (formato md5sum)
  //  - 64 hex = el mismo MD5 dos veces pegado (así llegan los CIERRE de Mesas CME) -> se toma uno
  //  - 64 hex distintos = SHA-256 (se compara contra el SHA-256 calculado)
  function interpretarHash(texto) {
    let m = texto.match(/^([0-9a-fA-F]{64})(?:\s+\*?(.+))?$/);
    if (m) {
      const h = m[1].toLowerCase();
      if (h.substr(0, 32) === h.substr(32)) return { hash: h.substr(0, 32), nombreReferido: m[2] ? m[2].trim() : null, aviso: 'el .md5 trae el MD5 repetido dos veces' };
      return { hash: h, nombreReferido: m[2] ? m[2].trim() : null, aviso: 'hash de 64 caracteres: se compara como SHA-256' };
    }
    m = texto.match(/^([0-9a-fA-F]{32})(?:\s+\*?(.+))?$/);
    return m ? { hash: m[1].toLowerCase(), nombreReferido: m[2] ? m[2].trim() : null, aviso: null } : null;
  }
  // El hash recibido puede ser MD5 (32) o SHA-256 (64): se compara contra el que corresponda
  const hashCoincide = (f) => {
    if (!f.md5Recibido) return null;
    const r = f.md5Recibido.toLowerCase();
    return r.length === 64 ? r === f.sha256 : r === f.md5;
  };

  function nuevaFila(nombre, blob, contenedor, detForzada, extra) {
    const fila = Object.assign({
      id: secuencia++, nombre, blob, contenedor, ruta: '', ext: extDe(nombre),
      md5: null, sha256: null, md5Recibido: null, md5RecibidoDe: null,
      tipo: null, id_casino: null, id_plataforma: null, id_moneda: null, fecha: null,
      avisos: [], no: null, muestra: null, generado: false,
      fase: 'detectando', elegido: false, resultado: null,
    }, extra || {});
    filas.push(fila);
    if (detForzada) {
      fila.no = detForzada.no || null;
      fila.avisos = detForzada.avisos || [];
    }
    // hashes y detección en paralelo; cada uno re-renderiza al terminar
    CI.calcularHashes(blob).then((h) => {
      fila.md5 = h.md5; fila.sha256 = h.sha256;
      emparejar(); render();
    }).catch((e) => { fila.avisos.push('No se pudo calcular el hash: ' + e.message); render(); });
    if (!detForzada && !fila.generado) {
      CI.detectar({ nombre, blob, ruta: fila.ruta }).then((d) => {
        fila.no = d.no; fila.avisos = d.avisos; fila.muestra = d.muestra;
        fila.fechaNombre = d.fechaNombre; fila.fechaContenido = d.fechaContenido;
        ['tipo', 'id_casino', 'id_plataforma', 'id_moneda', 'fecha'].forEach((k) => { if (fila[k] == null) fila[k] = d[k]; });
        fila.fase = 'lista';
        render();
        analizarCobertura(fila);
      }).catch((e) => { fila.fase = 'lista'; fila.avisos.push('Error al detectar: ' + e.message); render(); });
    } else {
      fila.fase = 'lista';
      if (fila.generado) analizarCobertura(fila);
    }
    return fila;
  }

  /* ===================== beneficios: ¿el archivo cubre el mes completo? ===================== */
  // importarBeneficio BORRA todos los beneficios del mes (casino+moneda), incluidos validados, ajustes y el
  // beneficio mensual, y reinserta solo lo que trae el archivo: si al archivo le faltan días, esos días se pierden.
  async function analizarCobertura(f) {
    f.cobertura = null;
    if (f.tipo !== 'mtm_beneficio' || f.no || f.blob.size > 5 * 1024 * 1024) return render();
    const texto = await CI.leerTextoCompleto(f.blob);
    const fechas = new Set();
    texto.replace(/\r\n?/g, '\n').split('\n').forEach((l) => {
      const c = l.split(';');
      let m;
      if (/^CTR/.test(l) && (m = (c[1] || '').match(/^\d+_(\d{4})(\d{2})(\d{2})/))) fechas.add(`${m[1]}-${m[2]}-${m[3]}`);   // CME/CSF
      else if (c.length === 8 && (m = c[0].trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/))) fechas.add(`${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}`); // Rosario
    });
    const meses = {};
    fechas.forEach((iso) => { (meses[iso.substr(0, 7)] = meses[iso.substr(0, 7)] || []).push(+iso.substr(8, 2)); });
    f.cobertura = Object.keys(meses).sort().map((mes) => {
      const total = new Date(+mes.substr(0, 4), +mes.substr(5, 2), 0).getDate();
      const dias = meses[mes].sort((a, b) => a - b);
      // Solo cuentan los días que YA pasaron: los posteriores (ej. un acumulado de Rosario al día de ayer) todavía no existen
      const faltan = [];
      for (let d = 1; d <= total; d++) {
        if (!dias.includes(d) && `${mes}-${String(d).padStart(2, '0')}` < D.hoy) faltan.push(d);
      }
      return { mes, dias, faltan, total };
    });
    render();
  }
  const rangos = (ns) => {
    const out = [];
    ns.forEach((n) => { const u = out[out.length - 1]; if (u && n === u[1] + 1) u[1] = n; else out.push([n, n]); });
    return out.map(([a, b]) => (a === b ? '' + a : a + ' al ' + b)).join(', ');
  };
  // Textos de peligro: un mes incompleto por línea
  // Peligros de una fila (se muestran en rojo y piden confirmación al importar)
  function avisosCobertura(f) {
    return avisosFecha(f).concat(avisosBeneficio(f));
  }
  // La fecha del nombre no coincide con la del contenido y se va a importar con la del contenido
  // (bingo siempre usa la del contenido; el resto, mientras no se haya elegido otra a mano).
  const dmyTxt = (iso) => iso.substr(8, 2) + '/' + iso.substr(5, 2) + '/' + iso.substr(0, 4);
  function avisosFecha(f) {
    if (!f.fechaNombre || !f.fechaContenido || f.fechaNombre === f.fechaContenido) return [];
    if (f.tipo !== 'bingo' && f.fecha !== f.fechaContenido) return [];
    return [`El nombre del archivo dice ${dmyTxt(f.fechaNombre)} pero el contenido es del ${dmyTxt(f.fechaContenido)}: ` +
      `se importa como ${dmyTxt(f.fechaContenido)} y reemplaza lo que haya cargado ese día. Verificar con el concesionario.`];
  }
  function avisosBeneficio(f) {
    if (f.tipo !== 'mtm_beneficio' || !f.cobertura) return [];
    const quien = [casinoNombre(f.id_casino), monedaTxt(f.id_moneda)].filter(Boolean).join(' ');
    return f.cobertura.filter((c) => c.faltan.length).map((c) =>
      `El archivo NO cubre ${c.mes.substr(5, 2)}/${c.mes.substr(0, 4)} completo: al importar se borran TODOS los beneficios de ese mes ` +
      `(${quien}, incluidos validados y ajustes) y quedan solo los ${c.dias.length} días del archivo. Si estaban cargados, se pierden los días ${rangos(c.faltan)}.`);
  }

  /* ===================== emparejado de hashes ===================== */
  function emparejar() {
    const libres = () => filas.filter((f) => !f.md5Recibido && !f.no && !f.generado);
    const asignar = (h, f) => {
      f.md5Recibido = h.hash; f.md5RecibidoDe = h.nombre + (h.aviso ? ' (' + h.aviso + ')' : ''); f.hashId = h.id; h.asignadoA = f.id;
    };
    const liberar = (f) => {
      const h = hashes.find((x) => x.id === f.hashId);
      if (h) h.asignadoA = null;
      f.md5Recibido = null; f.md5RecibidoDe = null; f.hashId = null;
    };
    // Rosario MTM: "hash-CRO_ARS_Beneficio_....md5" / "hash_CRO_USD_....md5"
    const baseDe = (h) => sinExt(h.nombre).replace(/^hash[-_]/i, '');
    const mismoNombre = (h, f) => {
      const base = baseDe(h);
      return (h.nombreReferido && f.nombre === h.nombreReferido) || f.nombre === base ||          // "hash  nombre" / X.csv.md5
        sinExt(f.nombre).toLowerCase() === base.toLowerCase();                                     // X.md5 <-> X.csv
    };
    const coincide = (h, f) => !!f.md5 && (f.md5 === h.hash || f.sha256 === h.hash);
    const mismaUbicacion = (h, f) => f.ruta === h.ruta && f.contenedor === h.contenedor;
    const hashLibres = () => hashes.filter((h) => !h.asignadoA && !h.ignorado && h.hash);

    // 1) Corrección: si un .md5 quedó asignado a un archivo con el que NO coincide y hay otro .md5 libre
    //    del mismo nombre que SÍ coincide (ARS/USD de Melincué se llaman igual), se intercambian.
    filas.forEach((f) => {
      if (!f.hashId || f.hashManual || !f.md5) return;
      const actual = hashes.find((x) => x.id === f.hashId);
      if (!actual || coincide(actual, f)) return;
      const mejor = hashLibres().find((h) => mismoNombre(h, f) && coincide(h, f));
      if (mejor) { liberar(f); asignar(mejor, f); }
    });

    // 2) Asignación. Entre varios archivos con el mismo nombre se desempata por CONTENIDO (el hash calculado);
    //    si todavía se están calculando, se espera; si ninguno coincide, por carpeta/ZIP; si sigue ambiguo,
    //    queda para asociar a mano (nunca se adivina).
    for (const h of hashLibres()) {
      const cands = libres().filter((f) => mismoNombre(h, f));
      if (cands.length) {
        const porContenido = cands.filter((f) => coincide(h, f));
        let elegido = null;
        if (porContenido.length) {
          elegido = porContenido.find((f) => mismaUbicacion(h, f)) || porContenido[0];
        } else if (cands.length === 1) {
          // Un solo candidato: si ya tiene su hash y hay OTRO .md5 libre del mismo nombre que le coincide, ese es el suyo
          const f = cands[0];
          const otro = f.md5 && hashLibres().some((h2) => h2 !== h && mismoNombre(h2, f) && coincide(h2, f));
          elegido = otro ? null : f;
        } else if (cands.every((f) => f.md5)) {
          const ubic = cands.filter((f) => mismaUbicacion(h, f));
          elegido = ubic.length === 1 ? ubic[0] : null;
        } // else: hay hashes calculándose -> se vuelve a intentar cuando terminen
        if (elegido) asignar(h, elegido);
        continue;
      }
      // Sin coincidencia de nombre: por contenido idéntico
      const porContenido = libres().filter((f) => coincide(h, f));
      if (porContenido.length) asignar(h, porContenido.find((f) => mismaUbicacion(h, f)) || porContenido[0]);
    }
  }

  /* ===================== estados ===================== */
  function faltantes(f) {
    if (!f.tipo) return ['tipo'];
    const req = TIPOS[f.tipo].requeridos, out = [];
    if (req.includes('casino') && !f.id_casino) out.push('casino');
    if (req.includes('destino') && !f.id_casino && !f.id_plataforma) out.push('casino/plataforma');
    if (req.includes('moneda') && !f.id_moneda) out.push('moneda');
    if (req.includes('fecha') && !f.fecha) out.push('fecha');
    return out;
  }

  // Estado "de datos" (sin mirar fases de envío ni conflictos)
  function estadoBase(f) {
    if (f.no) return { e: 'noimporta', txt: C.NO_IMPORTA[f.no] || 'No se importa' };
    if (f.fase === 'detectando') return { e: 'detectando', txt: 'Detectando…' };
    if (!f.md5) return { e: 'detectando', txt: 'Calculando hash…' };
    const falta = faltantes(f);
    if (hashCoincide(f) === false) return { e: 'bloqueado', txt: 'Bloqueado: el hash no coincide' };
    const hashOpcional = f.tipo && (TIPOS[f.tipo].hashOpcionalEn || []).includes(+f.id_casino);
    if (f.tipo && TIPOS[f.tipo].hashRecibido && !hashOpcional && !f.generado && !f.md5Recibido) return { e: 'bloqueado', txt: 'Bloqueado: falta hash recibido (.md5)' };
    if (falta.length) return { e: 'incompleto', txt: 'Falta: ' + falta.join(', ') };
    return { e: 'listo', txt: 'Listo' };
  }

  // Misma clave de caso: tipo + destino + período + moneda
  function clave(f) {
    const dest = f.tipo === 'ae_masiva' && f.id_plataforma ? 'p' + f.id_plataforma : 'c' + (f.id_casino || '');
    return [f.tipo, dest, f.fecha || '', f.id_moneda || ''].join('|');
  }

  // Beneficios: cada archivo es el acumulado del mes a su fecha de corte e importar uno reemplaza todo el mes.
  // Entre varios del mismo casino/moneda/mes alcanza con el más nuevo: los anteriores quedan descartados
  // (se pueden volver a elegir con "Usar este").
  function marcarAcumuladosSuperados() {
    const grupos = {};
    filas.forEach((f) => {
      if (f.tipo !== 'mtm_beneficio' || !f.fecha || f.fase === 'descartado' || f._base.e === 'noimporta') return;
      const k = [f.id_casino, f.id_moneda, f.fecha.substr(0, 7)].join('|');
      (grupos[k] = grupos[k] || []).push(f);
    });
    Object.values(grupos).forEach((g) => {
      if (g.length < 2) return;
      const elegida = g.find((f) => f.elegidoAcumulado);
      const ultima = elegida || g.reduce((a, b) => (b.fecha > a.fecha ? b : a));
      g.forEach((f) => {
        if (f === ultima || ['importado', 'importando', 'encola'].includes(f.fase)) return;
        if (f._estado.e === 'listo' || f._estado.e === 'error') {
          f._estado = { e: 'descartado', txt: `Superado: hay un acumulado ${elegida ? 'elegido' : 'más nuevo'} del mes (${ultima.nombre})`, acumulado: true };
        }
      });
    });
  }

  // Calcula el estado visible de todas las filas, incluyendo conflictos y duplicados en la bandeja
  function calcularEstados() {
    const grupos = {};
    filas.forEach((f) => {
      f._base = estadoBase(f);
      f._estado = f._base;
      if (f.fase === 'descartado') f._estado = { e: 'descartado', txt: 'Descartado' };
      else if (f.fase === 'encola') f._estado = { e: 'encola', txt: 'En cola' };
      else if (f.fase === 'importando') f._estado = { e: 'importando', txt: 'Importando…' };
      else if (f.fase === 'importado') f._estado = { e: 'importado', txt: 'Importado ✓' };
      const participa = f.fase === 'importado' || (f.fase !== 'descartado' && ['listo'].includes(f._base.e));
      // Sin período no hay "caso" identificable (maestro de máquinas, bingo/AE sin fecha): no se agrupan
      const sinCaso = f.tipo === 'maquinas_masiva' || (!f.fecha && ['bingo', 'ae_masiva'].includes(f.tipo));
      if (participa && !sinCaso) (grupos[clave(f)] = grupos[clave(f)] || []).push(f);
    });
    Object.values(grupos).forEach((g) => {
      if (g.length < 2) return;
      // Copias idénticas (mismo md5): se queda la primera (o la importada), las demás son duplicado
      const porMd5 = {};
      g.forEach((f) => { (porMd5[f.md5] = porMd5[f.md5] || []).push(f); });
      Object.values(porMd5).forEach((mismas) => {
        const keep = mismas.find((f) => f.fase === 'importado') || mismas[0];
        mismas.forEach((f) => { if (f !== keep && f.fase !== 'importado') f._estado = { e: 'duplicado', txt: 'Duplicado (mismo contenido que ' + keep.nombre + ')' }; });
      });
      const distintos = Object.keys(porMd5);
      if (distintos.length < 2) return;
      // Contenido distinto para el mismo caso: no se elige automáticamente (Estándar común)
      const elegida = g.find((f) => f.elegido);
      g.forEach((f) => {
        if (f._estado.e === 'duplicado' || f.fase === 'importado' || f.fase === 'importando' || f.fase === 'encola') return;
        if (elegida) {
          if (f.md5 !== elegida.md5) f._estado = { e: 'descartado', txt: 'Descartado (se eligió ' + elegida.nombre + ')' };
        } else {
          f._estado = { e: 'conflicto', txt: 'Conflicto: hay otro archivo del mismo caso con distinto contenido' };
        }
      });
    });
    marcarAcumuladosSuperados();
    // El error de un envío se muestra, pero la fila sigue siendo reintentable si sus datos están completos
    filas.forEach((f) => {
      if (f.fase === 'error' && f._estado.e === 'listo') f._estado = { e: 'error', txt: 'Error', reintentable: true };
      else if (f.fase === 'error' && !['conflicto', 'duplicado', 'descartado'].includes(f._estado.e)) f._estado = Object.assign({}, f._estado, { conError: true });
    });
  }

  const importable = (f) => f._estado.e === 'listo' || (f._estado.e === 'error' && f._estado.reintentable);

  /* ===================== render ===================== */
  // Filtro de tipos
  Object.keys(TIPOS).sort((a, b) => TIPOS[a].orden - TIPOS[b].orden).forEach((k) => {
    $('#ciFiltroTipo').append(`<option value="${k}">${esc(TIPOS[k].etiqueta)}</option>`);
  });
  $('#ciFiltroTipo').append('<option value="_sin">Sin tipo</option>');
  $('#ciFiltroTipo,#ciFiltroEstado').on('change', render);

  function opcionesCasino(sel) {
    return '<option value="">—</option>' + D.casinos.map((c) => `<option value="c${c.id_casino}" ${sel == 'c' + c.id_casino ? 'selected' : ''}>${esc(c.nombre)}</option>`).join('');
  }
  function opcionesDestino(f) {
    const sel = f.id_plataforma ? 'p' + f.id_plataforma : f.id_casino ? 'c' + f.id_casino : '';
    let html = opcionesCasino(sel);
    if (f.tipo === 'ae_masiva') {
      html += '<optgroup label="Plataformas">' + D.plataformas.map((p) => `<option value="p${p.id_plataforma}" ${sel == 'p' + p.id_plataforma ? 'selected' : ''}>${esc(p.nombre)}</option>`).join('') + '</optgroup>';
    }
    return html;
  }

  function filaHtml(f) {
    const est = f._estado, def = f.tipo ? TIPOS[f.tipo] : null;
    const bloqueada = ['importando', 'encola', 'importado'].includes(f.fase) || !!f.no;
    const dis = bloqueada ? 'disabled' : '';
    const falta = f.no ? [] : faltantes(f);
    const cls = (campo) => (falta.includes(campo) ? 'falta' : '');

    const sub = [f.ruta ? '<i class="fa fa-folder-o"></i> ' + esc(f.ruta) : '', f.contenedor ? '<i class="fa fa-file-archive-o"></i> ' + esc(f.contenedor) : '',
      tamTxt(f.blob.size), f.generado ? 'generado en la central' : '']
      .filter(Boolean).join(' · ');
    const avisos = (f.avisos || []).concat(def && def.aviso ? [def.aviso] : []);
    const peligros = avisosCobertura(f);
    const avisosHtml = (avisos.length || peligros.length) ? '<ul class="ci-avisos">' +
      peligros.map((a) => `<li class="peligro"><i class="fa fa-exclamation-triangle"></i> ${esc(a)}</li>`).join('') +
      avisos.map((a) => `<li>${esc(a)}</li>`).join('') + '</ul>' : '';

    const tipoSel = f.no ? `<span class="ci-sub">—</span>` :
      `<select data-campo="tipo" class="${cls('tipo')}" ${dis}><option value="">— elegir —</option>` +
      Object.keys(TIPOS).sort((a, b) => TIPOS[a].orden - TIPOS[b].orden).map((k) => `<option value="${k}" ${f.tipo === k ? 'selected' : ''}>${esc(TIPOS[k].etiqueta)}</option>`).join('') + '</select>';

    const usaDestino = def && def.campos.includes('destino');
    const destSel = f.no ? '' : `<select data-campo="destino" class="${cls(usaDestino ? 'casino/plataforma' : 'casino')}" ${dis}>${opcionesDestino(f)}</select>`;

    const monSel = (!def || !def.campos.includes('moneda')) ? '<span class="ci-sub">—</span>' :
      `<select data-campo="id_moneda" class="${cls('moneda')}" ${dis}><option value="">—</option>` +
      D.monedas.map((m) => `<option value="${m.id}" ${f.id_moneda == m.id ? 'selected' : ''}>${esc(m.descripcion)}</option>`).join('') + '</select>';

    const fechaInp = (!def || !def.campos.includes('fecha')) ? '<span class="ci-sub">—</span>' :
      `<input type="date" data-campo="fecha" value="${esc(f.fecha || '')}" class="${cls('fecha')}" ${dis}>` +
      (f.tipo === 'mtm_beneficio' ? '<div class="ci-sub">fecha de corte (acumulado del mes)</div>' : '');

    let hashHtml = '<span class="ci-sub">—</span>';
    if (!f.no) {
      const coincide = f.md5 ? hashCoincide(f) : null;
      hashHtml = `<div class="ci-hash ${coincide === true ? 'ok' : coincide === false ? 'mal' : ''}" title="MD5 calculado: ${esc(f.md5 || '')}\nSHA-256: ${esc(f.sha256 || '')}">` +
        `calc: ${f.md5 ? esc(f.md5.substr(0, 12)) + '…' : '…'}${coincide === true ? ' ✓' : coincide === false ? ' ✗' : ''}</div>`;
      if (f.generado) hashHtml += '<div class="ci-sub">generado: no requiere .md5</div>';
      else hashHtml += `<input class="hash" data-campo="md5Recibido" placeholder="MD5 recibido" value="${esc(f.md5Recibido || '')}" ${dis}>` +
        (f.md5RecibidoDe ? `<div class="ci-sub">de ${esc(f.md5RecibidoDe)}</div>` : '') +
        (!f.md5Recibido && def && (def.hashOpcionalEn || []).includes(+f.id_casino) ? '<div class="ci-sub">.md5 opcional para este casino</div>' : '');
    }

    const res = f.resultado;
    let msg = '';
    if (est.e !== 'listo' && est.e !== 'importado' && est.e !== 'noimporta' && est.e !== 'detectando') msg += `<div class="ci-msg">${esc(est.txt)}</div>`;
    if (res) {
      msg += `<div class="ci-msg ${res.ok ? '' : 'err'}">${esc(res.mensaje || '')}</div>`;
      const det = Array.isArray(res.detalle) ? res.detalle : [];
      if (det.length) msg += '<ul class="ci-detalle">' + det.map((d) => `<li>${esc(d)}</li>`).join('') + '</ul>';
    }
    const chipTxt = { listo: 'Listo', incompleto: 'Incompleto', bloqueado: 'Bloqueado', conflicto: 'Conflicto', duplicado: 'Duplicado',
      descartado: 'Descartado', detectando: 'Detectando…', encola: 'En cola', importando: 'Importando…', importado: 'Importado ✓',
      error: 'Error', noimporta: 'No se importa' }[est.e];
    const chip = `<span class="ci-chip ${est.e}">${chipTxt}</span>` +
      (f.fase === 'importando' && f.desdeEnvio ? ` <span class="ci-sub" data-desde="${f.desdeEnvio}"></span>` : '') + (est.conError ? ' <span class="ci-chip error">error previo</span>' : '') +
      (est.e === 'noimporta' ? `<div class="ci-msg">${esc(est.txt)}</div>` : '');

    const acciones = [];
    if (importable(f) && !cola) acciones.push(`<button class="ci-btn xs prim" data-acc="importar">${est.e === 'error' ? 'Reintentar' : 'Importar'}</button>`);
    if (est.e === 'conflicto') acciones.push('<button class="ci-btn xs" data-acc="elegir">Usar este</button>');
    if (est.e === 'descartado' && f.fase !== 'descartado') acciones.push('<button class="ci-btn xs" data-acc="elegir">Usar este</button>');
    if (f.muestra && f.muestra.cabeza) acciones.push('<button class="ci-btn xs" data-acc="ver" title="Ver primeras líneas"><i class="fa fa-eye"></i></button>');
    if (f.fase === 'importando') acciones.push('<button class="ci-btn xs" data-acc="cancelar" title="Dejar de esperar este envío">Cancelar</button>');
    if (!['importando', 'encola'].includes(f.fase)) acciones.push('<button class="ci-btn xs" data-acc="quitar" title="Quitar de la bandeja"><i class="fa fa-times"></i></button>');

    return `<tr data-id="${f.id}">
      <td><div class="ci-nombre">${esc(f.nombre)}</div><div class="ci-sub">${sub}</div>${avisosHtml}</td>
      <td>${tipoSel}</td><td>${destSel}</td><td>${monSel}</td><td>${fechaInp}</td><td>${hashHtml}</td>
      <td>${chip}${msg}</td><td style="white-space:nowrap">${acciones.join(' ')}</td></tr>`;
  }

  function pasaFiltro(f) {
    const ft = $('#ciFiltroTipo').val(), fe = $('#ciFiltroEstado').val();
    if (ft === '_sin' && f.tipo) return false;
    if (ft && ft !== '_sin' && f.tipo !== ft) return false;
    const e = f._estado.e;
    if (fe === 'listo' && e !== 'listo') return false;
    if (fe === 'pendiente' && !['incompleto', 'bloqueado', 'conflicto'].includes(e)) return false;
    if (fe === 'importado' && e !== 'importado') return false;
    if (fe === 'error' && e !== 'error' && !f._estado.conError) return false;
    if (fe === 'noimporta' && !['noimporta', 'duplicado', 'descartado'].includes(e)) return false;
    return true;
  }

  function render() {
    calcularEstados();
    const $c = $('#ciCuerpo');
    if (!filas.length) {
      $c.html('<tr><td colspan="8" class="ci-vacio">Todavía no hay archivos en la bandeja.</td></tr>');
    } else {
      // Agrupado por tipo, en el orden de importación; sin tipo primero, los que no se importan al final
      const grupoDe = (f) => (f.no || ['duplicado', 'descartado'].includes(f._estado.e) ? 'zz' : f.tipo ? String(TIPOS[f.tipo].orden).padStart(2, '0') : '00');
      const orden = filas.filter(pasaFiltro).sort((a, b) =>
        grupoDe(a).localeCompare(grupoDe(b)) || (a.fecha || '').localeCompare(b.fecha || '') || a.nombre.localeCompare(b.nombre));
      let html = '', grupoAnt = null;
      orden.forEach((f) => {
        const g = grupoDe(f);
        if (g !== grupoAnt) {
          const titulo = g === 'zz' ? 'No se importan / descartados' : g === '00' ? 'Sin tipo: elegir a mano' : TIPOS[f.tipo].etiqueta;
          html += `<tr class="grupo"><td colspan="8">${esc(titulo)}</td></tr>`;
          grupoAnt = g;
        }
        html += filaHtml(f);
      });
      $c.html(html || '<tr><td colspan="8" class="ci-vacio">Ningún archivo coincide con el filtro.</td></tr>');
    }
    renderHuerfanos();
    // Resumen y botones
    const n = (e) => filas.filter((f) => f._estado.e === e).length;
    const listos = filas.filter((f) => f._estado.e === 'listo').length;
    const atencion = n('incompleto') + n('bloqueado') + n('conflicto');
    $('#ciResumen').html(filas.length ? `<b>${filas.length}</b> archivos · <b>${listos}</b> listos · <b>${n('importado')}</b> importados · <b>${atencion}</b> requieren atención · <b>${n('error')}</b> con error` : '');
    $('#ciImportarTodos').prop('disabled', !listos || !!cola || enCadena > 0);
  }

  function renderHuerfanos() {
    const libres = hashes.filter((h) => !h.asignadoA && !h.ignorado);
    if (!libres.length) return $('#ciHuerfanos').empty();
    const opciones = filas.filter((f) => !f.no && !f.generado && f.fase !== 'importado')
      .map((f) => `<option value="${f.id}">${esc(f.nombre)}</option>`).join('');
    $('#ciHuerfanos').html('<b><i class="fa fa-chain-broken"></i> Hashes sin archivo asociado</b>' + libres.map((h) =>
      `<div class="item" data-hash="${h.id}"><span class="ci-hash">${h.ruta ? esc(h.ruta) + '/' : ''}${esc(h.nombre)}${h.contenedor ? ' (' + esc(h.contenedor) + ')' : ''}: ${h.hash ? esc(h.hash) : '<span style="color:#b91c1c">no contiene un MD5 válido</span>'}</span>` +
      (h.hash ? `<select><option value="">asociar a…</option>${opciones}</select>` : '') +
      '<button class="ci-btn xs" data-acc="ignorar-hash">Ignorar</button></div>').join(''));
  }

  /* ===================== edición ===================== */
  function filaDe(el) { return filas.find((f) => f.id == $(el).closest('tr').data('id')); }

  $('#ciCuerpo').on('change', '[data-campo]', function () {
    const f = filaDe(this), campo = $(this).data('campo'), v = $(this).val();
    if (!f) return;
    if (campo === 'destino') {
      f.id_casino = v && v[0] === 'c' ? +v.substr(1) : null;
      f.id_plataforma = v && v[0] === 'p' ? +v.substr(1) : null;
    } else if (campo === 'tipo') {
      f.tipo = v || null;
      if (f.tipo !== 'ae_masiva') f.id_plataforma = null;
      analizarCobertura(f);
    } else if (campo === 'md5Recibido') {
      const t = (v || '').trim();
      const h = interpretarHash(t) || (t.match(/[0-9a-fA-F]{32}/) ? { hash: t.match(/[0-9a-fA-F]{32}/)[0].toLowerCase() } : null);
      f.md5Recibido = h ? h.hash : (t ? t : null);
      f.md5RecibidoDe = h ? 'cargado a mano' + (h.aviso ? ' (' + h.aviso + ')' : '') : null;
      const previo = hashes.find((x) => x.id === f.hashId);
      if (previo) previo.asignadoA = null;
      f.hashId = null; f.hashManual = true;
    } else if (campo === 'id_moneda') {
      f.id_moneda = v ? +v : null;
    } else {
      f[campo] = v || null;
    }
    if (f.fase === 'error') f.resultado = null; // al corregir, se limpia el error anterior
    render();
  });

  $('#ciCuerpo').on('click', '[data-acc]', function () {
    const f = filaDe(this), acc = $(this).data('acc');
    if (!f) return;
    if (acc === 'importar') importarUna(f);
    else if (acc === 'cancelar') { if (CI.envioActual && CI.envioActual.fila === f) CI.cancelarEnvio(); }
    else if (acc === 'quitar') {
      filas.splice(filas.indexOf(f), 1);
      hashes.forEach((h) => { if (h.asignadoA === f.id) h.asignadoA = null; });
      render();
    } else if (acc === 'elegir') {
      if (f._estado.acumulado) {
        filas.forEach((o) => { if (o.tipo === 'mtm_beneficio' && o.id_casino === f.id_casino && o.id_moneda === f.id_moneda) o.elegidoAcumulado = false; });
        f.elegidoAcumulado = true;
      } else {
        filas.forEach((o) => { if (clave(o) === clave(f)) o.elegido = false; });
        f.elegido = true;
      }
      render();
    } else if (acc === 'ver') {
      const lineas = f.muestra.cabeza.replace(/\r\n?/g, '\n').split('\n').slice(0, 40).join('\n');
      modal('Vista previa: ' + f.nombre, `<div class="ci-modal-pre">${esc(lineas)}</div><div class="ci-sub" style="margin-top:6px">Primeras 40 líneas</div>`,
        '<button class="ci-btn" data-dismiss="modal">Cerrar</button>');
    }
  });

  $('#ciHuerfanos').on('change', 'select', function () {
    const h = hashes.find((x) => x.id == $(this).closest('.item').data('hash'));
    const f = filas.find((x) => x.id == $(this).val());
    if (!h || !f) return;
    if (f.md5Recibido) hashes.forEach((o) => { if (o.asignadoA === f.id) o.asignadoA = null; });
    f.md5Recibido = h.hash; f.md5RecibidoDe = h.nombre; f.hashId = h.id; f.hashManual = true; h.asignadoA = f.id;
    render();
  });
  $('#ciHuerfanos').on('click', '[data-acc="ignorar-hash"]', function () {
    const h = hashes.find((x) => x.id == $(this).closest('.item').data('hash'));
    if (h) h.ignorado = true;
    render();
  });

  $('#ciLimpiar').on('click', function () {
    for (let i = filas.length - 1; i >= 0; i--) {
      const e = filas[i]._estado.e;
      if (['importado', 'noimporta', 'duplicado', 'descartado'].includes(e)) filas.splice(i, 1);
    }
    for (let i = hashes.length - 1; i >= 0; i--) {
      if (hashes[i].ignorado || (hashes[i].asignadoA && !filas.some((f) => f.id === hashes[i].asignadoA))) hashes.splice(i, 1);
    }
    render();
  });

  /* ===================== modal genérico ===================== */
  // Bootstrap 3: si se llama a 'show' mientras el modal todavía se está cerrando (animación fade),
  // queda un .modal-backdrop huérfano y la pantalla oscurecida y trabada. Por eso, si hay un cierre
  // en curso, se espera a 'hidden.bs.modal' antes de cargar el contenido y mostrar.
  // Devuelve una Promise que resuelve cuando el contenido ya está en el DOM (para enganchar botones).
  function modal(titulo, cuerpo, pie) {
    const $m = $('#ciModal');
    const abrir = () => {
      $('#ciModalTitulo').text(titulo);
      $('#ciModalCuerpo').html(cuerpo);
      $('#ciModalPie').html(pie);
      $m.modal('show');
    };
    const bs = $m.data('bs.modal');
    const cerrando = bs && !bs.isShown && $m.is(':visible');
    if (!cerrando) { abrir(); return Promise.resolve(); }
    return new Promise((ok) => $m.one('hidden.bs.modal', () => setTimeout(() => { abrir(); ok(); }, 0)));
  }
  CI.modal = modal;
  // Red de seguridad: al terminar de cerrarse, si no quedó ningún modal abierto, limpiar restos
  $('#ciModal').on('hidden.bs.modal', () => {
    if (!$('.modal.in').length) { $('.modal-backdrop').remove(); $('body').removeClass('modal-open').css('padding-right', ''); }
  });

  // Pide el motivo de reimportación de Bingo (mismo flujo que #modalImportacionCargada)
  function pedirMotivo(f) {
    return new Promise((resolve) => {
      let respondido = false;
      modal('Bingo: la importación ya existe',
        `<p>Ya hay una importación de bingo de <b>${esc(casinoNombre(f.id_casino))}</b> para la fecha del archivo <b>${esc(f.nombre)}</b>${f.fechaContenido || f.fecha ? ` (contenido del <b>${esc(dmyTxt(f.fechaContenido || f.fecha))}</b>)` : ''}.</p>
         <p>Para reemplazarla, indicá el motivo (queda registrado en bingo_obs_importacion):</p>
         <textarea id="ciMotivo" class="form-control" rows="3"></textarea>`,
        '<button class="ci-btn" data-dismiss="modal">No reimportar</button> <button class="ci-btn prim" id="ciMotivoOk">Reimportar igual</button>')
        .then(() => {
          // Se engancha recién cuando el modal está abierto: si no, el 'hidden' del modal anterior
          // (p.ej. el "Importar N archivos" cerrándose) resolvía null y no se reimportaba.
          $('#ciMotivoOk').on('click', () => {
            const m = $('#ciMotivo').val().trim();
            if (!m) { $('#ciMotivo').css('border-color', '#ef4444'); return; }
            respondido = true; $('#ciModal').modal('hide'); resolve(m);
          });
          $('#ciModal').one('hidden.bs.modal', () => { if (!respondido) resolve(null); });
        });
    });
  }

  /* ===================== importación ===================== */
  async function enviarFila(f) {
    f.fase = 'importando';
    f.resultado = null;
    f.desdeEnvio = Date.now();
    render();
    let res;
    // Red de seguridad: si el envío no se resolviera nunca (no debería), la fila se libera igual
    const conTope = (p) => Promise.race([p, new Promise((ok) => setTimeout(() => ok({ ok: false, http: null, detalle: [],
      mensaje: 'Sin resultado después de 16 minutos. Revisá el Seguimiento antes de reintentar.' }), 16 * 60 * 1000))]);
    try {
      res = await conTope(CI.enviar(f));
      if (res.requiereMotivo) {
        const motivo = await pedirMotivo(f);
        if (motivo) res = await conTope(CI.enviar(f, { motivo }));
        else res = { ok: false, http: res.http, mensaje: 'No se reimportó: ya existía la importación de bingo', detalle: [] };
      }
    } catch (e) {
      console.error('[Central] error inesperado', f.nombre, e);
      res = { ok: false, http: null, mensaje: 'Error inesperado en la página: ' + (e && e.message ? e.message : e), detalle: [] };
    } finally {
      // Pase lo que pase, la fila sale de "Importando…"
      f.fase = res && res.ok ? 'importado' : 'error';
      f.resultado = res || { ok: false, mensaje: 'Sin resultado', detalle: [] };
      f.desdeEnvio = null;
    }
    try { CI.registrarBitacora(f, res); } catch (e) { console.warn('[Central] no se pudo registrar en la bitácora', e); }
    if (CI.seguimiento) CI.seguimiento.invalidar(); // que el Seguimiento recargue al entrar
    render();
    return res;
  }

  function importarUna(f) {
    if (cola) return;
    const peligros = avisosCobertura(f);
    if (peligros.length && !f.confirmadoCobertura) {
      modal(avisosBeneficio(f).length ? 'Este beneficio borra días que no trae' : 'La fecha del archivo no es la del nombre',
        `<p><b>${esc(f.nombre)}</b></p><ul style="color:#b91c1c">${peligros.map((p) => `<li>${esc(p)}</li>`).join('')}</ul>`,
        '<button class="ci-btn" data-dismiss="modal">Cancelar</button> <button class="ci-btn prim" id="ciConfirmarCobertura" style="background:#b91c1c;border-color:#b91c1c">Importar igual</button>')
        .then(() => $('#ciConfirmarCobertura').one('click', () => { $('#ciModal').modal('hide'); f.confirmadoCobertura = true; importarUna(f); }));
      return;
    }
    f.confirmadoCobertura = false;
    f.fase = 'encola';
    enCadena++;
    render();
    cadena = cadena.then(() => enviarFila(f)).catch(() => {}).then(() => { enCadena--; render(); });
  }

  // Resumen previo y cola serial en orden fijo: maestro -> contadores -> producidos -> beneficios -> mesas -> bingo -> AE -> DNI
  $('#ciImportarTodos').on('click', function () {
    if (cola || enCadena > 0) return;
    calcularEstados();
    const lista = filas.filter((f) => f._estado.e === 'listo')
      .sort((a, b) => TIPOS[a.tipo].orden - TIPOS[b.tipo].orden || (a.fecha || '').localeCompare(b.fecha || '') || a.nombre.localeCompare(b.nombre));
    if (!lista.length) return;
    const porTipo = {};
    lista.forEach((f) => {
      const t = (porTipo[f.tipo] = porTipo[f.tipo] || { n: 0, min: null, max: null });
      t.n++;
      if (f.fecha) { t.min = !t.min || f.fecha < t.min ? f.fecha : t.min; t.max = !t.max || f.fecha > t.max ? f.fecha : t.max; }
    });
    const filasRes = Object.keys(porTipo).sort((a, b) => TIPOS[a].orden - TIPOS[b].orden).map((k) => {
      const t = porTipo[k];
      const rango = t.min ? (t.min === t.max ? t.min : t.min + ' a ' + t.max) : '—';
      return `<tr><td>${esc(TIPOS[k].etiqueta)}</td><td style="text-align:center">${t.n}</td><td>${esc(rango)}</td></tr>`;
    }).join('');
    const peligrosBen = [].concat(...lista.map((f) => avisosCobertura(f).map((p) => f.nombre + ': ' + p)));
    const avisoBen = (porTipo.mtm_beneficio ? '<li>Los <b>beneficios</b> reemplazan todos los días de cada mes presente en el archivo.</li>' : '') +
      peligrosBen.map((p) => `<li style="color:#b91c1c;font-weight:600"><i class="fa fa-exclamation-triangle"></i> ${esc(p)}</li>`).join('');
    modal('Importar ' + lista.length + ' archivo(s)',
      `<table class="ci-tabla"><thead><tr><th>Tipo</th><th>Archivos</th><th>Fechas</th></tr></thead><tbody>${filasRes}</tbody></table>
       <ul style="margin-top:12px;font-size:12px;color:#92400e">
         <li>Se envían de a uno, en este orden, a los mismos importadores de cada pestaña.</li>
         <li>Igual que en las pestañas originales, <b>reimportar reemplaza</b> lo que ya esté cargado para esa fecha/casino/moneda.</li>${avisoBen}
       </ul>`,
      '<button class="ci-btn" data-dismiss="modal">Cancelar</button> <button class="ci-btn prim" id="ciConfirmarTodos">Importar</button>')
      .then(() => $('#ciConfirmarTodos').one('click', () => { $('#ciModal').modal('hide'); correrCola(lista); }));
  });

  async function correrCola(lista) {
    cola = { pendientes: lista.slice(), total: lista.length, hechas: 0, cancelada: false };
    lista.forEach((f) => { f.fase = 'encola'; });
    $('#ciProgreso').css('display', 'flex');
    actualizarProgreso();
    render();
    try {
      while (cola.pendientes.length && !cola.cancelada) {
        const f = cola.pendientes.shift();
        await enviarFila(f);
        cola.hechas++;
        actualizarProgreso();
      }
    } finally {
      // Aunque algo falle, la cola se libera y los botones vuelven a andar
      cola.pendientes.forEach((f) => { f.fase = 'lista'; });
      cola = null;
      $('#ciProgreso').hide();
    }
    const resumen = { ok: lista.filter((f) => f.fase === 'importado').length, err: lista.filter((f) => f.fase === 'error').length };
    render();
    if (CI.seguimiento) CI.seguimiento.invalidar();
    modal('Importación terminada', `<p><b>${resumen.ok}</b> importados · <b>${resumen.err}</b> con error.</p>` +
      (resumen.err ? '<p>Los que dieron error quedan en la bandeja con el mensaje del módulo y se pueden reintentar.</p>' : ''),
      '<button class="ci-btn prim" data-dismiss="modal">Aceptar</button>');
  }
  function actualizarProgreso() {
    if (!cola) return;
    $('#ciProgresoTxt').text(`Importando ${Math.min(cola.hechas + 1, cola.total)} de ${cola.total}…`);
    $('#ciProgreso .barra div').css('width', (100 * cola.hechas / cola.total) + '%');
  }
  $('#ciCancelar').on('click', () => {
    if (cola) cola.cancelada = true;
    CI.cancelarEnvio();
  });

  /* ===================== pestañas ===================== */
  $('[data-ci-tab]').on('click', function () {
    const t = $(this).data('ci-tab');
    $('[data-ci-tab]').removeClass('active'); $(this).addClass('active');
    $('[data-ci-panel]').hide(); $(`[data-ci-panel="${t}"]`).show();
    if (t === 'seguimiento' && CI.seguimiento) CI.seguimiento.mostrar();
  });

  // Aviso al salir con importaciones en curso
  window.addEventListener('beforeunload', (e) => {
    if (cola || enCadena > 0 || filas.some((f) => f.fase === 'importando')) { e.preventDefault(); e.returnValue = ''; }
  });

  // Reloj de las filas "Importando…": muestra cuánto lleva esperando
  setInterval(() => {
    $('[data-desde]').each((i, el) => {
      const s = Math.round((Date.now() - +el.getAttribute('data-desde')) / 1000);
      el.textContent = s < 60 ? `${s} s` : `${Math.floor(s / 60)} min ${s % 60} s`;
    });
  }, 1000);

  // Exponer para depurar/probar
  CI.bandeja = { filas, hashes, render, agregar };
  render();
});
