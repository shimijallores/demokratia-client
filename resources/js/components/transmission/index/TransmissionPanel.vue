<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
import { Wifi, Usb, AlertCircle } from 'lucide-vue-next';

defineProps<{
    mode: 'stream' | 'flashdrive';
    isTransmitting: boolean;
    isExporting: boolean;
    progress: number;
    status: string | null;
    pendingCount: number;
    serverConfigured: boolean;
}>();

const emit = defineEmits<{
    'update:mode': [value: 'stream' | 'flashdrive'];
    transmit: [];
    export: [];
}>();
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>Transmit Ballots</CardTitle>
        </CardHeader>
        <CardContent class="space-y-6">
            <div v-if="!serverConfigured" class="rounded-md border border-amber-200 bg-amber-50 p-4">
                <div class="flex items-start gap-3">
                    <AlertCircle class="mt-0.5 h-5 w-5 text-amber-600" />
                    <div>
                        <p class="font-medium text-amber-800">Server not configured</p>
                        <p class="text-sm text-amber-700">
                            Set SERVER_API_URL, PRECINCT_ID, PRECINCT_API_KEY, and AES_KEY in your .env file.
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-muted-foreground">Pending ballots</p>
                    <p class="text-2xl font-bold">{{ pendingCount }}</p>
                </div>
                <Badge :variant="pendingCount > 0 ? 'default' : 'secondary'">
                    {{ pendingCount > 0 ? 'Ready' : 'All transmitted' }}
                </Badge>
            </div>

            <div class="space-y-3">
                <Label>Transmission Mode</Label>
                <RadioGroup :model-value="mode" @update:model-value="emit('update:mode', $event)">
                    <div class="flex items-center space-x-2">
                        <RadioGroupItem id="stream" value="stream" />
                        <Label for="stream" class="flex items-center gap-2">
                            <Wifi class="h-4 w-4" />
                            Stream to Server
                        </Label>
                    </div>
                    <div class="flex items-center space-x-2">
                        <RadioGroupItem id="flashdrive" value="flashdrive" />
                        <Label for="flashdrive" class="flex items-center gap-2">
                            <Usb class="h-4 w-4" />
                            Export to Flash Drive
                        </Label>
                    </div>
                </RadioGroup>
            </div>

            <div v-if="progress > 0" class="space-y-2">
                <Progress :model-value="progress" class="h-2" />
                <p class="text-sm text-muted-foreground">{{ status }}</p>
            </div>

            <div class="flex gap-3">
                <Button
                    :disabled="isTransmitting || pendingCount === 0 || !serverConfigured"
                    @click="emit('transmit')"
                >
                    <span v-if="isTransmitting" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                    {{ isTransmitting ? 'Transmitting...' : 'Transmit Now' }}
                </Button>
                <Button
                    variant="outline"
                    :disabled="isExporting || pendingCount === 0"
                    @click="emit('export')"
                >
                    <span v-if="isExporting" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                    {{ isExporting ? 'Exporting...' : 'Export .acm' }}
                </Button>
            </div>
        </CardContent>
    </Card>
</template>
