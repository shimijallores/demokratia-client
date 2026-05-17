<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { CheckCircle, AlertCircle, Eye, EyeOff } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

const props = defineProps<{
    settings: {
        server_url: string;
        precinct_id: string;
        api_key: string;
        aes_key: string;
    };
}>();

const form = ref({
    server_url: props.settings.server_url,
    precinct_id: props.settings.precinct_id,
    api_key: props.settings.api_key,
    aes_key: props.settings.aes_key,
});

const isSaving = ref(false);
const showApiKey = ref(false);
const showAesKey = ref(false);

const isConfigured = form.value.server_url && form.value.precinct_id && form.value.api_key && form.value.aes_key;

async function saveSettings() {
    isSaving.value = true;
    try {
        const response = await fetch('/api/settings', {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: JSON.stringify(form.value),
        });

        const data = await response.json();

        if (response.ok) {
            toast.success(data.message);
        } else {
            toast.error(data.message ?? 'Failed to save settings');
        }
    } catch {
        toast.error('Failed to save settings');
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <Head title="Settings" />

    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Settings</h1>
                <p class="text-sm text-muted-foreground">
                    Configure precinct and server connection settings.
                </p>
            </div>
            <Badge :variant="isConfigured ? 'default' : 'destructive'">
                <CheckCircle v-if="isConfigured" class="mr-1 h-3 w-3" />
                <AlertCircle v-else class="mr-1 h-3 w-3" />
                {{ isConfigured ? 'Configured' : 'Not Configured' }}
            </Badge>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Connection Settings</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
                <div class="space-y-2">
                    <Label for="server-url">Server URL</Label>
                    <Input id="server-url" v-model="form.server_url" placeholder="http://localhost:8080" />
                    <p class="text-xs text-muted-foreground">
                        URL of the central server that receives ballot transmissions.
                    </p>
                </div>
                <div class="space-y-2">
                    <Label for="precinct-id">Precinct ID</Label>
                    <Input id="precinct-id" v-model="form.precinct_id" placeholder="NCR-QC-001" />
                    <p class="text-xs text-muted-foreground">
                        Unique identifier for this precinct. Sent with each transmission.
                    </p>
                </div>
                <div class="space-y-2">
                    <Label for="api-key">API Key</Label>
                    <div class="relative">
                        <Input id="api-key" v-model="form.api_key" :type="showApiKey ? 'text' : 'password'" placeholder="your-api-key-here" class="pr-10" />
                        <button type="button" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground" @click="showApiKey = !showApiKey">
                            <Eye v-if="!showApiKey" class="h-4 w-4" />
                            <EyeOff v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Auth key sent in the X-Api-Key header to verify this precinct with the server.
                    </p>
                </div>
                <div class="space-y-2">
                    <Label for="aes-key">AES Encryption Key</Label>
                    <div class="relative">
                        <Input id="aes-key" v-model="form.aes_key" :type="showAesKey ? 'text' : 'password'" placeholder="your-aes-key-here" class="pr-10" />
                        <button type="button" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground" @click="showAesKey = !showAesKey">
                            <Eye v-if="!showAesKey" class="h-4 w-4" />
                            <EyeOff v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Key used to encrypt ballot data before transmission. The server uses the same key to decrypt.
                    </p>
                </div>
                <Button :disabled="isSaving" class="w-full" @click="saveSettings">
                    <span v-if="isSaving" class="mr-2 h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                    {{ isSaving ? 'Saving...' : 'Save Settings' }}
                </Button>
            </CardContent>
        </Card>
    </div>
</template>
