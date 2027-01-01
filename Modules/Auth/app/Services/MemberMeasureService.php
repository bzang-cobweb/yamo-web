<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Enums\MemberReportReasonEnum;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Support\NotificationSettings;
use Modules\Conversation\Services\MessageService;

/**
 * Les mesures prises sur un membre et leurs fils (contrats 2026-12-21-mesures-d-un-signalement et
 * 2026-12-21-mesures-sans-signalement) : chacune ouvre son fil, signé « Stay », avec un message automatique qui dit la
 * règle enfreinte, qu'elle vienne d'un signalement ou de l'équipe d'elle-même ; l'avertissement et l'annonce désactivée
 * acceptent les réponses ; la suspension et la fermeture préviennent le membre même sans ses préférences, puisqu'il ne
 * peut plus ouvrir l'app. Le motif interne de l'équipe n'est jamais montré.
 */
final class MemberMeasureService
{
    public function __construct(private readonly MessageService $messages) {}

    /**
     * « Avertissement » : son fil et la règle enfreinte ; une alerte selon ses préférences. Depuis le signalement d'une
     * annonce encore là, il dit laquelle (décision 2026-12-22-mesures-pour-une-annonce).
     */
    public function warn(User $member, MemberReportReasonEnum $reason, ?User $by, ?MemberReport $report = null): MemberMeasure
    {
        return $this->issue($member, MemberMeasure::WARNING, $reason, $report, $by, offerId: $report !== null && self::offerDeactivatable($report) ? $report->offer_id : null);
    }

    /** L'annonce signalée existe encore et n'est pas déjà désactivée (module Offer). */
    public static function offerDeactivatable(MemberReport $report): bool
    {
        return $report->isAboutOffer() && app()->bound(MemberModeration::class) && app(MemberModeration::class)->canDeactivateReportedOffer($report);
    }

    /**
     * « Annonce désactivée » depuis un signalement : l'annonce signalée désactivée, puis son fil ; sans alerte (`$alert`) avec
     * une suspension, qui prévient déjà. `$cancelBookings` : ses réservations pas commencées annulées, ou gardées ; `null`, la
     * suspension s'en charge.
     */
    public function deactivateReportedOffer(MemberReport $report, ?User $by, bool $alert = true, ?bool $cancelBookings = null): MemberMeasure
    {
        return DB::transaction(function () use ($report, $by, $alert, $cancelBookings): MemberMeasure {
            app(MemberModeration::class)->deactivateReportedOffer($report, $by);
            $offerId = (int) $report->offer_id;

            return $this->issue($report->reported, MemberMeasure::OFFER_DEACTIVATED, $report->reason, $report, $by, $alert, $offerId, $this->deactivationNote($report->reported, $offerId, $cancelBookings));
        });
    }

    /** Le fil d'une annonce que l'équipe vient de désactiver d'elle-même (module Offer) ; ses réservations, gardées ou annulées. */
    public function offerDeactivated(User $owner, int $offerId, MemberReportReasonEnum $reason, ?User $by, bool $cancelBookings = false): MemberMeasure
    {
        return DB::transaction(fn (): MemberMeasure => $this->issue($owner, MemberMeasure::OFFER_DEACTIVATED, $reason, null, $by, offerId: $offerId, note: $this->deactivationNote($owner, $offerId, $cancelBookings)));
    }

    /**
     * « Annuler ses réservations », l'annonce déjà désactivée (contrat 2026-12-25-reservations-d-une-annonce-desactivee) :
     * l'annonceur l'apprend dans le fil de la désactivation.
     *
     * @return int le nombre de réservations annulées
     */
    public function cancelOfferBookings(int $offerId, ?User $by): int
    {
        return DB::transaction(function () use ($offerId, $by): int {
            $cancelled = app(MemberModeration::class)->cancelOfferBookings($offerId);
            $measure = MemberMeasure::query()->where('offer_id', $offerId)->where('kind', MemberMeasure::OFFER_DEACTIVATED)->whereNull('ended_at')->latest('id')->first();
            if ($cancelled > 0 && $measure !== null) {
                $this->reply($measure, $by, $this->cancelledText($offerId, $cancelled, $measure->user?->preferredLocale()));
            }

            return $cancelled;
        });
    }

    /** Cette annonce a-t-elle des réservations pas commencées, que l'équipe peut annuler ? */
    public static function hasCancellableBookings(?int $offerId): bool
    {
        if ($offerId === null || ! app()->bound(MemberModeration::class)) {
            return false;
        }
        ['accepted' => $accepted, 'pending' => $pending] = app(MemberModeration::class)->offerBookings($offerId);

        return $accepted + $pending > 0;
    }

    /** Ses réservations, pour l'équipe : « 2 acceptées pas commencées, 1 en attente. 1 réservation déjà commencée est gardée. » */
    public static function offerBookingsText(?int $offerId): string
    {
        if ($offerId === null || ! app()->bound(MemberModeration::class)) {
            return '';
        }
        ['accepted' => $accepted, 'pending' => $pending, 'started' => $started] = app(MemberModeration::class)->offerBookings($offerId);
        $open = implode(', ', array_filter([
            $accepted === 0 ? null : trans_choice('auth::measure.admin.bookings_accepted', $accepted, ['count' => $accepted]),
            $pending === 0 ? null : trans_choice('auth::measure.admin.bookings_pending', $pending, ['count' => $pending]),
        ]));

        return implode(' ', array_filter([
            $open === '' ? null : $open.'.',
            $started === 0 ? null : trans_choice('auth::measure.admin.bookings_started', $started, ['count' => $started]),
        ]));
    }

    /** La fin du message d'une annonce désactivée : sa place de pack, puis ses réservations, annulées ici si l'équipe l'a choisi. */
    private function deactivationNote(?User $owner, int $offerId, ?bool $cancelBookings): string
    {
        $bookings = $cancelBookings === null ? '' : $this->bookingsNote($owner?->preferredLocale(), $offerId, $cancelBookings);

        return trim($this->packNote($owner, $offerId)."\n\n".$bookings);
    }

    private function bookingsNote(?string $locale, int $offerId, bool $cancel): string
    {
        $moderation = app(MemberModeration::class);
        $cancelled = $cancel ? $moderation->cancelOfferBookings($offerId) : 0;
        if ($cancelled > 0) {
            return $this->cancelledText($offerId, $cancelled, $locale);
        }

        return array_sum($moderation->offerBookings($offerId)) === 0 ? '' : (string) __('auth::measure.offer_bookings.kept', [], $locale);
    }

    /** « Ses 3 réservations pas commencées sont annulées, et les clients prévenus. », puis ce qui continue. */
    private function cancelledText(int $offerId, int $cancelled, ?string $locale): string
    {
        $started = app(MemberModeration::class)->offerBookings($offerId)['started'];

        return implode(' ', array_filter([
            trans_choice('auth::measure.offer_bookings.cancelled', $cancelled, ['count' => $cancelled], $locale),
            $started === 0 ? null : trans_choice('auth::measure.offer_bookings.started', $started, ['count' => $started], $locale),
        ]));
    }

    /** Une annonce désactivée qui occupe encore une place dans un pack : le dire, il peut l'en retirer (décision 2026-12-22-statut-sans-effet-sur-les-packs). */
    private function packNote(?User $owner, int $offerId): string
    {
        return app(MemberModeration::class)->keepsPackPlace($offerId) ? (string) __('auth::measure.pack_kept', [], $owner?->preferredLocale()) : '';
    }

    /** L'annonce réactivée par l'équipe : la fin de sa mesure dans le même fil, et une alerte selon ses préférences. */
    public function offerReactivated(int $offerId, string $status): void
    {
        MemberMeasure::query()->where('offer_id', $offerId)->where('kind', MemberMeasure::OFFER_DEACTIVATED)->whereNull('ended_at')
            ->each(function (MemberMeasure $measure) use ($status): void {
                $locale = $measure->user?->preferredLocale();
                $this->end($measure, (string) __('auth::measure.ended.offer_deactivated.'.$status, ['title' => (string) $measure->offerTitle($locale)], $locale));
            });
    }

    /**
     * Le fil d'une annonce que l'équipe vient de supprimer (module Offer), sans règle citée ; `$note` : la mise en avant
     * perdue. Un compte suspendu le lit à son retour, sans alerte (contrat
     * 2026-12-24-annonce-supprimee-ou-restauree-par-l-equipe).
     */
    public function offerDeleted(User $owner, int $offerId, ?User $by, string $note = ''): MemberMeasure
    {
        return $this->issue($owner, MemberMeasure::OFFER_DELETED, null, null, $by, alert: ! $owner->isSuspended(), offerId: $offerId, note: $note);
    }

    /**
     * L'annonce restaurée par l'équipe, `$status` son statut : dans le fil de sa suppression, ou un nouveau quand
     * l'annonceur l'avait supprimée lui-même.
     */
    public function offerRestored(User $owner, int $offerId, string $status, ?User $by): void
    {
        $measure = MemberMeasure::query()->where('offer_id', $offerId)->where('kind', MemberMeasure::OFFER_DELETED)->whereNull('ended_at')->latest('id')->first()
            ?? MemberMeasure::query()->create(['user_id' => $owner->getKey(), 'kind' => MemberMeasure::OFFER_DELETED, 'offer_id' => $offerId, 'created_by' => $by?->getKey()]);
        $locale = $owner->preferredLocale();
        $this->end($measure, (string) __('auth::measure.ended.offer_deleted.'.$status, ['title' => (string) $measure->offerTitle($locale)], $locale), alert: ! $owner->isSuspended());
    }

    /** Restaurée sans rien dire à son annonceur (compte supprimé, ou la sienne) : son fil n'est plus ouvert pour autant. */
    public function endOfferDeleted(int $offerId): void
    {
        MemberMeasure::query()->where('offer_id', $offerId)->where('kind', MemberMeasure::OFFER_DELETED)->whereNull('ended_at')->update(['ended_at' => now()]);
    }

    /**
     * Le fil d'un avis, ou de la réponse à un avis (`$kind`), que l'équipe vient de retirer (module Offer) : `$about`, ce que l'avis évalue ; `$note`, le mot de l'équipe ;
     * `$reportId`, le signalement d'où il est retiré (son fil s'y lit), jamais dit à son auteur. Par
     * e-mail quelles que soient ses préférences ; un compte suspendu le lit à son retour, sans alerte.
     */
    public function reviewRemoved(User $author, int $bookingId, string $about, MemberReportReasonEnum $reason, ?User $by, string $note = '', string $kind = MemberMeasure::REVIEW_REMOVED, ?int $reportId = null): MemberMeasure
    {
        return DB::transaction(function () use ($author, $bookingId, $about, $reason, $by, $note, $kind, $reportId): MemberMeasure {
            // Remis puis retiré de nouveau : le même fil reprend, un seul par avis, un autre pour sa réponse.
            $measure = MemberMeasure::query()->updateOrCreate(
                ['user_id' => $author->getKey(), 'kind' => $kind, 'booking_id' => $bookingId],
                ['reason' => $reason->value, 'created_by' => $by?->getKey(), 'ended_at' => null, ...($reportId === null ? [] : ['report_id' => $reportId])],
            );
            $locale = $author->preferredLocale();
            $texts = $kind === MemberMeasure::REPLY_REMOVED ? 'reply' : 'review';
            $why = ['about' => $about, 'reason' => $reason->label($locale), 'rule' => __('auth::measure.'.$texts.'.rules.'.$reason->value, [], $locale)];
            $text = (string) __('auth::measure.'.$texts.'.removed', $why, $locale);
            if ($note !== '') {
                $text .= "\n\n".__('auth::measure.'.$texts.'.note', ['note' => $note], $locale);
            }
            $text .= "\n\n".__('auth::measure.'.$texts.'.contest', [], $locale);
            $this->messages->record($measure->conversationFor(), null, MemberMeasure::EVENT_ISSUED, $text, null, [$author]);
            if (! $author->isSuspended()) {
                $author->notify(new MemberNotice((string) __('auth::measure.'.$texts.'.subject', ['about' => $about], $locale), (string) __('auth::measure.'.$texts.'.alert', $why, $locale), alwaysMail: true));
            }

            return $measure;
        });
    }

    /** L'avis, ou sa réponse (`$kind`), remis : la fin de son fil, s'il en a un ; sans `$tell`, rien n'est dit. */
    public function reviewRestored(int $authorId, int $bookingId, string $about, bool $tell, string $kind = MemberMeasure::REVIEW_REMOVED): void
    {
        MemberMeasure::query()->where('kind', $kind)->where('user_id', $authorId)->where('booking_id', $bookingId)->whereNull('ended_at')
            ->each(function (MemberMeasure $measure) use ($about, $tell): void {
                if (! $tell) {
                    $measure->forceFill(['ended_at' => now()])->save();

                    return;
                }
                $this->end($measure, (string) __('auth::measure.ended.'.$measure->kind.'.text', ['about' => $about], $measure->user?->preferredLocale()), alert: $measure->user?->isSuspended() === false);
            });
    }

    /**
     * Compte suspendu : son fil (lu à son retour) et l'alerte obligatoire, sans le motif interne. `$note` : ce que
     * deviennent ses réservations, à la fin des deux (contrat 2026-12-22-suspension-et-packs).
     */
    public function suspended(User $member, ?MemberReport $report, ?User $by, ?MemberReportReasonEnum $reason = null, string $note = ''): MemberMeasure
    {
        $measure = $this->issue($member, MemberMeasure::SUSPENDED, $reason ?? $report?->reason, $report, $by, alert: false, note: $note);
        $locale = $member->preferredLocale();
        $member->notify(new MemberNotice(
            (string) __('auth::measure.suspended.subject', [], $locale),
            trim(__('auth::measure.suspended.alert', ['contact' => self::contact()], $locale).' '.$note),
            forced: true,
            // Assez pour les phrases sur ses réservations, à la fin.
            smsLimit: 400,
        ));

        return $measure;
    }

    /**
     * Compte réactivé : la fin de sa suspension dans son fil, et une alerte selon ses préférences ; `$packs` : combien de ses
     * packs reprennent.
     */
    public function reactivated(User $member, int $packs = 0): void
    {
        $locale = $member->preferredLocale();
        $text = $packs === 0 ? null : (string) __('auth::measure.ended.suspended.text_packs', [
            'packs' => trans_choice('auth::measure.ended.suspended.packs', $packs, [], $locale),
        ], $locale);
        MemberMeasure::query()->where('user_id', $member->getKey())->where('kind', MemberMeasure::SUSPENDED)->whereNull('ended_at')
            ->each(fn (MemberMeasure $measure) => $this->end($measure, text: $text));
    }

    /** Compte fermé : la ligne « Compte fermé », au texte de l'e-mail, gardée pour une restauration. */
    public function closed(User $member, ?MemberReport $report, ?User $by, ?MemberReportReasonEnum $reason = null): MemberMeasure
    {
        return $this->issue($member, MemberMeasure::CLOSED, $reason ?? $report?->reason, $report, $by, alert: false);
    }

    /** Le texte de la fermeture, pour la ligne de son fil et l'e-mail. */
    public function closedText(User $member, ?MemberReport $report, ?MemberReportReasonEnum $reason = null): string
    {
        return $this->issuedText(MemberMeasure::CLOSED, $reason ?? $report?->reason, $report !== null, null, $member->preferredLocale());
    }

    /** Compte restauré par l'équipe : la fin de sa fermeture dans son fil, et une alerte selon ses préférences. */
    public function restored(User $member): void
    {
        MemberMeasure::query()->where('user_id', $member->getKey())->where('kind', MemberMeasure::CLOSED)->whereNull('ended_at')
            ->each(fn (MemberMeasure $measure) => $this->end($measure, notice: (string) __('auth::measure.ended.closed.alert', [], $member->preferredLocale())));
    }

    /** Une réponse de l'équipe, signée « Stay », au back-office ; une alerte selon « Messages ». */
    public function reply(MemberMeasure $measure, ?User $by, string $text): void
    {
        $member = $measure->user;
        $line = $this->messages->record($measure->conversationFor(), null, MemberMeasure::EVENT_REPLY, trim($text), ['by' => $by?->getKey()], $member === null ? [] : [$member]);
        $member?->notify(new MemberNotice($this->subject($measure, $member->preferredLocale()), (string) $line->body, NotificationSettings::MESSAGES));
    }

    /** Un message du membre à l'équipe. */
    public function write(MemberMeasure $measure, User $author, string $text): void
    {
        $team = MemberReport::team($measure->countryId());
        $this->messages->send($measure->conversationFor(), $author, trim($text), $team === null || $team->is($author) ? [] : [$team]);
    }

    /**
     * La mesure la plus récente prise sur ce signalement, à qui l'équipe répond depuis sa page : celle qui accepte les
     * réponses d'abord (l'annonce désactivée avec un compte suspendu).
     */
    public function forReport(MemberReport $report): ?MemberMeasure
    {
        $measures = MemberMeasure::query()->where('report_id', $report->getKey())->latest('id')->get();

        return $measures->first(fn (MemberMeasure $measure): bool => $measure->acceptsMessages(MemberMeasure::TOPIC)) ?? $measures->first();
    }

    /** L'adresse où contester. */
    public static function contact(): string
    {
        return (string) config('auth.contact_email');
    }

    private function issue(?User $member, string $kind, ?MemberReportReasonEnum $reason, ?MemberReport $report, ?User $by, bool $alert = true, ?int $offerId = null, string $note = ''): MemberMeasure
    {
        abort_if($member === null, 404);

        return DB::transaction(function () use ($member, $kind, $reason, $report, $by, $alert, $offerId, $note): MemberMeasure {
            $measure = MemberMeasure::query()->create([
                'user_id' => $member->getKey(),
                'kind' => $kind,
                'report_id' => $report?->getKey(),
                'offer_id' => $offerId,
                'reason' => $reason?->value,
                'created_by' => $by?->getKey(),
            ]);
            $locale = $member->preferredLocale();
            // Pour un avis, il ne lit pas qu'il a été signalé : il devinerait par qui (contrat 2027-01-01-signaler-un-avis).
            $fromReport = $report !== null && ! $report->isAboutReview();
            $text = trim($this->issuedText($kind, $reason, $fromReport, $measure->offerTitle($locale), $locale, $report?->rulesKey() ?? 'rules')."\n\n".$note);
            $this->messages->record($measure->conversationFor(), null, MemberMeasure::EVENT_ISSUED, $text, null, [$member]);
            if ($alert) {
                $member->notify(new MemberNotice($this->subject($measure, $locale), (string) __('auth::measure.notify.see_messages', [], $locale)));
            }

            return $measure;
        });
    }

    /** `$text` : à la place de son texte habituel ; sans `$alert`, dans le fil seulement ; `$notice` : l'alerte, quand elle dit autre chose que le fil. */
    private function end(MemberMeasure $measure, ?string $text = null, bool $alert = true, ?string $notice = null): void
    {
        $measure->forceFill(['ended_at' => now()])->save();
        $member = $measure->user;
        $locale = $member?->preferredLocale();
        $text ??= (string) __('auth::measure.ended.'.$measure->kind.'.text', ['title' => (string) $measure->offerTitle($locale)], $locale);
        $this->messages->record($measure->conversationFor(), null, MemberMeasure::EVENT_ENDED, $text, null, $member === null ? [] : [$member]);
        if ($alert && $member !== null && ! $member->trashed()) {
            $member->notify(new MemberNotice((string) __('auth::measure.ended.'.$measure->kind.'.label', [], $locale), $notice ?? $text));
        }
    }

    /**
     * Le message automatique : ce qui est fait, la règle enfreinte, la suite. Trois tournures : après un signalement
     * (`<kind>`), de l'équipe d'elle-même avec une règle (`<kind>_direct`), sans règle (`<kind>_without_report`) ;
     * un avertissement sur une annonce la nomme (`warning_offer`). `$rules` : les règles citées, celles des avis pour un avis.
     */
    private function issuedText(string $kind, ?MemberReportReasonEnum $reason, bool $fromReport, ?string $offerTitle, ?string $locale, string $rules = 'rules'): string
    {
        $variant = match (true) {
            $reason === null => '_without_report',
            $kind === MemberMeasure::WARNING && $offerTitle !== null => '_offer',
            $fromReport => '',
            default => '_direct',
        };
        $replace = [
            'reason' => $reason?->label($locale) ?? '',
            'rule' => $reason === null ? '' : (string) __('auth::measure.'.$rules.'.'.$reason->value, [], $locale),
            'title' => (string) $offerTitle,
            'contact' => self::contact(),
        ];

        return trim((string) __('auth::measure.issued.'.$kind.$variant, $replace, $locale));
    }

    private function subject(MemberMeasure $measure, ?string $locale): string
    {
        // Une réponse dans le fil d'un avis retiré : ce qu'il évalue est dans le fil.
        if (in_array($measure->kind, MemberMeasure::ABOUT_REVIEW, true)) {
            return $measure->kindLabel($locale);
        }
        $title = $measure->offerTitle($locale);
        // L'annonce effacée depuis : son titre n'est plus que dans le fil.
        if ($title === null && in_array($measure->kind, [MemberMeasure::OFFER_DEACTIVATED, MemberMeasure::OFFER_DELETED], true)) {
            return $measure->kindLabel($locale);
        }
        $key = $measure->kind.($measure->kind === MemberMeasure::WARNING && $title !== null ? '_offer' : '');

        return (string) __('auth::measure.subjects.'.$key, ['title' => (string) $title], $locale);
    }
}
