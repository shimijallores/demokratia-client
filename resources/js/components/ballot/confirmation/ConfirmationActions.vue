<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { CheckCircle2 } from 'lucide-vue-next';

const emit = defineEmits<{
    transmit: [];
    export: [];
    later: [];
}>();

defineProps<{
    ballotId: string;
}>();
</script>

<template>
    <Card class="mx-auto max-w-lg">
        <CardHeader class="text-center">
            <CheckCircle2 class="mx-auto h-12 w-12 text-green-500" />
            <CardTitle class="mt-2 text-xl">Ballot Submitted</CardTitle>
            <p class="text-sm text-muted-foreground">
                Your ballot has been recorded successfully.
            </p>
            <p class="text-xs text-muted-foreground">
                Ballot ID: {{ ballotId }}
            </p>
        </CardHeader>
        <CardContent>
            <div class="space-y-3">
                <Button class="w-full" @click="emit('transmit')">
                    Transmit Now
                </Button>
                <Button variant="outline" class="w-full" @click="emit('export')">
                    Export to Flash Drive
                </Button>
                <Button variant="ghost" class="w-full" @click="emit('later')">
                    Do Later
                </Button>
            </div>
        </CardContent>
    </Card>
</template>
