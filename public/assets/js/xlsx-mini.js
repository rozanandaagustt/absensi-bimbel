/* Pembaca dan pembuat file .xlsx sederhana, tanpa pustaka luar. */
window.XlsxMini = (() => {
  'use strict';
  const enc = new TextEncoder();
  const xmlEsc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const HEAD = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
  const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
  const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

  const CRC = Array.from({ length: 256 }, (_, n) => {
    for (let k = 0; k < 8; k += 1) n = n & 1 ? 0xedb88320 ^ (n >>> 1) : n >>> 1;
    return n >>> 0;
  });
  const crc32 = (bytes) => (bytes.reduce((c, b) => CRC[(c ^ b) & 255] ^ (c >>> 8), 0xffffffff) ^ 0xffffffff) >>> 0;

  /** ZIP tanpa kompresi. */
  function zip(files) {
    const parts = [];
    const central = [];
    let offset = 0;
    const rec = (size, fields) => {
      const view = new DataView(new ArrayBuffer(size));
      fields.forEach(([at, value, bytes]) => view[bytes === 4 ? 'setUint32' : 'setUint16'](at, value, true));
      return new Uint8Array(view.buffer);
    };
    for (const [name, text] of Object.entries(files)) {
      const n = enc.encode(name);
      const data = enc.encode(text);
      const crc = crc32(data);
      const local = rec(30, [[0, 0x04034b50, 4], [4, 20], [6, 0x800], [12, 33], [14, crc, 4], [18, data.length, 4], [22, data.length, 4], [26, n.length]]);
      parts.push(local, n, data);
      central.push(rec(46, [[0, 0x02014b50, 4], [4, 20], [6, 20], [8, 0x800], [14, 33], [16, crc, 4], [20, data.length, 4], [24, data.length, 4], [28, n.length], [42, offset, 4]]), n);
      offset += local.length + n.length + data.length;
    }
    const count = central.length / 2;
    const size = central.reduce((a, p) => a + p.length, 0);
    return new Blob([...parts, ...central, rec(22, [[0, 0x06054b50, 4], [8, count], [10, count], [12, size, 4], [16, offset, 4]])],
      { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
  }

  const kolom = (i) => String.fromCharCode(65 + i);
  const sel = (ref, text, style) => `<c r="${ref}" s="${style}" t="inlineStr"><is><t xml:space="preserve">${xmlEsc(text)}</t></is></c>`;
  const baris = (cells, r, style) => `<row r="${r}">${cells.map((t, i) => (t === '' ? '' : sel(kolom(i) + r, t, style))).join('')}</row>`;

  /** sheets: [{ nama, lebar: [], baris: [[...]], validasi: [{ range, formula }] }]. Baris pertama menjadi judul. */
  function buat(sheets) {
    const files = {
      '[Content_Types].xml': `${HEAD}<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>${sheets.map((_, i) => `<Override PartName="/xl/worksheets/sheet${i + 1}.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>`).join('')}</Types>`,
      '_rels/.rels': `${HEAD}<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="${REL}/officeDocument" Target="xl/workbook.xml"/></Relationships>`,
      'xl/workbook.xml': `${HEAD}<workbook xmlns="${NS}" xmlns:r="${REL}"><sheets>${sheets.map((s, i) => `<sheet name="${xmlEsc(s.nama)}" sheetId="${i + 1}" r:id="rId${i + 1}"/>`).join('')}</sheets></workbook>`,
      'xl/_rels/workbook.xml.rels': `${HEAD}<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">${sheets.map((_, i) => `<Relationship Id="rId${i + 1}" Type="${REL}/worksheet" Target="worksheets/sheet${i + 1}.xml"/>`).join('')}<Relationship Id="rId${sheets.length + 1}" Type="${REL}/styles" Target="styles.xml"/></Relationships>`,
      // Gaya 1 = teks (angka 0 di depan nomor HP tidak hilang), gaya 2 = judul.
      'xl/styles.xml': `${HEAD}<styleSheet xmlns="${NS}"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0F4845"/></patternFill></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="3"><xf xfId="0"/><xf xfId="0" numFmtId="49" applyNumberFormat="1"/><xf xfId="0" numFmtId="49" fontId="1" fillId="2" applyNumberFormat="1" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>`,
    };
    sheets.forEach((s, i) => {
      const validasi = s.validasi || [];
      files[`xl/worksheets/sheet${i + 1}.xml`] = `${HEAD}<worksheet xmlns="${NS}">`
        + '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        + `<sheetFormatPr defaultRowHeight="15"/><cols>${s.lebar.map((w, c) => `<col min="${c + 1}" max="${c + 1}" width="${w}" style="1" customWidth="1"/>`).join('')}</cols>`
        + `<sheetData>${s.baris.map((row, r) => baris(row, r + 1, r === 0 ? 2 : 1)).join('')}</sheetData>`
        + (validasi.length ? `<dataValidations count="${validasi.length}">${validasi.map((v) => `<dataValidation type="list" allowBlank="1" showErrorMessage="1" sqref="${v.range}"><formula1>${xmlEsc(v.formula)}</formula1></dataValidation>`).join('')}</dataValidations>` : '')
        + '</worksheet>';
    });
    return zip(files);
  }

  /** Isi semua file di dalam ZIP, dibuka saat diminta. */
  function unzip(buffer) {
    const view = new DataView(buffer);
    let end = buffer.byteLength - 22;
    while (end >= 0 && view.getUint32(end, true) !== 0x06054b50) end -= 1;
    if (end < 0) throw new Error('File bukan .xlsx yang valid.');
    const entries = new Map();
    let at = view.getUint32(end + 16, true);
    for (let i = 0; i < view.getUint16(end + 10, true); i += 1) {
      const method = view.getUint16(at + 10, true);
      const size = view.getUint32(at + 20, true);
      const nameLength = view.getUint16(at + 28, true);
      const local = view.getUint32(at + 42, true);
      const name = new TextDecoder().decode(new Uint8Array(buffer, at + 46, nameLength));
      const start = local + 30 + view.getUint16(local + 26, true) + view.getUint16(local + 28, true);
      entries.set(name, { method, bytes: new Uint8Array(buffer, start, size) });
      at += 46 + nameLength + view.getUint16(at + 30, true) + view.getUint16(at + 32, true);
    }
    return async (name) => {
      const entry = entries.get(name);
      if (!entry) return null;
      let stream = new Blob([entry.bytes]).stream();
      if (entry.method === 8) {
        if (!window.DecompressionStream) throw new Error('Browser ini terlalu lama untuk membaca Excel. Perbarui Chrome atau Edge.');
        stream = stream.pipeThrough(new DecompressionStream('deflate-raw'));
      }
      return new DOMParser().parseFromString(await new Response(stream).text(), 'application/xml');
    };
  }

  const semua = (node, tag) => [...node.getElementsByTagNameNS('*', tag)];
  const teks = (node) => semua(node, 't').filter((t) => t.parentNode.localName !== 'rPh').map((t) => t.textContent).join('');

  /** Baris lembar "nama" (atau lembar pertama): [{ nomor, sel: [teks] }]. */
  async function baca(buffer, nama) {
    const buka = unzip(buffer);
    const workbook = await buka('xl/workbook.xml');
    const rels = await buka('xl/_rels/workbook.xml.rels');
    if (!workbook || !rels) throw new Error('File bukan .xlsx yang valid.');
    const sheets = semua(workbook, 'sheet');
    const sheet = sheets.find((s) => s.getAttribute('name') === nama) || sheets[0];
    const id = sheet.getAttributeNS(REL, 'id') || sheet.getAttribute('r:id');
    const target = semua(rels, 'Relationship').find((r) => r.getAttribute('Id') === id).getAttribute('Target');
    const xml = await buka(target.startsWith('/') ? target.slice(1) : `xl/${target}`);
    const sharedXml = await buka('xl/sharedStrings.xml');
    const shared = sharedXml ? semua(sharedXml, 'si').map(teks) : [];

    return semua(xml, 'row').map((row, i) => {
      const cells = [];
      semua(row, 'c').forEach((c, urut) => {
        const huruf = (c.getAttribute('r') || '').replace(/\d/g, '');
        const col = huruf ? [...huruf].reduce((n, h) => n * 26 + h.charCodeAt(0) - 64, 0) - 1 : urut;
        const type = c.getAttribute('t');
        let value = type === 'inlineStr' ? teks(c) : (semua(c, 'v')[0]?.textContent ?? '');
        if (type === 's') value = shared[Number(value)] ?? '';
        // Nomor HP panjang bisa tersimpan sebagai 6.28E+12.
        else if (!type && /^\d+(\.\d+)?E\+?\d+$/i.test(value)) value = Number(value).toFixed(0);
        cells[col] = value.trim();
      });
      return { nomor: Number(row.getAttribute('r')) || i + 1, sel: cells };
    });
  }

  return { buat, baca };
})();
