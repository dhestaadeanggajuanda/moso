<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useBuilderStore } from '@/stores/builder';
import type { PageBlock } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
    /** Situs yang diizinkan admin server (CSP_FRAME_SRC), untuk petunjuk di bawah kolom alamat. */
    embedSites: string[];
}>();

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'SematanHalaman'>);
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="sematan-url">Alamat halaman</Label>
            <Input
                id="sematan-url"
                v-model.trim="block.props.url"
                type="url"
                maxlength="500"
                placeholder="https://..."
                aria-describedby="sematan-url-help"
                :aria-invalid="!!errors.url"
            />
            <p id="sematan-url-help" class="text-xs text-muted-foreground">
                <template v-if="embedSites.length">
                    Hanya situs yang didaftarkan admin server:
                    {{ embedSites.join(', ') }}. Alamat harus diawali
                    "https://". Situs itu juga harus mengizinkan dirinya
                    ditampilkan dalam bingkai.
                </template>
                <template v-else>
                    Belum ada situs yang diizinkan. Minta admin server
                    mendaftarkan alamat situs di pengaturan CSP_FRAME_SRC.
                </template>
            </p>
            <InputError :message="errors.url" />
        </div>

        <div class="grid gap-1.5">
            <Label for="sematan-title">Judul</Label>
            <Input
                id="sematan-title"
                v-model="block.props.title"
                maxlength="120"
                aria-describedby="sematan-title-help"
                :aria-invalid="!!errors.title"
            />
            <p id="sematan-title-help" class="text-xs text-muted-foreground">
                Wajib bila ada alamat: dipakai juga sebagai nama bingkai untuk
                pembaca layar.
            </p>
            <InputError :message="errors.title" />
        </div>

        <label class="flex min-h-6 items-center gap-2 text-sm">
            <input
                v-model="block.props.show_title"
                type="checkbox"
                class="size-4 accent-primary"
            />
            Tampilkan judul di halaman
        </label>

        <div class="grid gap-1.5">
            <Label for="sematan-height">Tinggi bingkai (piksel)</Label>
            <Input
                id="sematan-height"
                v-model.number="block.props.height"
                type="number"
                inputmode="numeric"
                min="200"
                max="1600"
                step="50"
                aria-describedby="sematan-height-help"
                :aria-invalid="!!errors.height"
            />
            <p id="sematan-height-help" class="text-xs text-muted-foreground">
                200 sampai 1600. Lebar mengikuti halaman; isi yang lebih tinggi
                dari bingkai bisa digulir di dalamnya.
            </p>
            <InputError :message="errors.height" />
        </div>
    </div>
</template>
