<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { Form, Head } from '@inertiajs/vue3';
import { AlertCircle, ArrowRight, CheckCircle2, LoaderCircle, Lock, Mail } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
    error?: string;
}>();
</script>

<template>
    <AuthBase
        title="Bienvenue"
        description="Saisissez vos identifiants pour accéder à votre espace de gestion COFINA."
    >
        <Head title="Connexion - COFINA" />

        <div
            v-if="status"
            class="mb-5 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 text-sm text-emerald-900"
        >
            <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600" />
            <p class="font-medium">{{ status }}</p>
        </div>

        <div
            v-if="error"
            class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-900"
        >
            <AlertCircle class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Accès refusé</p>
                <p class="mt-0.5 text-[13px] leading-relaxed text-red-800/90">{{ error }}</p>
            </div>
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-2">
                <Label for="email" class="text-[13px] font-semibold text-[#44403C]">Adresse e-mail</Label>
                <div class="group relative">
                    <Mail class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-4 w-4 -translate-y-1/2 text-[#A8A29E] transition group-focus-within:text-[#9F1239]" />
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="prenom.nom@cofina.sn"
                        :class="[
                            'h-12 rounded-2xl border-[#E7E5E4] bg-white pl-11 text-[#1C1917] shadow-[inset_0_1px_2px_rgba(28,25,23,0.03)] transition focus-visible:border-[#9F1239] focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-[#9F1239]/12',
                            errors.email ? 'border-red-400 focus-visible:border-red-500 focus-visible:ring-red-500/20' : '',
                        ]"
                    />
                </div>
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between gap-3">
                    <Label for="password" class="text-[13px] font-semibold text-[#44403C]">Mot de passe</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-[13px] font-semibold text-[#9F1239] hover:text-[#881337] hover:underline"
                        :tabindex="5"
                    >
                        Mot de passe oublié ?
                    </TextLink>
                </div>
                <div class="group relative">
                    <Lock class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-4 w-4 -translate-y-1/2 text-[#A8A29E] transition group-focus-within:text-[#9F1239]" />
                    <Input
                        id="password"
                        type="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="••••••••"
                        :class="[
                            'h-12 rounded-2xl border-[#E7E5E4] bg-white pl-11 text-[#1C1917] shadow-[inset_0_1px_2px_rgba(28,25,23,0.03)] transition focus-visible:border-[#9F1239] focus-visible:bg-white focus-visible:ring-2 focus-visible:ring-[#9F1239]/12',
                            errors.password ? 'border-red-400 focus-visible:border-red-500 focus-visible:ring-red-500/20' : '',
                        ]"
                    />
                </div>
                <InputError :message="errors.password" />
            </div>

            <Label for="remember" class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-[#57534E]">
                <Checkbox
                    id="remember"
                    name="remember"
                    :tabindex="3"
                    class="border-[#D6D3D1] data-[state=checked]:border-[#9F1239] data-[state=checked]:bg-[#9F1239]"
                />
                <span>Se souvenir de moi</span>
            </Label>

            <Button
                type="submit"
                class="group mt-1 inline-flex h-12 w-full items-center justify-center gap-2 rounded-full bg-[#9F1239] text-sm font-bold text-white shadow-[0_14px_30px_rgba(159,18,57,0.28)] transition hover:bg-[#881337] hover:shadow-[0_16px_34px_rgba(159,18,57,0.34)] active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <LoaderCircle v-if="processing" class="h-5 w-5 animate-spin" />
                <template v-else>
                    <span>Se connecter</span>
                    <ArrowRight class="h-4 w-4 transition group-hover:translate-x-0.5" />
                </template>
                <span v-if="processing">Connexion en cours…</span>
            </Button>
        </Form>
    </AuthBase>
</template>
