<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

/**
 * Tombol "Tambah ..." di bawah daftar item inspector, dengan petunjuk jumlah dan batas
 * supaya jelas mengapa tombol nonaktif. `data-list-add` dipakai useListEditor untuk
 * mengembalikan fokus bila daftar dikosongkan.
 */
const props = defineProps<{
    /** Sebutan satu item, huruf kecil: "tautan". */
    noun: string;
    count: number;
    max: number;
}>();

defineEmits<{ add: [] }>();

const full = computed(() => props.count >= props.max);
const hintId = computed(
    () => `list-add-hint-${props.noun.replace(/\s+/g, '-')}`,
);
</script>

<template>
    <div class="grid gap-1">
        <Button
            type="button"
            variant="outline"
            class="h-10 justify-self-start"
            data-list-add
            :disabled="full"
            :aria-describedby="hintId"
            @click="$emit('add')"
        >
            <Plus aria-hidden="true" />
            <slot>Tambah {{ noun }}</slot>
        </Button>
        <p :id="hintId" class="text-xs text-muted-foreground">
            {{ count }} dari {{ max }} {{ noun
            }}<template v-if="full"> (batas tercapai)</template>.
        </p>
    </div>
</template>
