<script setup lang="ts">
import { type HTMLAttributes, computed } from 'vue';
import { RadioGroupIndicator, RadioGroupItem, type RadioGroupItemProps, useForwardProps } from 'reka-ui';

const props = defineProps<
    RadioGroupItemProps & {
        class?: HTMLAttributes['class'];
    }
>();

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;
    return delegated;
});

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
    <RadioGroupItem
        v-bind="forwardedProps"
        :class="`aspect-square h-4 w-4 rounded-full border border-primary text-primary shadow focus:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 ${props.class ?? ''}`"
    >
        <RadioGroupIndicator class="flex items-center justify-center">
            <svg class="h-2.5 w-2.5 fill-current text-current" viewBox="0 0 9 9">
                <circle cx="4.5" cy="4.5" r="3.5" />
            </svg>
        </RadioGroupIndicator>
    </RadioGroupItem>
</template>
