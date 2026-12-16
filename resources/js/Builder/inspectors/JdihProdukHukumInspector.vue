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
    jdihJenisOptions: Option[];
}>();

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'JdihProdukHukum'>);

/** Jenis yang sudah tersimpan tetap muncul walau tidak ada lagi di daftar JDIH. */
const jenisOptions = computed(() => {
    const saved = block.value.props.jenis;

    return saved && !props.jdihJenisOptions.some((o) => o.value === saved)
        ? [...props.jdihJenisOptions, { value: saved, label: saved }]
        : props.jdihJenisOptions;
});
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="jdih-title">Judul blok</Label>
            <Input
                id="jdih-title"
                v-model="block.props.title"
                maxlength="120"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-1.5">
            <Label for="jdih-limit">Jumlah produk hukum</Label>
            <Input
                id="jdih-limit"
                v-model.number="block.props.limit"
                type="number"
                inputmode="numeric"
                min="1"
                max="10"
            />
            <InputError :message="errors.limit" />
        </div>

        <div class="grid gap-1.5">
            <Label for="jdih-jenis">Jenis peraturan</Label>
            <NativeSelect
                v-if="jdihJenisOptions.length"
                id="jdih-jenis"
                v-model="block.props.jenis"
            >
                <option :value="null">Semua jenis</option>
                <option
                    v-for="jenis in jenisOptions"
                    :key="jenis.value"
                    :value="jenis.value"
                >
                    {{ jenis.label }}
                </option>
            </NativeSelect>
            <template v-else>
                <Input
                    id="jdih-jenis"
                    v-model.trim="block.props.jenis"
                    placeholder="mis. peraturan-walikota"
                    maxlength="80"
                    autocomplete="off"
                    aria-describedby="jdih-jenis-help"
                    :aria-invalid="!!errors.jenis"
                />
                <p id="jdih-jenis-help" class="text-xs text-muted-foreground">
                    Daftar jenis belum bisa dimuat dari JDIH. Isi kode jenis
                    (huruf kecil, angka, dan tanda hubung), atau kosongkan untuk
                    semua jenis.
                </p>
            </template>
            <InputError :message="errors.jenis" />
        </div>

        <div class="grid gap-1.5">
            <Label for="jdih-status">Status</Label>
            <NativeSelect id="jdih-status" v-model="block.props.status">
                <option :value="null">Semua status</option>
                <option value="berlaku">Berlaku</option>
                <option value="tidak-berlaku">Tidak berlaku</option>
            </NativeSelect>
            <InputError :message="errors.status" />
        </div>

        <p class="text-xs text-muted-foreground">
            Peraturan terbaru diambil dari JDIH Kota Singkawang dan diperbarui
            otomatis tiap 15 menit. "Semua jenis" hanya menampilkan peraturan;
            jenis lain (mis. naskah akademik) bisa dipilih langsung.
        </p>
    </div>
</template>
