<script setup lang="ts">
import { computed } from 'vue';
import ListAddButton from '@/Builder/inspectors/ListAddButton.vue';
import ListItemActions from '@/Builder/inspectors/ListItemActions.vue';
import { useListEditor } from '@/Builder/useListEditor';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useBuilderStore } from '@/stores/builder';
import type { PageBlock } from '@/types/blocks';

defineProps<{
    errors: Record<string, string>;
}>();

const MAX_ITEMS = 20;

const store = useBuilderStore();
const block = computed(() => store.selected as PageBlock<'Faq'>);

const { root, keys, canRemove, add, remove, move } = useListEditor({
    list: () => block.value.props.items,
    create: () => ({ question: '', answer: '' }),
    noun: 'pertanyaan',
    max: MAX_ITEMS,
});
</script>

<template>
    <div ref="root" class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="faq-title">Judul blok (opsional)</Label>
            <Input id="faq-title" v-model="block.props.title" maxlength="120" />
            <InputError :message="errors.title" />
        </div>

        <fieldset
            v-for="(item, index) in block.props.items"
            :key="keys[index]"
            data-list-item
            class="grid gap-2 rounded-md border p-3"
        >
            <legend class="px-1 text-sm font-medium">
                Pertanyaan {{ index + 1 }}
            </legend>
            <div class="grid gap-1.5">
                <Label :for="`faq-q-${index}`">Pertanyaan</Label>
                <Input
                    :id="`faq-q-${index}`"
                    v-model="item.question"
                    maxlength="200"
                    :aria-invalid="!!errors[`items.${index}.question`]"
                />
                <InputError :message="errors[`items.${index}.question`]" />
            </div>
            <div class="grid gap-1.5">
                <Label :for="`faq-a-${index}`">Jawaban</Label>
                <Textarea
                    :id="`faq-a-${index}`"
                    v-model="item.answer"
                    rows="4"
                    maxlength="2000"
                    :aria-invalid="!!errors[`items.${index}.answer`]"
                />
                <InputError :message="errors[`items.${index}.answer`]" />
            </div>
            <ListItemActions
                noun="pertanyaan"
                :index="index"
                :count="block.props.items.length"
                :can-remove="canRemove()"
                @move="move(index, $event)"
                @remove="remove(index)"
            />
        </fieldset>

        <InputError :message="errors.items" />

        <ListAddButton
            noun="pertanyaan"
            :count="block.props.items.length"
            :max="MAX_ITEMS"
            @add="add"
        />
    </div>
</template>
