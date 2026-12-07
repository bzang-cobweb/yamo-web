<?php

namespace Modules\Offer\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\Auth\Models\User;
use Modules\Notification\Contracts\HasNotificationUser;
use Modules\Offer\Enums\BookingTypeEnum;
use Modules\Offer\Models\MemberRating;
use Modules\Offer\Support\BookingText;

/**
 * Le membre a été noté par le propriétaire (décision 2026-12-07-noter-le-membre) : dans l'onglet, et par e-mail et SMS
 * selon ses canaux, à la première note seulement. Elle ouvre sa propre page, où se lit sa note de voyageur.
 */
final class MemberRated extends Notification implements HasNotificationUser, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly MemberRating $rating)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof User ? ['database', ...$notifiable->notificationChannels()] : [];
    }

    /** Qui agit : le propriétaire qui a noté. */
    public function notificationUserId(object $notifiable): ?int
    {
        return (int) $this->rating->author_id;
    }

    /**
     * @return array{title: string, body: string, offer_id: int, link: string, link_label: string, text_links: list<array{text: string, link: string}>, links: list<array{label: string, link: string}>}
     */
    public function toArray(object $notifiable): array
    {
        $body = $this->body();
        $booking = $this->rating->booking;

        return [
            'title' => __('offer::member_rating.notify.title'),
            'body' => $body,
            'offer_id' => (int) $booking->offer_id,
            'link' => '/members/'.$this->rating->user_id,
            'link_label' => __('offer::member_rating.notify.link'),
            'text_links' => BookingText::offerLink($booking, $body),
            'links' => [],
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('offer::member_rating.notify.subject', $this->replacements()))
            ->greeting(__('offer::booking.notify.greeting', ['name' => $notifiable instanceof User ? $notifiable->first_name : '']))
            ->line($this->body())
            ->salutation(__('offer::booking.notify.salutation', ['app' => (string) config('app.name')]));
    }

    public function toSms(object $notifiable): string
    {
        return __('offer::member_rating.notify.sms'.$this->suffix(), $this->replacements());
    }

    private function body(): string
    {
        return __('offer::member_rating.notify.body'.$this->suffix(), $this->replacements());
    }

    /** @return array<string, string> */
    private function replacements(): array
    {
        $locale = app()->getLocale();

        return [
            ...BookingText::replacements($this->rating->booking),
            // Le nom affiché de qui note (décision 2026-12-07-nom-affiche-membre), la note au dixième.
            'author' => (string) $this->rating->author?->display_name,
            'rating' => number_format($this->rating->rating, 1, $locale === 'en' ? '.' : ',', ''),
        ];
    }

    /** `_visit` pour une visite. */
    private function suffix(): string
    {
        return $this->rating->booking->type === BookingTypeEnum::VISIT ? '_visit' : '';
    }
}
