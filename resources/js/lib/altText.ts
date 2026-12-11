/**
 * Teks alternatif awal dari nama berkas gambar: "kegiatan-baksos_RW-05.jpg" menjadi
 * "Kegiatan baksos RW 05". Hanya tebakan awal supaya kolom tidak kosong; penulis tetap
 * diminta memeriksanya. Nama bawaan kamera ("IMG_20261211_093045") tidak berarti bagi
 * pembaca layar, jadi dikembalikan kosong agar penulis mengetiknya sendiri.
 */
export function altFromFileName(fileName: string): string {
    const withoutExtension = fileName.replace(/\.[a-z0-9]{2,5}$/i, '');

    let decoded = withoutExtension;

    try {
        decoded = decodeURIComponent(withoutExtension);
    } catch {
        // Nama berkas memuat "%" biasa; pakai apa adanya.
    }

    const text = decoded
        .replace(/[_\-.+]+/g, ' ')
        // Penanda salinan dari sistem operasi: "foto (1)", "foto - Copy".
        .replace(/\(\d+\)\s*$/g, '')
        .replace(/\bcopy\b\s*$/i, '')
        .replace(/\s+/g, ' ')
        .trim();

    if (text === '' || isCameraName(text)) {
        return '';
    }

    return text.charAt(0).toUpperCase() + text.slice(1);
}

function isCameraName(text: string): boolean {
    return /^(img|image|dsc|dscn|dscf|pxl|mvimg|photo|foto|screenshot|whatsapp image|wa)?\s*[\d\s]+(at [\d\s]+)?$/i.test(
        text,
    );
}
