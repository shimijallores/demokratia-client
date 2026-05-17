<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Send } from 'lucide-vue-next';
import { useTransmission } from '@/composables/useTransmission';
import { toast } from 'vue-sonner';


const props = defineProps<{
    stats: {
        total: number;
        pending: number;
        transmitted: number;
    };
    recentLogs: Array<{
        id: number;
        batch_id: string;
        mode: string;
        status: string;
        chunks_confirmed: number;
        chunks_total: number;
        trigger_source: string;
        created_at: string;
    }>;
}>();

const {
    isTransmitting,
    isExporting,
    progress,
    currentStatus,
    transmitAll,
    exportToFlashDrive,
} = useTransmission();

async function handleTransmit() {
    if (props.stats.pending === 0) {
        toast.info('No pending ballots to transmit');
        return;
    }
    const result = await transmitAll();
    if (result?.status === 'complete') {
        setTimeout(() => {
            window.location.reload();
        }, 1500);
    }
}

async function handleExport() {
    const result = await exportToFlashDrive();
    if (result?.status === 'success') {
        setTimeout(() => {
            window.location.reload();
        }, 1200);
    }
}

function statusColor(status: string): string {
    const colors: Record<string, string> = {
        pending: 'bg-amber-50 text-amber-700',
        in_progress: 'bg-blue-50 text-blue-700',
        complete: 'bg-primary/10 text-primary',
        failed: 'bg-destructive/10 text-destructive',
    };
    return colors[status] ?? 'bg-muted text-muted-foreground';
}
</script>

<template>
    <Head title="Transmit" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Transmit Ballots</h1>
            <p class="text-sm text-muted-foreground">Send pending ballots to the central server.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <Card class="ring-1 ring-border">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Send class="h-5 w-5 text-primary" />
                        Send to Network
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Pending ballots</span>
                        <span class="text-2xl font-bold">{{ stats.pending }}</span>
                    </div>

                    <div v-if="progress > 0" class="space-y-2">
                        <Progress :model-value="progress" class="h-2" />
                        <p class="text-sm text-muted-foreground">{{ currentStatus }}</p>
                    </div>

                    <Button
                        :disabled="isTransmitting || stats.pending === 0"
                        class="w-full"
                        @click="handleTransmit"
                    >
                        <span v-if="isTransmitting" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                        {{ isTransmitting ? 'Transmitting...' : 'Send All Pending' }}
                    </Button>

                    <p class="text-xs text-muted-foreground">
                        Requires SERVER_API_URL, PRECINCT_ID, PRECINCT_API_KEY, and AES_KEY in .env
                    </p>
                </CardContent>
            </Card>

            <Card class="ring-1 ring-border">
                <CardHeader>
                    <CardTitle class="text-base">Ballot Summary</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Total</span>
                        <span class="text-xl font-bold">{{ stats.total }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Pending</span>
                        <Badge variant="secondary">{{ stats.pending }}</Badge>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Transmitted</span>
                        <Badge>{{ stats.transmitted }}</Badge>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card class="ring-1 ring-border">
            <CardHeader>
                <CardTitle class="text-base">Recent Transmissions</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="h-12 px-4">Batch ID</TableHead>
                            <TableHead class="h-12 px-4">Mode</TableHead>
                            <TableHead class="h-12 px-4">Status</TableHead>
                            <TableHead class="h-12 px-4">Chunks</TableHead>
                            <TableHead class="h-12 px-4">Date</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="log in recentLogs" :key="log.id">
                            <TableCell class="px-4 py-4 font-mono text-xs">{{ log.batch_id.slice(0, 8) }}...</TableCell>
                            <TableCell class="px-4 py-4">
                                <Badge variant="outline">
                                    {{ log.mode === 'stream' ? 'Network' : 'Flash Drive' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="px-4 py-4">
                                <Badge :class="statusColor(log.status)">{{ log.status }}</Badge>
                            </TableCell>
                            <TableCell class="px-4 py-4 text-sm">{{ log.chunks_confirmed }} / {{ log.chunks_total }}</TableCell>
                            <TableCell class="px-4 py-4 text-sm text-muted-foreground">{{ new Date(log.created_at).toLocaleString() }}</TableCell>
                        </TableRow>
                        <TableRow v-if="recentLogs.length === 0">
                            <TableCell colspan="5" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                No transmissions yet
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </div>
</template>
