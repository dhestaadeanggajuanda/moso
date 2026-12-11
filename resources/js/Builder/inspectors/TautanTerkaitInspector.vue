<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useBuilderStore } from '@/stores/builder';
import type { PageBlock, TautanTerkaitIcon } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
}>();

const MAX_ITEMS = 12;

const iconOptions: { value: TautanTerkaitIcon; label: string }[] = [
    { value: 'situs', label: 'Situs web' },
    { value: 'pengaduan', label: 'Pengaduan' },
    { value: 'hukum', label: 'Hukum (JDIH)' },
    { value: 'data', label: 'Data (Satu Data)' },
    { value: 'dokumen', label: 'Dokumen' },
    { value: 'layanan', label: 'Layanan' },
    { value: 'kontak', label: 'Kontak' },
    { value: 'berita', label: 'Berita' },
];

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'TautanTerkait'>);

function addItem(): void {
    block.value.props.items.push({
        label: '',
        url: '',
        description: null,
        icon: 'situs',
    });
}

function removeItem(index: number): void {
    block.value.props.items.splice(index, 1);
}

function moveItem(index: number, offset: -1 | 1): void {
    const items = block.value.props.items;
    const target = index + offset;

    if (target < 0 || target >= items.length) {
        return;
    }

    [items[index], items[target]] = [items[target], items[index]];
}
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="tautan-title">Judul blok (opsional)</Label>
            <Input
                id="tautan-title"
                v-model="block.props.title"
                maxlength="120"
            />
            <InputError :message="errors.title" />
        </div>

        <fieldset
            v-for="(item, index) in block.props.items"
            :key="index"
            class="grid gap-2 rounded-md border p-3"
        >
            <legend class="px-1 text-sm font-medium">
                Tautan {{ index + 1 }}
            </legend>
            <div class="grid gap-1.5">
                <Label :for="`tautan-label-${index}`">Nama</Label>
                <Input
                    :id="`tautan-label-${index}`"
                    v-model="item.label"
                    maxlength="60"
                    placeholder="mis. SP4N-LAPOR!"
                    :aria-invalid="!!errors[`items.${index}.label`]"
                />
                <InputError :message="errors[`items.${index}.label`]" />
            </div>
            <div class="grid gap-1.5">
                <Label :for="`tautan-url-${index}`">Alamat</Label>
                <Input
                    :id="`tautan-url-${index}`"
                    v-model.trim="item.url"
                    maxlength="500"
                    placeholder="https://..."
                    :aria-invalid="!!errors[`items.${index}.url`]"
                />
                <InputError :message="errors[`items.${index}.url`]" />
            </div>
            <div class="grid gap-1.5">
                <Label :for="`tautan-desc-${index}`">
                    Keterangan (opsional)
                </Label>
                <Input
                    :id="`tautan-desc-${index}`"
                    v-model="item.description"
                    maxlength="140"
                />
                <InputError :message="errors[`items.${index}.description`]" />
            </div>
            <div class="grid gap-1.5">
                <Label :for="`tautan-icon-${index}`">Ikon</Label>
                <NativeSelect :id="`tautan-icon-${index}`" v-model="item.icon">
                    <option
                        v-for="option in iconOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </NativeSelect>
                <InputError :message="errors[`items.${index}.icon`]" />
            </div>
            <div class="flex flex-wrap gap-1">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="index === 0"
                    @click="moveItem(index, -1)"
                >
                    Naikkan tautan {{ index + 1 }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="index === block.props.items.length - 1"
                    @click="moveItem(index, 1)"
                >
                    Turunkan tautan {{ index + 1 }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="block.props.items.length <= 1"
                    @click="removeItem(index)"
                >
                    Hapus tautan {{ index + 1 }}
                </Button>
            </div>
        </fieldset>

        <InputError :message="errors.items" />

        <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="block.props.items.length >= MAX_ITEMS"
            @click="addItem"
        >
            Tambah tautan
        </Button>
    </div>
</template>
