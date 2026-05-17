<script setup lang="ts">
import { type HTMLAttributes, computed } from 'vue';
import { RadioGroupRoot, useForwardPropsEmits, type RadioGroupRootEmits, type RadioGroupRootProps } from 'reka-ui';

const props = defineProps<
    RadioGroupRootProps & {
        class?: HTMLAttributes['class'];
    }
>();
const emits = defineEmits<RadioGroupRootEmits>();

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;
    return delegated;
});

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
    <RadioGroupRoot v-bind="forwarded" :class="`grid gap-2 ${props.class ?? ''}`">
        <slot />
    </RadioGroupRoot>
</template>
