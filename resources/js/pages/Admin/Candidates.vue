<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Upload, AlertCircle } from 'lucide-vue-next';
import { toast } from 'vue-sonner';


const props = defineProps<{
    positions: Array<{
        name: string;
        max_selections: number;
        candidates: Array<{
            id: number;
            name: string;
            party: string | null;
            ballot_number: string;
            photo_url: string | null;
        }>;
    }>;
    totalCandidates: number;
}>();

const activeTab = ref(props.positions[0]?.name.replace(' ', '_').toLowerCase() ?? '');
const showImportModal = ref(false);
const file = ref<File | null>(null);
const isUploading = ref(false);
const errors = ref<Array<{ row: number; field: string; message: string }>>([]);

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
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        const data = await response.json();

        if (response.ok || response.status === 207) {
            if (data.errors && data.errors.length > 0) {
                errors.value = data.errors;
                toast.warning(`Imported ${data.imported} candidates with ${data.errors.length} errors`);
            } else {
                toast.success(data.message);
                showImportModal.value = false;
                window.location.reload();
            }
        } else {
            toast.error(data.message ?? 'Import failed');
            if (data.errors) errors.value = data.errors;
        }
    } catch {
        toast.error('Failed to import candidates');
    } finally {
        isUploading.value = false;
    }
}
</script>

<template>
    <Head title="Candidates" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Candidates</h1>
                <p class="text-sm text-muted-foreground">{{ totalCandidates }} candidates imported</p>
            </div>
            <Button @click="showImportModal = true">
                <Upload class="mr-1.5 h-4 w-4" />
                Import CSV
            </Button>
        </div>

        <Tabs v-model="activeTab">
            <TabsList>
                <TabsTrigger
                    v-for="position in positions"
                    :key="position.name"
                    :value="position.name.replace(' ', '_').toLowerCase()"
                >
                    {{ position.name }} ({{ position.candidates.length }})
                </TabsTrigger>
            </TabsList>

            <TabsContent
                v-for="position in positions"
                :key="position.name"
                :value="position.name.replace(' ', '_').toLowerCase()"
            >
                <Card class="ring-1 ring-border">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            {{ position.name }}
                            <Badge variant="secondary" class="text-xs">
                                Max {{ position.max_selections }}
                            </Badge>
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="h-12 px-4">Ballot #</TableHead>
                                    <TableHead class="h-12 px-4">Name</TableHead>
                                    <TableHead class="h-12 px-4">Party</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="candidate in position.candidates" :key="candidate.id">
                                    <TableCell class="px-4 py-4 font-mono text-sm font-medium">{{ candidate.ballot_number }}</TableCell>
                                    <TableCell class="px-4 py-4 font-medium">{{ candidate.name }}</TableCell>
                                    <TableCell class="px-4 py-4">
                                        <Badge v-if="candidate.party" variant="outline">
                                            {{ candidate.party }}
                                        </Badge>
                                        <span v-else class="text-muted-foreground">Independent</span>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="position.candidates.length === 0">
                                    <TableCell colspan="3" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                        No candidates for this position
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </TabsContent>
        </Tabs>

        <!-- Import Modal -->
        <Dialog :open="showImportModal" @update:open="showImportModal = $event">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Import Candidates</DialogTitle>
                    <DialogDescription>
                        Upload a CSV file with columns: ballot_number, name, position, party, photo_url
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <div class="space-y-2">
                        <Label for="candidate-file">CSV File</Label>
                        <Input id="candidate-file" type="file" accept=".csv,.txt" @change="handleFileChange" />
                    </div>

                    <Alert v-if="errors.length > 0" variant="destructive">
                        <AlertCircle class="h-4 w-4" />
                        <AlertDescription>
                            <ul class="list-inside list-disc space-y-1">
                                <li v-for="(err, i) in errors.slice(0, 10)" :key="i">
                                    Row {{ err.row }}: {{ err.message }}
                                </li>
                            </ul>
                        </AlertDescription>
                    </Alert>
                </div>

                <DialogFooter>
                    <Button variant="outline" @click="showImportModal = false">Cancel</Button>
                    <Button :disabled="!file || isUploading" @click="handleUpload">
                        <span v-if="isUploading" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                        Import
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
