<script setup lang="ts">
import type { Candidate } from '@/types';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const props = defineProps<{
    candidate: Candidate;
    isSelected: boolean;
    maxSelections: number;
}>();

const emit = defineEmits<{
    select: [candidateId: number];
}>();
</script>

<template>
    <Card
        :class="cn(
            'cursor-pointer transition-all hover:shadow-md',
            isSelected && 'ring-2 ring-primary bg-primary/5',
        )"
        @click="emit('select', candidate.id)"
    >
        <CardContent class="p-4">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-muted text-sm font-semibold">
                    {{ candidate.ballot_number }}
                </div>
                <div class="flex-1">
                    <p class="font-medium">{{ candidate.name }}</p>
                    <Badge v-if="candidate.party" variant="secondary" class="mt-1">
                        {{ candidate.party }}
                    </Badge>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
