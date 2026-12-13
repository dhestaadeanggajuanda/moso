/**
 * Operasi murni untuk daftar item di inspector Page Builder (tautan, foto,
 * pertanyaan, slide, angka, misi). Dipisah dari komponen supaya urutan dan batasnya
 * bisa diuji tanpa DOM (listOps.test.ts).
 */

export type MoveOffset = -1 | 1;

/** Posisi tujuan bila item di `index` digeser `offset`; null bila di luar batas. */
export function targetIndex(
    index: number,
    offset: MoveOffset,
    length: number,
): number | null {
    const target = index + offset;

    return Number.isInteger(index) &&
        index >= 0 &&
        index < length &&
        target >= 0 &&
        target < length
        ? target
        : null;
}

/** Tukar item dengan tetangganya, di tempat. Mengembalikan posisi baru, atau null bila tak bisa. */
export function moveItem<T>(
    list: T[],
    index: number,
    offset: MoveOffset,
): number | null {
    const target = targetIndex(index, offset, list.length);

    if (target === null) {
        return null;
    }

    [list[index], list[target]] = [list[target], list[index]];

    return target;
}

/**
 * Samakan jumlah kunci dengan panjang daftar. Dipakai saat daftar berubah dari luar
 * (mis. undo): kunci yang masih ada dipertahankan, sisanya dibuang atau ditambah.
 */
export function reconcileKeys(
    keys: number[],
    length: number,
    nextKey: () => number,
): number[] {
    if (keys.length === length) {
        return keys;
    }

    const next = keys.slice(0, length);

    while (next.length < length) {
        next.push(nextKey());
    }

    return next;
}

/** "tautan" -> "Tautan", untuk awal kalimat pengumuman. */
export function capitalize(noun: string): string {
    return noun.charAt(0).toUpperCase() + noun.slice(1);
}

export function movedMessage(
    noun: string,
    from: number,
    to: number,
    count: number,
): string {
    return `${capitalize(noun)} ${from + 1} dipindah ke posisi ${to + 1} dari ${count}.`;
}

export function removedMessage(
    noun: string,
    index: number,
    remaining: number,
): string {
    return `${capitalize(noun)} ${index + 1} dihapus. Tersisa ${remaining}.`;
}

export function addedMessage(noun: string, position: number): string {
    return `${capitalize(noun)} baru ditambahkan di posisi ${position}.`;
}
