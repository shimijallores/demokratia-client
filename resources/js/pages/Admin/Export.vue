<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { FileDown, Download } from 'lucide-vue-next';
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

const isExporting = ref(false);

async function downloadCSV() {
    isExporting.value = true;
    try {
        const response = await fetch('/admin/export/csv', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!response.ok) throw new Error('Export failed');

        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `ballots_${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
        toast.success('CSV downloaded successfully');
        router.reload();
    } catch {
        toast.error('Failed to export CSV');
    } finally {
        isExporting.value = false;
    }
}

async function downloadEncrypted() {
    isExporting.value = true;
    try {
        const response = await fetch('/api/ballot/export', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        const data = await response.json();
        if (data.status === 'success') {
            toast.success(`Exported: ${data.filename}`);
            router.reload();
        } else {
            toast.error(data.message);
        }
    } catch {
        toast.error('Failed to export');
    } finally {
        isExporting.value = false;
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
    <Head title="Export" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Export Ballots</h1>
            <p class="text-sm text-muted-foreground">
                Download ballot data as CSV or encrypted file for flash drive.
            </p>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <Card class="ring-1 ring-border">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <FileDown class="h-5 w-5 text-primary" />
                        Download as CSV
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <p class="text-sm text-muted-foreground">
                        Export all ballots as a CSV file with candidate
                        selections.
                    </p>
                    <Button
                        :disabled="isExporting || stats.pending === 0"
                        class="w-full"
                        @click="downloadCSV"
                    >
                        <Download class="mr-1.5 h-4 w-4" />
                        {{ isExporting ? 'Exporting...' : 'Download CSV' }}
                    </Button>
                </CardContent>
            </Card>

            <Card class="ring-1 ring-border">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <FileDown class="h-5 w-5 text-primary" />
                        Encrypted Export (.acm)
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <p class="text-sm text-muted-foreground">
                        Export pending ballots as an encrypted file for flash
                        drive delivery.
                    </p>
                    <Button
                        :disabled="isExporting || stats.pending === 0"
                        variant="outline"
                        class="w-full"
                        @click="downloadEncrypted"
                    >
                        <Download class="mr-1.5 h-4 w-4" />
                        {{ isExporting ? 'Exporting...' : 'Export .acm File' }}
                    </Button>
                </CardContent>
            </Card>
        </div>

        <Card class="ring-1 ring-border">
            <CardHeader>
                <CardTitle class="text-base">Export History</CardTitle>
            </CardHeader>
            <CardContent class="p-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead class="h-12 px-4">Batch ID</TableHead>
                            <TableHead class="h-12 px-4">Mode</TableHead>
                            <TableHead class="h-12 px-4">Status</TableHead>
                            <TableHead class="h-12 px-4">Date</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="log in recentLogs.filter(
                                (l) => l.mode === 'flashdrive' || l.mode === 'csv',
                            )"
                            :key="log.id"
                        >
                            <TableCell class="px-4 py-4 font-mono text-xs"
                                >{{ log.batch_id.slice(0, 8) }}...</TableCell
                            >
                            <TableCell class="px-4 py-4"
                                ><Badge variant="outline"
                                    >{{ log.mode === 'csv' ? 'CSV Export' : 'Flash Drive' }}</Badge
                                ></TableCell
                            >
                            <TableCell class="px-4 py-4"
                                ><Badge :class="statusColor(log.status)">{{
                                    log.status
                                }}</Badge></TableCell
                            >
                            <TableCell
                                class="px-4 py-4 text-sm text-muted-foreground"
                                >{{
                                    new Date(log.created_at).toLocaleString()
                                }}</TableCell
                            >
                        </TableRow>
                        <TableRow
                            v-if="
                                recentLogs.filter(
                                    (l) => l.mode === 'flashdrive' || l.mode === 'csv',
                                ).length === 0
                            "
                        >
                            <TableCell
                                colspan="4"
                                class="px-4 py-8 text-center text-sm text-muted-foreground"
                            >
                                No exports yet
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>
    </div>
</template>
