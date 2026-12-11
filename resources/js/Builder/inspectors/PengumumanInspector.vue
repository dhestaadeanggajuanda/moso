<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useBuilderStore } from '@/stores/builder';
import type { PageBlock } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
}>();

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'Pengumuman'>);
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="pengumuman-title">Judul</Label>
            <Input
                id="pengumuman-title"
                v-model="block.props.title"
                maxlength="120"
                :aria-invalid="!!errors.title"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-1.5">
            <Label for="pengumuman-body">Isi singkat</Label>
            <Textarea
                id="pengumuman-body"
                v-model="block.props.body"
                rows="4"
                maxlength="500"
                :aria-invalid="!!errors.body"
            />
            <p class="text-xs text-muted-foreground">
                Teks polos, maksimal 500 karakter.
            </p>
            <InputError :message="errors.body" />
        </div>

        <div class="grid gap-1.5">
            <Label for="pengumuman-level">Tingkat</Label>
            <NativeSelect id="pengumuman-level" v-model="block.props.level">
                <option value="info">Info</option>
                <option value="penting">Penting</option>
            </NativeSelect>
            <InputError :message="errors.level" />
        </div>

        <div class="grid gap-1.5">
            <Label for="pengumuman-link-label">Teks tautan (opsional)</Label>
            <Input
                id="pengumuman-link-label"
                v-model="block.props.link_label"
                maxlength="40"
                placeholder="mis. Selengkapnya"
                :aria-invalid="!!errors.link_label"
            />
            <InputError :message="errors.link_label" />
        </div>

        <div class="grid gap-1.5">
            <Label for="pengumuman-link-url">Alamat tautan (opsional)</Label>
            <Input
                id="pengumuman-link-url"
                v-model.trim="block.props.link_url"
                maxlength="500"
                placeholder="/layanan atau https://..."
                :aria-invalid="!!errors.link_url"
            />
            <InputError :message="errors.link_url" />
        </div>

        <div class="grid gap-1.5">
            <Label for="pengumuman-expires">Tampil sampai (opsional)</Label>
            <Input
                id="pengumuman-expires"
                v-model="block.props.expires_on"
                type="date"
                :aria-invalid="!!errors.expires_on"
            />
            <p class="text-xs text-muted-foreground">
                Setelah akhir hari itu pengumuman tidak tampil lagi. Kosongkan
                bila tanpa batas.
            </p>
            <InputError :message="errors.expires_on" />
        </div>
    </div>
</template>
