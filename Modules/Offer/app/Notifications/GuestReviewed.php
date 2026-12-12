<?php

namespace Modules\Offer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\GuestReview;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\BookingText;

/**
 * Le membre a été noté par le propriétaire (décision 2026-12-07-noter-le-membre) : par e-mail et SMS seulement, selon
 * ses canaux, à la première note ; rien dans l'onglet des notifications (décision 2026-12-07-note-par-mail-et-sms). Tant
 * qu'il peut encore donner son avis, sans la note (décision 2026-12-12-noter-le-client-en-premier).
 */
final class GuestReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly GuestReview $rating)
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
        return (new MailMessage)
            ->subject(__('offer::guest_review.notify.subject', $this->replacements()))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body())
            // Sa référence, comme sur son reçu (décision 2026-12-12-reference-page-et-mails).
            ->lineIf(BookingText::referenceLine($this->rating->booking) !== null, (string) BookingText::referenceLine($this->rating->booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return BookingText::withSmsReference(__('offer::guest_review.notify.sms'.$this->hidden().$this->suffix(), $this->replacements()), $this->rating->booking);
    }

    private function body(): string
    {
        return __('offer::guest_review.notify.body'.$this->hidden().$this->suffix(), $this->replacements());
    }

    /**
     * `_hidden` tant que le membre peut encore donner son avis sans l'avoir fait : la note ne se dit pas, il la lira une fois
     * le sien donné (à l'aveugle, décision 2026-12-12-noter-le-client-en-premier).
     */
    private function hidden(): string
    {
        $booking = $this->rating->booking;
        $guest = $booking?->user;

        return $booking !== null && $guest instanceof User && ! app(BookingSpaceMenu::class)->readsOtherReview($booking, $guest) ? '_hidden' : '';
    }

    /** @return array<string, string> */
    private function replacements(): array
    {
        $locale = app()->getLocale();

        return [
            ...BookingText::replacements($this->rating->booking),
            // Le nom affiché de qui note (décision 2026-12-07-nom-affiche-membre), la note au dixième.
            'author' => (string) $this->rating->user?->display_name,
            'rating' => number_format($this->rating->rating, 1, $locale === 'en' ? '.' : ',', ''),
        ];
    }

    /** `_visit` pour une visite. */
    private function suffix(): string
    {
        return $this->rating->booking->type === BookingTypeEnum::VISIT ? '_visit' : '';
    }
}
