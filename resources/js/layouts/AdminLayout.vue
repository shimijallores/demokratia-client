<script setup lang="ts">
import { Toaster } from '@/components/ui/sonner';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted } from 'vue';
import { Sun, Moon } from 'lucide-vue-next';

const page = usePage();

const navItems = computed(() => [
    { title: 'Dashboard', href: '/admin/dashboard' },
    { title: 'Candidates', href: '/admin/candidates' },
    { title: 'Transmit', href: '/admin/transmission' },
    { title: 'Export', href: '/admin/export' },
    { title: 'Logs', href: '/admin/logs' },
    { title: 'Settings', href: '/admin/settings' },
]);

const currentPath = computed(() => page.url);

const isDark = ref(false);

onMounted(() => {
    isDark.value = document.documentElement.classList.contains('dark');
});

function toggleTheme() {
    isDark.value = !isDark.value;
    document.documentElement.classList.toggle('dark', isDark.value);
    localStorage.setItem('theme', isDark.value ? 'dark' : 'light');
}
</script>

<template>
    <div class="min-h-screen bg-background">
        <div class="mx-auto w-full lg:w-[60%]">
            <nav class="sticky top-0 z-50 border-b bg-background/80 backdrop-blur-md">
                <div class="flex items-center justify-between px-6 py-3">
                    <Link href="/" class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 overflow-hidden rounded-full bg-primary/10 ring-1 ring-border">
                            <img src="/images/demokratia.png" alt="Demokratia" class="h-full w-full object-cover" />
                        </div>
                        <span class="text-lg font-bold tracking-tight">Demokratia</span>
                    </Link>
                    <div class="flex items-center gap-2">
                        <button
                            @click="toggleTheme"
                            class="flex h-8 w-8 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                        >
                            <Sun v-if="isDark" class="h-4 w-4" />
                            <Moon v-else class="h-4 w-4" />
                        </button>
                        <div class="flex items-center gap-1 rounded-full bg-muted p-1">
                            <Link
                                href="/"
                                class="rounded-full px-4 py-1.5 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
                            >
                                Ballot
                            </Link>
                            <Link
                                href="/admin/dashboard"
                                class="rounded-full px-4 py-1.5 text-sm font-medium transition-colors bg-primary text-primary-foreground"
                            >
                                Dashboard
                            </Link>
                        </div>
                    </div>
                </div>
            </nav>
            <div class="px-6 py-6">
                <nav class="mb-6 flex gap-1 rounded-xl bg-card p-1 shadow-sm ring-1 ring-border">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        :class="[
                            'flex flex-1 items-center justify-center rounded-lg px-3 py-2 text-sm font-medium transition-all',
                            currentPath === item.href
                                ? 'bg-primary text-primary-foreground shadow-sm'
                                : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
                        ]"
                    >
                        {{ item.title }}
                    </Link>
                </nav>
                <slot />
            </div>
        </div>
        <Toaster />
    </div>
</template>
