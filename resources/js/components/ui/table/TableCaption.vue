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
    <caption
        v-bind="delegatedProps"
        :class="`mt-4 text-sm text-muted-foreground ${props.class ?? ''}`"
    >
        <slot />
    </caption>
</template>
