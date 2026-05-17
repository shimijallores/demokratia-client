<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import type { TransmissionLog } from '@/types';


const props = defineProps<{
    logs: {
        data: TransmissionLog[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}>();

function statusColor(status: string): string {
    const colors: Record<string, string> = {
        pending: 'bg-yellow-50 text-yellow-700',
        in_progress: 'bg-blue-50 text-blue-700',
        complete: 'bg-green-50 text-green-700',
        failed: 'bg-red-50 text-red-700',
    };
    return colors[status] ?? 'bg-gray-50 text-gray-700';
}

function formatDate(date: string | null): string {
    if (!date) return '—';
    return new Date(date).toLocaleString();
}
</script>

<template>
    <Head title="Transmission Log" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Transmission Log</h1>
            <p class="text-sm text-muted-foreground">
                {{ logs.total }} transmission attempts
            </p>
        </div>

        <Card>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="h-12 px-4">Batch ID</TableHead>
                            <TableHead class="h-12 px-4">Mode</TableHead>
                            <TableHead class="h-12 px-4">Started</TableHead>
                            <TableHead class="h-12 px-4">Status</TableHead>
                            <TableHead class="h-12 px-4">Chunks</TableHead>
                            <TableHead class="h-12 px-4">Source</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="log in logs.data" :key="log.id">
                            <TableCell class="px-4 py-4 font-mono text-xs">
                                {{ log.batch_id.slice(0, 8) }}...
                            </TableCell>
                            <TableCell class="px-4 py-4">
                                <Badge variant="outline">
                                    {{ log.mode === 'stream' ? 'Stream' : 'Flash Drive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="px-4 py-4 text-sm">
                                {{ formatDate(log.started_at) }}
                            </TableCell>
                            <TableCell class="px-4 py-4">
                                <Badge :class="statusColor(log.status)">
                                    {{ log.status }}
                                </Badge>
                            </TableCell>
                            <TableCell class="px-4 py-4 text-sm">
                                {{ log.chunks_confirmed }} / {{ log.chunks_total }}
                            </TableCell>
                            <TableCell class="px-4 py-4 text-sm capitalize">
                                {{ log.trigger_source.replace('_', ' ') }}
                            </TableCell>
                        </TableRow>
                        <TableRow v-if="logs.data.length === 0">
                            <TableCell colspan="6" class="px-4 py-8 text-center text-muted-foreground">
                                No transmission logs yet
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </div>
</template>
