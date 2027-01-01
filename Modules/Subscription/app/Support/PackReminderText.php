<?php

namespace Modules\Subscription\Support;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscription\Contracts\OwnsPack;
use Modules\Subscription\Contracts\Subscribable;
use Modules\Subscription\Models\SubscriptionPack;
use Modules\Subscription\Models\UserSubscription;
use Modules\Subscription\Notifications\PackReminder;

/**
 * Le texte d'un rappel de pack (contrat 2026-12-22-rappels-de-fin-de-pack) : ce qui se termine et quand, ce qui n'est plus
 * affiché ou mis en avant, puis comment prolonger, ou le paiement attendu.
 */
final class PackReminderText
{
    private const KEY = 'subscription::subscription.reminder.';

    /** « Bientôt terminé », « Se termine aujourd'hui », « Paiement en attente ». */
    public static function title(string $event, ?string $locale = null): string
    {
        return (string) __(self::KEY.$event.'.title', [], $locale);
    }

    /** `$manages` : il peut le prolonger ; un simple membre d'un partenaire, non. */
    public static function body(SubscriptionPack $pack, string $event, string $locale, bool $manages = true): string
    {
        $pending = $pack->pendingSubscription();
        if ($event === PackReminder::PAYMENT) {
            return $pending === null ? '' : (string) __(self::KEY.'payment.'.($pack->isPromotion() ? 'body_promotion' : 'body'), ['title' => self::name($pack, $locale), 'kind' => $pack->kindLabel($locale), ...self::payment($pending, $locale)], $locale);
        }
        $kind = self::kind($pack);
        $key = self::KEY.$event.'.';

        return implode(' ', array_filter([
            (string) __($key.$kind, [
                'title' => self::name($pack, $locale),
                // Laquelle : une annonce peut en avoir deux (« À la une », « En vedette dans la région »).
                'kind' => $pack->kindLabel($locale),
                'date' => (string) $pack->expires_at?->copy()->locale($locale)->isoFormat('LL'),
            ], $locale),
            // Le dernier jour, il court encore : ce qui va changer, comme avant la fin.
            self::effect($pack, $event === PackReminder::LAST_DAY ? self::KEY.PackReminder::ENDING.'.' : $key, $locale),
            match (true) {
                $pending !== null => (string) __(self::KEY.'renewal', self::payment($pending, $locale), $locale),
                $manages && self::canExtend($pack) => (string) __(self::KEY.($pack->isPromotion() ? 'extend_promotion' : 'extend'), [], $locale),
                default => null,
            },
        ]));
    }

    /** Ce dont parle un message : une mise en avant, l'abonnement d'un partenaire, ou un pack d'annonces. */
    public static function kind(SubscriptionPack $pack): string
    {
        return match (true) {
            $pack->isPromotion() => 'promotion',
            $pack->owner() !== null => 'partner',
            default => 'pack',
        };
    }

    /** Le titre de l'annonce ou du partenaire mis en avant, sinon le nom du pack. */
    public static function name(SubscriptionPack $pack, string $locale): string
    {
        $promoted = $pack->promotedTarget();

        return $promoted instanceof Subscribable ? $promoted->subscriptionTitle($locale) : $pack->displayLabel($locale);
    }

    /** @return array{amount: string, reference: string} */
    private static function payment(UserSubscription $pending, string $locale): array
    {
        return ['amount' => $pending->formattedAmount($locale), 'reference' => $pending->reference];
    }

    /** Ce que la fin change ; un pack vide, ou une mise en avant que plus rien n'affiche après elle : rien à dire. */
    private static function effect(SubscriptionPack $pack, string $key, string $locale): ?string
    {
        if ($pack->isPromotion()) {
            $promoted = $pack->promotedTarget();

            return $promoted !== null && self::staysDisplayed($pack, $promoted)
                ? (string) __($key.'effect_kept.'.$pack->type, [], $locale)
                : null;
        }
        if ($pack->owner() !== null) {
            return (string) __($key.'effect_partner', [], $locale);
        }
        $displayed = $pack->members()->get()->filter(fn (Model $member): bool => $member instanceof Subscribable && $member->isPublishedForDisplay())->count();

        return $displayed === 0 ? null : trans_choice($key.'effect_offers', $displayed, ['count' => $displayed], $locale);
    }

    /** Publié, et son pack d'affichage court encore après la fin de la mise en avant. */
    private static function staysDisplayed(SubscriptionPack $pack, Model $promoted): bool
    {
        $displayedUntil = $promoted->getAttribute('expires_at');

        return $promoted instanceof Subscribable && $promoted->isPublishedForDisplay()
            && $displayedUntil !== null && $displayedUntil->gte($pack->localToday()) && $displayedUntil->gt($pack->expires_at);
    }

    /** « Prolonger » lui est proposé dans l'app, avec une formule à prendre (`ExtendAction::record`). */
    private static function canExtend(SubscriptionPack $pack): bool
    {
        if (! $pack->isPromotion()) {
            return ExtendAction::record($pack, $pack->canExtendDisplay()) !== null;
        }
        $promoted = $pack->promotedTarget();
        if (! $promoted instanceof Subscribable || ! $promoted->isPublishedForDisplay()) {
            return false;
        }
        // Un partenaire n'est mis en vedette qu'affiché (`PartnerPolicy::promote`).
        $allowed = ! $promoted instanceof OwnsPack || $promoted->getAttribute('expires_at')?->gte($pack->localToday()) === true;

        return ExtendAction::record($promoted, $allowed, $pack->type) !== null;
    }
}
