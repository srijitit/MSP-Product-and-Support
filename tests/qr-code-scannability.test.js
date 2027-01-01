import assert from 'node:assert/strict';
import { test } from 'node:test';
import jsQR from 'jsqr';
import { PNG } from 'pngjs';
import QRCode from 'qrcode';
import { createQrCodeOptions } from '../resources/js/qr-code-options.js';
import { with300DpiMetadata } from '../resources/js/qr-code-png.js';

test('high-correction QR remains scannable with the centered logo backing', async () => {
    const destination = 'https://menu.example/order?src=table1&utm_source=print';
    const imageBuffer = await QRCode.toBuffer(destination, {
        ...createQrCodeOptions(1500),
        type: 'png',
    });
    const image = PNG.sync.read(imageBuffer);
    const backingSize = Math.floor(Math.min(image.width, image.height) * 0.25);
    const left = Math.floor((image.width - backingSize) / 2);
    const top = Math.floor((image.height - backingSize) / 2);

    for (let y = top; y < top + backingSize; y += 1) {
        for (let x = left; x < left + backingSize; x += 1) {
            const pixel = (y * image.width + x) * 4;
            image.data[pixel] = 255;
            image.data[pixel + 1] = 255;
            image.data[pixel + 2] = 255;
            image.data[pixel + 3] = 255;
        }
    }

    const decoded = jsQR(
        new Uint8ClampedArray(image.data),
        image.width,
        image.height,
        { inversionAttempts: 'dontInvert' },
    );

    assert.equal(decoded?.data, destination);
});

test('print-ready PNG declares 300 DPI without corrupting image chunks', async () => {
    const imageBuffer = await QRCode.toBuffer('https://menu.example/order', {
        ...createQrCodeOptions(1500),
        type: 'png',
    });
    const image = with300DpiMetadata(new Uint8Array(imageBuffer));
    const densityChunkOffset = image.findIndex((byte, index) => (
        index >= 33
        && image[index] === 0x70
        && image[index + 1] === 0x48
        && image[index + 2] === 0x59
        && image[index + 3] === 0x73
    ));

    assert.notEqual(densityChunkOffset, -1);
    const densityView = new DataView(image.buffer, densityChunkOffset + 4, 9);
    assert.equal(densityView.getUint32(0), 11811);
    assert.equal(densityView.getUint32(4), 11811);
    assert.equal(densityView.getUint8(8), 1);
    assert.equal(PNG.sync.read(Buffer.from(image)).width, 1500);
});
