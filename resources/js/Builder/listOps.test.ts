import { describe, expect, it } from 'vitest';
import {
    addedMessage,
    capitalize,
    movedMessage,
    moveItem,
    reconcileKeys,
    removedMessage,
    targetIndex,
} from '@/Builder/listOps';

describe('targetIndex', () => {
    it('returns the neighbouring position inside the list', () => {
        expect(targetIndex(1, -1, 3)).toBe(0);
        expect(targetIndex(1, 1, 3)).toBe(2);
    });

    it('refuses to move past either end', () => {
        expect(targetIndex(0, -1, 3)).toBeNull();
        expect(targetIndex(2, 1, 3)).toBeNull();
    });

    it('refuses an index that is not in the list', () => {
        expect(targetIndex(-1, 1, 3)).toBeNull();
        expect(targetIndex(3, -1, 3)).toBeNull();
        expect(targetIndex(1.5, 1, 3)).toBeNull();
        expect(targetIndex(0, 1, 0)).toBeNull();
    });
});

describe('moveItem', () => {
    it('swaps with the neighbour in place and returns the new position', () => {
        const list = ['a', 'b', 'c'];

        expect(moveItem(list, 2, -1)).toBe(1);
        expect(list).toEqual(['a', 'c', 'b']);
        expect(moveItem(list, 0, 1)).toBe(1);
        expect(list).toEqual(['c', 'a', 'b']);
    });

    it('leaves the list untouched at the ends and for a single item', () => {
        const list = ['a', 'b'];

        expect(moveItem(list, 0, -1)).toBeNull();
        expect(moveItem(list, 1, 1)).toBeNull();
        expect(list).toEqual(['a', 'b']);

        const single = ['x'];

        expect(moveItem(single, 0, -1)).toBeNull();
        expect(moveItem(single, 0, 1)).toBeNull();
        expect(single).toEqual(['x']);
    });

    it('moves objects by identity, so edited values travel with their item', () => {
        const first = { label: 'Satu' };
        const second = { label: 'Dua' };
        const list = [first, second];

        moveItem(list, 0, 1);
        second.label = 'Dua (diubah)';

        expect(list[0]).toBe(second);
        expect(list[1]).toBe(first);
        expect(list[0].label).toBe('Dua (diubah)');
    });

    it('can walk an item from the top to the bottom and back', () => {
        const list = [1, 2, 3, 4];
        let index: number | null = 0;

        while (index !== null && index < list.length - 1) {
            index = moveItem(list, index, 1) ?? index;

            if (index === list.length - 1) {
                break;
            }
        }

        expect(list).toEqual([2, 3, 4, 1]);
        expect(moveItem(list, 3, 1)).toBeNull();

        while (moveItem(list, index ?? 0, -1) !== null) {
            index = (index ?? 0) - 1;
        }

        expect(list).toEqual([1, 2, 3, 4]);
    });
});

describe('reconcileKeys', () => {
    const counter = () => {
        let n = 100;

        return () => ++n;
    };

    it('keeps the keys when the length matches', () => {
        const keys = [1, 2, 3];

        expect(reconcileKeys(keys, 3, counter())).toBe(keys);
    });

    it('keeps existing keys and adds new ones when the list grew', () => {
        expect(reconcileKeys([1, 2], 4, counter())).toEqual([1, 2, 101, 102]);
    });

    it('drops keys from the end when the list shrank', () => {
        expect(reconcileKeys([1, 2, 3], 1, counter())).toEqual([1]);
        expect(reconcileKeys([1, 2, 3], 0, counter())).toEqual([]);
    });

    it('never produces duplicate keys', () => {
        const keys = reconcileKeys([], 5, counter());

        expect(new Set(keys).size).toBe(5);
    });
});

describe('screen reader messages', () => {
    it('capitalises the noun for the start of a sentence', () => {
        expect(capitalize('tautan')).toBe('Tautan');
        expect(capitalize('')).toBe('');
    });

    it('states the old and new position and the list size', () => {
        expect(movedMessage('tautan', 1, 0, 5)).toBe(
            'Tautan 2 dipindah ke posisi 1 dari 5.',
        );
    });

    it('states what was removed and how many remain', () => {
        expect(removedMessage('foto', 2, 3)).toBe('Foto 3 dihapus. Tersisa 3.');
    });

    it('states where a new item was added', () => {
        expect(addedMessage('misi', 4)).toBe(
            'Misi baru ditambahkan di posisi 4.',
        );
    });
});
