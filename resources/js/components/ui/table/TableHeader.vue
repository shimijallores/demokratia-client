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
    <thead v-bind="delegatedProps" :class="`[&_tr]:border-b ${props.class ?? ''}`" style="display: table-header-group;">
        <slot />
    </thead>
</template>
