import type { BallotResponse, BallotSelection, Position } from '@/types';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';

export function useBallot() {
    const selections = ref<Record<string, number[]>>({});
    const isSubmitting = ref(false);
    const submittedBallot = ref<BallotResponse | null>(null);
    const step = ref<'voting' | 'review' | 'confirmation'>('voting');

    function selectCandidate(position: string, candidateId: number, maxSelections: number) {
        if (!selections.value[position]) {
            selections.value[position] = [];
        }

        const current = selections.value[position];
        const index = current.indexOf(candidateId);

        if (index > -1) {
            selections.value[position] = current.filter((id) => id !== candidateId);
        } else {
            if (current.length >= maxSelections) {
                toast.warning(`Maximum ${maxSelections} selection(s) allowed for this position`);
                return;
            }
            selections.value[position] = [...current, candidateId];
        }
    }

    function isSelected(position: string, candidateId: number): boolean {
        return selections.value[position]?.includes(candidateId) ?? false;
    }

    function getSelectionCount(position: string): number {
        return selections.value[position]?.length ?? 0;
    }

    const allPositionsFilled = computed(() => (positions: Position[]) => {
        return positions.every((p) => getSelectionCount(p.name.toLowerCase().replace(' ', '_')) > 0);
    });

    const totalSelected = computed(() => {
        return Object.values(selections.value).reduce((sum, arr) => sum + arr.length, 0);
    });

    function getSelectionsPayload(positions: Position[]): BallotSelection[] {
        return positions.map((position) => {
            const key = position.name.toLowerCase().replace(' ', '_');
            const selectedIds = selections.value[key] ?? [];
            return {
                position: key,
                candidate_id: position.max_selections === 1 ? selectedIds[0] : selectedIds,
            };
        }).filter((s) => s.candidate_id !== undefined && s.candidate_id !== 0 && (Array.isArray(s.candidate_id) ? s.candidate_id.length > 0 : true));
    }

    async function submitBallot(positions: Position[]) {
        isSubmitting.value = true;
        try {
            const payload = getSelectionsPayload(positions);
            const response = await fetch('/api/ballot/submit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ selections: payload }),
            });

            if (!response.ok) {
                const error = await response.json();
                throw new Error(error.message ?? 'Failed to submit ballot');
            }

            const data = await response.json();
            submittedBallot.value = data;
            step.value = 'confirmation';
            toast.success('Your ballot has been submitted successfully');
        } catch (error: any) {
            toast.error(error.message ?? 'Failed to submit ballot');
        } finally {
            isSubmitting.value = false;
        }
    }

    function resetBallot() {
        selections.value = {};
        submittedBallot.value = null;
        step.value = 'voting';
    }

    function goToReview() {
        step.value = 'review';
    }

    function goToVoting() {
        step.value = 'voting';
    }

    return {
        selections,
        isSubmitting,
        submittedBallot,
        step,
        selectCandidate,
        isSelected,
        getSelectionCount,
        allPositionsFilled,
        totalSelected,
        submitBallot,
        resetBallot,
        goToReview,
        goToVoting,
    };
}
