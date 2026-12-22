/**
 * Compact, dependency-free QR Code encoder (ISO/IEC 18004, Byte mode, ECC Level M, Versions 1-8).
 * Handles URLs up to 152 UTF-8 bytes with zero external CDN dependencies.
 */
(function () {
    'use strict';

    // GF(256) log/antilog tables (primitive polynomial 0x11d)
    const EXP = new Uint8Array(512);
    const LOG = new Uint8Array(256);
    {
        let x = 1;
        for (let i = 0; i < 255; i++) {
            EXP[i] = x;
            LOG[x] = i;
            x <<= 1;
            if (x & 0x100) x ^= 0x11d;
        }
        for (let i = 255; i < 512; i++) EXP[i] = EXP[i - 255];
    }

    function gfMul(a, b) {
        return a === 0 || b === 0 ? 0 : EXP[LOG[a] + LOG[b]];
    }

    function rsGenPoly(ecLen) {
        let poly = [1];
        for (let i = 0; i < ecLen; i++) {
            const next = new Array(poly.length + 1).fill(0);
            for (let j = 0; j < poly.length; j++) {
                next[j] ^= poly[j];
                next[j + 1] ^= gfMul(poly[j], EXP[i]);
            }
            poly = next;
        }
        return poly;
    }

    function rsEncode(data, ecLen) {
        const gen = rsGenPoly(ecLen);
        const rem = new Uint8Array(ecLen);
        for (let i = 0; i < data.length; i++) {
            const factor = data[i] ^ rem[0];
            rem.copyWithin(0, 1);
            rem[ecLen - 1] = 0;
            for (let j = 0; j < ecLen; j++) {
                rem[j] ^= gfMul(gen[j + 1], factor);
            }
        }
        return rem;
    }

    // Version specs for ECC Level M: [version, totalDataBytes, ecPerBlock, blocksGroup1, dataPerBlock1, blocksGroup2, dataPerBlock2, alignCoords]
    const VERSIONS_M = [
        [1, 16, 10, 1, 16, 0, 0, []],
        [2, 28, 16, 1, 28, 0, 0, [6, 18]],
        [3, 44, 26, 1, 44, 0, 0, [6, 22]],
        [4, 64, 18, 2, 32, 0, 0, [6, 26]],
        [5, 86, 24, 2, 43, 0, 0, [6, 30]],
        [6, 108, 16, 4, 27, 0, 0, [6, 34]],
        [7, 124, 18, 4, 31, 0, 0, [6, 22, 38]],
        [8, 154, 22, 2, 38, 2, 39, [6, 24, 42]],
    ];

    function encodeMatrix(text) {
        const bytes = new TextEncoder().encode(text);
        const spec = VERSIONS_M.find((v) => bytes.length + 3 <= v[1]);
        if (!spec) {
            throw new Error('URL muito longa para o QR Code.');
        }

        const [ver, totalData, ecPerBlock, b1, d1, b2, d2, align] = spec;
        const size = ver * 4 + 17;

        // 1. Build bit stream: Mode 0100 (Byte) + 8-bit length + bytes + terminator + pad
        const bits = [];
        const pushBits = (val, len) => {
            for (let i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1);
        };

        pushBits(0b0100, 4);
        pushBits(bytes.length, 8);
        for (const b of bytes) pushBits(b, 8);

        const capBits = totalData * 8;
        pushBits(0, Math.min(4, capBits - bits.length));
        while (bits.length % 8 !== 0) bits.push(0);

        const dataBytes = [];
        for (let i = 0; i < bits.length; i += 8) {
            let v = 0;
            for (let j = 0; j < 8; j++) v = (v << 1) | bits[i + j];
            dataBytes.push(v);
        }
        const pad = [0xec, 0x11];
        for (let i = 0; dataBytes.length < totalData; i++) {
            dataBytes.push(pad[i % 2]);
        }

        // 2. Split into RS blocks & interleave
        const dataBlocks = [];
        const ecBlocks = [];
        let offset = 0;
        for (let i = 0; i < b1; i++) {
            const blk = dataBytes.slice(offset, offset + d1);
            offset += d1;
            dataBlocks.push(blk);
            ecBlocks.push(rsEncode(blk, ecPerBlock));
        }
        for (let i = 0; i < b2; i++) {
            const blk = dataBytes.slice(offset, offset + d2);
            offset += d2;
            dataBlocks.push(blk);
            ecBlocks.push(rsEncode(blk, ecPerBlock));
        }

        const codewords = [];
        const maxDataLen = Math.max(d1, d2);
        for (let i = 0; i < maxDataLen; i++) {
            for (const blk of dataBlocks) if (i < blk.length) codewords.push(blk[i]);
        }
        for (let i = 0; i < ecPerBlock; i++) {
            for (const ec of ecBlocks) codewords.push(ec[i]);
        }

        // 3. Matrix & function patterns
        const mat = Array.from({ length: size }, () => new Int8Array(size).fill(-1));
        const isFunc = Array.from({ length: size }, () => new Uint8Array(size));

        const setFunc = (r, c, val) => {
            if (r >= 0 && r < size && c >= 0 && c < size) {
                mat[r][c] = val ? 1 : 0;
                isFunc[r][c] = 1;
            }
        };

        // Finder patterns + separators
        const drawFinder = (r0, c0) => {
            for (let dr = -1; dr <= 7; dr++) {
                for (let dc = -1; dc <= 7; dc++) {
                    const r = r0 + dr;
                    const c = c0 + dc;
                    if (r < 0 || r >= size || c < 0 || c >= size) continue;
                    const dist = Math.max(Math.abs(dr - 3), Math.abs(dc - 3));
                    setFunc(r, c, dist !== 2 && dist !== 4);
                }
            }
        };
        drawFinder(0, 0);
        drawFinder(0, size - 7);
        drawFinder(size - 7, 0);

        // Timing patterns
        for (let i = 8; i < size - 8; i++) {
            setFunc(6, i, i % 2 === 0);
            setFunc(i, 6, i % 2 === 0);
        }

        // Alignment patterns
        for (const r of align) {
            for (const c of align) {
                if ((r === 6 && c === 6) || (r === 6 && c === size - 7) || (r === size - 7 && c === 6)) continue;
                for (let dr = -2; dr <= 2; dr++) {
                    for (let dc = -2; dc <= 2; dc++) {
                        setFunc(r + dr, c + dc, Math.max(Math.abs(dr), Math.abs(dc)) !== 1);
                    }
                }
            }
        }

        // Reserve format info + dark module
        for (let i = 0; i <= 8; i++) {
            if (!isFunc[8][i]) setFunc(8, i, 0);
            if (!isFunc[i][8]) setFunc(i, 8, 0);
        }
        for (let i = size - 8; i < size; i++) {
            setFunc(8, i, 0);
            setFunc(i, 8, 0);
        }
        setFunc(size - 8, 8, 1);

        // Version info for ver >= 7
        if (ver >= 7) {
            let rem = ver;
            for (let i = 0; i < 12; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
            const vBits = (ver << 12) | rem;
            for (let i = 0; i < 18; i++) {
                const bit = (vBits >>> i) & 1;
                const a = size - 11 + (i % 3);
                const b = Math.floor(i / 3);
                setFunc(a, b, bit);
                setFunc(b, a, bit);
            }
        }

        // 4. Place data bits in zigzag + apply Mask 0: (r + c) % 2 === 0
        let bitIdx = 0;
        const totalBits = codewords.length * 8;
        for (let right = size - 1; right >= 1; right -= 2) {
            if (right === 6) right = 5;
            for (let vert = 0; vert < size; vert++) {
                for (let j = 0; j < 2; j++) {
                    const c = right - j;
                    const upward = ((right + 1) & 2) === 0;
                    const r = upward ? size - 1 - vert : vert;
                    if (!isFunc[r][c]) {
                        let bit = 0;
                        if (bitIdx < totalBits) {
                            bit = (codewords[bitIdx >>> 3] >>> (7 - (bitIdx & 7))) & 1;
                            bitIdx++;
                        }
                        if ((r + c) % 2 === 0) bit ^= 1; // Mask 0
                        mat[r][c] = bit;
                    }
                }
            }
        }

        // 5. Write format info for ECC M (00) + Mask 0 (000) -> data=0b00000 -> BCH = 0x5412
        const fmt = 0x5412;
        for (let i = 0; i <= 5; i++) mat[8][i] = (fmt >>> i) & 1;
        mat[8][7] = (fmt >>> 6) & 1;
        mat[8][8] = (fmt >>> 7) & 1;
        mat[7][8] = (fmt >>> 8) & 1;
        for (let i = 9; i < 15; i++) mat[14 - i][8] = (fmt >>> i) & 1;

        for (let i = 0; i < 8; i++) mat[size - 1 - i][8] = (fmt >>> i) & 1;
        for (let i = 8; i < 15; i++) mat[8][size - 15 + i] = (fmt >>> i) & 1;
        mat[size - 8][8] = 1;

        return mat;
    }

    function drawToCanvas(canvas, text, opts) {
        const options = Object.assign({ dark: '#21181A', light: '#FFFFFF', margin: 2 }, opts || {});
        const mat = encodeMatrix(text);
        const n = mat.length;
        const total = n + options.margin * 2;
        const size = canvas.width || 220;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = options.light;
        ctx.fillRect(0, 0, size, size);

        const cell = size / total;
        ctx.fillStyle = options.dark;
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                if (mat[r][c] === 1) {
                    const x = Math.floor((c + options.margin) * cell);
                    const y = Math.floor((r + options.margin) * cell);
                    const w = Math.ceil((c + options.margin + 1) * cell) - x;
                    const h = Math.ceil((r + options.margin + 1) * cell) - y;
                    ctx.fillRect(x, y, w, h);
                }
            }
        }
    }

    window.QRCodeMini = { drawToCanvas, encodeMatrix };
})();
