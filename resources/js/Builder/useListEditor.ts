import { nextTick, ref, shallowRef, watch } from 'vue';
import {
    addedMessage,
    moveItem,
    movedMessage,
    reconcileKeys,
    removedMessage,
} from '@/Builder/listOps';
import type { MoveOffset } from '@/Builder/listOps';
import { useBuilderStore } from '@/stores/builder';

type Options<T> = {
    /** Daftar yang diedit (harus berasal dari blok di store, agar perubahan ikut tersimpan). */
    list: () => T[];
    /** Item kosong baru. */
    create: () => NoInfer<T>;
    /** Sebutan satu item, huruf kecil: "tautan", "foto", "pertanyaan". */
    noun: string;
    max: number;
    /** Jumlah minimum item. Bawaan 1; 0 untuk daftar yang boleh kosong (mis. misi). */
    min?: number;
};

const FIELD = 'input:not([type="hidden"]), textarea, select';

/**
 * Tambah, hapus, dan pindah item di inspector Page Builder. Satu pola untuk semua
 * inspector yang punya daftar item:
 *
 * - `keys` memberi kunci stabil per item (bukan indeks), sehingga isian dan fokus
 *   ikut item saat dipindah.
 * - Setiap perubahan diumumkan ke pembaca layar lewat wilayah aria-live di editor.
 * - Setelah tambah/hapus, fokus dipindah ke tempat yang masuk akal.
 *
 * Template memasang `ref="root"` pada elemen yang membungkus daftar dan tombol
 * tambah, `data-list-item` pada tiap item, dan `data-list-add` pada tombol tambah
 * (lihat ListAddButton.vue).
 */
export function useListEditor<T>(options: Options<T>) {
    const store = useBuilderStore();
    const min = options.min ?? 1;
    const root = ref<HTMLElement | null>(null);

    let sequence = 0;
    const nextKey = (): number => ++sequence;
    const keys = shallowRef<number[]>(
        reconcileKeys([], (options.list() ?? []).length, nextKey),
    );

    // Daftar bisa berubah dari luar (undo): jaga jumlah kunci tetap sama.
    //
    // Penjaga `?? []` perlu: saat pengguna memilih blok jenis lain, inspector lama
    // sempat membaca blok baru (yang tidak punya daftar ini) sebelum dilepas.
    // Watcher berjalan di antrean biasa (bukan sinkron) agar komponen yang sedang
    // dilepas dilewati; add/remove memperbarui kunci lebih dulu, jadi watcher ini
    // mendapati jumlahnya sudah sama.
    watch(
        () => (options.list() ?? []).length,
        (length) => {
            keys.value = reconcileKeys(keys.value, length, nextKey);
        },
    );

    function items(): NodeListOf<HTMLElement> | never[] {
        return (
            root.value?.querySelectorAll<HTMLElement>('[data-list-item]') ?? []
        );
    }

    function focusItem(index: number): void {
        items()[index]?.querySelector<HTMLElement>(FIELD)?.focus();
    }

    function focusAdd(): void {
        root.value?.querySelector<HTMLElement>('[data-list-add]')?.focus();
    }

    function canAdd(): boolean {
        return (options.list() ?? []).length < options.max;
    }

    function canRemove(): boolean {
        return (options.list() ?? []).length > min;
    }

    async function add(): Promise<void> {
        const list = options.list();

        if (list.length >= options.max) {
            return;
        }

        // Kunci diperbarui lebih dulu: mengubah daftar memicu watcher sinkron di atas,
        // dan ia harus mendapati jumlah kunci sudah sama (tidak menambah/membuang lagi).
        keys.value = [...keys.value, nextKey()];
        list.push(options.create());
        store.announcement = addedMessage(options.noun, list.length);

        await nextTick();
        focusItem(list.length - 1);
    }

    async function remove(index: number): Promise<void> {
        const list = options.list();

        if (list.length <= min || index < 0 || index >= list.length) {
            return;
        }

        keys.value = keys.value.filter((_, position) => position !== index);
        list.splice(index, 1);
        store.announcement = removedMessage(options.noun, index, list.length);

        await nextTick();

        if (list.length === 0) {
            focusAdd();

            return;
        }

        focusItem(Math.min(index, list.length - 1));
    }

    /** Pindahkan item; mengembalikan posisi barunya (null bila tak bisa dipindah). */
    function move(index: number, offset: MoveOffset): number | null {
        const list = options.list();
        const target = moveItem(list, index, offset);

        if (target === null) {
            return null;
        }

        // Kunci ikut ditukar agar DOM item (isian, fokus) berpindah bersama datanya.
        const next = [...keys.value];
        [next[index], next[target]] = [next[target], next[index]];
        keys.value = next;
        store.announcement = movedMessage(
            options.noun,
            index,
            target,
            list.length,
        );

        return target;
    }

    return { root, keys, canAdd, canRemove, add, remove, move };
}
