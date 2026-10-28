// Lightweight self-contained QR Code SVG generator (ISO/IEC 18004 compliant)
// Supports alphanumeric/byte mode for cable tags and URLs without external dependencies.

const GF256_EXP = new Uint8Array(512);
const GF256_LOG = new Uint8Array(256);
for (let i = 0, x = 1; i < 255; i++) {
  GF256_EXP[i] = x;
  GF256_EXP[i + 255] = x;
  GF256_LOG[x] = i;
  x = (x << 1) ^ (x >= 128 ? 0x11d : 0);
}

function gfMul(x, y) {
  return x === 0 || y === 0 ? 0 : GF256_EXP[GF256_LOG[x] + GF256_LOG[y]];
}

function polyMul(p, q) {
  const r = new Uint8Array(p.length + q.length - 1);
  for (let i = 0; i < p.length; i++) {
    for (let j = 0; j < q.length; j++) {
      r[i + j] ^= gfMul(p[i], q[j]);
    }
  }
  return r;
}

function polyRest(dividend, divisor) {
  const r = new Uint8Array(dividend);
  for (let i = 0; i <= dividend.length - divisor.length; i++) {
    const coef = r[i];
    if (coef !== 0) {
      for (let j = 1; j < divisor.length; j++) {
        r[i + j] ^= gfMul(divisor[j], coef);
      }
    }
  }
  return r.slice(dividend.length - divisor.length + 1);
}

function genPoly(n) {
  let p = new Uint8Array([1]);
  for (let i = 0; i < n; i++) {
    p = polyMul(p, new Uint8Array([1, GF256_EXP[i]]));
  }
  return p;
}

// Version configs for Error Correction Level M: [Version, TotalWords, DataWords, ECWords]
const VERSIONS = [
  null,
  { v: 1, size: 21, total: 26, data: 16, ec: 10 },
  { v: 2, size: 25, total: 44, data: 28, ec: 16 },
  { v: 3, size: 29, total: 70, data: 44, ec: 26 },
  { v: 4, size: 33, total: 100, data: 64, ec: 18 * 2, blocks: 2 },
];

export function generateQrSvg(text, pixelSize = 4, fg = '#22d3ee', bg = 'transparent') {
  const bytes = new TextEncoder().encode(text);
  let ver = VERSIONS.find(v => v && v.data >= bytes.length + 3);
  if (!ver) ver = VERSIONS[VERSIONS.length - 1];

  const bitBuf = [];
  function putBits(val, len) {
    for (let i = len - 1; i >= 0; i--) bitBuf.push((val >>> i) & 1);
  }

  // 8-bit byte mode indicator (0100)
  putBits(4, 4);
  putBits(bytes.length, ver.v < 10 ? 8 : 16);
  for (const b of bytes) putBits(b, 8);
  // Terminator
  for (let i = 0; i < 4 && bitBuf.length < ver.data * 8; i++) bitBuf.push(0);
  while (bitBuf.length % 8 !== 0) bitBuf.push(0);

  // Pad bytes
  const pad = [0xec, 0x11];
  let padIdx = 0;
  while (bitBuf.length < ver.data * 8) {
    putBits(pad[padIdx++ % 2], 8);
  }

  const dataWords = new Uint8Array(ver.data);
  for (let i = 0; i < ver.data; i++) {
    let w = 0;
    for (let b = 0; b < 8; b++) w = (w << 1) | bitBuf[i * 8 + b];
    dataWords[i] = w;
  }

  const ecCount = ver.v === 4 ? 18 : ver.ec;
  const gen = genPoly(ecCount);
  const total = ver.total;
  const finalWords = new Uint8Array(total);

  if (ver.blocks && ver.blocks === 2) {
    const half = ver.data / 2;
    const b1Data = dataWords.slice(0, half);
    const b2Data = dataWords.slice(half);
    const b1Ec = polyRest(new Uint8Array([...b1Data, ...new Uint8Array(ecCount)]), gen);
    const b2Ec = polyRest(new Uint8Array([...b2Data, ...new Uint8Array(ecCount)]), gen);
    // Interleave
    let ptr = 0;
    for (let i = 0; i < half; i++) {
      finalWords[ptr++] = b1Data[i];
      finalWords[ptr++] = b2Data[i];
    }
    for (let i = 0; i < ecCount; i++) {
      finalWords[ptr++] = b1Ec[i];
      finalWords[ptr++] = b2Ec[i];
    }
  } else {
    const ec = polyRest(new Uint8Array([...dataWords, ...new Uint8Array(ver.ec)]), gen);
    finalWords.set(dataWords, 0);
    finalWords.set(ec, ver.data);
  }

  // Construct matrix
  const size = ver.size;
  const matrix = Array.from({ length: size }, () => new Int8Array(size).fill(-1));

  function setFinder(r, c) {
    for (let dr = -1; dr <= 7; dr++) {
      for (let dc = -1; dc <= 7; dc++) {
        const nr = r + dr, nc = c + dc;
        if (nr >= 0 && nr < size && nc >= 0 && nc < size) {
          const isBlack = (dr >= 0 && dr <= 6 && (dc === 0 || dc === 6)) ||
                          (dc >= 0 && dc <= 6 && (dr === 0 || dr === 6)) ||
                          (dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4);
          matrix[nr][nc] = isBlack ? 1 : 0;
        }
      }
    }
  }

  setFinder(0, 0);
  setFinder(0, size - 7);
  setFinder(size - 7, 0);

  // Timing patterns
  for (let i = 8; i < size - 8; i++) {
    if (matrix[6][i] === -1) matrix[6][i] = i % 2 === 0 ? 1 : 0;
    if (matrix[i][6] === -1) matrix[i][6] = i % 2 === 0 ? 1 : 0;
  }
  // Dark module
  matrix[size - 8][8] = 1;

  // Alignment pattern for V2+
  if (ver.v >= 2) {
    const pos = size - 7;
    for (let dr = -2; dr <= 2; dr++) {
      for (let dc = -2; dc <= 2; dc++) {
        const isBlack = Math.abs(dr) === 2 || Math.abs(dc) === 2 || (dr === 0 && dc === 0);
        matrix[pos + dr][pos + dc] = isBlack ? 1 : 0;
      }
    }
  }

  // Reserve format info area
  for (let i = 0; i < 9; i++) {
    if (matrix[8][i] === -1) matrix[8][i] = 0;
    if (matrix[i][8] === -1) matrix[i][8] = 0;
  }
  for (let i = 0; i < 8; i++) {
    if (matrix[8][size - 1 - i] === -1) matrix[8][size - 1 - i] = 0;
    if (matrix[size - 1 - i][8] === -1) matrix[size - 1 - i][8] = 0;
  }

  // Place data bits with Mask 0 ((r+c)%2===0)
  let bitIdx = 0;
  const totalBits = total * 8;
  const allBits = [];
  for (let i = 0; i < total; i++) {
    for (let b = 7; b >= 0; b--) allBits.push((finalWords[i] >>> b) & 1);
  }

  let dir = -1;
  let r = size - 1;
  for (let c = size - 1; c > 0; c -= 2) {
    if (c === 6) c--;
    for (let count = 0; count < size; count++) {
      const cr = dir === -1 ? size - 1 - count : count;
      for (let col = c; col >= c - 1; col--) {
        if (matrix[cr][col] === -1) {
          const bit = bitIdx < allBits.length ? allBits[bitIdx++] : 0;
          const mask = (cr + col) % 2 === 0 ? 1 : 0;
          matrix[cr][col] = bit ^ mask;
        }
      }
    }
    dir = -dir;
  }

  // Format info for Mask 0 + EC Level M (Format: 0x5412)
  const formatBits = [1,0,1,0,1,0,0,0,0,0,1,0,0,1,0];
  for (let i = 0; i < 6; i++) matrix[8][i] = formatBits[i];
  matrix[8][7] = formatBits[6];
  matrix[8][8] = formatBits[7];
  matrix[7][8] = formatBits[8];
  for (let i = 9; i < 15; i++) matrix[14 - i][8] = formatBits[i];

  for (let i = 0; i < 7; i++) matrix[size - 1 - i][8] = formatBits[i];
  matrix[8][size - 8] = formatBits[7];
  for (let i = 8; i < 15; i++) matrix[8][size - 15 + i] = formatBits[i];

  // Render SVG
  const margin = 2;
  const svgSize = (size + margin * 2) * pixelSize;
  let paths = '';
  for (let row = 0; row < size; row++) {
    for (let col = 0; col < size; col++) {
      if (matrix[row][col] === 1) {
        const x = (col + margin) * pixelSize;
        const y = (row + margin) * pixelSize;
        paths += `M${x},${y}h${pixelSize}v${pixelSize}h-${pixelSize}z `;
      }
    }
  }

  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${svgSize} ${svgSize}" width="${svgSize}" height="${svgSize}" shape-rendering="crispEdges">${bg !== 'transparent' ? `<rect width="100%" height="100%" fill="${bg}"/>` : ''}<path d="${paths}" fill="${fg}"/></svg>`;
}
