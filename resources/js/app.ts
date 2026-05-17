import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import BallotLayout from '@/layouts/BallotLayout.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        return resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob('./pages/**/*.vue'),
        );
    },
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name === 'Ballot':
                return BallotLayout;
            case name.startsWith('Admin/'):
                return AdminLayout;
            default:
                return null;
        }
    },
    progress: {
        color: '#4B5563',
    },
});

initializeFlashToast();
