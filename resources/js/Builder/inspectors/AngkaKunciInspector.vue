<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useBuilderStore } from '@/stores/builder';
import type { AngkaKunciIcon, PageBlock } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
}>();

const MAX_ITEMS = 6;

const iconOptions: { value: AngkaKunciIcon; label: string }[] = [
    { value: 'data', label: 'Data' },
    { value: 'pengguna', label: 'Pengguna / penduduk' },
    { value: 'layanan', label: 'Layanan' },
    { value: 'dokumen', label: 'Dokumen' },
    { value: 'anggaran', label: 'Anggaran' },
    { value: 'wilayah', label: 'Wilayah' },
    { value: 'waktu', label: 'Waktu' },
    { value: 'kepuasan', label: 'Kepuasan' },
];

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'AngkaKunci'>);

function addItem(): void {
    block.value.props.items.push({
        value: '',
        label: '',
        description: null,
        icon: 'data',
    });
}

function removeItem(index: number): void {
    block.value.props.items.splice(index, 1);
}
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="angka-title">Judul blok (opsional)</Label>
            <Input
                id="angka-title"
                v-model="block.props.title"
                maxlength="120"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-1.5">
            <Label for="angka-note">Periode atau sumber data</Label>
            <Input
                id="angka-note"
                v-model="block.props.note"
                maxlength="140"
                placeholder="mis. Data per Desember 2026"
            />
            <p class="text-xs text-muted-foreground">
                Sebaiknya diisi supaya pembaca tahu angka ini berlaku kapan.
            </p>
            <InputError :message="errors.note" />
        </div>

        <fieldset
            v-for="(item, index) in block.props.items"
            :key="index"
            class="grid gap-2 rounded-md border p-3"
        >
            <legend class="px-1 text-sm font-medium">
                Angka {{ index + 1 }}
            </legend>
            <div class="grid gap-1.5">
                <Label :for="`angka-value-${index}`">Nilai</Label>
                <Input
                    :id="`angka-value-${index}`"
                    v-model="item.value"
                    maxlength="20"
                    placeholder="mis. 12.480 atau 98%"
                    :aria-invalid="!!errors[`items.${index}.value`]"
                />
                <InputError :message="errors[`items.${index}.value`]" />
            </div>
            <div class="grid gap-1.5">
                <Label :for="`angka-label-${index}`">Label</Label>
                <Input
                    :id="`angka-label-${index}`"
                    v-model="item.label"
                    maxlength="60"
                    placeholder="mis. Layanan tersedia"
                    :aria-invalid="!!errors[`items.${index}.label`]"
                />
                <InputError :message="errors[`items.${index}.label`]" />
            </div>
            <div class="grid gap-1.5">
                <Label :for="`angka-desc-${index}`"
                    >Keterangan (opsional)</Label
                >
                <Input
                    :id="`angka-desc-${index}`"
                    v-model="item.description"
                    maxlength="120"
                />
                <InputError :message="errors[`items.${index}.description`]" />
            </div>
            <div class="grid gap-1.5">
                <Label :for="`angka-icon-${index}`">Ikon</Label>
                <NativeSelect :id="`angka-icon-${index}`" v-model="item.icon">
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
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="justify-self-start"
                :disabled="block.props.items.length <= 1"
                @click="removeItem(index)"
            >
                Hapus angka {{ index + 1 }}
            </Button>
        </fieldset>

        <InputError :message="errors.items" />

        <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="block.props.items.length >= MAX_ITEMS"
            @click="addItem"
        >
            Tambah angka
        </Button>
    </div>
</template>
