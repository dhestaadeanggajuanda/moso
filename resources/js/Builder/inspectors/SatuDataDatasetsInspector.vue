<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useBuilderStore } from '@/stores/builder';
import type { Option } from '@/types/admin';
import type { PageBlock } from '@/types/blocks';

const props = defineProps<{
    errors: Record<string, string>;
    satudataOrganizations: Option[];
}>();

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'SatuDataDatasets'>);

/**
 * Organisasi yang sudah tersimpan tetap muncul sebagai pilihan walau tidak ada
 * lagi di daftar CKAN, supaya tidak hilang diam-diam saat blok disimpan ulang.
 */
const organizations = computed(() => {
    const saved = block.value.props.organization;

    return saved && !props.satudataOrganizations.some((o) => o.value === saved)
        ? [...props.satudataOrganizations, { value: saved, label: saved }]
        : props.satudataOrganizations;
});
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="sd-title">Judul blok</Label>
            <Input id="sd-title" v-model="block.props.title" maxlength="120" />
            <InputError :message="errors.title" />
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="grid gap-1.5">
                <Label for="sd-limit">Jumlah dataset</Label>
                <Input
                    id="sd-limit"
                    v-model.number="block.props.limit"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="12"
                />
                <InputError :message="errors.limit" />
            </div>
            <div class="grid gap-1.5">
                <Label for="sd-columns">Kolom (desktop)</Label>
                <NativeSelect
                    id="sd-columns"
                    v-model.number="block.props.columns"
                >
                    <option :value="2">2</option>
                    <option :value="3">3</option>
                </NativeSelect>
                <InputError :message="errors.columns" />
            </div>
        </div>

        <div class="grid gap-1.5">
            <Label for="sd-organization">Organisasi (dinas)</Label>
            <NativeSelect
                v-if="organizations.length"
                id="sd-organization"
                v-model="block.props.organization"
            >
                <option :value="null">Semua organisasi</option>
                <option
                    v-for="organization in organizations"
                    :key="organization.value"
                    :value="organization.value"
                >
                    {{ organization.label }}
                </option>
            </NativeSelect>
            <template v-else>
                <Input
                    id="sd-organization"
                    v-model.trim="block.props.organization"
                    placeholder="mis. dinas-kesehatan-dan-keluarga-berencana"
                    maxlength="100"
                    autocomplete="off"
                    aria-describedby="sd-organization-help"
                    :aria-invalid="!!errors.organization"
                />
                <p
                    id="sd-organization-help"
                    class="text-xs text-muted-foreground"
                >
                    Daftar organisasi belum bisa dimuat dari Satu Data. Isi nama
                    organisasi di CKAN (huruf kecil, angka, dan tanda hubung),
                    atau kosongkan untuk semua organisasi.
                </p>
            </template>
            <InputError :message="errors.organization" />
        </div>

        <p class="text-xs text-muted-foreground">
            Dataset terbaru diambil dari portal Satu Data Kota Singkawang dan
            diperbarui otomatis tiap 15 menit.
        </p>
    </div>
</template>
