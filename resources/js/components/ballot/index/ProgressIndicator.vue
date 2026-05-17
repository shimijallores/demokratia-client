<script setup lang="ts">
import type { Position } from '@/types';
import { Progress } from '@/components/ui/progress';

const props = defineProps<{
    positions: Position[];
    getSelectionCount: (positionName: string) => number;
    totalSelected: number;
}>();

const totalRequired = props.positions.length;
const filledPositions = props.positions.filter(
    (p) => props.getSelectionCount(p.name.toLowerCase().replace(' ', '_')) > 0,
).length;

const progress = totalRequired > 0 ? Math.round((filledPositions / totalRequired) * 100) : 0;
</script>

<template>
    <div class="sticky top-0 z-10 border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
        <div class="mx-auto max-w-5xl px-4 py-3">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium">
                    {{ filledPositions }} of {{ totalRequired }} positions filled
                </span>
                <span class="text-sm text-muted-foreground">
                    {{ totalSelected }} selection(s)
                </span>
            </div>
            <Progress :model-value="progress" class="mt-2 h-2" />
        </div>
    </div>
</template>
