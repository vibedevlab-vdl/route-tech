import {QrCode} from '../vendor/qrcodegen.js';

// QR encodes the complete cable ID, with a four-module quiet zone.
export function generateQrSvg(text, pixelSize=4, foreground='#22d3ee', background='#ffffff') {
  const qr=QrCode.encodeText(String(text),QrCode.Ecc.MEDIUM),border=4,size=qr.size+border*2;
  const color=(value,fallback)=>/^#[0-9a-fA-F]{3,8}$/.test(value)?value:fallback;
  const paths=[];
  for(let y=0;y<qr.size;y++)for(let x=0;x<qr.size;x++)if(qr.getModule(x,y))paths.push(`M${x+border},${y+border}h1v1h-1z`);
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${size} ${size}" width="${size*pixelSize}" height="${size*pixelSize}" shape-rendering="crispEdges" role="img" aria-label="Cable identification QR code"><rect width="100%" height="100%" fill="${color(background,'#fff')}"/><path d="${paths.join(' ')}" fill="${color(foreground,'#000')}"/></svg>`;
}
