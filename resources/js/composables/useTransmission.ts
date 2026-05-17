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
            const response = await fetch('/api/ballot/transmit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            progress.value = 50;
            currentStatus.value = 'Sending data...';

            const data = await response.json();

            progress.value = 100;
            currentStatus.value = data.status === 'complete' ? 'Transmission complete' : `Transmission ${data.status}`;

            if (data.status === 'complete') {
                toast.success('All pending ballots transmitted successfully');
            } else if (data.status === 'error') {
                toast.error(data.message);
            } else {
                toast.info(data.message);
            }

            return data;
        } catch (err: any) {
            currentStatus.value = 'Transmission failed';
            toast.error('Failed to transmit ballots');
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
