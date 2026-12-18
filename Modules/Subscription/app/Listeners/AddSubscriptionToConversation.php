<?php

namespace Modules\Subscription\Listeners;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Modules\Auth\Models\User;
use Modules\Conversation\Events\ConversationSerializing;
use Modules\Conversation\Models\Conversation;
use Modules\Notification\Support\StatusBox;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Enums\SubscriptionStatusEnum;
use Modules\Subscription\Forms\PackPaymentForm;
use Modules\Subscription\Forms\SubscriptionExtendForm;
use Modules\Subscription\Forms\SubscriptionMessageForm;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Support\ExtendAction;

/**
 * Sur la page d'une notification d'abonnement :
 * - en tête, centré et sans bordure comme celui d'une demande (décision 2026-12-04-encadre-abonnement), l'encadré de son
 *   abonnement, en note centrée sans cadre (décision 2026-12-04-encadre-note-centree) : son statut réel en pastille, seul
 *   (décision 2026-12-04-encadre-statut-seul) ;
 * - en bas, « Écrire » à l'équipe, plus « Voir » (décision 2026-12-04-messages-abonnement) ;
 * - « Paiement » (décision 2026-12-09-info-paiement) : les lignes « Valable jusqu'au » (validé), « Abonnement », « Référence » (décision
 *   2026-12-04-info-reference-abonnement) ;
 * - « Info » garde un texte sous l'en-tête de l'offre ou du partenaire (décision 2026-12-04-info-texte-abonnement) :
 *   toujours les indications de paiement de son pays (Orange Money, MTN MoMo…), à la place du message (décision
 *   2026-12-05-info-abonnement-indications-paiement).
 */
final class AddSubscriptionToConversation
{
    public function handle(ConversationSerializing $event): void
    {
        if ($event->conversation->topic !== Conversation::TOPIC_SUBSCRIPTION) {
            return;
        }
        $event->data['info_text'] = true;
        // « Paiement » au lieu de « Info », le titre de son panneau compris (décision 2026-12-09-info-paiement).
        $event->data['menu'] = array_map(
            fn (array $entry): array => ($entry['key'] ?? null) === 'info' ? [...$entry, 'label' => (string) __('subscription::subscription.info.menu')] : $entry,
            (array) ($event->data['menu'] ?? []),
        );

        $subscription = UserSubscription::query()->find($event->context['subscription_id'] ?? 0);
        if ($subscription === null) {
            return;
        }
        // Dans « Info », sous le texte, dans cet ordre (décision 2026-12-04-info-reference-abonnement) : « Valable
        // jusqu'au » (validé) ou, en attente ou refusé, la fin d'affichage actuelle, sous le même libellé, « Abonnement » (durée et
        // prix), « Référence ».
        $locale = app()->getLocale();
        $amount = $subscription->amount > 0 ? $subscription->formattedAmount($locale) : (string) __('subscription::subscription.free', [], $locale);
        $lines = [];
        // « Valable jusqu'au » seulement validé, la fin de l'abonnement ; en attente ou refusé, pas de date : celle de
        // l'affichage actuel prêtait à confusion (décision 2026-12-05-info-abonnement-sans-date-en-attente).
        if ($subscription->status === SubscriptionStatusEnum::VALIDATED && $subscription->expires_at !== null) {
            $lines[] = ['key' => 'valid_until', 'label' => (string) __('subscription::subscription.info.valid_until'), 'value' => $subscription->expires_at->copy()->locale($locale)->isoFormat('ll')];
        }
        // Un pack : « Pack : 10 offres · 2 000 FCFA / mois » (« ligne abonnement devient: pack: x offres . xxx / mois »).
        // Le pack d'un partenaire : « Abonnement : 1 mois · 2 000 FCFA », comme un abonnement (décision
        // 2026-12-17-paiement-partenaire-abonnement).
        $lines[] = $subscription->target() instanceof SubscriptionPack && $subscription->target()->owner() === null
            ? ['key' => 'subscription', 'label' => (string) __('subscription::subscription.pack.page_title', [], $locale), 'value' => $subscription->target()->infoLine($subscription, $locale)]
            : ['key' => 'subscription', 'label' => (string) __('subscription::subscription.label'), 'value' => trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale).' · '.$amount];
        $lines[] = ['key' => 'reference', 'label' => (string) __('subscription::subscription.fields.reference'), 'value' => $subscription->reference];
        // Après les lignes déjà posées par le module de la cible (« Offre » en tête, décision 2026-12-06-info-lien-offre-partout).
        $event->data['info_lines'] = [...(array) ($event->data['info_lines'] ?? []), ...$lines];
        // Le texte de « Info » : toujours les indications de paiement du pays de l'offre ou du partenaire, à la place du
        // message de la notification (décision 2026-12-05-info-abonnement-indications-paiement) ; sans indications, le
        // message reste.
        $target = $subscription->target();
        // « Paiement » ouvre le même panneau que sur la page du pack, ou du partenaire, pour qui le gère (décision
        // 2026-12-18-fil-paiement-comme-la-page).
        if ($target instanceof SubscriptionPack && $event->reader instanceof User && Gate::forUser($event->reader)->allows('manage', $target)) {
            $event->data['menu'] = array_map(
                fn (array $entry): array => ($entry['key'] ?? null) === 'info' ? [...$entry, 'link' => '/profile/'.PackPaymentForm::name().'?record='.$target->getKey()] : $entry,
                (array) ($event->data['menu'] ?? []),
            );
        }
        $countryId = $target instanceof Model && $target->getAttribute('country_id') !== null ? (int) $target->getAttribute('country_id') : null;
        $instructions = Setting::paymentInstructions($locale, $countryId);
        if ($instructions !== null && trim($instructions) !== '') {
            $event->data['summary'] = $instructions;
            $event->data['text_links'] = [];
        }
        // Sous le titre de la barre, le type et la durée : « Abonnement · 3 mois » (décision 2026-12-04-type-sous-le-titre) ;
        // un pack, « Pack 5 offres · 1 mois » (`subscriptionKindLine`).
        $months = (string) trans_choice('subscription::subscription.months', $subscription->months, ['count' => $subscription->months], $locale);
        $event->data['type_label'] = $target instanceof SubscriptionPack
            ? $target->subscriptionKindLine($subscription, $locale)
            : trim(((string) ($event->data['type_label'] ?? __('subscription::subscription.label'))).' · '.$months);
        // En bas, « Écrire » à l'équipe à la place de « Voir », pour qui le gère (décision 2026-12-04-messages-abonnement).
        $reader = $event->reader;
        if ($reader instanceof User && Gate::forUser($reader)->allows('message', $subscription)) {
            $event->data['link'] = SubscriptionMessageForm::link($subscription);
            $event->data['link_label'] = (string) __('subscription::subscription.message.write');
        } else {
            $event->data['link'] = null;
        }
        // Le statut en tête, comme toute notification (décision 2026-12-05-statut-notification-partout) : validé, la
        // pastille d'affichage de sa carte (« Affiché jusqu'au … ») ; en attente ou refusé, le statut de l'abonnement
        // (décision 2026-12-05-fil-abonnement-statut-carte).
        $tag = $subscription->status === SubscriptionStatusEnum::VALIDATED && $target instanceof Subscribable
            ? $target->subscriptionDisplayTag($locale)
            : ['label' => $subscription->status->label(), 'tone' => $subscription->status->tone()];
        $event->data['boxes'] = StatusBox::prepend($tag, $event->data['boxes'] ?? []);
        // Le même statut dans « Info » qu'en tête (décision 2026-12-05-info-abonnement-meme-statut).
        $event->data['tag'] = $tag;

        // « Prolonger » dans le menu ⋮, quand il est proposé à ce compte (les mêmes conditions que partout,
        // `ExtendAction::record`) : l'écran des formules, dans un panneau (décision 2026-12-05-fil-abonnement-prolonger).
        $record = $reader instanceof User && $target instanceof Subscribable && $target instanceof Model
            ? ExtendAction::record($target, Gate::forUser($reader)->allows('extend', $target))
            : null;
        if ($record !== null) {
            $event->data['menu'] = [
                ...($event->data['menu'] ?? []),
                ['key' => 'extend', 'label' => (string) __('subscription::subscription.extend'), 'link' => '/profile/'.SubscriptionExtendForm::name().'?record='.$record, 'record' => null, 'empty' => null],
            ];
        }
    }
}
