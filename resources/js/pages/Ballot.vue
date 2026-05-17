<script setup lang="ts">
import { onMounted, computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
import { Skeleton } from '@/components/ui/skeleton';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { CheckCircle2, ChevronRight, ChevronLeft, AlertTriangle, Printer } from 'lucide-vue-next';
import { useBallot } from '@/composables/useBallot';
import { useCandidates } from '@/composables/useCandidates';
import { toast } from 'vue-sonner';

const {
    selections,
    isSubmitting,
    submittedBallot,
    step,
    selectCandidate,
    isSelected,
    getSelectionCount,
    totalSelected,
    submitBallot,
    resetBallot,
    goToReview,
    goToVoting,
} = useBallot();

const { positions, loading, error, fetchCandidates } = useCandidates();

onMounted(() => {
    fetchCandidates();
});

function getCandidateName(positionKey: string, candidateId: number): string {
    const position = positions.value.find((p) => p.name.toLowerCase().replace(' ', '_') === positionKey);
    const candidate = position?.candidates.find((c) => c.id === candidateId);
    return candidate?.name ?? 'Unknown';
}

function handleSelectCandidate(positionKey: string, candidateId: number) {
    const position = positions.value.find((p) => p.name.toLowerCase().replace(' ', '_') === positionKey);
    if (position) {
        selectCandidate(positionKey, candidateId, position.max_selections);
    }
}

function handleTransmit() {
    toast.info('Ballot stored locally. Use Dashboard to transmit.');
    resetBallot();
}

function handleLater() {
    resetBallot();
    toast.success('Ready for the next voter');
}

const filledCount = computed(() =>
    positions.value.filter((p) => getSelectionCount(p.name.toLowerCase().replace(' ', '_')) > 0).length,
);

const progressPercent = computed(() =>
    positions.value.length > 0 ? Math.round((filledCount.value / positions.value.length) * 100) : 0,
);

// Determine colors for headers based on COMELEC patterns
function getPositionHeaderClass(name: string): string {
    const lower = name.toLowerCase();
    if (lower.includes('president')) {
        return 'bg-[#1d70b8] text-white'; // Presidential Blue
    } else if (lower.includes('senator')) {
        return 'bg-[#1d70b8] text-white'; // Senatorial Blue
    } else if (lower.includes('vice')) {
        return 'bg-[#008543] text-white'; // Vice Green
    } else {
        return 'bg-[#6b21a8] text-white'; // Purple for Party list / others
    }
}
</script>

<template>
    <Head title="Ballot - Cast Your Vote" />

    <div class="space-y-6">
        <!-- Progress & Control Header -->
        <div v-if="step === 'voting' && positions.length > 0" class="rounded-2xl bg-card p-4 shadow-sm ring-1 ring-border flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex-1">
                <div class="mb-2 flex items-center justify-between">
                    <span class="text-sm font-semibold tracking-tight text-foreground">{{ filledCount }} of {{ positions.length }} positions completed</span>
                    <span class="text-sm text-muted-foreground">{{ totalSelected }} active selection(s)</span>
                </div>
                <Progress :model-value="progressPercent" class="h-2" />
            </div>
            <Button
                :disabled="!positions.every((p) => getSelectionCount(p.name.toLowerCase().replace(' ', '_')) > 0)"
                @click="goToReview"
                class="rounded-xl flex items-center gap-2"
            >
                Review Ballot
                <ChevronRight class="h-4 w-4" />
            </Button>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="space-y-4">
            <div v-for="i in 4" :key="i" class="rounded-2xl bg-card p-5 shadow-sm ring-1 ring-border">
                <Skeleton class="mb-4 h-6 w-40" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <Skeleton v-for="j in 2" :key="j" class="h-16" />
                </div>
            </div>
        </div>

        <!-- Error State -->
        <Alert v-else-if="error" variant="destructive" class="mb-6">
            <AlertTriangle class="h-4 w-4" />
            <AlertDescription>{{ error }}</AlertDescription>
            <Button variant="outline" size="sm" class="mt-2" @click="fetchCandidates">Retry</Button>
        </Alert>

        <!-- Ballot Paper Setup -->
        <div v-else class="relative bg-[#fcfbf9] dark:bg-zinc-950 text-black dark:text-zinc-50 border border-black/10 dark:border-white/10 shadow-2xl rounded-sm p-8 md:p-12 font-sans overflow-hidden">
            <!-- Timing Marks (Frame Border) -->
            <div class="absolute left-0 top-0 bottom-0 w-3 text-black dark:text-zinc-800 timing-marks-y opacity-90 pointer-events-none"></div>
            <div class="absolute right-0 top-0 bottom-0 w-3 text-black dark:text-zinc-800 timing-marks-y opacity-90 pointer-events-none"></div>
            <div class="absolute top-0 left-0 right-0 h-3 text-black dark:text-zinc-800 timing-marks-x opacity-90 pointer-events-none"></div>
            <div class="absolute bottom-0 left-0 right-0 h-3 text-black dark:text-zinc-800 timing-marks-x opacity-90 pointer-events-none"></div>

            <!-- Authentic COMELEC Ballot Header -->
            <div class="border-b-2 border-black/80 dark:border-zinc-800 pb-6 mb-8 grid grid-cols-1 md:grid-cols-12 gap-6 items-center px-2">
                <!-- Left instructions panel -->
                <div class="md:col-span-6 space-y-2.5">
                    <h1 class="text-xl font-extrabold tracking-tight text-red-700 dark:text-red-500 uppercase leading-none">
                        MAY 17, 2026 NATIONAL AND LOCAL ELECTIONS
                    </h1>
                    <p class="text-xs font-semibold text-zinc-600 dark:text-zinc-400 leading-tight">
                        DEMOKRATIA CENTRAL BALLOT PAPER · CLUSTERED PRECINCT: 90010001<br />
                        TYPE: NATIONAL AND LOCAL
                    </p>
                    
                    <div class="border border-black/40 dark:border-zinc-800 rounded-lg p-3 bg-zinc-50 dark:bg-zinc-900/50 text-[11px] leading-relaxed text-zinc-700 dark:text-zinc-300">
                        <p class="font-bold text-zinc-900 dark:text-zinc-100 uppercase mb-1">Instructions for Voting:</p>
                        <ol class="list-decimal pl-4 space-y-0.5 font-medium">
                            <li>Completely blacken the circle <span class="inline-block h-2.5 w-2.5 rounded-full bg-black dark:bg-white mx-0.5"></span> beside the candidate's name.</li>
                            <li>Use the system touch controller to select/deselect selections.</li>
                            <li>Do not vote for more candidates than the limit specified per position.</li>
                        </ol>
                    </div>
                </div>

                <!-- Middle QR Code panel -->
                <div class="md:col-span-3 flex justify-center items-center">
                    <div class="flex flex-col items-center gap-1 bg-white p-2 border rounded-xl shadow-inner dark:bg-zinc-900 dark:border-zinc-800">
                        <svg class="h-16 w-16 text-black dark:text-white shrink-0" viewBox="0 0 100 100" fill="currentColor">
                            <path d="M0,0 h30 v30 h-30 z M10,10 h10 v10 h-10 z M70,0 h30 v30 h-30 z M80,10 h10 v10 h-10 z M0,70 h30 v30 h-30 z M10,80 h10 v10 h-10 z M35,5 h10 v10 h-10 z M55,5 h10 v10 h-10 z M35,20 h10 v10 h-10 z M55,20 h10 v10 h-10 z M35,35 h10 v10 h-10 z M50,35 h10 v10 h-10 z M65,35 h10 v10 h-10 z M80,35 h10 v10 h-10 z M35,50 h10 v10 h-10 z M50,50 h10 v10 h-10 z M65,50 h10 v10 h-10 z M80,50 h10 v10 h-10 z M35,65 h10 v10 h-10 z M50,65 h10 v10 h-10 z M65,65 h10 v10 h-10 z M80,65 h10 v10 h-10 z M35,80 h10 v10 h-10 z M50,80 h10 v10 h-10 z M65,80 h10 v10 h-10 z M80,80 h10 v10 h-10 z" />
                        </svg>
                        <span class="text-[9px] font-mono tracking-widest text-zinc-500">SECURE BALLOT</span>
                    </div>
                </div>

                <!-- Right precinct ID/Signature panel -->
                <div class="md:col-span-3 space-y-3">
                    <div class="flex justify-center md:justify-end">
                        <svg class="h-12 w-12 text-zinc-700 dark:text-zinc-400" viewBox="0 0 64 64" fill="currentColor">
                            <path d="M32 2 L42 22 L64 24 L48 38 L52 60 L32 48 L12 60 L16 38 L0 24 L22 22 Z" fill="#b91c1c" class="opacity-30 dark:opacity-20" />
                            <path d="M32 6 L40 22 L58 24 L44 36 L48 56 L32 45 L16 56 L20 36 L6 24 L24 22 Z" fill="currentColor" class="opacity-60" />
                            <circle cx="32" cy="30" r="8" fill="currentColor" class="opacity-80" />
                        </svg>
                    </div>

                    <div class="border border-black/40 dark:border-zinc-800 rounded-lg p-2.5 text-[10px] space-y-1.5 bg-zinc-50 dark:bg-zinc-900/50">
                        <div class="flex justify-between">
                            <span class="font-bold">Precinct ID:</span>
                            <span class="font-mono">90010001</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="font-bold">Cluster ID:</span>
                            <span class="font-mono">0001A</span>
                        </div>
                        <div class="border-t border-dashed border-black/30 dark:border-zinc-700 pt-2 mt-2">
                            <div class="h-6 flex items-end justify-center">
                                <span class="text-[8px] uppercase tracking-wider text-zinc-400 font-mono">CHAIRMAN SIGNATURE</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Voting Step -->
            <template v-if="step === 'voting'">
                <div class="space-y-8 px-2">
                    <div v-for="position in positions" :key="position.name" class="overflow-hidden">
                        <!-- Colored Position Title Bar -->
                        <div :class="['py-2.5 px-4 font-black uppercase text-center text-sm md:text-base tracking-wider rounded-t-sm shadow-sm flex items-center justify-between', getPositionHeaderClass(position.name)]">
                            <span>{{ position.name }} / Vote for {{ position.max_selections }}</span>
                            <Badge variant="outline" class="text-white border-white bg-white/10 text-xs">
                                {{ getSelectionCount(position.name.toLowerCase().replace(' ', '_')) }} of {{ position.max_selections }} Selected
                            </Badge>
                        </div>

                        <!-- 4-Column COMELEC Candidate Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 border-l border-r border-b border-black/80 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-black dark:text-zinc-100">
                            <div
                                v-for="candidate in position.candidates"
                                :key="candidate.id"
                                :class="[
                                    'border-r border-b border-black/80 dark:border-zinc-800 p-3 flex items-center gap-3 cursor-pointer select-none transition-all duration-150',
                                    isSelected(position.name.toLowerCase().replace(' ', '_'), candidate.id)
                                        ? 'bg-zinc-100 dark:bg-zinc-800 font-semibold'
                                        : 'hover:bg-zinc-50 dark:hover:bg-zinc-800/40',
                                ]"
                                @click="handleSelectCandidate(position.name.toLowerCase().replace(' ', '_'), candidate.id)"
                            >
                                <!-- Blackenable Oval Bubble -->
                                <div
                                    :class="[
                                        'h-5 w-5 rounded-full border border-black dark:border-zinc-500 flex items-center justify-center shrink-0 transition-all duration-150',
                                        isSelected(position.name.toLowerCase().replace(' ', '_'), candidate.id)
                                            ? 'bg-black dark:bg-zinc-100 border-black dark:border-zinc-100 scale-110 shadow-sm'
                                            : 'bg-white dark:bg-zinc-900',
                                    ]"
                                ></div>

                                <!-- Candidate Details -->
                                <div class="flex-1 min-w-0 text-xs md:text-sm">
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="font-mono text-zinc-500 font-bold">{{ candidate.ballot_number }}.</span>
                                        <span class="font-bold uppercase truncate leading-tight tracking-tight">
                                            {{ candidate.name }}
                                        </span>
                                    </div>
                                    <span v-if="candidate.party" class="text-[10px] text-zinc-500 dark:text-zinc-400 block truncate ml-4 uppercase font-semibold">
                                        ({{ candidate.party }})
                                    </span>
                                    <span v-else class="text-[10px] text-zinc-400 dark:text-zinc-500 block truncate ml-4 uppercase italic font-medium">
                                        (IND)
                                    </span>
                                </div>
                            </div>

                            <!-- Empty cells filler to preserve border grid alignment -->
                            <div
                                v-for="n in (4 - (position.candidates.length % 4)) % 4"
                                :key="'empty-' + n"
                                class="border-r border-b border-black/80 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/30 hidden lg:block"
                            ></div>
                        </div>
                    </div>

                    <!-- Bottom Nav -->
                    <div class="flex justify-end pt-4">
                        <Button
                            :disabled="!positions.every((p) => getSelectionCount(p.name.toLowerCase().replace(' ', '_')) > 0)"
                            @click="goToReview"
                            size="lg"
                            class="rounded-xl flex items-center gap-2 shadow-lg"
                        >
                            Proceed to Review
                            <ChevronRight class="h-5 w-5" />
                        </Button>
                    </div>
                </div>
            </template>

            <!-- Review Step -->
            <template v-else-if="step === 'review'">
                <div class="space-y-6 px-2">
                    <div class="border-b pb-4">
                        <h2 class="text-2xl font-black uppercase tracking-tight">Review Your Ballot Sheet</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 font-medium">Please review all blackened candidate bubbles below before finalizing transmission.</p>
                    </div>

                    <div class="border border-black/80 dark:border-zinc-800 rounded-lg overflow-hidden bg-white dark:bg-zinc-900">
                        <Table>
                            <TableHeader class="bg-zinc-50 dark:bg-zinc-800">
                                <TableRow class="border-b border-black/80 dark:border-zinc-800">
                                    <TableHead class="font-extrabold uppercase text-xs text-black dark:text-white px-6 w-[240px]">Position Title</TableHead>
                                    <TableHead class="font-extrabold uppercase text-xs text-black dark:text-white px-6">Selected Candidate(s)</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow
                                    v-for="position in positions"
                                    :key="position.name"
                                    class="border-b border-black/80 dark:border-zinc-800 last:border-0 hover:bg-zinc-50 dark:hover:bg-zinc-800/40"
                                >
                                    <TableCell class="font-bold px-6 py-4 uppercase text-sm">
                                        {{ position.name }}
                                    </TableCell>
                                    <TableCell class="px-6 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <span
                                                v-for="id in selections[position.name.toLowerCase().replace(' ', '_')] ?? []"
                                                :key="id"
                                                class="inline-flex items-center rounded-full bg-black/5 dark:bg-zinc-800 text-black dark:text-white border border-black/40 dark:border-zinc-600 px-3 py-1 text-xs font-bold uppercase tracking-tight"
                                            >
                                                {{ getCandidateName(position.name.toLowerCase().replace(' ', '_'), id) }}
                                            </span>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <div class="flex justify-between items-center pt-4">
                        <Button variant="outline" @click="goToVoting" class="rounded-xl flex items-center gap-2 border-black/40 dark:border-zinc-700">
                            <ChevronLeft class="h-4 w-4" />
                            Back to Ballot
                        </Button>
                        <Button :disabled="isSubmitting" @click="submitBallot(positions)" size="lg" class="rounded-xl flex items-center gap-2 shadow-lg">
                            <span v-if="isSubmitting" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                            Cast My Vote
                        </Button>
                    </div>
                </div>
            </template>

            <!-- Confirmation Step -->
            <template v-else-if="step === 'confirmation'">
                <div class="space-y-6 py-8 px-2 text-center max-w-md mx-auto">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 dark:bg-emerald-950/50 border-2 border-emerald-500">
                        <CheckCircle2 class="h-10 w-10 text-emerald-500" />
                    </div>

                    <div class="space-y-1">
                        <h2 class="text-2xl font-black uppercase tracking-tight text-emerald-600 dark:text-emerald-400">Ballot Stamped & Cast</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400 font-medium">Your vote has been signed and registered successfully.</p>
                    </div>

                    <!-- Receipt Ticket -->
                    <div class="border border-dashed border-zinc-300 dark:border-zinc-700 bg-zinc-50/50 dark:bg-zinc-900/30 rounded-xl p-5 text-left space-y-3 font-mono text-xs shadow-inner">
                        <div class="flex items-center justify-between font-bold pb-2 border-b border-dashed border-zinc-200 dark:border-zinc-800">
                            <span>VOTE RECEIPT</span>
                            <Printer class="h-4 w-4 text-zinc-400" />
                        </div>
                        <div class="space-y-1 text-[11px] text-zinc-600 dark:text-zinc-400">
                            <div class="flex justify-between">
                                <span>BALLOT HASH:</span>
                                <span class="font-bold text-black dark:text-white truncate max-w-[200px]">{{ submittedBallot?.ballot_id }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>PRECINCT:</span>
                                <span>90010001 (0001A)</span>
                            </div>
                            <div class="flex justify-between">
                                <span>TIMESTAMP:</span>
                                <span>{{ new Date().toLocaleString() }}</span>
                            </div>
                        </div>
                        <div class="border-t border-dashed border-zinc-200 dark:border-zinc-800 pt-2 mt-2 text-center text-[9px] text-zinc-400 uppercase font-semibold">
                            Securely Sealed via AES-GCM Encryption
                        </div>
                    </div>

                    <div class="space-y-3 pt-2">
                        <Button class="w-full rounded-xl shadow-md py-6 flex items-center justify-center gap-2" @click="handleTransmit">
                            Next Voter Ballot
                        </Button>
                        <Button variant="outline" class="w-full rounded-xl border-black/20 dark:border-zinc-800" @click="handleLater">
                            Done & Return
                        </Button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>

<style scoped>
.timing-marks-x {
    background-image: repeating-linear-gradient(to right, currentColor 0px, currentColor 12px, transparent 12px, transparent 24px);
}
.timing-marks-y {
    background-image: repeating-linear-gradient(to bottom, currentColor 0px, currentColor 12px, transparent 12px, transparent 24px);
}
</style>
