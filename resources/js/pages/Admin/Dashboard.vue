<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Users, CheckCircle, Clock, ArrowUpRight } from 'lucide-vue-next';

const props = defineProps<{
    stats: {
        total: number;
        pending: number;
        transmitted: number;
    };
    candidateCount: number;
}>();
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Dashboard</h1>
            <p class="text-sm text-muted-foreground">
                Overview of voting activity and ballot status.
            </p>
        </div>

        <div class="grid auto-rows-min gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="ring-1 ring-border">
                <CardHeader class="pb-2">
                    <CardTitle
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <Users class="h-4 w-4" />
                        Total Ballots
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-3xl font-bold">{{ stats.total }}</div>
                    <p class="text-xs text-muted-foreground">
                        {{ candidateCount }} candidates loaded
                    </p>
                </CardContent>
            </Card>

            <Card class="ring-1 ring-border">
                <CardHeader class="pb-2">
                    <CardTitle
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <Clock class="h-4 w-4" />
                        Pending
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-3xl font-bold text-amber-600">
                        {{ stats.pending }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Awaiting transmission
                    </p>
                </CardContent>
            </Card>

            <Card class="ring-1 ring-border">
                <CardHeader class="pb-2">
                    <CardTitle
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <CheckCircle class="h-4 w-4" />
                        Transmitted
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-3xl font-bold text-primary">
                        {{ stats.transmitted }}
                    </div>
                    <p class="text-xs text-muted-foreground">Sent to server</p>
                </CardContent>
            </Card>

            <Card class="ring-1 ring-border">
                <CardHeader class="pb-2">
                    <CardTitle
                        class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
                    >
                        <ArrowUpRight class="h-4 w-4" />
                        Quick Actions
                    </CardTitle>
                </CardHeader>
                <CardContent class="flex flex-col gap-2">
                    <Link href="/admin/transmission" class="w-full">
                        <button
                            class="w-full rounded-md bg-primary px-3 py-1.5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                        >
                            Transmit
                        </button>
                    </Link>
                    <Link href="/admin/export" class="w-full">
                        <button
                            class="w-full rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
                        >
                            Export CSV
                        </button>
                    </Link>
                </CardContent>
            </Card>
        </div>

        <Card class="ring-1 ring-border">
            <CardHeader>
                <CardTitle class="text-base">Recent Ballots</CardTitle>
            </CardHeader>
            <CardContent>
                <p
                    v-if="stats.total === 0"
                    class="py-8 text-center text-sm text-muted-foreground"
                >
                    No ballots cast yet. Open the ballot page to start voting.
                </p>
                <div v-else class="rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="h-12 px-4">Status</TableHead>
                                <TableHead class="h-12 px-4">Total</TableHead>
                                <TableHead class="h-12 px-4">Pending</TableHead>
                                <TableHead class="h-12 px-4"
                                    >Transmitted</TableHead
                                >
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow>
                                <TableCell class="px-4 py-4">
                                    <Badge
                                        :variant="
                                            stats.pending > 0
                                                ? 'secondary'
                                                : 'default'
                                        "
                                    >
                                        {{
                                            stats.pending > 0
                                                ? 'In Progress'
                                                : 'Complete'
                                        }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="px-4 py-4 font-bold">{{
                                    stats.total
                                }}</TableCell>
                                <TableCell
                                    class="px-4 py-4 font-medium text-amber-600"
                                    >{{ stats.pending }}</TableCell
                                >
                                <TableCell
                                    class="px-4 py-4 font-medium text-primary"
                                    >{{ stats.transmitted }}</TableCell
                                >
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
