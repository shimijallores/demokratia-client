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
    <tbody v-bind="delegatedProps" :class="`[&_tr:last-child]:border-0 ${props.class ?? ''}`" style="display: table-row-group;">
        <slot />
    </tbody>
</template>
