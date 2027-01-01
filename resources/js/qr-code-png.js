function crc32(bytes) {
    let crc = 0xffffffff;

    for (const byte of bytes) {
        crc ^= byte;

        for (let bit = 0; bit < 8; bit += 1) {
            crc = (crc >>> 1) ^ (crc & 1 ? 0xedb88320 : 0);
        }
    }

    return (crc ^ 0xffffffff) >>> 0;
}

export function with300DpiMetadata(pngBytes) {
    const densityData = new Uint8Array(9);
    const densityView = new DataView(densityData.buffer);
    densityView.setUint32(0, 11811);
    densityView.setUint32(4, 11811);
    densityData[8] = 1;

    const crcInput = new Uint8Array(13);
    crcInput.set([0x70, 0x48, 0x59, 0x73]);
    crcInput.set(densityData, 4);

    const densityChunk = new Uint8Array(21);
    const chunkView = new DataView(densityChunk.buffer);
    chunkView.setUint32(0, densityData.length);
    densityChunk.set(crcInput.slice(0, 4), 4);
    densityChunk.set(densityData, 8);
    chunkView.setUint32(17, crc32(crcInput));

    const output = new Uint8Array(pngBytes.length + densityChunk.length);
    output.set(pngBytes.subarray(0, 33), 0);
    output.set(densityChunk, 33);
    output.set(pngBytes.subarray(33), 33 + densityChunk.length);

    return output;
}
