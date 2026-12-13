import { createPinia, setActivePinia } from 'pinia';
import { beforeEach, describe, expect, it } from 'vitest';
import { nextTick, reactive, ref } from 'vue';
import { useListEditor } from '@/Builder/useListEditor';
import { useBuilderStore } from '@/stores/builder';

type Item = { label: string };

function setup(
    initial: string[],
    options: { max?: number; min?: number } = {},
) {
    const list = reactive<Item[]>(initial.map((label) => ({ label })));
    const editor = useListEditor<Item>({
        list: () => list,
        create: () => ({ label: '' }),
        noun: 'tautan',
        max: options.max ?? 3,
        ...(options.min === undefined ? {} : { min: options.min }),
    });

    return { list, editor, store: useBuilderStore() };
}

beforeEach(() => {
    setActivePinia(createPinia());
});

describe('keys', () => {
    it('gives every item its own key', () => {
        const { editor } = setup(['a', 'b', 'c']);

        expect(editor.keys.value).toHaveLength(3);
        expect(new Set(editor.keys.value).size).toBe(3);
    });

    it('keeps each key with its item when items are moved', () => {
        const { list, editor } = setup(['a', 'b', 'c']);
        const keyOf = new Map(
            list.map((item, index) => [item.label, editor.keys.value[index]]),
        );

        editor.move(0, 1);
        editor.move(1, 1);

        expect(list.map((item) => item.label)).toEqual(['b', 'c', 'a']);
        expect(editor.keys.value).toEqual(
            list.map((item) => keyOf.get(item.label)),
        );
    });

    it('keeps the other keys when an item is removed from the middle', () => {
        const { list, editor } = setup(['a', 'b', 'c']);
        const [first, , third] = editor.keys.value;

        void editor.remove(1);

        expect(list.map((item) => item.label)).toEqual(['a', 'c']);
        expect(editor.keys.value).toEqual([first, third]);
    });

    it('stays the same length as the list when it changes from outside', async () => {
        const { list, editor } = setup(['a', 'b']);

        list.push({ label: 'c' }, { label: 'd' });
        await nextTick();
        expect(editor.keys.value).toHaveLength(4);

        list.splice(1);
        await nextTick();
        expect(editor.keys.value).toHaveLength(1);
    });

    it('survives the editor still being mounted while another block is selected', async () => {
        // Saat memilih blok lain, inspector lama sempat melihat blok jenis lain yang
        // tidak punya daftar ini, sebelum komponennya dilepas. Tidak boleh melempar galat.
        const current = ref<Item[] | undefined>([
            { label: 'a' },
            { label: 'b' },
        ]);
        const editor = useListEditor<Item>({
            list: () => current.value as Item[],
            create: () => ({ label: '' }),
            noun: 'tautan',
            max: 3,
        });

        current.value = undefined;
        await nextTick();

        expect(editor.keys.value).toEqual([]);

        current.value = [{ label: 'x' }];
        await nextTick();

        expect(editor.keys.value).toHaveLength(1);
    });
});

describe('move', () => {
    it('reorders the saved list and reports the new position', () => {
        const { list, editor } = setup(['a', 'b', 'c']);

        expect(editor.move(2, -1)).toBe(1);
        expect(list.map((item) => item.label)).toEqual(['a', 'c', 'b']);
    });

    it('does nothing, and says nothing, at the ends', () => {
        const { list, editor, store } = setup(['a', 'b']);
        const before = [...editor.keys.value];

        expect(editor.move(0, -1)).toBeNull();
        expect(editor.move(1, 1)).toBeNull();
        expect(list.map((item) => item.label)).toEqual(['a', 'b']);
        expect(editor.keys.value).toEqual(before);
        expect(store.announcement).toBe('');
    });

    it('announces the move to screen readers', () => {
        const { editor, store } = setup(['a', 'b', 'c']);

        editor.move(1, -1);

        expect(store.announcement).toBe(
            'Tautan 2 dipindah ke posisi 1 dari 3.',
        );
    });
});

describe('add', () => {
    it('appends a blank item with a new key and announces it', async () => {
        const { list, editor, store } = setup(['a']);

        await editor.add();

        expect(list.map((item) => item.label)).toEqual(['a', '']);
        expect(editor.keys.value).toHaveLength(2);
        expect(new Set(editor.keys.value).size).toBe(2);
        expect(store.announcement).toBe('Tautan baru ditambahkan di posisi 2.');
    });

    it('stops at the maximum', async () => {
        const { list, editor } = setup(['a', 'b'], { max: 2 });

        expect(editor.canAdd()).toBe(false);
        await editor.add();

        expect(list).toHaveLength(2);
    });
});

describe('remove', () => {
    it('keeps at least one item by default', async () => {
        const { list, editor } = setup(['a']);

        expect(editor.canRemove()).toBe(false);
        await editor.remove(0);

        expect(list).toHaveLength(1);
    });

    it('lets a list that may be empty (min 0) reach zero items', async () => {
        const { list, editor, store } = setup(['a'], { min: 0 });

        expect(editor.canRemove()).toBe(true);
        await editor.remove(0);

        expect(list).toHaveLength(0);
        expect(editor.keys.value).toHaveLength(0);
        expect(store.announcement).toBe('Tautan 1 dihapus. Tersisa 0.');
    });

    it('ignores an index outside the list', async () => {
        const { list, editor } = setup(['a', 'b']);

        await editor.remove(5);
        await editor.remove(-1);

        expect(list).toHaveLength(2);
    });
});
