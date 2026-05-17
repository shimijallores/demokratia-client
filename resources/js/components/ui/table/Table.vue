<script setup lang="ts">
import { type HTMLAttributes, computed } from 'vue';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;
    return delegated;
});
</script>

<template>
    <div class="relative w-full overflow-auto px-6">
        <table v-bind="delegatedProps" :class="`min-w-full caption-bottom text-sm ${props.class ?? ''}`" style="display: table;">
            <slot />
        </table>
    </div>
</template>
