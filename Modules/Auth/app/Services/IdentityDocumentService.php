<?php

namespace Modules\Auth\Services;

use Bza\Form\Models\FormUpload;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\User;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Les documents d'identité d'un compte (décision 2026-11-25-identification) : des photos de la pièce d'identité,
 * envoyées depuis l'app, que l'équipe regarde au back-office pour remplir la date d'identification. Gardés sur le
 * disque privé ; l'app ne les voit que par un lien signé de quelques minutes.
 */
class IdentityDocumentService
{
    /** Le champ du formulaire et la collection des médias. */
    public const FIELD = 'documents';

    public const COLLECTION = 'identity';

    /** Le pays qui a délivré la pièce et son type (décision 2026-11-27-identite-pays-et-type-de-piece). */
    public const COUNTRY_FIELD = 'identity_country_id';

    public const TYPE_FIELD = 'identity_document_type';

    /** La case d'accord pour la vérification (décision 2026-11-29-consentements). */
    public const CONSENT_FIELD = 'identity_consent';

    /** Le disque privé (`storage/app/private`). */
    public const DISK = 'local';

    /** Au plus ce nombre de photos : recto et verso (décisions 2026-11-25-identite-plusieurs-photos, 2026-11-29-identite-deux-photos). */
    public const MAX_FILES = 2;

    /** Le poids d'une photo, en Ko. */
    public const MAX_KB = 10240;

    /** Les marques posées sur une photo : validée par l'équipe, puis archivée quand l'utilisateur la retire. */
    public const VALIDATED = 'validated_at';

    public const ARCHIVED = 'archived_at';

    /** La durée d'un lien d'aperçu, en minutes. */
    public const LINK_MINUTES = 10;

    /** @return list<string> */
    public static function acceptedMimeTypes(): array
    {
        // Des photos du document : l'app choisit dans la photothèque (un PDF demanderait un sélecteur de fichiers).
        return ['image/jpeg', 'image/png', 'image/webp', 'image/heic'];
    }

    /**
     * Les photos déjà envoyées et encore affichées (pas archivées), pour le champ du formulaire : uuid => lien signé
     * d'aperçu, sur l'hôte de la requête (l'app joint l'API par une autre adresse que `APP_URL`).
     *
     * @return array<string, string>
     */
    public function current(User $user): array
    {
        return $this->active($user)
            ->mapWithKeys(fn (Media $media): array => [(string) $media->uuid => $this->previewUrl($media)])
            ->all();
    }

    /**
     * Les photos de la pièce actuelle : toutes, sauf celles archivées (décision 2026-11-29-identite-revalidee-et-archivee).
     *
     * @return Collection<int, Media>
     */
    public function active(User $user): Collection
    {
        return $user->getMedia(self::COLLECTION)->reject(fn (Media $media): bool => $media->hasCustomProperty(self::ARCHIVED))->values();
    }

    /**
     * Les photos validées par l'équipe puis retirées par l'utilisateur : gardées, visibles au back-office seulement.
     *
     * @return Collection<int, Media>
     */
    public function archived(User $user): Collection
    {
        return $user->getMedia(self::COLLECTION)->filter(fn (Media $media): bool => $media->hasCustomProperty(self::ARCHIVED))->values();
    }

    /** Une pièce envoyée, pas encore validée : l'identité est à vérifier. */
    public function isPending(User $user): bool
    {
        return ! $user->isIdentified() && $this->active($user)->isNotEmpty();
    }

    /**
     * L'équipe valide l'identité : les photos affichées sont marquées validées ; retirées plus tard, elles seront archivées
     * au lieu d'être supprimées.
     */
    public function markValidated(User $user): void
    {
        $this->active($user)->each(fn (Media $media): bool => $media->setCustomProperty(self::VALIDATED, now()->toIso8601String())->save());
    }

    public function previewUrl(Media $media): string
    {
        $path = URL::temporarySignedRoute('api.v1.auth.identity-documents.show', now()->addMinutes(self::LINK_MINUTES), ['uuid' => $media->uuid], absolute: false);

        return request()->getSchemeAndHttpHost().$path;
    }

    /**
     * L'envoi du formulaire : le pays et le type de la pièce, puis ses photos. Un compte identifié qui change de pièce
     * (pays, type ou photos) perd son identification : son identité est de nouveau à vérifier, comme une première fois
     * (décision 2026-11-29-identite-revalidee-et-archivee).
     *
     * @param  array<string, mixed>  $data  données validées
     */
    public function submit(User $user, array $data): void
    {
        $user->forceFill([
            self::COUNTRY_FIELD => (int) $data[self::COUNTRY_FIELD],
            self::TYPE_FIELD => $data[self::TYPE_FIELD],
        ]);
        // L'accord donné (la case est obligatoire) : sa première date reste.
        $user->identity_consented_at ??= now();
        $changed = $user->isDirty([self::COUNTRY_FIELD, self::TYPE_FIELD]);
        $user->save();

        $changed = $this->sync($user, $data[self::FIELD] ?? []) || $changed;

        if ($changed && $user->isIdentified()) {
            $user->forceFill(['identified_at' => null])->save();
        }
    }

    /**
     * Au plus `MAX_FILES` photos affichées (décision 2026-11-29-identite-deux-photos) : celles gardées et les nouvelles ;
     * les archivées ne comptent pas.
     *
     * @param  list<string>  $ids
     *
     * @throws ValidationException trop de photos (erreur sur `documents`)
     */
    private function ensureWithinLimit(User $user, array $ids): void
    {
        $kept = $this->active($user)->filter(fn (Media $media): bool => in_array((string) $media->uuid, $ids, true))->count();
        $added = FormUpload::pending($user->getKey(), self::FIELD)->whereIn('uuid', $ids)->count();

        if ($kept + $added > self::MAX_FILES) {
            throw ValidationException::withMessages([self::FIELD => __('validation.max.array', ['attribute' => __('auth::identity.documents'), 'max' => self::MAX_FILES])]);
        }
    }

    /**
     * Les photos envoyées : les nouvelles (en attente du compte) sont ajoutées ; celles retirées du champ sont
     * supprimées, sauf celles validées par l'équipe, archivées : gardées, visibles au back-office seulement (décision
     * 2026-11-29-identite-revalidee-et-archivee). Rend vrai si quelque chose a changé.
     *
     * @param  list<string>  $ids
     */
    public function sync(User $user, array $ids): bool
    {
        $this->ensureWithinLimit($user, $ids);
        $changed = false;

        foreach ($this->active($user) as $media) {
            if (in_array((string) $media->uuid, $ids, true)) {
                continue;
            }
            $changed = true;
            if ($media->hasCustomProperty(self::VALIDATED)) {
                $media->setCustomProperty(self::ARCHIVED, now()->toIso8601String())->save();

                continue;
            }
            $media->delete();
        }

        foreach (FormUpload::pending($user->getKey(), self::FIELD)->whereIn('uuid', $ids)->get() as $upload) {
            $user->addMedia($upload->absolutePath())
                ->preservingOriginal()
                ->usingFileName((string) basename($upload->path))
                ->toMediaCollection(self::COLLECTION, self::DISK);
            $upload->discard();
            $changed = true;
        }

        return $changed;
    }
}
