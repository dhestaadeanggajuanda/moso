<script setup lang="ts">
import { computed } from 'vue';
import BlockImageField from '@/Builder/inspectors/BlockImageField.vue';
import ListAddButton from '@/Builder/inspectors/ListAddButton.vue';
import ListItemActions from '@/Builder/inspectors/ListItemActions.vue';
import { useListEditor } from '@/Builder/useListEditor';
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

const MAX_MISSIONS = 10;

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'ProfilPimpinan'>);

// Misi boleh kosong (min 0), berbeda dari daftar lain yang minimal satu item.
const { root, keys, canRemove, add, remove, move } = useListEditor({
    list: () => block.value.props.missions,
    create: () => '',
    noun: 'misi',
    max: MAX_MISSIONS,
    min: 0,
});
</script>

<template>
    <div ref="root" class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="profil-title">Judul blok (opsional)</Label>
            <Input
                id="profil-title"
                v-model="block.props.title"
                maxlength="120"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-1.5">
            <Label for="profil-name">Nama</Label>
            <Input
                id="profil-name"
                v-model="block.props.name"
                maxlength="120"
                :aria-invalid="!!errors.name"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-1.5">
            <Label for="profil-position">Jabatan</Label>
            <Input
                id="profil-position"
                v-model="block.props.position"
                maxlength="120"
                :aria-invalid="!!errors.position"
            />
            <InputError :message="errors.position" />
        </div>

        <BlockImageField
            v-model:path="block.props.photo_path"
            v-model:alt="block.props.photo_alt"
            :page-id="pageId"
            :image-base-url="imageBaseUrl"
            id-prefix="profil-foto"
            label="Foto"
            :path-error="errors.photo_path"
            :alt-error="errors.photo_alt"
            alt-label="Teks alternatif foto (opsional)"
            alt-placeholder="Kosongkan: otomatis “Foto {nama}”"
        />

        <div class="grid gap-1.5">
            <Label for="profil-greeting">Sambutan (opsional)</Label>
            <Textarea
                id="profil-greeting"
                v-model="block.props.greeting"
                rows="6"
                maxlength="1500"
            />
            <p class="text-xs text-muted-foreground">
                Teks polos. Baris kosong memisahkan paragraf.
            </p>
            <InputError :message="errors.greeting" />
        </div>

        <div class="grid gap-1.5">
            <Label for="profil-vision">Visi (opsional)</Label>
            <Textarea
                id="profil-vision"
                v-model="block.props.vision"
                rows="3"
                maxlength="500"
            />
            <InputError :message="errors.vision" />
        </div>

        <fieldset class="grid gap-3 rounded-md border p-3">
            <legend class="px-1 text-sm font-medium">Misi</legend>
            <div
                v-for="(_, index) in block.props.missions"
                :key="keys[index]"
                data-list-item
                class="grid gap-1.5 rounded-md border p-3"
            >
                <Label :for="`profil-mission-${index}`">
                    Misi {{ index + 1 }}
                </Label>
                <Textarea
                    :id="`profil-mission-${index}`"
                    v-model="block.props.missions[index]"
                    rows="2"
                    maxlength="300"
                    :aria-invalid="!!errors[`missions.${index}`]"
                />
                <InputError :message="errors[`missions.${index}`]" />
                <ListItemActions
                    noun="misi"
                    :index="index"
                    :count="block.props.missions.length"
                    :can-remove="canRemove()"
                    @move="move(index, $event)"
                    @remove="remove(index)"
                />
            </div>
            <InputError :message="errors.missions" />
            <ListAddButton
                noun="misi"
                :count="block.props.missions.length"
                :max="MAX_MISSIONS"
                @add="add"
            />
        </fieldset>
    </div>
</template>
