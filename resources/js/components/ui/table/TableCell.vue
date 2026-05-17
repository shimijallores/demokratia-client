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
    <td
        v-bind="delegatedProps"
        :class="`p-2 align-middle whitespace-nowrap [&:has([role=checkbox])]:pr-0 [&>[role=checkbox]]:translate-y-[2px] ${props.class ?? ''}`"
        style="display: table-cell;"
    >
        <slot />
    </td>
</template>
