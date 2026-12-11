<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { useBuilderStore } from '@/stores/builder';
import type { PageBlock } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
}>();

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'DokumenTerbaru'>);
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="dokumen-title">Judul blok</Label>
            <Input
                id="dokumen-title"
                v-model="block.props.title"
                maxlength="120"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-1.5">
            <Label for="dokumen-source">Sumber dokumen</Label>
            <NativeSelect id="dokumen-source" v-model="block.props.source">
                <option value="semua">PPID dan E-SAKIP</option>
                <option value="ppid">Informasi Publik (PPID) saja</option>
                <option value="sakip">E-SAKIP saja</option>
            </NativeSelect>
            <InputError :message="errors.source" />
        </div>

        <div class="grid gap-1.5">
            <Label for="dokumen-limit">Jumlah dokumen</Label>
            <Input
                id="dokumen-limit"
                v-model.number="block.props.limit"
                type="number"
                inputmode="numeric"
                min="1"
                max="10"
            />
            <InputError :message="errors.limit" />
        </div>

        <p class="text-sm text-muted-foreground">
            Hanya dokumen yang sudah terbit yang tampil. Unduhan tetap lewat
            tautan aman aplikasi.
        </p>
    </div>
</template>
