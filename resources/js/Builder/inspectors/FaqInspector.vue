<script setup lang="ts">
import { computed } from 'vue';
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

function addItem(): void {
    block.value.props.items.push({ question: '', answer: '' });
}

function removeItem(index: number): void {
    block.value.props.items.splice(index, 1);
}

function moveItem(index: number, offset: -1 | 1): void {
    const items = block.value.props.items;
    const target = index + offset;

    if (target < 0 || target >= items.length) {
        return;
    }

    [items[index], items[target]] = [items[target], items[index]];
}
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-1.5">
            <Label for="faq-title">Judul blok (opsional)</Label>
            <Input id="faq-title" v-model="block.props.title" maxlength="120" />
            <InputError :message="errors.title" />
        </div>

        <fieldset
            v-for="(item, index) in block.props.items"
            :key="index"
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
            <div class="flex flex-wrap gap-1">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="index === 0"
                    @click="moveItem(index, -1)"
                >
                    Naikkan pertanyaan {{ index + 1 }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="index === block.props.items.length - 1"
                    @click="moveItem(index, 1)"
                >
                    Turunkan pertanyaan {{ index + 1 }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :disabled="block.props.items.length <= 1"
                    @click="removeItem(index)"
                >
                    Hapus pertanyaan {{ index + 1 }}
                </Button>
            </div>
        </fieldset>

        <InputError :message="errors.items" />

        <Button
            type="button"
            variant="outline"
            size="sm"
            :disabled="block.props.items.length >= MAX_ITEMS"
            @click="addItem"
        >
            Tambah pertanyaan
        </Button>
    </div>
</template>
