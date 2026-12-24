<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Head, router } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';

type SessionRow = {
    id: string;
    ip_address: string | null;
    user_agent: string | null;
    device: string;
    last_activity: string | null;
    is_current: boolean;
};

defineProps<{
    sessions: SessionRow[];
}>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Sessions',
        href: '/settings/sessions',
    },
];

function revoke(sessionId: string) {
    router.delete(`/settings/sessions/${sessionId}`, { preserveScroll: true });
}

function revokeOthers() {
    router.delete('/settings/sessions/others', { preserveScroll: true });
}

function formatActivity(value: string | null) {
    if (!value) return '—';
    return new Date(value).toLocaleString('fr-FR');
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Sessions et appareils" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Sessions et appareils"
                    description="Consultez vos connexions actives et déconnectez un appareil à distance"
                />

                <div class="flex justify-end">
                    <Button
                        type="button"
                        variant="outline"
                        @click="revokeOthers"
                    >
                        Déconnecter les autres appareils
                    </Button>
                </div>

                <ul class="divide-y rounded-md border">
                    <li
                        v-for="session in sessions"
                        :key="session.id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="space-y-1">
                            <p class="font-medium">
                                {{ session.device }}
                                <span
                                    v-if="session.is_current"
                                    class="ml-2 text-xs font-normal text-muted-foreground"
                                >
                                    (session actuelle)
                                </span>
                            </p>
                            <p class="text-sm text-muted-foreground">
                                IP {{ session.ip_address || '—' }} ·
                                {{ formatActivity(session.last_activity) }}
                            </p>
                        </div>
                        <Button
                            v-if="!session.is_current"
                            type="button"
                            variant="destructive"
                            size="sm"
                            @click="revoke(session.id)"
                        >
                            Déconnecter
                        </Button>
                    </li>
                    <li
                        v-if="sessions.length === 0"
                        class="p-4 text-sm text-muted-foreground"
                    >
                        Aucune session active.
                    </li>
                </ul>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
