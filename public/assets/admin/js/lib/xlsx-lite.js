/**
 * Đọc / ghi .xlsx tối giản ngay trên trình duyệt, không dùng thư viện ngoài.
 * Ghi và đọc theo luồng (CompressionStream / DecompressionStream) để không giữ cả file XML trong RAM.
 */

export const MAX_SHEET_ROWS = 1048576; // Giới hạn của Excel cho một sheet, tính cả dòng tiêu đề.

const encoder = new TextEncoder();

const crcTable = Uint32Array.from({ length: 256 }, (_, n) => {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    return c >>> 0;
});

const crc32 = (bytes, crc) => {
    let c = crc;
    for (let i = 0; i < bytes.length; i++) c = crcTable[(c ^ bytes[i]) & 0xff] ^ (c >>> 8);
    return c;
};

/* ───────────────────────────── GHI FILE ───────────────────────────── */

const createZip = () => {
    const parts = [];
    const central = [];
    let offset = 0;

    const open = (name) => {
        const stream = new CompressionStream('deflate-raw');
        const writer = stream.writable.getWriter();
        const compressed = new Response(stream.readable).blob();
        let crc = 0xffffffff;
        let size = 0;

        return {
            async write(text) {
                const bytes = encoder.encode(text);
                crc = crc32(bytes, crc);
                size += bytes.length;
                await writer.write(bytes);
            },
            async close() {
                await writer.close();
                const data = await compressed;
                const nameBytes = encoder.encode(name);
                const meta = { nameBytes, crc: (crc ^ 0xffffffff) >>> 0, packed: data.size, size, offset };

                const header = new DataView(new ArrayBuffer(30));
                header.setUint32(0, 0x04034b50, true);
                header.setUint16(4, 20, true);
                header.setUint16(6, 0x0800, true);
                header.setUint16(8, 8, true);
                header.setUint16(12, 0x21, true);
                header.setUint32(14, meta.crc, true);
                header.setUint32(18, meta.packed, true);
                header.setUint32(22, size, true);
                header.setUint16(26, nameBytes.length, true);
                parts.push(header.buffer, nameBytes, data);
                offset += 30 + nameBytes.length + data.size;
                central.push(meta);
            },
        };
    };

    return {
        open,
        async add(name, text) {
            const entry = open(name);
            await entry.write(text);
            await entry.close();
        },
        finish() {
            const start = offset;
            for (const meta of central) {
                const record = new DataView(new ArrayBuffer(46));
                record.setUint32(0, 0x02014b50, true);
                record.setUint16(4, 20, true);
                record.setUint16(6, 20, true);
                record.setUint16(8, 0x0800, true);
                record.setUint16(10, 8, true);
                record.setUint16(14, 0x21, true);
                record.setUint32(16, meta.crc, true);
                record.setUint32(20, meta.packed, true);
                record.setUint32(24, meta.size, true);
                record.setUint16(28, meta.nameBytes.length, true);
                record.setUint32(42, meta.offset, true);
                parts.push(record.buffer, meta.nameBytes);
                offset += 46 + meta.nameBytes.length;
            }
            const end = new DataView(new ArrayBuffer(22));
            end.setUint32(0, 0x06054b50, true);
            end.setUint16(8, central.length, true);
            end.setUint16(10, central.length, true);
            end.setUint32(12, offset - start, true);
            end.setUint32(16, start, true);
            parts.push(end.buffer);

            return new Blob(parts, { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        },
    };
};

const escapeXml = (value) => String(value)
    // Bỏ ký tự điều khiển mà XML không chấp nhận (Excel sẽ báo file hỏng).
    .replace(/[^\t\n\r\u0020-\uD7FF\uE000-\uFFFD\u{10000}-\u{10FFFF}]/gu, '')
    // Chuỗi dạng _x0041_ có nghĩa riêng trong Excel nên phải tự thoát.
    .replace(/_(?=x[0-9A-Fa-f]{4}_)/g, '_x005F_')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/\r/g, '&#13;');

const columnName = (index) => {
    let name = '';
    for (let n = index + 1; n > 0; n = Math.floor((n - 1) / 26)) name = String.fromCharCode(65 + ((n - 1) % 26)) + name;
    return name;
};

const XML_HEAD = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

const STYLES = `${XML_HEAD}<styleSheet xmlns="${NS_MAIN}">`
    + '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
    + '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
    + '<font><sz val="11"/><color rgb="FF7A6F68"/><name val="Calibri"/></font></fonts>'
    + '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
    + '<fill><patternFill patternType="solid"><fgColor rgb="FF663B41"/></patternFill></fill>'
    + '<fill><patternFill patternType="solid"><fgColor rgb="FFF6F1EA"/></patternFill></fill></fills>'
    + '<borders count="2"><border/><border><left style="thin"><color rgb="FFE3DAD0"/></left><right style="thin"><color rgb="FFE3DAD0"/></right>'
    + '<top style="thin"><color rgb="FFE3DAD0"/></top><bottom style="thin"><color rgb="FFE3DAD0"/></bottom></border></borders>'
    + '<cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="4"><xf/>'
    + '<xf fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
    + '<xf numFmtId="49" borderId="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
    + '<xf fontId="2" fillId="3" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf>'
    + '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

/**
 * @param {{sheetName: string, columns: Array<{key: string, label: string, width: number, type: string, locked?: boolean, list?: string[]}>}} options
 */
export const createXlsxWriter = ({ sheetName, columns }) => {
    const zip = createZip();
    const letters = columns.map((_, i) => columnName(i));
    const sheets = [];
    let sheet = null;
    let row = 0;
    let buffer = '';

    const cell = (ref, value, style, numeric) => {
        if (value === '' || value === null || value === undefined) return `<c r="${ref}" s="${style}"/>`;
        if (numeric && Number.isFinite(Number(value))) return `<c r="${ref}" s="${style}"><v>${Number(value)}</v></c>`;
        return `<c r="${ref}" s="${style}" t="inlineStr"><is><t xml:space="preserve">${escapeXml(value)}</t></is></c>`;
    };

    const openSheet = async () => {
        const name = sheets.length ? `${sheetName} ${sheets.length + 1}` : sheetName;
        sheet = zip.open(`xl/worksheets/sheet${sheets.length + 1}.xml`);
        sheets.push(name);
        const lockedFirst = columns[0]?.locked;
        row = 1;
        await sheet.write(`${XML_HEAD}<worksheet xmlns="${NS_MAIN}"><sheetViews><sheetView workbookViewId="0">`
            + `<pane ${lockedFirst ? 'xSplit="1" ' : ''}ySplit="1" topLeftCell="${lockedFirst ? 'B2' : 'A2'}" activePane="${lockedFirst ? 'bottomRight' : 'bottomLeft'}" state="frozen"/>`
            + '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/><cols>'
            + columns.map((c, i) => `<col min="${i + 1}" max="${i + 1}" width="${c.width}" style="${c.locked ? 3 : 2}" customWidth="1"/>`).join('')
            + '</cols><sheetData><row r="1" ht="24" customHeight="1">'
            + columns.map((c, i) => cell(`${letters[i]}1`, c.label, 1)).join('')
            + '</row>');
    };

    const closeSheet = async () => {
        const lists = columns
            .map((c, i) => (c.list
                ? `<dataValidation type="list" allowBlank="1" showErrorMessage="1" sqref="${letters[i]}2:${letters[i]}${MAX_SHEET_ROWS}"><formula1>"${escapeXml(c.list.join(','))}"</formula1></dataValidation>`
                : ''))
            .filter(Boolean);
        await sheet.write(`${buffer}</sheetData><autoFilter ref="A1:${letters[letters.length - 1]}${row}"/>`
            + (lists.length ? `<dataValidations count="${lists.length}">${lists.join('')}</dataValidations>` : '')
            + '</worksheet>');
        buffer = '';
        await sheet.close();
        sheet = null;
    };

    return {
        /** Ghi thêm một lô dòng; mỗi dòng là mảng giá trị theo đúng thứ tự cột. */
        async addRows(rows) {
            for (const values of rows) {
                if (sheet && row >= MAX_SHEET_ROWS) await closeSheet();
                if (!sheet) await openSheet();
                row++;
                let xml = `<row r="${row}">`;
                for (let i = 0; i < columns.length; i++) {
                    xml += cell(letters[i] + row, values[i], columns[i].locked ? 3 : 2, columns[i].type === 'number');
                }
                buffer += `${xml}</row>`;
                if (buffer.length > 262144) {
                    await sheet.write(buffer);
                    buffer = '';
                }
            }
        },
        async finish() {
            if (!sheets.length) await openSheet();
            if (sheet) await closeSheet();

            await zip.add('[Content_Types].xml', `${XML_HEAD}<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">`
                + '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                + '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                + '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                + sheets.map((_, i) => `<Override PartName="/xl/worksheets/sheet${i + 1}.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>`).join('')
                + '</Types>');
            await zip.add('_rels/.rels', `${XML_HEAD}<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">`
                + `<Relationship Id="rId1" Type="${NS_REL}/officeDocument" Target="xl/workbook.xml"/></Relationships>`);
            await zip.add('xl/workbook.xml', `${XML_HEAD}<workbook xmlns="${NS_MAIN}" xmlns:r="${NS_REL}"><sheets>`
                + sheets.map((name, i) => `<sheet name="${escapeXml(name)}" sheetId="${i + 1}" r:id="rId${i + 1}"/>`).join('')
                + '</sheets></workbook>');
            await zip.add('xl/_rels/workbook.xml.rels', `${XML_HEAD}<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">`
                + sheets.map((_, i) => `<Relationship Id="rId${i + 1}" Type="${NS_REL}/worksheet" Target="worksheets/sheet${i + 1}.xml"/>`).join('')
                + `<Relationship Id="rId${sheets.length + 1}" Type="${NS_REL}/styles" Target="styles.xml"/></Relationships>`);
            await zip.add('xl/styles.xml', STYLES);

            return zip.finish();
        },
    };
};

/* ───────────────────────────── ĐỌC FILE ───────────────────────────── */

const openZip = async (file) => {
    const tailStart = Math.max(0, file.size - 65557);
    const tail = new DataView(await file.slice(tailStart).arrayBuffer());
    let end = -1;
    for (let i = tail.byteLength - 22; i >= 0; i--) {
        if (tail.getUint32(i, true) === 0x06054b50) {
            end = i;
            break;
        }
    }
    if (end < 0) throw new Error('File không phải định dạng .xlsx hợp lệ.');

    const count = tail.getUint16(end + 10, true);
    const size = tail.getUint32(end + 12, true);
    const start = tail.getUint32(end + 16, true);
    if (count === 0xffff || start === 0xffffffff) throw new Error('File quá lớn (ZIP64), hãy chia thành nhiều file nhỏ hơn.');

    const directory = await file.slice(start, start + size).arrayBuffer();
    const view = new DataView(directory);
    const decoder = new TextDecoder();
    const entries = new Map();
    for (let i = 0, at = 0; i < count; i++) {
        const nameLength = view.getUint16(at + 28, true);
        const name = decoder.decode(new Uint8Array(directory, at + 46, nameLength));
        entries.set(name, { method: view.getUint16(at + 10, true), packed: view.getUint32(at + 20, true), offset: view.getUint32(at + 42, true) });
        at += 46 + nameLength + view.getUint16(at + 30, true) + view.getUint16(at + 32, true);
    }

    return {
        async stream(name) {
            const entry = entries.get(name);
            if (!entry) return null;
            const local = new DataView(await file.slice(entry.offset, entry.offset + 30).arrayBuffer());
            const from = entry.offset + 30 + local.getUint16(26, true) + local.getUint16(28, true);
            const data = file.slice(from, from + entry.packed).stream();
            const bytes = entry.method === 0 ? data : data.pipeThrough(new DecompressionStream('deflate-raw'));
            return bytes.pipeThrough(new TextDecoderStream());
        },
    };
};

const readAll = async (stream) => {
    let text = '';
    if (stream) {
        const reader = stream.getReader();
        for (;;) {
            const { done, value } = await reader.read();
            if (done) break;
            text += value;
        }
    }
    return text;
};

/** Tách lần lượt từng phần tử <tag> từ luồng XML, mỗi lúc chỉ giữ một đoạn nhỏ. */
async function* elements(stream, tag) {
    const pattern = new RegExp(`<(?:\\w+:)?${tag}(?=[\\s/>])([^>]*?)(?:/>|>([\\s\\S]*?)</(?:\\w+:)?${tag}>)`, 'g');
    const reader = stream.getReader();
    let buffer = '';
    for (;;) {
        const { done, value } = await reader.read();
        if (done) return;
        buffer += value;
        let consumed = 0;
        pattern.lastIndex = 0;
        for (let match = pattern.exec(buffer); match; match = pattern.exec(buffer)) {
            consumed = pattern.lastIndex;
            yield { attributes: match[1], body: match[2] ?? '' };
        }
        if (consumed) buffer = buffer.slice(consumed);
    }
}

const ENTITIES = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'" };

const unescapeXml = (text) => (text.includes('&') || text.includes('_x')
    ? text
        .replace(/&(#x?[0-9a-fA-F]+|\w+);/g, (all, code) => {
            if (code[0] !== '#') return ENTITIES[code] ?? all;
            return String.fromCodePoint(code[1] === 'x' ? parseInt(code.slice(2), 16) : Number(code.slice(1)));
        })
        .replace(/_x([0-9A-Fa-f]{4})_/g, (_, hex) => String.fromCharCode(parseInt(hex, 16)))
    : text);

// Ghép mọi đoạn <t> (ô có định dạng từng phần bị Excel tách làm nhiều đoạn), bỏ phần phiên âm.
const textOf = (xml) => {
    const clean = xml.includes('rPh') ? xml.replace(/<(?:\w+:)?rPh[\s\S]*?<\/(?:\w+:)?rPh>/g, '') : xml;
    let text = '';
    for (const match of clean.matchAll(/<(?:\w+:)?t(?:\s[^>]*)?>([\s\S]*?)<\/(?:\w+:)?t>/g)) text += match[1];
    return unescapeXml(text);
};

const attribute = (attributes, name) => attributes.match(new RegExp(`(?:^|\\s)${name}="([^"]*)"`))?.[1];

const columnIndex = (ref) => {
    let index = 0;
    for (let i = 0; i < ref.length; i++) {
        const code = ref.charCodeAt(i);
        if (code < 65 || code > 90) break;
        index = index * 26 + code - 64;
    }
    return index - 1;
};

/**
 * Đọc lần lượt từng dòng của mọi sheet, theo đúng thứ tự sheet trong file.
 *
 * @returns {AsyncGenerator<{sheet: string, number: number, cells: string[]}>}
 */
export async function* readXlsxRows(file) {
    const zip = await openZip(file);
    const workbook = await readAll(await zip.stream('xl/workbook.xml'));
    const rels = await readAll(await zip.stream('xl/_rels/workbook.xml.rels'));

    const targets = new Map();
    for (const [, attributes] of rels.matchAll(/<(?:\w+:)?Relationship\s([^>]*)>/g)) {
        const target = attribute(attributes, 'Target') ?? '';
        targets.set(attribute(attributes, 'Id'), target.startsWith('/') ? target.slice(1) : `xl/${target}`);
    }

    const shared = [];
    const sharedStream = await zip.stream('xl/sharedStrings.xml');
    if (sharedStream) {
        for await (const item of elements(sharedStream, 'si')) shared.push(textOf(item.body));
    }

    for (const [, attributes] of workbook.matchAll(/<(?:\w+:)?sheet\s([^>]*)>/g)) {
        const sheet = unescapeXml(attribute(attributes, 'name') ?? '');
        const stream = await zip.stream(targets.get(attribute(attributes, 'r:id')) ?? '');
        if (!stream) continue;

        let number = 0;
        for await (const row of elements(stream, 'row')) {
            number = Number(attribute(row.attributes, 'r') ?? number + 1);
            const cells = [];
            let column = -1;
            for (const match of row.body.matchAll(/<(?:\w+:)?c(?=[\s/>])([^>]*?)(?:\/>|>([\s\S]*?)<\/(?:\w+:)?c>)/g)) {
                const ref = attribute(match[1], 'r');
                column = ref ? columnIndex(ref) : column + 1;
                const body = match[2];
                if (!body) continue;
                const type = attribute(match[1], 't');
                if (type === 'inlineStr') {
                    cells[column] = textOf(body);
                    continue;
                }
                const value = body.match(/<(?:\w+:)?v(?:\s[^>]*)?>([\s\S]*?)<\/(?:\w+:)?v>/)?.[1];
                if (value === undefined) continue;
                if (type === 's') cells[column] = shared[Number(value)] ?? '';
                else if (type === 'b') cells[column] = value === '1' ? 'Có' : 'Không';
                else cells[column] = unescapeXml(value);
            }
            yield { sheet, number, cells };
        }
    }
}
