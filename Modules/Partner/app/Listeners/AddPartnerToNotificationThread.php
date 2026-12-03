<?php

namespace Modules\Partner\Listeners;

use App\Models\Setting;
use Bza\Form\Support\DisplayTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Notification\Events\NotificationThreadSerializing;
use Modules\Partner\Forms\PartnerForm;
use Modules\Partner\Models\Partner;
use Modules\Partner\Notifications\PartnerMessageReceived;
use Modules\Partner\Notifications\PartnerNotification;
use Modules\Partner\Notifications\PartnerNotificationFilter;

/**
 * Sur la page d'une notification du fil d'un partenaire (`partner:group:5`), l'en-tête du partenaire (décisions
 * 2026-11-26-booking-summary et 2026-11-26-entete-partenaire) : son nom, en lien vers sa page (décision 2026-11-26-entete-partenaire-sans-slogan). Un
 * partenaire introuvable : aucun en-tête, le texte de la notification à la place. Sous l'en-tête, ses dernières
 * modifications (décision 2026-11-26-partenaire-dernieres-modifications).
 */
final class AddPartnerToNotificationThread
{
    public function handle(NotificationThreadSerializing $event): void
    {
        $prefix = PartnerNotificationFilter::partnerThreadPrefix();
        if (! str_starts_with($event->thread, $prefix)) {
            return;
        }

        $id = Str::after($event->thread, $prefix);
        $partner = ctype_digit($id) ? Partner::query()->find((int) $id) : null;
        if (! $partner instanceof Partner) {
            return;
        }

        $locale = app()->getLocale();
        $name = (string) $partner->getTranslation('name', $locale);
        if ($name === '') {
            return;
        }

        // « Écrire » à la place de « Mes partenaires », pour un membre qui peut écrire aux autres (décision
        // 2026-11-27-partenaire-messages) : le formulaire de message, dans un panneau de l'app.
        $reader = request()->user();
        if ($reader instanceof User && Gate::forUser($reader)->allows('message', $partner)) {
            $event->data['link'] = PartnerMessageReceived::writeLink((int) $partner->getKey());
            $event->data['link_label'] = (string) __('partner::partner.message.write');
        }

        // « Info » ouvre la fiche du partenaire dans un panneau, à la place de la fiche de la notification (décision
        // 2026-11-27-info-partenaire-en-panneau).
        $event->data['menu'] = array_map(
            fn (array $entry): array => $entry['key'] === 'info' ? [...$entry, 'key' => 'partner', 'record' => (string) $partner->getKey()] : $entry,
            $event->data['menu'] ?? [],
        );
        // Le fil d'un groupe : « Membres », ses comptes (décision 2026-11-27-partenaire-membres), après « Info ».
        $event->data['menu'][] = ['key' => 'members', 'label' => (string) __('partner::partner.member.members'), 'link' => null, 'record' => (string) $partner->getKey(), 'empty' => null];

        // Pour ses comptes, la page de ses messages est sa page de gestion (décision 2026-12-03-partenaire-page-de-gestion) :
        // en tête, son statut, sa période d'affichage, ses vues et ses clics ; « Modifier » dans le menu pour un administrateur.
        if ($reader instanceof User && $partner->isAdministeredBy($reader->getKey())) {
            $event->data['boxes'] = [$this->managementBox($partner), ...($event->data['boxes'] ?? [])];
            if (Gate::forUser($reader)->allows('update', $partner)) {
                $event->data['menu'][] = ['key' => 'edit', 'label' => (string) __('partner::partner.member.edit_menu'), 'link' => '/profile/'.PartnerForm::name().'?record='.$partner->getKey(), 'record' => null, 'empty' => null];
            }
        }

        // Son nom seul, sans slogan (décision 2026-11-26-entete-partenaire-sans-slogan).
        $event->data['heading'] = [
            'title' => $name,
            'subtitle' => null,
            'link' => '/partners/'.$partner->getKey(),
        ];

        // Sous l'en-tête, ses dernières modifications depuis l'app, deux lignes par champ : « Slogan (avant) », « Slogan
        // (après) » (décisions 2026-11-26-partenaire-dernieres-modifications et 2026-11-26-modifications-avant-apres) ;
        // aucune : pas de lignes.
        $last = is_array($partner->last_changes) ? $partner->last_changes : [];
        $changes = is_array($last['changes'] ?? null) ? $last['changes'] : [];
        $lines = [];
        foreach ($changes as $change) {
            if (! is_array($change) || ! is_string($change['field'] ?? null)) {
                continue;
            }
            array_push($lines, ...PartnerNotification::changeLines($change['field'], (string) ($change['old'] ?? ''), (string) ($change['new'] ?? '')));
        }
        if ($lines !== []) {
            // En tête, quand et par qui (décision 2026-11-26-modifications-date-auteur), puis les champs changés.
            $event->data['lines'] = [...$this->when($last), ...$this->who($last), ...$lines];
        }
        // Une entrée du menu ⋮ les ouvre dans un panneau, titré de son libellé (décision
        // 2026-11-27-menu-dernieres-modifications) ; toujours là, même sans modification : le panneau dit alors `empty`
        // (décision 2026-11-27-menu-entrees-vides).
        $event->data['menu'][] = [
            'key' => 'lines',
            'label' => (string) __('partner::partner.notify.changes.menu'),
            'link' => null,
            'record' => null,
            'empty' => (string) __('partner::partner.notify.changes.none'),
        ];
    }

    /**
     * L'encadré de gestion : la pastille de son statut, ses vues et ses clics (« 40 vues · 3 clics »), puis sa période
     * d'affichage (« Affiché jusqu'au 30 juin 2027 ») ; sans dates, pas de période.
     *
     * @return array{position: string, tag: array{label: string, tone: string}, title: string, text: string|null}
     */
    private function managementBox(Partner $partner): array
    {
        $views = (int) $partner->views_count;
        $clicks = (int) $partner->clicks_count;

        return [
            'position' => 'top',
            'tag' => $partner->statusTag(Setting::partnerPaymentRequired()),
            'title' => trans_choice('partner::partner.member.views', $views, ['count' => $views]).' · '.trans_choice('partner::partner.member.clicks', $clicks, ['count' => $clicks]),
            'text' => $this->period($partner),
        ];
    }

    /** Sa période d'affichage, en clair ; `null` sans dates. */
    private function period(Partner $partner): ?string
    {
        $date = fn (?Carbon $day): ?string => $day?->copy()->locale(app()->getLocale())->isoFormat('LL');
        $from = $partner->starts_at !== null && ! $partner->isPaymentStarted() ? $date($partner->starts_at) : null;
        $to = $date($partner->expires_at);

        return match (true) {
            $from !== null && $to !== null => (string) __('partner::partner.member.period.from_to', ['from' => $from, 'to' => $to]),
            $from !== null => (string) __('partner::partner.member.period.from', ['from' => $from]),
            $to !== null && $partner->isPaymentRunning() => (string) __('partner::partner.member.period.until', ['to' => $to]),
            $to !== null => (string) __('partner::partner.member.period.ended', ['to' => $to]),
            default => null,
        };
    }

    /**
     * « Dernière modification » : la date et l'heure de la modification (« 26 nov. 2026 16:31 ») ; rien sans date.
     *
     * @param  array<string, mixed>  $last
     * @return list<array{key: string, label: string, value: string}>
     */
    private function when(array $last): array
    {
        $at = is_string($last['at'] ?? null) ? DisplayTime::date($last['at'], 'll LT') : null;

        return $at === null ? [] : [['key' => 'changed_at', 'label' => (string) __('partner::partner.notify.changes.at'), 'value' => $at]];
    }

    /**
     * « Modifié par » : le nom du compte, lu à l'affichage, en lien vers sa page ; rien si le compte n'existe plus.
     *
     * @param  array<string, mixed>  $last
     * @return list<array{key: string, label: string, value: string, link: string}>
     */
    private function who(array $last): array
    {
        $author = is_int($last['by'] ?? null) ? User::query()->find($last['by']) : null;
        if (! $author instanceof User) {
            return [];
        }

        return [['key' => 'changed_by', 'label' => (string) __('partner::partner.notify.changes.by'), 'value' => (string) $author->full_name, 'link' => '/members/'.$author->getKey()]];
    }
}
