<script setup lang="ts">
import { computed } from 'vue';
import BlockImageField from '@/Builder/inspectors/BlockImageField.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useBuilderStore } from '@/stores/builder';
import type { PageBlock } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
    pageId: number;
    imageBaseUrl: string;
}>();

const MAX_ITEMS = 12;

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'GaleriFoto'>);

function addItem(): void {
    block.value.props.items.push({
        image_path: null,
        image_alt: null,
        caption: null,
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
            <Label for="galeri-title">Judul blok (opsional)</Label>
            <Input
                id="galeri-title"
                v-model="block.props.title"
                maxlength="120"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-1.5">
            <Label for="galeri-columns">Jumlah kolom (desktop)</Label>
            <NativeSelect
                id="galeri-columns"
                v-model.number="block.props.columns"
            >
                <option :value="2">2 kolom</option>
                <option :value="3">3 kolom</option>
                <option :value="4">4 kolom</option>
            </NativeSelect>
            <InputError :message="errors.columns" />
        </div>

        <fieldset
            v-for="(item, index) in block.props.items"
            :key="index"
            class="grid gap-3 rounded-md border p-3"
        >
            <legend class="px-1 text-sm font-medium">
                Foto {{ index + 1 }}
            </legend>

            <BlockImageField
                v-model:path="item.image_path"
                v-model:alt="item.image_alt"
                :page-id="pageId"
                :image-base-url="imageBaseUrl"
                :id-prefix="`galeri-${index}`"
                :path-error="errors[`items.${index}.image_path`]"
                :alt-error="errors[`items.${index}.image_alt`]"
                alt-label="Teks alternatif (wajib)"
            />

            <div class="grid gap-1.5">
                <Label :for="`galeri-caption-${index}`">
                    Keterangan (opsional)
                </Label>
                <Input
                    :id="`galeri-caption-${index}`"
                    v-model="item.caption"
                    maxlength="160"
                />
                <InputError :message="errors[`items.${index}.caption`]" />
            </div>

            <div class="flex flex-wrap gap-1">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="index === 0"
                    @click="moveItem(index, -1)"
                >
                    Naikkan foto {{ index + 1 }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="index === block.props.items.length - 1"
                    @click="moveItem(index, 1)"
                >
                    Turunkan foto {{ index + 1 }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="block.props.items.length <= 1"
                    @click="removeItem(index)"
                >
                    Hapus foto {{ index + 1 }}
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
            Tambah foto
        </Button>
    </div>
</template>
