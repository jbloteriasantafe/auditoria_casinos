/*
 * Central de Importaciones — utilidades sin dependencias externas.
 *  - CI.zip.leer(blob): lee un ZIP (stored/deflate) usando DecompressionStream nativo del navegador.
 *  - CI.Sha256: SHA-256 incremental en JS puro (crypto.subtle no existe fuera de https/localhost).
 */
window.CI = window.CI || {};

(function (CI) {
  'use strict';

  /* ---------------- ZIP ---------------- */
  const decLatin1 = new TextDecoder('windows-1252');
  const decUtf8 = new TextDecoder('utf-8');

  async function inflarRaw(bytes) {
    if (typeof DecompressionStream === 'undefined') {
      throw new Error('El navegador no soporta descomprimir ZIP (actualizar Chrome/Firefox).');
    }
    const stream = new Blob([bytes]).stream().pipeThrough(new DecompressionStream('deflate-raw'));
    return await new Response(stream).blob();
  }

  // Devuelve [{nombre, blob}] con los archivos (no carpetas) del ZIP.
  async function leer(blob) {
    const buf = new Uint8Array(await blob.arrayBuffer());
    const dv = new DataView(buf.buffer);
    // End Of Central Directory: firma 0x06054b50, buscando desde el final (comentario <= 65535)
    let eocd = -1;
    for (let i = buf.length - 22; i >= Math.max(0, buf.length - 65557); i--) {
      if (dv.getUint32(i, true) === 0x06054b50) { eocd = i; break; }
    }
    if (eocd < 0) throw new Error('ZIP inválido o dañado');
    const total = dv.getUint16(eocd + 10, true);
    let p = dv.getUint32(eocd + 16, true);
    const salida = [];
    for (let n = 0; n < total; n++) {
      if (dv.getUint32(p, true) !== 0x02014b50) throw new Error('ZIP: directorio central inválido');
      const flags = dv.getUint16(p + 8, true);
      const metodo = dv.getUint16(p + 10, true);
      const tamComp = dv.getUint32(p + 20, true);
      const lenNombre = dv.getUint16(p + 28, true);
      const lenExtra = dv.getUint16(p + 30, true);
      const lenComent = dv.getUint16(p + 32, true);
      const offLocal = dv.getUint32(p + 42, true);
      const bNombre = buf.subarray(p + 46, p + 46 + lenNombre);
      const nombre = (flags & 0x800) ? decUtf8.decode(bNombre) : decLatin1.decode(bNombre);
      p += 46 + lenNombre + lenExtra + lenComent;

      if (nombre.endsWith('/')) continue; // carpeta
      const base = nombre.split('/').pop();
      if (nombre.startsWith('__MACOSX/') || base.startsWith('.')) continue;
      if (flags & 0x1) throw new Error('ZIP con contraseña: ' + nombre);

      const lnNombre = dv.getUint16(offLocal + 26, true);
      const lnExtra = dv.getUint16(offLocal + 28, true);
      const ini = offLocal + 30 + lnNombre + lnExtra;
      const datos = buf.subarray(ini, ini + tamComp);
      let contenido;
      if (metodo === 0) contenido = new Blob([datos]);
      else if (metodo === 8) contenido = await inflarRaw(datos);
      else throw new Error('ZIP: método de compresión no soportado (' + metodo + ') en ' + nombre);
      salida.push({ nombre: base, ruta: nombre, blob: contenido });
    }
    return salida;
  }

  CI.zip = { leer };

  /* ---------------- SHA-256 ---------------- */
  const K = new Uint32Array([
    0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
    0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
    0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
    0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
    0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
    0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
    0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
    0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2,
  ]);

  class Sha256 {
    constructor() {
      this.h = new Uint32Array([0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19]);
      this.w = new Uint32Array(64);
      this.resto = new Uint8Array(64);
      this.lenResto = 0;
      this.total = 0;
    }
    _bloque(b, o) {
      const w = this.w, h = this.h;
      for (let i = 0; i < 16; i++) {
        w[i] = (b[o + 4 * i] << 24) | (b[o + 4 * i + 1] << 16) | (b[o + 4 * i + 2] << 8) | b[o + 4 * i + 3];
      }
      for (let i = 16; i < 64; i++) {
        const x = w[i - 15], y = w[i - 2];
        const s0 = ((x >>> 7) | (x << 25)) ^ ((x >>> 18) | (x << 14)) ^ (x >>> 3);
        const s1 = ((y >>> 17) | (y << 15)) ^ ((y >>> 19) | (y << 13)) ^ (y >>> 10);
        w[i] = (w[i - 16] + s0 + w[i - 7] + s1) | 0;
      }
      let a = h[0], bb = h[1], c = h[2], d = h[3], e = h[4], f = h[5], g = h[6], hh = h[7];
      for (let i = 0; i < 64; i++) {
        const S1 = ((e >>> 6) | (e << 26)) ^ ((e >>> 11) | (e << 21)) ^ ((e >>> 25) | (e << 7));
        const ch = (e & f) ^ (~e & g);
        const t1 = (hh + S1 + ch + K[i] + w[i]) | 0;
        const S0 = ((a >>> 2) | (a << 30)) ^ ((a >>> 13) | (a << 19)) ^ ((a >>> 22) | (a << 10));
        const mj = (a & bb) ^ (a & c) ^ (bb & c);
        const t2 = (S0 + mj) | 0;
        hh = g; g = f; f = e; e = (d + t1) | 0; d = c; c = bb; bb = a; a = (t1 + t2) | 0;
      }
      h[0] += a; h[1] += bb; h[2] += c; h[3] += d; h[4] += e; h[5] += f; h[6] += g; h[7] += hh;
    }
    update(bytes) {
      let i = 0;
      this.total += bytes.length;
      if (this.lenResto > 0) {
        while (this.lenResto < 64 && i < bytes.length) this.resto[this.lenResto++] = bytes[i++];
        if (this.lenResto === 64) { this._bloque(this.resto, 0); this.lenResto = 0; }
      }
      for (; i + 64 <= bytes.length; i += 64) this._bloque(bytes, i);
      while (i < bytes.length) this.resto[this.lenResto++] = bytes[i++];
      return this;
    }
    hex() {
      const bits = this.total * 8;
      const pad = new Uint8Array(((this.lenResto < 56) ? 56 : 120) - this.lenResto + 8);
      pad[0] = 0x80;
      const hi = Math.floor(bits / 0x100000000), lo = bits >>> 0;
      const n = pad.length;
      pad[n - 8] = hi >>> 24; pad[n - 7] = hi >>> 16; pad[n - 6] = hi >>> 8; pad[n - 5] = hi;
      pad[n - 4] = lo >>> 24; pad[n - 3] = lo >>> 16; pad[n - 2] = lo >>> 8; pad[n - 1] = lo;
      this.total -= pad.length; // no contar el padding
      this.update(pad);
      let out = '';
      for (let i = 0; i < 8; i++) out += (this.h[i] >>> 0).toString(16).padStart(8, '0');
      return out;
    }
  }
  CI.Sha256 = Sha256;

  // MD5 (SparkMD5, mismo algoritmo que public/js/md5.js) + SHA-256 en bloques de 2MB.
  CI.calcularHashes = async function (blob, onProgreso) {
    const CHUNK = 2 * 1024 * 1024;
    const md5 = new SparkMD5.ArrayBuffer();
    const sha = new Sha256();
    for (let off = 0; off < blob.size; off += CHUNK) {
      const ab = await blob.slice(off, off + CHUNK).arrayBuffer();
      md5.append(ab);
      sha.update(new Uint8Array(ab));
      if (onProgreso) onProgreso(Math.min(1, (off + CHUNK) / blob.size));
    }
    return { md5: md5.end(), sha256: sha.hex() };
  };
})(window.CI);
