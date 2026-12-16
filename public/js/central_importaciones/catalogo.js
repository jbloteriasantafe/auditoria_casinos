/*
 * Central de Importaciones — catálogo (DATOS, no lógica).
 *
 * Si cambia el Estándar común de identificación de archivos (propuesta 1.0, 02/10/2026:
 * OPERADOR_AMBITO_FAMILIA_TIPO_PERIODO[_MONEDA].ext) o aparece un nombre viejo nuevo,
 * se edita ESTE archivo y no los detectores.
 */
window.CI = window.CI || {};

(function (CI) {
  'use strict';

  const ARS = 1, USD = 2;

  // Tipos que la central sabe enviar. `endpoint` = el MISMO que usa la pestaña original.
  //  campos: qué pide la fila (casino | destino(casino o plataforma) | moneda | fecha)
  //  requeridos: sin esto no queda "Listo"
  //  hashRecibido: si el circuito trae .md5 y sin él la fila queda bloqueada
  //  hashOpcionalEn: casinos donde ese tipo puede venir SIN .md5 (si viene, se valida igual)
  const TIPOS = {
    maquinas_masiva: {
      etiqueta: 'Máquinas: carga masiva (maestro)', corto: 'Maestro MTM', orden: 1,
      endpoint: '/maquinas/cargaMasiva', pestania: '/maquinas',
      campos: ['casino'], requeridos: ['casino'], hashRecibido: false,
      aviso: 'Da de alta/actualiza máquinas del maestro.',
    },
    mtm_contador: {
      etiqueta: 'MTM: Contadores', corto: 'Contadores', orden: 2,
      endpoint: '/importaciones/importarContador', pestania: '/importaciones',
      campos: ['casino', 'moneda', 'fecha'], requeridos: ['casino', 'moneda', 'fecha'], hashRecibido: true,
    },
    mtm_producido: {
      etiqueta: 'MTM: Producidos', corto: 'Producidos', orden: 3,
      endpoint: '/importaciones/importarProducido', pestania: '/importaciones',
      campos: ['casino', 'moneda', 'fecha'], requeridos: ['casino', 'moneda', 'fecha'], hashRecibido: true,
    },
    mtm_beneficio: {
      etiqueta: 'MTM: Beneficios', corto: 'Beneficios', orden: 4,
      endpoint: '/importaciones/importarBeneficio', pestania: '/importaciones',
      campos: ['casino', 'moneda', 'fecha'], requeridos: ['casino', 'moneda'], hashRecibido: true,
      hashOpcionalEn: [1, 2], // Melincué y Santa Fe: el beneficio puede llegar sin .md5
      aviso: 'Reemplaza TODOS los beneficios de cada mes presente en el archivo.',
    },
    mesas_producido: {
      etiqueta: 'Mesas: Producido diario', corto: 'Mesas prod.', orden: 5,
      endpoint: '/importacionDiaria/importar', pestania: '/importacionDiaria',
      campos: ['casino', 'moneda', 'fecha'], requeridos: ['casino', 'moneda', 'fecha'], hashRecibido: true,
    },
    mesas_cierres: {
      etiqueta: 'Mesas: Cierres', corto: 'Mesas cierres', orden: 6,
      endpoint: '/importacionDiaria/importarCierres', pestania: '/importacionDiaria',
      campos: ['casino', 'moneda', 'fecha'], requeridos: ['casino', 'moneda', 'fecha'], hashRecibido: true,
    },
    bingo: {
      etiqueta: 'Bingo: sesión', corto: 'Bingo', orden: 7,
      endpoint: '/bingo/guardarImportacion', pestania: '/bingo/importarRelevamiento',
      campos: ['casino', 'fecha'], requeridos: ['casino'], hashRecibido: false,
    },
    ae_masiva: {
      etiqueta: 'Autoexclusión: carga masiva', corto: 'AE', orden: 8,
      endpoint: '/autoexclusion/importarMasivo', pestania: '/autoexclusion',
      campos: ['destino', 'fecha'], requeridos: ['destino'], hashRecibido: false,
    },
    registros_dni: {
      etiqueta: 'Registros DNI', corto: 'Reg. DNI', orden: 9,
      endpoint: '/registrosDNI/importar', pestania: '/registrosDNI',
      campos: ['casino', 'fecha'], requeridos: ['casino', 'fecha'], hashRecibido: false,
    },
  };

  // Motivos de "No se importa"
  const NO_IMPORTA = {
    online: 'Pertenece al sistema online/AADD',
    conserva: 'Solo se conserva (sin carga)',
    sin_importador: 'Sin importador en el sistema',
    no_reconocido: 'Formato no importable',
  };

  // ---- Estándar común ----
  const CASINOS = { CME: 1, CSF: 2, CRO: 3 };
  // Operador online -> id_plataforma para la carga masiva de AE
  // (1 = CityCenterOnline/CCO, 2 = Bplay.bet.ar, 1003 = Jugadon, 1004 = Betwarrior)
  const PLATAFORMAS_AE = { CITYCENTER: 1, BPLAY: 2, JUGADON: 1003, BETWARRIOR: 1004 };
  const MONEDAS = { ARS: ARS, USD: USD };

  // FAMILIA_TIPO -> clave de la central (o {no: motivo})
  const ESTANDAR_FISICO = {
    'MTM_CONTADORES': 'mtm_contador',
    'MTM_PRODUCIDO-BENEFICIO': 'mtm_producido', // CME/CSF: un TXT por moneda con producido + beneficio
    'MTM_PRODUCIDO': 'mtm_producido',
    'MTM_BENEFICIO': 'mtm_beneficio',
    'MESAS_PRODUCIDO': 'mesas_producido',
    'MESAS_CIERRE': 'mesas_cierres',
    'MESAS_MENSUAL': { no: 'sin_importador' },
    'BINGO_SESION': 'bingo',
    'BINGO_GANADORES': { no: 'conserva' },
    'BINGO_PARTIDAS': { no: 'conserva' },
    'AE_LISTADO': 'ae_masiva',
    'ACCESOS_REGISTROS-DNI': 'registros_dni',
  };
  const REGEX_ESTANDAR = /^(CME|CSF|CRO|BPLAY|CITYCENTER|BETWARRIOR|JUGADON)_(FISICO|ONLINE)_(MTM|MESAS|BINGO|JOL|AADD|AE|ACCESOS|AUDITORIA)_([A-Z0-9-]+)_(\d{4}-\d{2}-\d{2}--\d{4}-\d{2}-\d{2}|\d{4}-\d{2}-\d{2}|\d{4}-\d{2})(?:_(ARS|USD))?\.([A-Za-z0-9]+)$/i;

  // ---- Nombres viejos conocidos ----
  // Cada regla: test(nombre) -> null | {tipo?, id_casino?, id_plataforma?, id_moneda?, fecha?, no?}
  const f8 = (s) => s.substr(0, 4) + '-' + s.substr(4, 2) + '-' + s.substr(6, 2);        // yyyymmdd
  const fdmy = (d, m, y) => y + '-' + m.padStart(2, '0') + '-' + d.padStart(2, '0');
  const fechaLibre = (s) => {                                                              // dd-mm-yyyy | yyyy-mm-dd
    let m = s.match(/(\d{4})-(\d{2})-(\d{2})/); if (m) return m[1] + '-' + m[2] + '-' + m[3];
    m = s.match(/(\d{1,2})-(\d{1,2})-(\d{4})/); if (m) return fdmy(m[1], m[2], m[3]);
    return null;
  };
  const LEGADO = [
    // Online (JOL/AADD): se importan en otros sistemas
    { re: /(^|_)AADD(_|\.|$)|^BP_|^JDN_|^BETWARRIOR_|^avisos_|beneficio_diario_santafe|^hash_especificacion|^especificacion_|^Listadojugadores|^Resumen diario AADD/i,
      f: () => ({ no: 'online' }) },
    // Mesas: CME_ARS_25-01-2026_PRODUCIDO.csv / CRO_ARS_2026-02-02_cierresmesas.csv / CSF_USD_2025-05-02_CierreMesas.csv
    { re: /^(CME|CSF|CRO)_(ARS|USD)_([\d-]+)_(PRODUCIDO|CIERRE|CIERRES|CIERREMESAS|CIERRESMESAS)\b/i,
      f: (m) => ({ tipo: /PRODUCIDO/i.test(m[4]) ? 'mesas_producido' : 'mesas_cierres',
                   id_casino: CASINOS[m[1].toUpperCase()], id_moneda: MONEDAS[m[2].toUpperCase()], fecha: fechaLibre(m[3]) }) },
    // MTM Rosario (ZIP diario): CRO_ARS_Producidos_261002_261003104738.csv / CRO_USD_Beneficio_... ; 1a fecha = producción/corte
    { re: /^CRO_(ARS|USD)_(Producidos?|Beneficios?)_(\d{6})_\d+/i,
      f: (m) => ({ tipo: /^Prod/i.test(m[2]) ? 'mtm_producido' : 'mtm_beneficio', id_casino: 3,
                   id_moneda: MONEDAS[m[1].toUpperCase()], fecha: '20' + m[3].substr(0, 2) + '-' + m[3].substr(2, 2) + '-' + m[3].substr(4, 2) }) },
    // Contadores BOLDT exportados como 2026-10-02_2.csv: sufijo = código de casino (1 = CME, 2 = CSF, igual que 001_/002_)
    { re: /^(\d{4}-\d{2}-\d{2})_([12])\.(csv|txt)$/i, f: (m) => ({ id_casino: +m[2], fecha: m[1] }) },
    // Mesas legado: ROS02-02-2026.csv (CRO ARS), ROSD21-06-2022.csv (CRO USD), SFE01-07-2022.csv (CSF)
    { re: /^ROS(D?)(\d{2}-\d{2}-\d{4})/i,
      f: (m) => ({ tipo: 'mesas_producido', id_casino: 3, id_moneda: m[1] ? USD : ARS, fecha: fechaLibre(m[2]) }) },
    { re: /^SFE(\d{2}-\d{2}-\d{4})/i,
      f: (m) => ({ tipo: 'mesas_producido', id_casino: 2, fecha: fechaLibre(m[1]) }) },
    // AE físico Rosario: ae_bd_YYYYMMDD.csv
    { re: /^ae_bd_(\d{8})\.(csv|xlsx?)$/i, f: (m) => ({ tipo: 'ae_masiva', id_casino: 3, fecha: f8(m[1]) }) },
    // ae_bd con fecha+hora (14 dígitos, suele venir en ZIP con .md5): origen ambiguo
    { re: /^ae_bd_(\d{8})\d{6}\.(csv|xlsx?)$/i, f: (m) => ({ tipo: 'ae_masiva', fecha: f8(m[1]) }) },
    // AE online BetWarrior (nombre genérico confirmado por Ariel 01/10/2026)
    { re: /^ae-santa-fe-(\d{8})\d{6}\.csv$/i, f: (m) => ({ tipo: 'ae_masiva', id_plataforma: 1004, fecha: f8(m[1]) }) },
    // AE online CCOL
    { re: /^CCOL_AutoExcluidos_(\d{8})/i, f: (m) => ({ tipo: 'ae_masiva', id_plataforma: 1, fecha: f8(m[1]) }) },
    // Registros DNI
    { re: /^registros?_dni/i, f: () => ({ tipo: 'registros_dni' }) },
    // Beneficio generado (generar_beneficio_sfemel.html / esta central)
    { re: /^BeneficioGenerado-(\d)-(\d{6})-/i, f: (m) => ({ tipo: 'mtm_beneficio', id_casino: +m[1], fecha: m[2].substr(0, 4) + '-' + m[2].substr(4, 2) + '-01' }) },
    // BOLDT MTM: 001_ = Melincué, 002_ = Santa Fe; primera fecha = producción
    { re: /^00([12])_\D*(\d{8})/, f: (m) => ({ id_casino: +m[1], fecha: f8(m[2]) }) },
    { re: /^00([12])_/, f: (m) => ({ id_casino: +m[1] }) },
    // Bingo Rosario: "Resumen Sesion Jugadas 08-03-2020.csv" / "ResumenSesionBingo 29-11-2026.csv"
    { re: /Resumen\s*Sesion\s*(?:Jugadas|Bingo)?\s*(\d{1,2}-\d{1,2}-\d{4})/i, f: (m) => ({ tipo: 'bingo', fecha: fechaLibre(m[1]) }) },
  ];
  // Pista de moneda en nombres viejos (beneficios BOLDT/Rosario, mesas sin código)
  const MONEDA_EN_NOMBRE = [
    { re: /(^|[^a-z])(usd|dolar|dolares|dólar|dólares)([^a-z]|$)/i, id: USD },
    { re: /(^|[^a-z])(ars|pesos)([^a-z]|$)/i, id: ARS },
  ];

  // Extensiones que nunca son importables
  const EXT_NO_IMPORTABLE = {
    eml: 'conserva', pdf: 'conserva', lot: 'conserva', msg: 'conserva', jpg: 'conserva', jpeg: 'conserva', png: 'conserva', doc: 'conserva', docx: 'conserva',
  };

  // ---- Pistas por carpeta (al soltar/elegir una carpeta entera) ----
  // Se comparan las PALABRAS de la ruta (minúsculas, sin tildes). Solo completan lo que falta;
  // si contradicen al nombre o al contenido, la fila queda para elegir a mano.
  const RUTA_PISTAS = {
    casino: { cme: 1, melincue: 1, mel: 1, csf: 2, santafe: 2, sfe: 2, cro: 3, rosario: 3, ros: 3 },
    moneda: { ars: ARS, pesos: ARS, peso: ARS, usd: USD, dolar: USD, dolares: USD },
    // Tipo: se decide por combinación de palabras (ver detectores.js porRuta)
    tipo: {
      mesas: ['mesas', 'mesa', 'pano'],
      cierre: ['cierre', 'cierres', 'cierremesas', 'cierresmesas'],
      producido: ['producido', 'producidos'],
      beneficio: ['beneficio', 'beneficios'],
      contador: ['contador', 'contadores'],
      bingo: ['bingo', 'bingos'],
      ae: ['ae', 'autoexclusion', 'autoexclusiones', 'autoexcluidos'],
      dni: ['registrosdni'],
    },
  };

  CI.catalogo = {
    ARS, USD, TIPOS, NO_IMPORTA, CASINOS, PLATAFORMAS_AE, MONEDAS, RUTA_PISTAS,
    ESTANDAR_FISICO, REGEX_ESTANDAR, LEGADO, MONEDA_EN_NOMBRE, EXT_NO_IMPORTABLE,
    utils: { f8, fdmy, fechaLibre },
  };
})(window.CI);
