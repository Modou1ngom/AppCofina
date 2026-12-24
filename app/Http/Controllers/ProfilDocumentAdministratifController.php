<?php

namespace App\Http\Controllers;

use App\Models\Profil;
use App\Models\ProfilDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProfilDocumentAdministratifController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (! $user || $user->isAdmin() || (! $user->isRh() && ! $user->isResponsableRh())) {
            abort(403, 'Accès réservé aux RH.');
        }

        $estDrh = $user->isResponsableRh();

        $query = ProfilDocument::query()
            ->with(['profil:id,matricule,prenom,nom,filiale_id', 'soumetteur:id,name'])
            ->where('statut', ProfilDocument::STATUT_EN_ATTENTE)
            ->orderByDesc('id');

        // Les dépôts RH ne sont validables que par le DRH ; la file RH ne voit que les déclarations staff.
        if (! $estDrh) {
            $query->where('source', ProfilDocument::SOURCE_STAFF);
        }

        if (! $user->isSuperAdmin()) {
            $filialeIds = $user->filiales()->pluck('filiales.id')->map(fn ($id) => (int) $id)->all();
            $query->whereHas('profil', function ($q) use ($filialeIds) {
                if ($filialeIds === []) {
                    $q->whereNull('filiale_id');
                } else {
                    $q->where(function ($inner) use ($filialeIds) {
                        $inner->whereIn('filiale_id', $filialeIds)->orWhereNull('filiale_id');
                    });
                }
            });
        }

        $documents = $query->get()->map(fn (ProfilDocument $document) => [
            'id' => $document->id,
            'profil_id' => $document->profil_id,
            'matricule' => $document->profil?->matricule,
            'collaborateur' => trim(($document->profil?->prenom ?? '').' '.($document->profil?->nom ?? '')),
            'type' => $document->type,
            'type_label' => $document->typeLabel(),
            'libelle' => $document->libelle,
            'nom' => $document->nom,
            'source' => $document->source,
            'source_label' => $document->source === ProfilDocument::SOURCE_RH ? 'Dépôt RH' : 'Déclaration staff',
            'soumis_par' => $document->soumetteur?->name,
            'depose_le' => $document->created_at?->format('Y-m-d'),
            'url' => route('profils.documents.annexes.show', [$document->profil_id, $document->id]),
            'peut_valider' => $this->peutValiderDocument($user, $document),
        ]);

        return Inertia::render('profils/DocumentsAValider', [
            'documents' => $documents,
            'types' => ProfilDocument::TYPES,
            'estDrh' => $estDrh,
        ]);
    }

    public function store(Request $request, Profil $profil)
    {
        $user = Auth::user();

        if (! $user || ! $user->canAccessProfil($profil)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $estDrh = $user->isResponsableRh() && ! $user->isAdmin();
        $estRhMetier = ($user->isRh() || $user->isResponsableRh()) && ! $user->isAdmin();
        $user->profilCollaborateurAssocie();
        $estProprietaire = $user->profil && (int) $user->profil->id === (int) $profil->id;
        // Admin peut déposer hors circuit de validation RH ; sinon staff / RH / DRH.
        $estAdmin = $user->isAdmin();

        if (! $estRhMetier && ! $estProprietaire && ! $estAdmin) {
            abort(403, 'Seul le collaborateur ou les RH peuvent déposer ce document.');
        }

        $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(ProfilDocument::TYPES))],
            'libelle' => 'nullable|string|max:120',
            'fichier' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'type.required' => 'Choisissez le type de document.',
            'type.in' => 'Type de document invalide.',
            'fichier.required' => 'Joignez le fichier (PDF, JPG ou PNG).',
            'fichier.mimes' => 'Le fichier doit être un PDF ou une image JPG/PNG.',
            'fichier.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
        ]);

        $fichier = $request->file('fichier');
        $type = (string) $request->input('type');
        $libelle = trim((string) $request->input('libelle', ''));
        if ($libelle === '') {
            $libelle = ProfilDocument::TYPES[$type] ?? $fichier->getClientOriginalName();
        }

        // Dépôt RH → validation DRH. Dépôt DRH → validé d’office. Staff → validation RH/DRH.
        // Admin hors circuit de validation métier.
        if ($estDrh) {
            $source = ProfilDocument::SOURCE_RH;
            $statut = ProfilDocument::STATUT_VALIDE;
            $validePar = $user->id;
            $valideLe = now();
            $message = 'Document administratif enregistré et validé.';
        } elseif ($estRhMetier) {
            $source = ProfilDocument::SOURCE_RH;
            $statut = ProfilDocument::STATUT_EN_ATTENTE;
            $validePar = null;
            $valideLe = null;
            $message = 'Document déposé. Il sera validé par le DRH.';
        } elseif ($estAdmin) {
            $source = ProfilDocument::SOURCE_RH;
            $statut = ProfilDocument::STATUT_VALIDE;
            $validePar = $user->id;
            $valideLe = now();
            $message = 'Document administratif enregistré.';
        } else {
            $source = ProfilDocument::SOURCE_STAFF;
            $statut = ProfilDocument::STATUT_EN_ATTENTE;
            $validePar = null;
            $valideLe = null;
            $message = 'Document déclaré. Il sera validé par les RH.';
        }

        $profil->documentsAnnexes()->create([
            'libelle' => $libelle,
            'type' => $type,
            'nom' => $fichier->getClientOriginalName(),
            'chemin' => $fichier->store("profils/{$profil->id}/annexes", 'local'),
            'statut' => $statut,
            'source' => $source,
            'soumis_par' => $user->id,
            'valide_par' => $validePar,
            'valide_le' => $valideLe,
            'motif_refus' => null,
        ]);

        return back()->with('success', $message);
    }

    public function valider(Profil $profil, ProfilDocument $document)
    {
        $this->autoriserValidation($profil, $document);

        $document->update([
            'statut' => ProfilDocument::STATUT_VALIDE,
            'valide_par' => Auth::id(),
            'valide_le' => now(),
            'motif_refus' => null,
        ]);

        return back()->with('success', 'Document validé.');
    }

    public function refuser(Request $request, Profil $profil, ProfilDocument $document)
    {
        $this->autoriserValidation($profil, $document);

        $request->validate([
            'motif_refus' => 'nullable|string|max:500',
        ]);

        $document->update([
            'statut' => ProfilDocument::STATUT_REFUSE,
            'valide_par' => Auth::id(),
            'valide_le' => now(),
            'motif_refus' => $request->input('motif_refus'),
        ]);

        return back()->with('success', 'Document refusé.');
    }

    public function detruire(Profil $profil, ProfilDocument $document)
    {
        $user = Auth::user();

        if (! $user || ! $user->canAccessProfil($profil) || $document->profil_id !== $profil->id) {
            abort(404);
        }

        $estRhMetier = ($user->isRh() || $user->isResponsableRh()) && ! $user->isAdmin();
        $user->profilCollaborateurAssocie();
        $estProprietaire = $user->profil && (int) $user->profil->id === (int) $profil->id;

        if (! $estRhMetier && ! $user->isAdmin() && ! ($estProprietaire && $document->estEnAttente() && $document->source === ProfilDocument::SOURCE_STAFF)) {
            abort(403, 'Vous ne pouvez pas retirer ce document.');
        }

        if (filled($document->chemin)) {
            Storage::disk('local')->delete($document->chemin);
        }

        if ((int) $profil->cv_document_id === (int) $document->id) {
            $profil->update(['cv_document_id' => null]);
        }

        $document->delete();

        return back()->with('success', 'Document retiré.');
    }

    private function autoriserValidation(Profil $profil, ProfilDocument $document): void
    {
        $user = Auth::user();

        if (! $user || $user->isAdmin() || (! $user->isRh() && ! $user->isResponsableRh())) {
            abort(403, 'Accès réservé aux RH.');
        }

        if (! $user->canAccessProfil($profil) || $document->profil_id !== $profil->id) {
            abort(404);
        }

        if (! $document->estEnAttente()) {
            abort(422, 'Ce document n’est plus en attente de validation.');
        }

        if (! $this->peutValiderDocument($user, $document)) {
            abort(403, 'Ce dépôt RH doit être validé par le DRH.');
        }
    }

    private function peutValiderDocument($user, ProfilDocument $document): bool
    {
        if ($user->isAdmin()) {
            return false;
        }

        if ($document->source === ProfilDocument::SOURCE_RH) {
            return $user->isResponsableRh();
        }

        return $user->isRh() || $user->isResponsableRh();
    }
}
