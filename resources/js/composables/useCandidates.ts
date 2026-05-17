import type { Position } from '@/types';
import { ref } from 'vue';
import { toast } from 'vue-sonner';

export function useCandidates() {
    const positions = ref<Position[]>([]);
    const loading = ref(false);
    const error = ref<string | null>(null);

    async function fetchCandidates() {
        loading.value = true;
        error.value = null;
        try {
            const response = await fetch('/api/candidates');
            if (!response.ok) {
                throw new Error('Failed to fetch candidates');
            }
            const data = await response.json();
            positions.value = data.positions;
        } catch (err: any) {
            error.value = err.message;
            toast.error('Failed to load candidates');
        } finally {
            loading.value = false;
        }
    }

    return {
        positions,
        loading,
        error,
        fetchCandidates,
    };
}
