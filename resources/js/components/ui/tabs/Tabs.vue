<script setup lang="ts">
import { type HTMLAttributes, computed } from 'vue';
import { TabsRoot, useForwardPropsEmits, type TabsRootEmits, type TabsRootProps } from 'reka-ui';

const props = defineProps<
    TabsRootProps & {
        class?: HTMLAttributes['class'];
    }
>();
const emits = defineEmits<TabsRootEmits>();

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;
    return delegated;
});

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
    <TabsRoot v-bind="forwarded" :class="props.class">
        <slot />
    </TabsRoot>
</template>
