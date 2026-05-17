<script setup lang="ts">
import type { Position } from '@/types';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

const props = defineProps<{
    positions: Position[];
    selections: Record<string, number[]>;
    getCandidateName: (positionName: string, candidateId: number) => string;
}>();
</script>

<template>
    <div class="rounded-md border">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Position</TableHead>
                    <TableHead>Your Selection(s)</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="position in positions" :key="position.name">
                    <TableCell class="font-medium">{{ position.name }}</TableCell>
                    <TableCell>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="id in selections[position.name.toLowerCase().replace(' ', '_')] ?? []"
                                :key="id"
                                class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-0.5 text-sm font-medium text-primary"
                            >
                                {{ getCandidateName(position.name.toLowerCase().replace(' ', '_'), id) }}
                            </span>
                        </div>
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>
</template>
