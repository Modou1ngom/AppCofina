import { ref } from 'vue';

export type AppDialogMode = 'confirm' | 'alert' | 'prompt';

const ouvert = ref(false);
const mode = ref<AppDialogMode>('confirm');
const titre = ref('Confirmation');
const message = ref('');
const valeur = ref('');
const resolveur = ref<((resultat: boolean | string | null | void) => void) | null>(null);

const titresParDefaut: Record<AppDialogMode, string> = {
    confirm: 'Confirmation',
    alert: 'Information',
    prompt: 'Saisie',
};

function fermer(resultat: boolean | string | null | void): void {
    ouvert.value = false;
    const actuel = resolveur.value;
    resolveur.value = null;
    actuel?.(resultat);
}

function ouvrir(
    prochainMode: AppDialogMode,
    texte: string,
    options?: { titre?: string; valeur?: string },
): Promise<boolean | string | null | void> {
    if (resolveur.value) {
        fermer(prochainMode === 'confirm' ? false : prochainMode === 'prompt' ? null : undefined);
    }

    mode.value = prochainMode;
    titre.value = options?.titre || titresParDefaut[prochainMode];
    message.value = texte;
    valeur.value = options?.valeur ?? '';
    ouvert.value = true;

    return new Promise((resolve) => {
        resolveur.value = resolve;
    });
}

export function useAppDialog() {
    const confirmer = (texte: string, options?: { titre?: string }): Promise<boolean> =>
        ouvrir('confirm', texte, options) as Promise<boolean>;

    const alerter = (texte: string, options?: { titre?: string }): Promise<void> =>
        ouvrir('alert', texte, options) as Promise<void>;

    const demander = (texte: string, options?: { titre?: string; valeur?: string }): Promise<string | null> =>
        ouvrir('prompt', texte, options) as Promise<string | null>;

    const accepter = (): void => {
        if (mode.value === 'alert') {
            fermer(undefined);
            return;
        }

        if (mode.value === 'prompt') {
            fermer(valeur.value);
            return;
        }

        fermer(true);
    };

    const annuler = (): void => {
        if (mode.value === 'alert') {
            fermer(undefined);
            return;
        }

        if (mode.value === 'prompt') {
            fermer(null);
            return;
        }

        fermer(false);
    };

    return {
        ouvert,
        mode,
        titre,
        message,
        valeur,
        confirmer,
        alerter,
        demander,
        accepter,
        annuler,
    };
}
