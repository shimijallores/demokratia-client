<script setup lang="ts">
import { Button } from '@/components/ui/button';

const emit = defineEmits<{
    back: [];
    submit: [];
}>();

defineProps<{
    isSubmitting: boolean;
}>();
</script>

<template>
    <div class="flex justify-end gap-3">
        <Button variant="outline" @click="emit('back')">
            Go Back
        </Button>
        <Button :disabled="isSubmitting" @click="emit('submit')">
            <span v-if="isSubmitting" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
            Confirm & Submit
        </Button>
    </div>
</template>
