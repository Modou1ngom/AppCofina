<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { type BreadcrumbItem } from '@/types';

type AuditRow = {
    id: number;
    action: string;
    description: string | null;
    user: { id: number; name: string; email: string } | null;
    ip_address: string | null;
    url: string | null;
    method: string | null;
    created_at: string | null;
};

type Paginated = {
    data: AuditRow[];
    links: { url: string | null; label: string; active: boolean }[];
};

const props = defineProps<{
    logs: Paginated;
    filters: { action: string; user_id: number | null };
}>();

const action = ref(props.filters.action || '');

const breadcrumbItems: BreadcrumbItem[] = [
    { title: 'Journal d’audit', href: '/security/audit-logs' },
];

function search() {
    router.get(
        '/security/audit-logs',
        { action: action.value || undefined },
        { preserveState: true, replace: true },
    );
}

function formatDate(value: string | null) {
    if (!value) return '—';
    return new Date(value).toLocaleString('fr-FR');
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Journal d’audit" />

        <div class="space-y-6 p-4 md:p-6">
            <Heading
                title="Journal d’audit"
                description="Traçabilité des connexions, sessions, PIN et actions sensibles"
            />

            <form class="flex max-w-xl gap-2" @submit.prevent="search">
                <Input
                    v-model="action"
                    placeholder="Filtrer par action (ex. auth.login)"
                />
                <Button type="submit">Filtrer</Button>
            </form>

            <div class="overflow-x-auto rounded-md border">
                <table class="min-w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-3 py-2 font-medium">Date</th>
                            <th class="px-3 py-2 font-medium">Action</th>
                            <th class="px-3 py-2 font-medium">Utilisateur</th>
                            <th class="px-3 py-2 font-medium">IP</th>
                            <th class="px-3 py-2 font-medium">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="log in logs.data"
                            :key="log.id"
                            class="border-t"
                        >
                            <td class="whitespace-nowrap px-3 py-2">
                                {{ formatDate(log.created_at) }}
                            </td>
                            <td class="px-3 py-2 font-mono text-xs">
                                {{ log.action }}
                            </td>
                            <td class="px-3 py-2">
                                {{ log.user?.name || '—' }}
                            </td>
                            <td class="px-3 py-2">{{ log.ip_address || '—' }}</td>
                            <td class="px-3 py-2">{{ log.description || '—' }}</td>
                        </tr>
                        <tr v-if="logs.data.length === 0">
                            <td
                                colspan="5"
                                class="px-3 py-6 text-center text-muted-foreground"
                            >
                                Aucune entrée.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button
                    v-for="(link, index) in logs.links"
                    :key="index"
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="!link.url || link.active"
                    v-html="link.label"
                    @click="link.url && router.get(link.url)"
                />
            </div>
        </div>
    </AppLayout>
</template>
