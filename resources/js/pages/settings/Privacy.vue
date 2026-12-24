<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Form, Head } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Confidentialité',
        href: '/settings/privacy',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Données personnelles" />

        <SettingsLayout>
            <div class="space-y-10">
                <div class="space-y-4">
                    <HeadingSmall
                        title="Exporter mes données"
                        description="Téléchargez une copie JSON de vos informations personnelles"
                    />
                    <Button as-child>
                        <a href="/settings/privacy/export">Télécharger l’export</a>
                    </Button>
                </div>

                <Form
                    method="post"
                    action="/settings/privacy/anonymize"
                    class="space-y-4 border-t pt-8"
                    v-slot="{ errors, processing }"
                >
                    <HeadingSmall
                        title="Anonymiser mon compte"
                        description="Action irréversible : vos données personnelles seront effacées et le compte désactivé"
                    />

                    <div class="grid gap-2">
                        <Label for="current_password">Mot de passe</Label>
                        <Input
                            id="current_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            required
                        />
                        <InputError :message="errors.current_password" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="confirmation"
                            >Tapez ANONYMISER pour confirmer</Label
                        >
                        <Input
                            id="confirmation"
                            name="confirmation"
                            type="text"
                            autocomplete="off"
                            required
                        />
                        <InputError :message="errors.confirmation" />
                    </div>

                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="processing"
                    >
                        Anonymiser définitivement
                    </Button>
                </Form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
