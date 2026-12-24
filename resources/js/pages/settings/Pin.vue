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

defineProps<{
    hasPin: boolean;
    pinUpdatedAt: string | null;
}>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Code PIN',
        href: '/settings/pin',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Code PIN" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Code PIN"
                    description="Le code PIN est stocké de façon hachée (jamais en clair)"
                />

                <p
                    v-if="hasPin && pinUpdatedAt"
                    class="text-sm text-muted-foreground"
                >
                    Dernière mise à jour :
                    {{ new Date(pinUpdatedAt).toLocaleString('fr-FR') }}
                </p>

                <Form
                    method="put"
                    action="/settings/pin"
                    :options="{ preserveScroll: true }"
                    reset-on-success
                    class="space-y-6"
                    v-slot="{ errors, processing, recentlySuccessful }"
                >
                    <div v-if="hasPin" class="grid gap-2">
                        <Label for="current_password">Mot de passe actuel</Label>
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
                        <Label for="pin">Nouveau code PIN</Label>
                        <Input
                            id="pin"
                            name="pin"
                            type="password"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="8"
                            autocomplete="off"
                            required
                        />
                        <InputError :message="errors.pin" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="pin_confirmation">Confirmation</Label>
                        <Input
                            id="pin_confirmation"
                            name="pin_confirmation"
                            type="password"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            maxlength="8"
                            autocomplete="off"
                            required
                        />
                        <InputError :message="errors.pin_confirmation" />
                    </div>

                    <div class="flex items-center gap-4">
                        <Button type="submit" :disabled="processing">
                            {{ hasPin ? 'Mettre à jour le PIN' : 'Définir le PIN' }}
                        </Button>
                        <p
                            v-if="recentlySuccessful"
                            class="text-sm text-muted-foreground"
                        >
                            Enregistré.
                        </p>
                    </div>
                </Form>

                <Form
                    v-if="hasPin"
                    method="delete"
                    action="/settings/pin"
                    :options="{ preserveScroll: true }"
                    class="space-y-4 border-t pt-6"
                    v-slot="{ errors, processing }"
                >
                    <HeadingSmall
                        title="Supprimer le code PIN"
                        description="Confirmez avec votre mot de passe"
                    />
                    <div class="grid gap-2">
                        <Label for="delete_current_password">Mot de passe</Label>
                        <Input
                            id="delete_current_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            required
                        />
                        <InputError :message="errors.current_password" />
                    </div>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="processing"
                    >
                        Supprimer le PIN
                    </Button>
                </Form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
