import { computed, watch, type ComputedRef } from 'vue';

export interface NiveauDepartement {
    id: number;
    nom: string;
    direction?: string | null;
}

export interface NiveauAgence {
    id: number;
    nom: string;
    filiale_id?: number | null;
    departement_id?: number | null;
}

interface FormulaireNiveaux {
    direction: string;
    departement: string;
    site: string;
    filiale_id: number | null;
}

const meme = (gauche?: string | null, droite?: string | null) =>
    (gauche || '').trim().toLocaleLowerCase('fr-FR') === (droite || '').trim().toLocaleLowerCase('fr-FR');

export function useNiveauxOrganisation(
    form: FormulaireNiveaux,
    departements: ComputedRef<NiveauDepartement[]>,
    agences: ComputedRef<NiveauAgence[]>,
    directionsConnues: ComputedRef<string[]>,
) {
    const directions = computed(() => {
        const valeurs = new Map<string, string>();
        const ajouter = (nom?: string | null) => {
            const propre = (nom || '').trim();
            if (propre !== '') {
                valeurs.set(propre.toLocaleLowerCase('fr-FR'), propre);
            }
        };

        directionsConnues.value.forEach(ajouter);
        departements.value.forEach((departement) => ajouter(departement.direction));
        ajouter(form.direction);

        return [...valeurs.values()].sort((a, b) => a.localeCompare(b, 'fr'));
    });

    const departementsFiltres = computed(() => {
        const direction = form.direction.trim();
        const lies = direction === ''
            ? []
            : departements.value.filter((departement) => meme(departement.direction, direction));
        const actuel = departements.value.find((departement) => meme(departement.nom, form.departement));
        if (actuel && !lies.some((departement) => departement.id === actuel.id)) {
            return [actuel, ...lies];
        }

        return lies;
    });

    const agencesFiltrees = computed(() => {
        const departement = departements.value.find((item) => meme(item.nom, form.departement));
        if (!departement) {
            return [];
        }

        const filialeId = form.filiale_id ? Number(form.filiale_id) : null;
        const lies = agences.value.filter((agence) => {
            if (agence.departement_id !== departement.id) {
                return false;
            }

            return !filialeId || !agence.filiale_id || agence.filiale_id === filialeId;
        });
        const actuelle = agences.value.find((agence) => agence.nom === form.site);
        if (actuelle && !lies.some((agence) => agence.id === actuelle.id)) {
            return [actuelle, ...lies];
        }

        return lies;
    });

    watch(() => form.direction, () => {
        if (form.departement && !departementsFiltres.value.some((departement) => meme(departement.nom, form.departement))) {
            form.departement = '';
        }
    });

    watch(() => form.departement, () => {
        if (form.site && !agencesFiltrees.value.some((agence) => agence.nom === form.site)) {
            form.site = '';
        }
    });

    return { directions, departementsFiltres, agencesFiltrees };
}
