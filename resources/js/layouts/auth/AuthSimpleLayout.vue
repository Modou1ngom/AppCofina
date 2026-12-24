<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';
import { Link } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="auth-shell grid min-h-svh lg:grid-cols-[1.05fr_0.95fr]">
        <aside class="auth-brand relative hidden overflow-hidden text-white lg:flex lg:flex-col">
            <img
                src="/images/sidebar-equipe.png"
                alt=""
                class="absolute inset-0 h-full w-full object-cover"
                aria-hidden="true"
            />
            <div class="auth-brand__veil absolute inset-0" aria-hidden="true" />
            <div class="auth-brand__grain absolute inset-0" aria-hidden="true" />

            <div class="relative z-10 flex h-full flex-col justify-between px-10 py-10 xl:px-14 xl:py-12">
                <Link :href="home()" class="auth-brand__logo inline-flex w-fit">
                    <span class="rounded-2xl bg-white/95 px-4 py-3 shadow-[0_12px_36px_rgba(28,25,23,0.28)] backdrop-blur-sm">
                        <AppLogoIcon class="h-10 w-auto object-contain" />
                    </span>
                </Link>

                <div class="auth-brand__copy max-w-lg">
                    <p class="text-[12px] font-semibold tracking-[0.22em] text-white/70 uppercase">
                        Cofina · Ressources humaines
                    </p>
                    <h1 class="auth-brand__title mt-5 text-5xl leading-[1.02] text-white xl:text-[3.75rem]">
                        Ensemble,<br />
                        <em>construisons</em><br />
                        notre performance.
                    </h1>
                    <p class="mt-6 max-w-md text-[15px] leading-7 text-white/78">
                        Un seul espace pour votre fiche collaborateur, les habilitations, les missions et le suivi RH.
                    </p>
                </div>

                <p class="text-sm text-white/55">
                    © {{ new Date().getFullYear() }} COFINA — Compagnie Financière Africaine
                </p>
            </div>
        </aside>

        <main class="auth-main relative flex flex-col justify-center px-6 py-10 sm:px-12 lg:px-16 xl:px-20">
            <div class="auth-main__mesh" aria-hidden="true" />
            <div class="auth-main__line" aria-hidden="true" />

            <div class="relative z-10 mx-auto w-full max-w-[440px]">
                <div class="mb-10 flex justify-center lg:hidden">
                    <Link :href="home()" class="rounded-2xl bg-white px-4 py-3 shadow-sm ring-1 ring-[#ECE7E4]">
                        <AppLogoIcon class="h-10 w-auto object-contain" />
                    </Link>
                </div>

                <div class="auth-panel">
                    <div class="mb-8">
                        <div class="inline-flex items-center gap-2 rounded-full border border-[#FECDD3] bg-[#FFF1F2] px-3 py-1 text-[11px] font-semibold tracking-[0.14em] text-[#9F1239] uppercase">
                            <ShieldCheck class="h-3.5 w-3.5" />
                            Connexion sécurisée
                        </div>
                        <h2 class="auth-form__title mt-4 text-4xl text-[#1C1917]">
                            {{ title || 'Bienvenue' }}
                        </h2>
                        <p class="mt-3 text-[15px] leading-7 text-[#78716C]">
                            {{ description || 'Connectez-vous pour accéder à votre espace COFINA.' }}
                        </p>
                    </div>

                    <slot />
                </div>

                <p class="mt-8 text-center text-[12px] text-[#A8A29E]">
                    Accès réservé aux collaborateurs et équipes RH COFINA.
                </p>
            </div>
        </main>
    </div>
</template>

<style scoped>
.auth-shell {
    background: #f7f4f2;
}

.auth-brand__veil {
    background:
        linear-gradient(180deg, rgb(63 10 26 / 0.55) 0%, rgb(159 18 57 / 0.72) 42%, rgb(69 10 10 / 0.88) 100%),
        linear-gradient(90deg, rgb(28 25 23 / 0.35), transparent 55%);
}

.auth-brand__grain {
    opacity: 0.22;
    mix-blend-mode: soft-light;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.55'/%3E%3C/svg%3E");
}

.auth-brand__logo,
.auth-brand__copy {
    animation: auth-rise 0.75s ease-out both;
}

.auth-brand__copy {
    animation-delay: 0.08s;
}

.auth-brand__title,
.auth-form__title {
    font-family: 'Iowan Old Style', 'Palatino Linotype', Palatino, Georgia, serif;
    font-weight: 600;
    letter-spacing: -0.03em;
}

.auth-brand__title em {
    font-style: italic;
    color: #fecdd3;
}

.auth-main {
    background:
        radial-gradient(720px 320px at 100% 0%, rgb(159 18 57 / 0.08), transparent 55%),
        linear-gradient(180deg, #faf8f6 0%, #f3efec 100%);
}

.auth-main__mesh {
    position: absolute;
    inset: 0;
    opacity: 0.45;
    pointer-events: none;
    background-image:
        linear-gradient(rgb(28 25 23 / 0.035) 1px, transparent 1px),
        linear-gradient(90deg, rgb(28 25 23 / 0.035) 1px, transparent 1px);
    background-size: 48px 48px;
    mask-image: radial-gradient(ellipse at 50% 40%, black 20%, transparent 75%);
}

.auth-main__line {
    position: absolute;
    top: 12%;
    bottom: 12%;
    left: 0;
    width: 1px;
    background: linear-gradient(180deg, transparent, rgb(159 18 57 / 0.22), transparent);
    pointer-events: none;
}

.auth-panel {
    animation: auth-rise 0.7s ease-out 0.12s both;
}

@keyframes auth-rise {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .auth-brand__logo,
    .auth-brand__copy,
    .auth-panel {
        animation: none;
    }
}
</style>
