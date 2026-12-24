<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAppDialog } from '@/composables/useAppDialog';
import { computed, nextTick, ref, watch } from 'vue';

const { ouvert, mode, titre, message, valeur, accepter, annuler } = useAppDialog();
const champ = ref<HTMLInputElement | null>(null);

const libelleConfirmer = computed(() => (mode.value === 'alert' ? 'OK' : 'Confirmer'));
const afficherAnnuler = computed(() => mode.value !== 'alert');

watch(ouvert, async (estOuvert) => {
    if (estOuvert && mode.value === 'prompt') {
        await nextTick();
        champ.value?.focus();
    }
});

const onOpenChange = (estOuvert: boolean): void => {
    if (!estOuvert) {
        annuler();
    }
};
</script>

<template>
    <Dialog :open="ouvert" @update:open="onOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ titre }}</DialogTitle>
                <DialogDescription class="whitespace-pre-line text-[#334155]">
                    {{ message }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="mode === 'prompt'" class="grid gap-2">
                <input
                    ref="champ"
                    v-model="valeur"
                    type="text"
                    class="flex h-10 w-full rounded-lg border border-[#E6EAF2] bg-white px-3 text-sm text-[#0F172A] outline-none focus:border-[#9F1239] focus:ring-2 focus:ring-[#9F1239]/15"
                    @keyup.enter="accepter"
                >
            </div>

            <DialogFooter>
                <Button
                    v-if="afficherAnnuler"
                    type="button"
                    variant="outline"
                    @click="annuler"
                >
                    Annuler
                </Button>
                <Button
                    type="button"
                    class="bg-[#9F1239] text-white hover:bg-[#881337]"
                    @click="accepter"
                >
                    {{ libelleConfirmer }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
