<script setup lang="ts">
import { computed } from 'vue';
import BlockFileField from '@/Builder/inspectors/BlockFileField.vue';
import BlockImageField from '@/Builder/inspectors/BlockImageField.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useBuilderStore } from '@/stores/builder';
import type { PageBlock } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
    pageId: number;
    imageBaseUrl: string;
}>();

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'BerkasTunggal'>);
</script>

<template>
    <div class="grid gap-4">
        <fieldset class="grid gap-2">
            <legend class="mb-1 text-sm font-medium">Jenis</legend>
            <div class="flex flex-wrap gap-4 text-sm">
                <label class="flex min-h-6 items-center gap-2">
                    <input
                        v-model="block.props.kind"
                        type="radio"
                        value="gambar"
                        class="size-4 accent-primary"
                    />
                    Gambar
                </label>
                <label class="flex min-h-6 items-center gap-2">
                    <input
                        v-model="block.props.kind"
                        type="radio"
                        value="pdf"
                        class="size-4 accent-primary"
                    />
                    Berkas PDF
                </label>
            </div>
            <InputError :message="errors.kind" />
        </fieldset>

        <BlockImageField
            v-if="block.props.kind === 'gambar'"
            v-model:path="block.props.image_path"
            v-model:alt="block.props.image_alt"
            id-prefix="berkas"
            label="Gambar"
            alt-label="Teks alternatif gambar"
            alt-placeholder="Jelaskan isi gambar singkat"
            :page-id="pageId"
            :image-base-url="imageBaseUrl"
            :path-error="errors.image_path"
            :alt-error="errors.image_alt"
        />
        <BlockFileField
            v-else
            v-model:file-id="block.props.file_id"
            id-prefix="berkas"
            :page-id="pageId"
            :file-error="errors.file_id"
        />

        <div class="grid gap-1.5">
            <Label for="berkas-title">Judul (opsional)</Label>
            <Input
                id="berkas-title"
                v-model="block.props.title"
                maxlength="120"
                aria-describedby="berkas-title-help"
                :aria-invalid="!!errors.title"
            />
            <p id="berkas-title-help" class="text-xs text-muted-foreground">
                <template v-if="block.props.kind === 'pdf'">
                    Judul kartu PDF. Bila kosong, memakai nama berkas.
                </template>
                <template v-else>Judul di atas gambar.</template>
            </p>
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-1.5">
            <Label for="berkas-description">Keterangan (opsional)</Label>
            <Textarea
                id="berkas-description"
                v-model="block.props.description"
                rows="3"
                maxlength="300"
                :aria-invalid="!!errors.description"
            />
            <p class="text-xs text-muted-foreground">
                Teks polos, maksimal 300 karakter.
            </p>
            <InputError :message="errors.description" />
        </div>
    </div>
</template>
