<script setup lang="ts">
import { ref } from 'vue';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { toast } from 'vue-sonner';

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [];
}>();

const file = ref<File | null>(null);
const isUploading = ref(false);
const errors = ref<Array<{ row: number; field: string; message: string }>>([]);
const imported = ref(0);

function handleFileChange(event: Event) {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        file.value = target.files[0];
        errors.value = [];
    }
}

async function handleUpload() {
    if (!file.value) {
        toast.error('Please select a file');
        return;
    }

    isUploading.value = true;
    errors.value = [];

    const formData = new FormData();
    formData.append('file', file.value);

    try {
        const response = await fetch('/api/candidates/import', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        const data = await response.json();

        if (response.ok || response.status === 207) {
            imported.value = data.imported;
            if (data.errors && data.errors.length > 0) {
                errors.value = data.errors;
                toast.warning(`Imported ${data.imported} candidates with ${data.errors.length} errors`);
            } else {
                toast.success(data.message);
                emit('success');
            }
        } else {
            toast.error(data.message ?? 'Import failed');
            if (data.errors) {
                errors.value = data.errors;
            }
        }
    } catch (err: any) {
        toast.error('Failed to import candidates');
    } finally {
        isUploading.value = false;
    }
}

function handleClose() {
    emit('update:open', false);
    file.value = null;
    errors.value = [];
    imported.value = 0;
}
</script>

<template>
    <Dialog :open="open" @update:open="handleClose">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Import Candidates</DialogTitle>
                <DialogDescription>
                    Upload a JSON or CSV file containing candidate data.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="space-y-2">
                    <Label for="candidate-file">File (JSON or CSV)</Label>
                    <Input
                        id="candidate-file"
                        type="file"
                        accept=".json,.csv,.txt"
                        @change="handleFileChange"
                    />
                    <p class="text-xs text-muted-foreground">
                        CSV format: ballot_number, name, position, party, photo_url
                    </p>
                </div>

                <Alert v-if="errors.length > 0" variant="destructive">
                    <AlertDescription>
                        <ul class="list-inside list-disc space-y-1">
                            <li v-for="(err, i) in errors.slice(0, 10)" :key="i">
                                Row {{ err.row }}: {{ err.message }}
                            </li>
                        </ul>
                        <p v-if="errors.length > 10" class="mt-1 text-sm">
                            And {{ errors.length - 10 }} more errors...
                        </p>
                    </AlertDescription>
                </Alert>
            </div>

            <DialogFooter>
                <Button variant="outline" @click="handleClose">
                    Cancel
                </Button>
                <Button :disabled="!file || isUploading" @click="handleUpload">
                    <span v-if="isUploading" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                    Import
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
