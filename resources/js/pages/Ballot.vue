<script setup lang="ts">
import { onMounted, computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
import { Skeleton } from '@/components/ui/skeleton';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Card, CardContent } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { CheckCircle2, ChevronRight, ChevronLeft, AlertTriangle } from 'lucide-vue-next';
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
</script>

<template>
    <Head title="Cast Your Vote" />

    <div>
        <!-- Progress Bar -->
        <div v-if="step === 'voting'" class="mb-6 rounded-2xl bg-card p-4 shadow-sm ring-1 ring-border">
            <div class="mb-2 flex items-center justify-between">
                <span class="text-sm font-medium">{{ filledCount }} of {{ positions.length }} positions</span>
                <span class="text-sm text-muted-foreground">{{ totalSelected }} selection(s)</span>
            </div>
            <Progress :model-value="progressPercent" class="h-2" />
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

        <!-- Voting Step -->
        <template v-else-if="step === 'voting'">
            <div class="space-y-4">
                <div v-for="position in positions" :key="position.name" class="rounded-2xl bg-card shadow-sm ring-1 ring-border">
                    <div class="p-5">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-lg font-semibold">{{ position.name }}</h2>
                            <Badge
                                :variant="getSelectionCount(position.name.toLowerCase().replace(' ', '_')) > 0 ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ getSelectionCount(position.name.toLowerCase().replace(' ', '_')) }} / {{ position.max_selections }}
                            </Badge>
                        </div>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <Card
                                v-for="candidate in position.candidates"
                                :key="candidate.id"
                                :class="[
                                    'cursor-pointer transition-all duration-200 hover:shadow-md',
                                    isSelected(position.name.toLowerCase().replace(' ', '_'), candidate.id)
                                        ? 'ring-2 ring-primary bg-primary/5 shadow-sm'
                                        : 'ring-1 ring-border',
                                ]"
                                @click="handleSelectCandidate(position.name.toLowerCase().replace(' ', '_'), candidate.id)"
                            >
                                <CardContent class="flex items-center gap-3 p-3.5">
                                    <div
                                        :class="[
                                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold transition-colors',
                                            isSelected(position.name.toLowerCase().replace(' ', '_'), candidate.id)
                                                ? 'bg-primary text-primary-foreground'
                                                : 'bg-muted text-muted-foreground',
                                        ]"
                                    >
                                        {{ candidate.ballot_number }}
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-medium">{{ candidate.name }}</p>
                                        <p v-if="candidate.party" class="text-xs text-muted-foreground">{{ candidate.party }}</p>
                                    </div>
                                    <CheckCircle2
                                        v-if="isSelected(position.name.toLowerCase().replace(' ', '_'), candidate.id)"
                                        class="h-5 w-5 text-primary"
                                    />
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <Button
                        :disabled="!positions.every((p) => getSelectionCount(p.name.toLowerCase().replace(' ', '_')) > 0)"
                        @click="goToReview"
                    >
                        Review Ballot
                        <ChevronRight class="ml-1 h-4 w-4" />
                    </Button>
                </div>
            </div>
        </template>

        <!-- Review Step -->
        <div v-else-if="step === 'review'" class="rounded-2xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h2 class="mb-1 text-xl font-bold">Review Your Ballot</h2>
            <p class="mb-6 text-sm text-muted-foreground">Make sure your selections are correct before submitting.</p>

            <div class="mb-6 rounded-xl border">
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
                                <div class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="id in selections[position.name.toLowerCase().replace(' ', '_')] ?? []"
                                        :key="id"
                                        class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-medium text-primary"
                                    >
                                        {{ getCandidateName(position.name.toLowerCase().replace(' ', '_'), id) }}
                                    </span>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <div class="flex justify-between">
                <Button variant="outline" @click="goToVoting">
                    <ChevronLeft class="mr-1 h-4 w-4" />
                    Go Back
                </Button>
                <Button :disabled="isSubmitting" @click="submitBallot(positions)">
                    <span v-if="isSubmitting" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                    Confirm & Submit
                </Button>
            </div>
        </div>

        <!-- Confirmation Step -->
        <div v-else-if="step === 'confirmation'" class="rounded-2xl bg-card p-8 shadow-sm ring-1 ring-border text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
                <CheckCircle2 class="h-10 w-10 text-primary" />
            </div>
            <h2 class="mb-1 text-xl font-bold">Ballot Submitted</h2>
            <p class="mb-1 text-sm text-muted-foreground">Your vote has been recorded successfully.</p>
            <p class="mb-6 font-mono text-xs text-muted-foreground">{{ submittedBallot?.ballot_id }}</p>

            <Separator class="mb-6" />

            <div class="space-y-3">
                <Button class="w-full" @click="handleTransmit">
                    Vote for Next Person
                </Button>
                <Button variant="outline" class="w-full" @click="handleLater">
                    Continue Voting
                </Button>
            </div>
        </div>
    </div>
</template>
