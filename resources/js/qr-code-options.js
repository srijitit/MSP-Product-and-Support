export function createQrCodeOptions(width) {
    return {
        errorCorrectionLevel: 'H',
        margin: 4,
        width,
        color: {
            dark: '#222222',
            light: '#ffffff',
        },
    };
}
