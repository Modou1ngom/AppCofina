<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { type NavItem } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Boxes, Building, Building2, ClipboardList, FileCheck, IdCard, Landmark, Layers, LayoutGrid, MapPin, Network, Server, ShieldCheck, UserCog, Users, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import { useBeneficiaryDialog } from '@/composables/useBeneficiaryDialog';



import { useAppDialog } from '@/composables/useAppDialog';


const { alerter } = useAppDialog();

const page = usePage();
const auth = computed(() => page.props.auth as any);
const { openDialog } = useBeneficiaryDialog();

const possedeRole = (slug: string) => {
    const roles = auth.value?.roles as string[] | undefined;
    return roles?.includes(slug) ?? false;
};

const estRh = computed(() => Boolean(auth.value?.isRh) || possedeRole('rh'));
const estResponsableRh = computed(() => Boolean(auth.value?.isResponsableRh) || possedeRole('responsable_rh') || possedeRole('responsable-rh'));
const estFinance = computed(() => Boolean(auth.value?.isFinance) || possedeRole('finance'));

const sousMenuFicheStaff = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        { title: "Vue d'ensemble", href: '/dashboard' },
        { title: 'Direction', href: '/directions' },
        { title: 'Département', href: '/departements' },
        { title: 'Service', href: '/services' },
        { title: 'Agence', href: '/agences' },
        { title: 'Liste des collaborateurs', href: '/profils' },
    ];

    // Validation documents : RH / DRH uniquement (pas les comptes admin).
    if ((estRh.value || estResponsableRh.value) && !auth.value?.isAdmin) {
        items.push({ title: 'Documents à valider', href: '/profils/documents-a-valider' });
    }

    if (estResponsableRh.value) {
        items.push({ title: 'Délégations RH', href: '/profils/delegation-remuneration' });
    }

    return items;
});

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Tableau de bord',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    // Admin voit tout
    if (auth.value?.isAdmin) {
        items.push(
            {
                title: 'Utilisateurs',
                icon: UserCog,
                items: [
                     {
                        title: 'Créer un nouvel utilisateur',
                        href: '/users/create',
                    },
                    {
                        title: 'Liste des utilisateurs',
                        href: '/users',
                    },
                   
                ],
            },
            {
                title: 'Rôles',
                href: '/roles',
                icon: ShieldCheck,
            },
            {
                title: 'Journal d\'audit',
                href: '/security/audit-logs',
                icon: ClipboardList,
            },
            {
                title: 'Directions',
                href: '/directions',
                icon: Landmark,
            },
            {
                title: 'Départements',
                href: '/departements',
                icon: Building2,
            },
            {
                title: 'Services',
                href: '/services',
                icon: Boxes,
            },
            {
                title: 'Agences',
                href: '/agences',
                icon: MapPin,
            },
            {
                title: 'Applications',
                href: '/applications',
                icon: Layers,
            },
            {
                title: 'Suivi signature',
                icon: Network,
                items: [
                    {
                        title: 'Staff & CA',
                        href: '/suivi-signature/staff',
                    },
                    {
                        title: 'Personnes liées',
                        href: '/suivi-signature/personnes-liees',
                    },
                    {
                        title: 'Détection automatique',
                        href: '/suivi-signature/detection-automatique',
                    },
                    {
                        title: 'Alertes doublons',
                        href: '/suivi-signature/alertes-doublons',
                    },
                    {
                        title: 'Rapport encours / fonds propres',
                        href: '/suivi-signature/conformite/rapport-encours',
                    },
                    {
                        title: 'Paramétrage',
                        href: '/suivi-signature/parametrage',
                    },
                ],
            },
            {
                title: 'Habilitations',
                icon: FileCheck,
                items: [
                    // Un profil suffit : le département peut être déduit de la structure
                    ...(auth.value?.profil ? [{
                        title: 'Créer une nouvelle habilitation',
                        onClick: async () => {
                            // Récupérer les membres du département depuis le backend
                            try {
                                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                                const response = await fetch('/api/habilitations/subordonnes', {
                                    method: 'GET',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest',
                                        ...(csrfToken && { 'X-CSRF-TOKEN': csrfToken }),
                                    },
                                    credentials: 'same-origin',
                                });
                                
                                if (response.ok) {
                                    const data = await response.json();
                                    if (data.subordonnes && data.subordonnes.length > 0) {
                                        openDialog(data.subordonnes);
                                    } else {
                                        await alerter('Aucun membre trouvé dans votre département.');
                                    }
                                } else if (response.status === 403) {
                                    const errorData = await response.json().catch(() => ({ error: 'Accès non autorisé' }));
                                    await alerter(errorData.error || 'Vous n\'êtes pas autorisé à créer des demandes d\'habilitation.');
                                } else {
                                    await alerter('Une erreur est survenue lors de la récupération des membres du département.');
                                }
                            } catch (error) {
                                console.error('Erreur lors de la récupération des membres du département:', error);
                                await alerter('Une erreur est survenue. Veuillez réessayer.');
                            }
                        },
                    }] : []),
                    {
                        title: 'Toutes les habilitations',
                        href: '/habilitations',
                    },
                    {
                        title: 'En cours',
                        href: '/habilitations?filter=encours',
                    },
                    {
                        title: 'Terminé',
                        href: '/habilitations?filter=termine',
                    },
                    {
                        title: 'Rejeté',
                        href: '/habilitations?filter=rejete',
                    },
                  
                ],
            }
        );

        // Ajouter l'Espace IT pour l'admin s'il a aussi le rôle exécuteur IT
        if (auth.value?.isExecuteurIt) {
            items.push({
                title: 'Espace IT',
                icon: Server,
                items: [
                    {
                        title: 'Approuvées',
                        href: '/habilitations/espace-it?filter=approuvees',
                    },
                    {
                        title: 'En cours',
                        href: '/habilitations/espace-it?filter=en_cours',
                    },
                    {
                        title: 'Terminées',
                        href: '/habilitations/espace-it?filter=terminees',
                    },
                    {
                        title: 'Pointage staff',
                        href: '/profils/pointage',
                    },
                ],
            });
        }

        if (auth.value?.isAdmin || auth.value?.isExecuteurIt) {
            items.push({
                title: 'Enquête satisfaction IT',
                icon: ClipboardList,
                items: [
                    {
                        title: 'Réponses',
                        href: '/enquete-satisfaction/reponses',
                    },
                    {
                        title: 'Rapport',
                        href: '/enquete-satisfaction/rapport',
                    },
                ],
            });
        }
    }
    // Conformité : suivi signature + habilitations
    else if (auth.value?.isConformite) {
        items.push({
            title: 'Suivi signature',
            icon: Network,
            items: [
                {
                    title: 'Staff & CA',
                    href: '/suivi-signature/staff',
                },
                {
                    title: 'Personnes liées',
                    href: '/suivi-signature/personnes-liees',
                },
                {
                    title: 'Détection automatique',
                    href: '/suivi-signature/detection-automatique',
                },
                {
                    title: 'Alertes doublons',
                    href: '/suivi-signature/alertes-doublons',
                },
                {
                    title: 'Rapport encours / fonds propres',
                    href: '/suivi-signature/conformite/rapport-encours',
                },
                {
                    title: 'Paramétrage',
                    href: '/suivi-signature/parametrage',
                },
            ],
        });
        items.push({
            title: 'Habilitations',
            icon: FileCheck,
            items: [
                {
                    title: 'Créer une nouvelle habilitation',
                    href: '/habilitations/create',
                },
                {
                    title: 'Toutes les habilitations',
                    href: '/habilitations',
                },
                {
                    title: 'En cours',
                    href: '/habilitations?filter=encours',
                },
                {
                    title: 'Terminé',
                    href: '/habilitations?filter=termine',
                },
                {
                    title: 'Rejeté',
                    href: '/habilitations?filter=rejete',
                },
            ],
        });
    }
    // RH voit les profils et les habilitations qui le concernent
    else if (auth.value?.isRh) {
        items.push(
            {
                title: 'Fiche staff 360°',
                icon: Users,
                items: sousMenuFicheStaff.value,
            },
            {
                title: 'Habilitations',
                icon: FileCheck,
                items: [
                    {
                        title: 'Créer une nouvelle habilitation',
                        onClick: async () => {
                            // Récupérer les subordonnés depuis le backend
                            try {
                                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                                const response = await fetch('/api/habilitations/subordonnes', {
                                    method: 'GET',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest',
                                        ...(csrfToken && { 'X-CSRF-TOKEN': csrfToken }),
                                    },
                                    credentials: 'same-origin',
                                });
                                
                                if (response.ok) {
                                    const data = await response.json();
                                    if (data.subordonnes && data.subordonnes.length > 0) {
                                        openDialog(data.subordonnes);
                                    } else {
                                        router.visit('/habilitations/select-beneficiary');
                                    }
                                } else {
                                    router.visit('/habilitations/select-beneficiary');
                                }
                            } catch (error) {
                                router.visit('/habilitations/select-beneficiary');
                            }
                        },
                    },
                    {
                        title: 'Toutes les habilitations',
                        href: '/habilitations',
                    },
                    {
                        title: 'En cours',
                        href: '/habilitations?filter=encours',
                    },
                    {
                        title: 'Terminé',
                        href: '/habilitations?filter=termine',
                    },
                    {
                        title: 'Rejeté',
                        href: '/habilitations?filter=rejete',
                    },
                ],
            }
        );
    }
    // Métier voit uniquement les habilitations
    else if (auth.value?.isMetier) {
        items.push({
            title: 'Habilitations',
            icon: FileCheck,
            items: [
                {
                    title: 'Créer une nouvelle habilitation',
                    href: '/habilitations/create',
                },
                {
                    title: 'Toutes les habilitations',
                    href: '/habilitations',
                },
                {
                    title: 'En cours',
                    href: '/habilitations?filter=encours',
                },
                {
                    title: 'Terminé',
                    href: '/habilitations?filter=termine',
                },
                {
                    title: 'Rejeté',
                    href: '/habilitations?filter=rejete',
                },
            ],
        });
    }
    // Contrôle voit uniquement les habilitations
    else if (auth.value?.isControle) {
        items.push({
            title: 'Habilitations',
            icon: FileCheck,
            items: [
                  {
                    title: 'Créer une nouvelle habilitation',
                    href: '/habilitations/create',
                },
                {
                    title: 'Toutes les habilitations',
                    href: '/habilitations',
                },
                {
                    title: 'En cours',
                    href: '/habilitations?filter=encours',
                },
                {
                    title: 'Terminé',
                    href: '/habilitations?filter=termine',
                },
                {
                    title: 'Rejeté',
                    href: '/habilitations?filter=rejete',
                },
            ],
        });
    }
    // Exécuteur IT (file Espace IT — en pratique porté par l'admin)
    else if (auth.value?.isExecuteurIt) {
        items.push({
            title: 'Espace IT',
            icon: Server,
            items: [
                {
                    title: 'Approuvées',
                    href: '/habilitations/espace-it?filter=approuvees',
                },
                {
                    title: 'En cours',
                    href: '/habilitations/espace-it?filter=en_cours',
                },
                {
                    title: 'Terminées',
                    href: '/habilitations/espace-it?filter=terminees',
                },
                {
                    title: 'Pointage staff',
                    href: '/profils/pointage',
                },
            ],
        });
        items.push({
            title: 'Enquête satisfaction IT',
            icon: ClipboardList,
            items: [
                {
                    title: 'Réponses',
                    href: '/enquete-satisfaction/reponses',
                },
                {
                    title: 'Rapport',
                    href: '/enquete-satisfaction/rapport',
                },
            ],
        });
    }
    // Si aucun rôle défini, voir au moins les habilitations
    else {
        items.push({
            title: 'Habilitations',
            icon: FileCheck,
            items: [
                {
                    title: 'Créer une nouvelle habilitation',
                    href: '/habilitations/create',
                },
                {
                    title: 'Toutes les habilitations',
                    href: '/habilitations',
                },
                {
                    title: 'En cours',
                    href: '/habilitations?filter=encours',
                },
                {
                    title: 'Terminé',
                    href: '/habilitations?filter=termine',
                },
                {
                    title: 'Rejeté',
                    href: '/habilitations?filter=rejete',
                },
            ],
        });
    }

    // Le DRH consulte les dossiers staff, les directions et les départements.
    if (estResponsableRh.value && !auth.value?.isAdmin) {
        if (!items.some((item) => item.title === 'Fiche staff 360°')) {
            items.splice(1, 0, {
                title: 'Fiche staff 360°',
                icon: Users,
                items: sousMenuFicheStaff.value,
            });
        }
    }

    // Collaborateur avec profil RH
    const collaborateurAvecProfil =
        (auth.value?.profil || auth.value?.sigStaffFiche?.exists) && !auth.value?.isAdmin && !auth.value?.isConformite;
    if (collaborateurAvecProfil) {
        items.splice(1, 0, {
            title: 'Suivi signature',
            icon: Network,
            items: [
                {
                    title: 'Mes personnes liées',
                    href: '/suivi-signature/mes-personnes-liees',
                },
            ],
        });
    }

    const avancesItems: { title: string; href: string }[] = [];
    if (auth.value?.user) {
        avancesItems.push({ title: 'Mes demandes', href: '/avances-salaire' });
      // avancesItems.push({ title: 'Nouvelle demande', href: '/avances-salaire/create' })
    }
    if (auth.value?.isAdmin || auth.value?.isRh || estFinance.value || auth.value?.isMd) {
        const historiqueHref =
            auth.value?.isRh || auth.value?.isAdmin
                ? '/avances-salaire/validation-rh'
                : '/avances-salaire/validation-finance';
        avancesItems.push({ title: 'Historique', href: historiqueHref });
    }
    if (auth.value?.isAdmin || auth.value?.isRh) {
        avancesItems.push({ title: 'Paramétrage', href: '/avances-salaire/parametrage' });
    }
    if (avancesItems.length) {
        items.push({
            title: 'Avances',
            icon: Wallet,
            items: avancesItems,
        });
    }

    // Missions — onglets selon le rôle / la hiérarchie du workflow
    const missionSubItems = [
        { title: 'Tableau de bord', href: '/missions' },
        { title: 'Nouvelle mission', href: '/missions/create' },
    ];

    // N+1 et/ou DGA (pas le MD qui a sa propre file)
    if ((auth.value?.isDga || auth.value?.estDesigneN1Profil) && !auth.value?.isMd) {
        missionSubItems.push({ title: 'Validations', href: '/missions/validation/dga' });
    }

    // Directeur Général (MD)
    if (auth.value?.isMd) {
        missionSubItems.push({ title: 'Validations', href: '/missions/validation/md' });
    }

    // Facilities / logistique
    if (auth.value?.isLogistique || auth.value?.isFacilities) {
        missionSubItems.push({ title: 'Facilities', href: '/missions/validation/facilities' });
    }

    // RH — génération des ordres de mission (rôle rh uniquement)
    if (estRh.value) {
        missionSubItems.push({ title: 'Validation RH', href: '/missions/validation/rh-logistique' });
    }

    // Responsable RH — signature des ordres (rôle responsable_rh uniquement)
    if (estResponsableRh.value) {
        missionSubItems.push({ title: 'Signature RRH', href: '/missions/validation/signature-rrh' });
    }

    // Finance (CFO)
    if (estFinance.value) {
        missionSubItems.push({ title: 'Finance', href: '/missions/validation/finance' });
    }

    missionSubItems.push({ title: 'Rapports', href: '/missions/rapports' });
    missionSubItems.push({ title: 'Traitées', href: '/missions/traitees' });

    if (auth.value?.peutVoirRecapLogistique && !auth.value?.isLogistique && !auth.value?.isFinance) {
        missionSubItems.push({ title: 'Récap logistique', href: '/missions/recap-logistique?context=finance' });
    }

    items.push({
        title: 'Missions',
        icon: Building,
        items: missionSubItems,
    });



    // Seul le super admin peut voir le menu Filiales

    if (auth.value?.isSuperAdmin) {
        const agencesIndex = items.findIndex(item => item.title === 'Agences');
        if (agencesIndex !== -1) {
            items.splice(agencesIndex + 1, 0, {
                title: 'Filiales',
                href: '/filiales',
                icon: Building,
            });
        } else {
            items.push({
                title: 'Filiales',
                href: '/filiales',
                icon: Building,
            });
        }
    }

    if (auth.value?.profil?.id) {
        items.splice(1, 0, {
            title: 'Ma fiche',
            href: `/profils/${auth.value.profil.id}`,
            icon: IdCard,
        });
    }

    return items;
});

const ordreMenu = [
    'Tableau de bord',
    'Ma fiche',
    'Fiche staff 360°',
    'Habilitations',
    'Avances',
    'Missions',
    'Suivi signature',
    'Agences',
    'Filiales',
    'Espace IT',
    'Enquête satisfaction IT',
];

const sectionsMenu = computed(() => {
    const parTitre = new Map(mainNavItems.value.map((item) => [item.title, item]));
    const items = ordreMenu.flatMap((nom) => {
        if (nom === 'Agences') {
            return [];
        }
        const item = parTitre.get(nom);
        if (!item) {
            return [];
        }
        return [item];
    });

    const sections = items.length > 0 ? [{ titre: 'Ressources humaines', items }] : [];

    if (auth.value?.isAdmin || auth.value?.isSuperAdmin || auth.value?.isExecuteurIt) {
        sections.push({
            titre: 'Administration',
            items: [
                { title: 'Collaborateurs', href: '/profils', icon: Users },
                { title: 'Utilisateurs', href: '/users', icon: UserCog },
                { title: 'Rôles', href: '/roles', icon: ShieldCheck },
                { title: 'Applications', href: '/applications', icon: Layers },
                { title: 'Directions', href: '/directions?vue=administration', icon: Landmark },
                { title: 'Départements', href: '/departements?vue=administration', icon: Building2 },
                { title: 'Services', href: '/services?vue=administration', icon: Boxes },
                { title: 'Agences', href: '/agences?vue=administration', icon: MapPin },
            ],
        });
    }

    if (auth.value?.isAdmin || auth.value?.isAudit || auth.value?.isSuperAdmin) {
        sections.push({
            titre: 'Sécurité',
            items: [
                { title: 'Journal d\'audit', href: '/security/audit-logs', icon: ClipboardList },
            ],
        });
    }

    return sections;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar" class="border-r border-[#E6E8EE] bg-white">
        <SidebarTrigger class="absolute top-7 right-0 z-50 hidden translate-x-1/2 md:inline-flex" />
        <SidebarHeader class="px-4 pt-5 pb-2">
            <Link :href="dashboard()" class="block group-data-[collapsible=icon]:hidden">
                <img src="/logo_Cofina.png" alt="COFINA, Compagnie Financière Africaine" class="h-12 w-auto max-w-[180px] object-contain object-left" />
            </Link>
            <Link :href="dashboard()" class="hidden size-8 group-data-[collapsible=icon]:block">
                <img src="/logo1.png" alt="COFINA" class="size-8 object-contain" />
            </Link>
        </SidebarHeader>

        <SidebarContent class="bg-[#363C48]">
            <NavMain :sections="sectionsMenu" />
        </SidebarContent>

        <SidebarFooter class="gap-0 bg-white p-0">
            <div class="hidden group-data-[collapsible=icon]:hidden md:block">
                <svg viewBox="0 0 320 36" preserveAspectRatio="none" class="block h-8 w-full" aria-hidden="true">
                    <rect width="320" height="36" fill="#363C48" />
                    <path d="M0 36C52 36 78 12 158 8H320V36H0Z" fill="#ffffff" />
                </svg>
                <div class="bg-white px-4 pt-1 pb-3">
                    <p class="text-[17px] leading-[1.12] font-extrabold tracking-[-0.03em]">
                        <span class="text-[#1A2030]">Ensemble,</span><br />
                        <span class="text-[#C8102E]">construisons</span><br />
                        <span class="text-[#1A2030]">notre performance</span>
                    </p>
                </div>
                <div class="relative bg-white">
                    <img
                        src="/images/sidebar-equipe.png"
                        alt=""
                        class="block h-[148px] w-full object-cover object-[center_18%]"
                    />
                    <svg viewBox="0 0 320 52" preserveAspectRatio="none" class="absolute inset-x-0 bottom-0 h-12 w-full" aria-hidden="true">
                        <path d="M0 30C78 6 128 4 176 18C230 34 274 22 320 8V52H0Z" fill="#E1062C" />
                        <path d="M0 40C86 18 146 16 198 28C248 38 286 32 320 20V52H0Z" fill="#A30F2A" />
                    </svg>
                </div>
            </div>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
