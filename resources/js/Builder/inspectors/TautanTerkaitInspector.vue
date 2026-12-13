<script setup lang="ts">
import { computed } from 'vue';
import ListAddButton from '@/Builder/inspectors/ListAddButton.vue';
import ListItemActions from '@/Builder/inspectors/ListItemActions.vue';
import { useListEditor } from '@/Builder/useListEditor';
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

const { root, keys, canRemove, add, remove, move } = useListEditor({
    list: () => block.value.props.items,
    create: () => ({
        label: '',
        url: '',
        description: null,
        icon: 'situs' as const,
    }),
    noun: 'tautan',
    max: MAX_ITEMS,
});
</script>

<template>
    <div ref="root" class="grid gap-4">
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
            :key="keys[index]"
            data-list-item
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
            <ListItemActions
                noun="tautan"
                :index="index"
                :count="block.props.items.length"
                :can-remove="canRemove()"
                @move="move(index, $event)"
                @remove="remove(index)"
            />
        </fieldset>

        <InputError :message="errors.items" />

        <ListAddButton
            noun="tautan"
            :count="block.props.items.length"
            :max="MAX_ITEMS"
            @add="add"
        />
    </div>
</template>
