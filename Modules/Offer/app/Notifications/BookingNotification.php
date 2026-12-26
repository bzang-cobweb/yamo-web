<?php

namespace Modules\Offer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Offer\Enums\BookingStatusEnum;
use Modules\Offer\Enums\BookingStepEnum;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\Booking;
use Modules\Offer\Support\BookingText;

/**
 * Une étape d'une demande, notifiée à l'autre partie (décision
 * 2026-11-19-notifications-reservations). Une classe par action (décision
 * 2026-11-22-notification-par-action) : `BookingRequestReceived`, `…Updated`, `…Accepted`,
 * `…Refused`, `…Cancelled`. L'étape elle-même est une ligne de la conversation de la demande ; l'alerte est mise en
 * file, envoyée après l'enregistrement sur les canaux que le destinataire peut recevoir
 * (`User::notificationChannels()`), dans sa langue (`HasLocalePreference`) ; plus d'onglet « Notifications » (décision
 * 2026-12-09-contrat-sans-notifications).
 * Les textes sont dans `offer::booking.notify.<clé>` (fr, en, de).
 *
 * Une seule notification par action, à l'autre partie (décision 2026-11-24-notifications-fil-de-groupe) ; celle qui
 * agit en est l'auteur (`user_id`) et la retrouve dans son fil, rédigée pour elle à l'affichage (`toArray()` pour
 * elle : `isOwn()`, son texte « Vous avez accepté la demande de … »). Qui agit se lit dans l'étape : le membre pour
 * une demande, une modification ou une annulation, le propriétaire pour une réponse.
 */
abstract class BookingNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    /** Le motif d'une annulation dans un SMS, en caractères. */
    private const SMS_NOTE_LIMIT = 100;

    /** Le statut à l'envoi : la demande, rechargée quand la file traite la notification, a pu changer depuis. */
    public readonly BookingStatusEnum $status;

    /** L'étape, donnée par la classe. */
    public readonly BookingStepEnum $step;

    /** L'étape notifiée par la classe. */
    abstract public static function step(): BookingStepEnum;

    /** La notification de l'étape `$step`, de sa classe. */
    public static function for(Booking $booking, BookingStepEnum $step, bool $edited = false): self
    {
        $class = $step->notification();

        return new $class($booking, $edited);
    }

    /**
     * Le type d'une notification, sur sa carte (« Nouvelle demande de séjour », « Demande de visite acceptée »), dans la
     * langue courante ; la copie de sa propre demande : « Demande de séjour envoyée » (décisions
     * 2026-11-22-types-sans-logement et 2026-11-26-titres-type-de-demande). Sans type connu : « Demande acceptée ».
     */
    public static function title(BookingStepEnum $step, bool $own, ?BookingTypeEnum $type = null): string
    {
        // Sur la carte, la demande seule : « Demande de séjour », « Demande de visite » ; la pastille dit son statut, le
        // fil ses étapes (décision 2026-12-04-carte-type-abonnement).
        return __('offer::booking.notify.card_title.'.($type === null ? 'any' : $type->value));
    }

    /** L'étape dans le suivi d'une demande (« Demande de séjour acceptée »), dans la langue courante. */
    public static function stepLabel(BookingStepEnum $step, ?BookingTypeEnum $type = null): string
    {
        return __('offer::booking.history.'.$step->value, ['request' => self::requestLabel($type)]);
    }

    /**
     * « demande de séjour », « demande de visite » ; sans type connu, « demande » (décision 2026-11-26-titres-type-de-demande) :
     * le `:request` des titres et des messages d'une demande.
     */
    public static function requestLabel(?BookingTypeEnum $type): string
    {
        return __('offer::booking.notify.request_lower.'.($type === null ? 'any' : $type->value));
    }

    /**
     * `$edited` : une demande modifiée dont le message diffère du précédent (décision 2026-11-21-etape-modifiee-date) ;
     */
    final public function __construct(public readonly Booking $booking, public readonly bool $edited = false)
    {
        $this->step = static::step();
        $this->status = $booking->status;

        // La connexion de file n'attend pas la fin des transactions : la notification, si.
        $this->afterCommit();
    }

    /** La clé des textes : `requested`, `accepted`, `refused`, `cancelled`, `cancelled_by_host`. */
    private function key(): string
    {
        // Le séjour n'a pas eu lieu : `guest_absent`, `no_access` (contrat 2026-12-25-sejour-qui-n-a-pas-eu-lieu).
        if ($this->isNoStay()) {
            return $this->booking->cancellation_reason->textKeyFor($this->booking->type);
        }

        return $this->isCancelledByHost() ? 'cancelled_by_host' : $this->step->textKey();
    }

    /** Annulée par l'annonceur : le client est prévenu, et non l'inverse (contrat 2026-12-25-annulation-tardive). */
    private function isCancelledByHost(): bool
    {
        return $this->step === BookingStepEnum::CANCELLED && $this->booking->cancellation_reason?->byHost() === true;
    }

    private function isNoStay(): bool
    {
        return $this->step === BookingStepEnum::CANCELLED && $this->booking->cancellation_reason?->isNoStay() === true;
    }

    /** Pour qui est l'étape : `received`, l'annonceur ; `mine`, le client. */
    private function stepSection(): string
    {
        return $this->isCancelledByHost() ? 'mine' : $this->step->section();
    }

    /** « Annulation tardive » mène l'objet, le texte et le SMS ; vide sinon. */
    private function late(string $form): string
    {
        return $this->step === BookingStepEnum::CANCELLED && $this->booking->cancelled_late ? __('offer::booking.notify.late.'.$form).' ' : '';
    }

    /** Le lecteur est-il celui qui agit ? Sa propre action, rédigée pour lui (décision 2026-11-24-notifications-fil-de-groupe). */
    public function isOwn(object $notifiable): bool
    {
        return $notifiable instanceof User && (string) $notifiable->getKey() === (string) $this->actor()->getKey();
    }

    /**
     * La liste où retrouver la demande : `mine` (le membre) ou `received` (le propriétaire, aussi pour sa
     * propre réponse). La copie de sa demande ou de son annulation, gardée par le membre : `mine`
     * (décision 2026-11-21-reservation-comme-notification).
     */
    private function section(object $notifiable): string
    {
        if ($this->isOwn($notifiable)) {
            return $this->stepSection() === 'received' ? 'mine' : 'received';
        }

        return $this->stepSection();
    }

    /** Le texte : celui de la notification, ou celui de sa propre action (`<clé>.own`). */
    private function body(object $notifiable): string
    {
        return __("offer::booking.notify.{$this->key()}.".($this->isOwn($notifiable) ? 'own' : 'body'), $this->replacements());
    }

    /** Le message à joindre : celui du membre pour une demande, le motif d'un refus ou d'une annulation. */
    private function note(): ?string
    {
        return match ($this->step) {
            BookingStepEnum::RECEIVED, BookingStepEnum::UPDATED => $this->booking->message,
            BookingStepEnum::REFUSED => $this->booking->refusal_message,
            // Le message d'une acceptation (décision 2026-11-22-accepter-avec-message).
            BookingStepEnum::ACCEPTED => $this->booking->acceptance_message,
            // Le message joint à une annulation (décision 2026-11-21-annuler-depuis-le-detail).
            BookingStepEnum::CANCELLED => $this->booking->cancel_message,
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return [];
        }

        // Plus d'onglet « Notifications » : l'étape est dans la conversation de la demande (décision
        // 2026-12-09-contrat-sans-notifications) ; l'alerte part par ses canaux.
        return $notifiable->notificationChannels();
    }

    /**
     * Qui agit, selon l'étape : le membre pour une demande, une modification ou une annulation, le propriétaire pour une
     * réponse.
     */
    private function actor(): User
    {
        return $this->stepSection() === 'received' ? $this->booking->user : $this->booking->host;
    }

    /**
     * Les passages liés du texte (décision 2026-11-19-page-membre) : le nom du membre
     * mène à sa page (une nouvelle demande, une annulation), le nom de l'offre à
     * l'annonce. Chacun seulement s'il figure dans le texte.
     *
     * @return list<array{text: string, link: string}>
     */
    private function textLinks(object $notifiable): array
    {
        $replace = $this->replacements();
        $body = $this->body($notifiable);
        $candidates = [
            ['text' => $replace['guest'], 'link' => '/members/'.$this->booking->user_id],
            ['text' => $replace['offer'], 'link' => '/offers/'.$this->booking->offer_id],
        ];

        return array_values(array_filter($candidates, fn (array $link): bool => $link['text'] !== '' && str_contains($body, $link['text'])));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $replace = $this->replacements();
        $note = $this->note();

        return (new MailMessage)
            ->subject($this->late('subject').__("offer::booking.notify.{$this->key()}.subject", $replace))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line(__("offer::booking.notify.{$this->key()}.body", $replace))
            ->lineIf($note !== null, __('offer::booking.notify.message', ['message' => (string) $note]))
            // Acceptée : « Ne versez rien avant d'être sur place. » (contrat 2026-12-22-suspension-et-reservations).
            ->lineIf($this->step === BookingStepEnum::ACCEPTED, (string) __('offer::booking.payment.guest'))
            ->line(__('offer::booking.notify.open_app', ['section' => __('offer::booking.list.'.$this->section($notifiable))]))
            // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
            ->lineIf(BookingText::referenceLine($this->booking) !== null, (string) BookingText::referenceLine($this->booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        $text = __("offer::booking.notify.{$this->key()}.sms", $this->replacements()).($this->step === BookingStepEnum::ACCEPTED ? ' '.__('offer::booking.payment.guest') : '');

        // Le motif de l'annonceur, court : la suite est dans le fil (contrat 2026-12-25-annulation-tardive).
        if (($this->isCancelledByHost() || $this->isNoStay()) && $this->note() !== null) {
            $text .= ' '.__('offer::booking.notify.message', ['message' => Str::limit((string) $this->note(), self::SMS_NOTE_LIMIT)]);
        }

        return BookingText::withSmsReference($text, $this->booking);
    }

    /**
     * Les remplacements des textes, dans la langue courante (celle du destinataire).
     *
     * @return array<string, string>
     */
    private function replacements(): array
    {
        return [...BookingText::replacements($this->booking), 'late' => $this->late('text'), 'deadline' => $this->booking->reviewDeadline()->locale(app()->getLocale())->isoFormat('ll')];
    }
}
