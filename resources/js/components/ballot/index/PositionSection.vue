<script setup lang="ts">
import type { Position } from '@/types';
import CandidateCard from '@/components/ballot/index/CandidateCard.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';

const props = defineProps<{
    position: Position;
    selectedIds: number[];
}>();

const emit = defineEmits<{
    select: [candidateId: number];
}>();

const positionKey = props.position.name.toLowerCase().replace(' ', '_');
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center justify-between text-base">
                <span>{{ position.name }}</span>
                <span class="text-sm font-normal text-muted-foreground">
                    Select up to {{ position.max_selections }}
                </span>
            </CardTitle>
        </CardHeader>
        <Separator />
        <CardContent class="pt-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <CandidateCard
                    v-for="candidate in position.candidates"
                    :key="candidate.id"
                    :candidate="candidate"
                    :is-selected="selectedIds.includes(candidate.id)"
                    :max-selections="position.max_selections"
                    @select="(id) => emit('select', id)"
                />
            </div>
        </CardContent>
    </Card>
</template>
