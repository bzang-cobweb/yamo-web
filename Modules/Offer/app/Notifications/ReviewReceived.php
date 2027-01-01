<?php

namespace Modules\Offer\Notifications;

use App\Support\AppLink;
use Bza\Form\Support\DisplayTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\MemberBlock;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Offer\Models\Booking;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Models\OfferReview;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\BookingText;

/**
 * L'autre a donné son avis sur ce séjour : l'annonceur a noté le client, ou le client le logement (décisions
 * 2026-12-07-noter-le-membre et 2026-12-25-annonceur-prevenu-d-un-avis). Par e-mail et SMS seulement, selon ses canaux, au
 * premier avis ; rien dans l'app (décision 2026-12-07-note-par-mail-et-sms). Sans la note tant qu'il ne peut pas lire cet
 * avis (à l'aveugle, décision 2026-12-12-noter-le-client-en-premier).
 */
final class ReviewReceived extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(public readonly OfferReview|GuestReview $review)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        // Pas de `database` : ni carte ni pastille dans l'app.
        return $notifiable instanceof User ? $notifiable->notificationChannels() : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking();
        $state = $this->state($notifiable);

        return (new MailMessage)
            ->subject($this->message('subject'))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->message('body'.$state))
            // La page de la réservation, où son avis se donne et celui de l'autre se lit.
            ->action(__($state === '_hidden' ? 'offer::guest_review.button' : 'offer::review.view_booking'), AppLink::to(BookingSpaceMenu::link($booking)))
            // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
            ->lineIf(BookingText::referenceLine($booking) !== null, (string) BookingText::referenceLine($booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return BookingText::withSmsReference($this->message('sms'.$this->state($notifiable)), $this->booking());
    }

    private function booking(): Booking
    {
        return $this->review->booking;
    }

    /**
     * Ce qu'il peut lire de cet avis : tout ; `_hidden`, une fois le sien donné ; `_later`, après la date limite, s'il ne peut
     * pas donner le sien pour l'instant (blocage). Les mêmes règles que son bloc sur la page de la réservation.
     */
    private function state(object $reader): string
    {
        $booking = $this->booking();
        $menu = app(BookingSpaceMenu::class);
        if (! $reader instanceof User || $menu->readsOtherReview($booking, $reader)) {
            return '';
        }
        // Lu en base : dans une tâche de fond, personne n'est connecté et la mémoire des blocages peut être ancienne.
        [$guest, $host] = [(int) $booking->user_id, (int) $booking->host_id];
        if (MemberBlock::has($guest, $host) || MemberBlock::has($host, $guest)) {
            return '_later';
        }

        return $menu->reviewFormLink($booking, $reader) === null ? '_later' : '_hidden';
    }

    private function message(string $key): string
    {
        $locale = app()->getLocale();

        return (string) __(($this->review instanceof OfferReview ? 'offer::review.notify.' : 'offer::guest_review.notify.').$key, [
            ...BookingText::replacements($this->booking()),
            // Le nom affiché de qui note (décision 2026-12-07-nom-affiche-membre), la note au dixième.
            'author' => (string) $this->review->user?->display_name,
            'rating' => number_format($this->review->rating, 1, $locale === 'en' ? '.' : ',', ''),
            'date' => DisplayTime::day($this->booking()->reviewDeadline()->toDateString(), 'll', $locale),
        ]);
    }
}
