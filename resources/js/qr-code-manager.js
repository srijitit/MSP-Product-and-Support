import QRCode from 'qrcode';
import { jsPDF } from 'jspdf';
import { createQrCodeOptions } from './qr-code-options.js';
import { with300DpiMetadata } from './qr-code-png.js';
import '@fontsource/noto-sans-bengali/bengali-400.css';
import '@fontsource/noto-sans-bengali/bengali-700.css';
import '@fontsource/noto-sans-bengali/latin-400.css';
import '@fontsource/noto-sans-bengali/latin-700.css';

const form = document.querySelector('#qr-asset-form');

if (form instanceof HTMLFormElement) {
    const preview = document.querySelector('#qr-preview');
    const status = document.querySelector('#qr-status');
    const destinationPreview = document.querySelector('#qr-destination-preview');
    const logoError = document.querySelector('#qr-logo-error');
    const logoImage = document.querySelector('#qr-brand-logo');
    const exportButtons = [...document.querySelectorAll('[data-export]')];
    const pngSize = 1500;
    let logoDataUrl;
    let logoCrop;
    let currentDestination;
    let renderRequest = 0;
    let debounceTimer;
    let submittingAfterRender = false;

    function field(name) {
        return form.elements.namedItem(name).value.trim();
    }

    function makeDestinationUrl() {
        const customerUrl = field('customer_url');

        if (!customerUrl) {
            throw new Error('Enter the live customer URL to generate your QR code.');
        }

        let parsed;

        try {
            parsed = new URL(customerUrl);
        } catch {
            throw new Error('Enter a valid customer ordering URL.');
        }

        if (!['http:', 'https:'].includes(parsed.protocol) || parsed.username || parsed.password || !parsed.hostname) {
            throw new Error('Enter a public HTTP or HTTPS customer ordering URL.');
        }

        for (const [parameter, inputName] of [
            ['src', 'source'],
            ['utm_source', 'utm_source'],
            ['utm_medium', 'utm_medium'],
            ['utm_campaign', 'utm_campaign'],
        ]) {
            const value = field(inputName);

            if (parameter === 'src' && value && !/^[A-Za-z0-9][A-Za-z0-9_-]*$/.test(value)) {
                throw new Error('Source tags can contain letters, numbers, underscores, and hyphens only.');
            }

            if (value) {
                parsed.searchParams.set(parameter, value);
            } else if (parameter !== 'src') {
                parsed.searchParams.delete(parameter);
            }
        }

        return parsed.toString();
    }

    function setExportsEnabled(enabled) {
        for (const button of exportButtons) {
            button.disabled = !enabled;
        }
    }

    function getLogoCrop() {
        if (logoCrop) {
            return logoCrop;
        }

        const sourceCanvas = document.createElement('canvas');
        sourceCanvas.width = logoImage.naturalWidth;
        sourceCanvas.height = logoImage.naturalHeight;
        const sourceContext = sourceCanvas.getContext('2d', { willReadFrequently: true });

        if (!sourceContext) {
            throw new Error('The MSP logo could not be prepared for export.');
        }

        sourceContext.drawImage(logoImage, 0, 0);
        const { data } = sourceContext.getImageData(0, 0, sourceCanvas.width, sourceCanvas.height);
        let minX = sourceCanvas.width;
        let minY = sourceCanvas.height;
        let maxX = -1;
        let maxY = -1;

        for (let y = 0; y < sourceCanvas.height; y += 1) {
            for (let x = 0; x < sourceCanvas.width; x += 1) {
                const index = (y * sourceCanvas.width + x) * 4;

                if (data[index] < 242 || data[index + 1] < 242 || data[index + 2] < 242) {
                    minX = Math.min(minX, x);
                    minY = Math.min(minY, y);
                    maxX = Math.max(maxX, x);
                    maxY = Math.max(maxY, y);
                }
            }
        }

        if (maxX < minX || maxY < minY) {
            throw new Error('The MSP logo image is blank.');
        }

        const padding = Math.ceil(Math.max(maxX - minX + 1, maxY - minY + 1) * 0.035);
        const x = Math.max(0, minX - padding);
        const y = Math.max(0, minY - padding);
        const width = Math.min(sourceCanvas.width - x, maxX - minX + 1 + padding * 2);
        const height = Math.min(sourceCanvas.height - y, maxY - minY + 1 + padding * 2);
        const logoCanvas = document.createElement('canvas');
        logoCanvas.width = width;
        logoCanvas.height = height;
        const logoContext = logoCanvas.getContext('2d');

        if (!logoContext) {
            throw new Error('The MSP logo could not be prepared for export.');
        }

        logoContext.drawImage(sourceCanvas, x, y, width, height, 0, 0, width, height);
        logoCrop = { canvas: logoCanvas, width, height };
        logoDataUrl = logoCanvas.toDataURL('image/png');

        return logoCrop;
    }

    function drawLogoMark(context, size) {
        const crop = getLogoCrop();
        const backingSize = size * 0.25;
        const logoSize = size * 0.195;
        const backingX = (size - backingSize) / 2;
        const backingY = (size - backingSize) / 2;
        const logoScale = logoSize / Math.max(crop.width, crop.height);
        const logoWidth = crop.width * logoScale;
        const logoHeight = crop.height * logoScale;

        context.fillStyle = '#ffffff';
        context.beginPath();
        context.roundRect(backingX, backingY, backingSize, backingSize, size * 0.025);
        context.fill();
        context.drawImage(
            crop.canvas,
            (size - logoWidth) / 2,
            (size - logoHeight) / 2,
            logoWidth,
            logoHeight,
        );
    }

    async function renderQr(destination) {
        const request = ++renderRequest;
        currentDestination = undefined;
        setExportsEnabled(false);
        destinationPreview.textContent = '';

        try {
            await logoImage.decode();

            if (request !== renderRequest) {
                return;
            }

            getLogoCrop();
            await QRCode.toCanvas(preview, destination, createQrCodeOptions(480));

            if (request !== renderRequest) {
                return;
            }

            drawLogoMark(preview.getContext('2d'), preview.width);
            currentDestination = destination;
            destinationPreview.textContent = destination;
            status.textContent = 'QR code ready. Error correction H, dark-on-white, with a four-module quiet zone.';
            logoError.classList.add('d-none');
            setExportsEnabled(true);
        } catch (error) {
            if (request === renderRequest) {
                status.textContent = error instanceof Error
                    ? `Unable to generate QR code: ${error.message}`
                    : 'Unable to generate QR code.';
                logoError.classList.toggle('d-none', Boolean(logoImage.complete && logoImage.naturalWidth));
            }
        }
    }

    function updatePreview() {
        try {
            const destination = makeDestinationUrl();
            status.textContent = 'Generating QR code…';
            renderQr(destination);
        } catch (error) {
            currentDestination = undefined;
            setExportsEnabled(false);
            destinationPreview.textContent = '';
            status.textContent = error instanceof Error ? error.message : 'Enter a valid customer ordering URL.';
        }
    }

    function safeFileName(extension) {
        const name = field('name')
            .normalize('NFKD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-zA-Z0-9_-]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .toLowerCase();

        return `${name || 'msp-order-qr'}.${extension}`;
    }

    function downloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.click();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function addLogoToSvg(svg) {
        const viewBox = svg.match(/viewBox="0 0 ([\d.]+) ([\d.]+)"/i);

        if (!viewBox) {
            throw new Error('The QR SVG has no usable viewBox.');
        }

        const width = Number(viewBox[1]);
        const height = Number(viewBox[2]);
        const centerX = width / 2;
        const centerY = height / 2;
        const backingSize = Math.min(width, height) * 0.25;
        const logoSize = Math.min(width, height) * 0.195;
        const crop = getLogoCrop();
        const scale = logoSize / Math.max(crop.width, crop.height);
        const logoWidth = crop.width * scale;
        const logoHeight = crop.height * scale;
        const centerMark = [
            `<rect x="${centerX - backingSize / 2}" y="${centerY - backingSize / 2}" width="${backingSize}" height="${backingSize}" rx="${backingSize * 0.1}" fill="#ffffff"/>`,
            `<image x="${centerX - logoWidth / 2}" y="${centerY - logoHeight / 2}" width="${logoWidth}" height="${logoHeight}" href="${logoDataUrl}" preserveAspectRatio="xMidYMid meet"/>`,
        ].join('');

        return svg.replace('</svg>', `${centerMark}</svg>`);
    }

    async function canvasToBlob(canvas) {
        return new Promise((resolve, reject) => {
            canvas.toBlob((blob) => {
                if (blob) {
                    resolve(blob);
                } else {
                    reject(new Error('The browser could not export this image.'));
                }
            }, 'image/png');
        });
    }

    async function renderHighResolutionQr() {
        const canvas = document.createElement('canvas');
        canvas.width = pngSize;
        canvas.height = pngSize;

        await QRCode.toCanvas(canvas, currentDestination, createQrCodeOptions(pngSize));

        drawLogoMark(canvas.getContext('2d'), pngSize);

        return canvas;
    }

    async function exportSvg() {
        const svg = await QRCode.toString(currentDestination, {
            type: 'svg',
            ...createQrCodeOptions(480),
        });
        const brandedSvg = addLogoToSvg(svg);
        downloadBlob(new Blob([brandedSvg], { type: 'image/svg+xml;charset=utf-8' }), safeFileName('svg'));
    }

    async function exportPng() {
        const canvas = await renderHighResolutionQr();
        const blob = await canvasToBlob(canvas);
        const pngBytes = with300DpiMetadata(new Uint8Array(await blob.arrayBuffer()));
        downloadBlob(new Blob([pngBytes], { type: 'image/png' }), safeFileName('png'));
    }

    function roundedRect(context, x, y, width, height, radius) {
        context.beginPath();
        context.moveTo(x + radius, y);
        context.lineTo(x + width - radius, y);
        context.quadraticCurveTo(x + width, y, x + width, y + radius);
        context.lineTo(x + width, y + height - radius);
        context.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
        context.lineTo(x + radius, y + height);
        context.quadraticCurveTo(x, y + height, x, y + height - radius);
        context.lineTo(x, y + radius);
        context.quadraticCurveTo(x, y, x + radius, y);
        context.closePath();
    }

    function drawPosterText(context, text, font, color, y) {
        context.font = font;
        context.fillStyle = color;
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillText(text, 877, y, 1500);
    }

    async function exportPdf() {
        const qrCanvas = await renderHighResolutionQr();
        const qrPng = qrCanvas.toDataURL('image/png');
        const qrImage = new Image();
        qrImage.src = qrPng;
        await qrImage.decode();
        await document.fonts.load('700 56px "Noto Sans Bengali"', 'তাজা বাঙালি খাবার');
        await document.fonts.load('400 42px "Noto Sans Bengali"', 'স্ক্যান করে অর্ডার করুন');

        const poster = document.createElement('canvas');
        poster.width = 1754;
        poster.height = 2480;
        const context = poster.getContext('2d');

        if (!context) {
            throw new Error('The browser could not prepare the print-ready poster.');
        }

        context.fillStyle = '#fff7f1';
        context.fillRect(0, 0, poster.width, poster.height);
        context.fillStyle = '#ffffff';
        roundedRect(context, 92, 92, 1564, 2296, 48);
        context.fill();
        context.strokeStyle = '#e8ded5';
        context.lineWidth = 5;
        context.stroke();
        context.fillStyle = '#b7102e';
        roundedRect(context, 92, 92, 1564, 28, 14);
        context.fill();

        const crop = getLogoCrop();
        const logo = new Image();
        logo.src = logoDataUrl;
        await logo.decode();
        const logoSize = 230;
        const logoScale = logoSize / Math.max(crop.width, crop.height);
        context.drawImage(
            logo,
            (poster.width - crop.width * logoScale) / 2,
            165 + (logoSize - crop.height * logoScale) / 2,
            crop.width * logoScale,
            crop.height * logoScale,
        );

        drawPosterText(context, 'MSP PRODUCTS & PUBLISHING', '700 42px Arial, sans-serif', '#7a1f2c', 430);
        drawPosterText(context, 'FRESH BENGALI MEALS, MADE FOR YOU', '400 27px Arial, sans-serif', '#706b67', 485);
        context.fillStyle = '#f2b01a';
        context.fillRect(694, 535, 360, 7);

        drawPosterText(context, 'Scan to Order Fresh Bengali Meals', '700 63px Arial, sans-serif', '#222222', 635);
        drawPosterText(context, '— No App Download Needed', '400 43px Arial, sans-serif', '#706b67', 710);
        drawPosterText(context, 'তাজা বাঙালি খাবার অর্ডার করতে স্ক্যান করুন', '700 55px "Noto Sans Bengali", sans-serif', '#7a1f2c', 795);

        const qrSize = 900;
        const qrX = (poster.width - qrSize) / 2;
        const qrY = 895;
        context.drawImage(qrImage, qrX, qrY, qrSize, qrSize);
        drawPosterText(context, 'OPEN YOUR CAMERA  •  SCAN  •  ORDER', '700 32px Arial, sans-serif', '#222222', 1870);

        const url = new URL(currentDestination);
        drawPosterText(context, url.hostname, '400 29px Arial, sans-serif', '#706b67', 1927);
        drawPosterText(context, 'বাংলা + English  •  সহজে অর্ডার করুন', '400 31px "Noto Sans Bengali", sans-serif', '#706b67', 1990);
        drawPosterText(context, 'MSP PRODUCTS & PUBLISHING', '700 24px Arial, sans-serif', '#7a1f2c', 2270);

        const posterImage = poster.toDataURL('image/png');
        const backPanel = document.createElement('canvas');
        backPanel.width = poster.width;
        backPanel.height = poster.height;
        const backContext = backPanel.getContext('2d');

        if (!backContext) {
            throw new Error('The browser could not prepare the tent-card back panel.');
        }

        backContext.translate(backPanel.width, backPanel.height);
        backContext.rotate(Math.PI);
        backContext.drawImage(poster, 0, 0);

        const pdf = new jsPDF({
            orientation: 'landscape',
            unit: 'mm',
            format: 'a4',
            compress: true,
        });

        pdf.addImage(posterImage, 'PNG', 0, 0, 148.5, 210, 'msp-qr-tent-panel', 'FAST');
        pdf.addImage(backPanel.toDataURL('image/png'), 'PNG', 148.5, 0, 148.5, 210, 'msp-qr-tent-back-panel', 'FAST');
        pdf.setDrawColor(112, 107, 103);
        pdf.setLineDashPattern([1, 1], 0);
        pdf.line(148.5, 6, 148.5, 204);
        pdf.setFontSize(7);
        pdf.text('FOLD', 148.5, 5, { align: 'center' });
        pdf.addPage('a5', 'portrait');
        pdf.addImage(posterImage, 'PNG', 0, 0, 148, 210, 'msp-qr-tent-panel', 'FAST');
        pdf.save(safeFileName('pdf'));
    }

    const exporters = {
        svg: exportSvg,
        png: exportPng,
        pdf: exportPdf,
    };

    for (const button of exportButtons) {
        button.addEventListener('click', async () => {
            try {
                await exporters[button.dataset.export]();
                status.textContent = `${button.dataset.export.toUpperCase()} download started.`;
            } catch (error) {
                status.textContent = error instanceof Error
                    ? `Download failed: ${error.message}`
                    : 'Download failed.';
            }
        });
    }

    form.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(updatePreview, 180);
    });

    form.addEventListener('submit', async (event) => {
        if (submittingAfterRender) {
            submittingAfterRender = false;
            return;
        }

        event.preventDefault();

        try {
            const destination = makeDestinationUrl();
            await renderQr(destination);

            if (currentDestination !== destination) {
                return;
            }

            submittingAfterRender = true;
            form.requestSubmit();
        } catch (error) {
            status.textContent = error instanceof Error ? error.message : 'Enter a valid customer ordering URL.';
        }
    });

    for (const button of document.querySelectorAll('[data-load-asset]')) {
        button.addEventListener('click', () => {
            const asset = {
                name: button.dataset.name,
                customer_url: button.dataset.customerUrl,
                source: button.dataset.source,
                utm_source: button.dataset.utmSource,
                utm_medium: button.dataset.utmMedium,
                utm_campaign: button.dataset.utmCampaign,
            };

            for (const [name, value] of Object.entries(asset)) {
                form.elements.namedItem(name).value = value ?? '';
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });
            updatePreview();
        });
    }

    updatePreview();
}
