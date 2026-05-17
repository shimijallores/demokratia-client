import { ref } from 'vue';
import { toast } from 'vue-sonner';

export function useTransmission() {
    const isTransmitting = ref(false);
    const isExporting = ref(false);
    const progress = ref(0);
    const currentStatus = ref<string | null>(null);

    async function transmitAll() {
        isTransmitting.value = true;
        progress.value = 0;
        currentStatus.value = 'Initializing transmission...';

        try {
            // 1. Initialize the transmission
            const initResponse = await fetch('/api/ballot/transmit/init', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!initResponse.ok) {
                const errorData = await initResponse.json();
                throw new Error(errorData.message || 'Failed to initialize transmission');
            }

            const initData = await initResponse.json();
            const { batch_id, total_chunks } = initData;

            // 2. Upload chunks one by one
            for (let i = 0; i < total_chunks; i++) {
                currentStatus.value = `Sending chunk ${i + 1} of ${total_chunks}...`;
                // Distribute progress from 10% to 90%
                progress.value = Math.round(10 + (i / total_chunks) * 80);

                const chunkResponse = await fetch('/api/ballot/transmit/chunk', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        batch_id,
                        chunk_index: i,
                    }),
                });

                if (!chunkResponse.ok) {
                    const errorData = await chunkResponse.json();
                    throw new Error(errorData.message || `Failed to upload chunk ${i + 1}`);
                }
            }

            // 3. Finalize the transmission
            currentStatus.value = 'Finalizing transmission...';
            progress.value = 95;

            const finalizeResponse = await fetch('/api/ballot/transmit/finalize', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    batch_id,
                }),
            });

            if (!finalizeResponse.ok) {
                const errorData = await finalizeResponse.json();
                throw new Error(errorData.message || 'Failed to finalize transmission');
            }

            const data = await finalizeResponse.json();

            progress.value = 100;
            currentStatus.value = 'Transmission complete';
            toast.success('All pending ballots transmitted successfully');

            return data;
        } catch (err: any) {
            currentStatus.value = 'Transmission failed';
            toast.error(err.message || 'Failed to transmit ballots');
            return null;
        } finally {
            isTransmitting.value = false;
        }
    }

    async function exportToFlashDrive() {
        isExporting.value = true;
        currentStatus.value = 'Preparing export...';

        try {
            const response = await fetch('/api/ballot/export', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            const data = await response.json();

            if (data.status === 'success') {
                currentStatus.value = `Exported: ${data.filename}`;
                toast.success(`Exported to ${data.filename}`);
            } else {
                toast.error(data.message);
            }

            return data;
        } catch (err: any) {
            currentStatus.value = 'Export failed';
            toast.error('Failed to export ballots');
            return null;
        } finally {
            isExporting.value = false;
        }
    }

    return {
        isTransmitting,
        isExporting,
        progress,
        currentStatus,
        transmitAll,
        exportToFlashDrive,
    };
}
