<?php

namespace Modules\Offer\Notifications;

use App\Support\AppLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Concerns\RetriesDelivery;
use Modules\Offer\Models\OfferReviewReply;
use Modules\Offer\Support\BookingSpaceMenu;
use Modules\Offer\Support\BookingText;

/**
 * L'annonceur a répondu à l'avis du client (contrat 2026-12-29-repondre-publiquement-a-un-avis) : une seule fois, par e-mail
 * seulement, selon ses réglages ; pas de SMS, rien n'est attendu de lui.
 */
final class ReviewReplied extends Notification implements ShouldQueue
{
    use Queueable;
    use RetriesDelivery;

    public function __construct(public readonly OfferReviewReply $reply)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? array_values(array_intersect(['mail'], $notifiable->notificationChannels())) : [];
    }

    /** Supprimée ou retirée entre-temps, ou son avis plus public : rien à lire. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $reply = OfferReviewReply::query()->find($this->reply->getKey());

        return $reply?->review !== null && ! $reply->review->isRemoved() && $reply->review->isRevealed();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->reply->review->booking;
        $replace = [...BookingText::replacements($booking), 'author' => (string) $this->reply->user?->display_name];

        return (new MailMessage)
            ->subject((string) __('offer::review.reply.notify.subject', $replace))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line((string) __('offer::review.reply.notify.body', $replace))
            // La page de la réservation, où « Votre avis » la montre.
            ->action(__('offer::review.view_booking'), AppLink::to(BookingSpaceMenu::link($booking)))
            ->lineIf(BookingText::referenceLine($booking) !== null, (string) BookingText::referenceLine($booking))
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }
}
