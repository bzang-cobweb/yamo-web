<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Modules\Auth\Contracts\MemberModeration;
use Modules\Auth\Models\MemberMeasure;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;
use Modules\Auth\Notifications\MemberNotice;
use Modules\Auth\Support\NotificationSettings;
use Modules\Conversation\Services\MessageService;

/**
 * Les mesures prises sur un membre et leurs fils (contrat 2026-12-21-mesures-d-un-signalement) : chacune ouvre son fil,
 * signé « Stay », avec la règle enfreinte ; l'avertissement et l'annonce désactivée y ajoutent le message de l'équipe et
 * acceptent les réponses ; la suspension et la fermeture préviennent le membre même sans ses préférences, puisqu'il ne
 * peut plus ouvrir l'app. Le motif interne de l'équipe n'est jamais montré.
 */
final class MemberMeasureService
{
    public function __construct(private readonly MessageService $messages) {}

    /** Le message prérempli de l'équipe, pour un avertissement ou une annonce désactivée. */
    public static function defaultMessage(string $kind, ?string $locale = null): string
    {
        return (string) __('auth::measure.default_message.'.$kind, [], $locale);
    }

    /** « Avertissement » : son fil, la règle enfreinte et le message de l'équipe ; une alerte selon ses préférences. */
    public function warn(MemberReport $report, string $message, ?User $by): MemberMeasure
    {
        return $this->issue($report->reported, MemberMeasure::WARNING, $report, $by, $message);
    }

    /** « Annonce désactivée » : l'annonce signalée désactivée, puis comme un avertissement, l'annonce nommée. */
    public function deactivateOffer(MemberReport $report, string $message, ?User $by): MemberMeasure
    {
        return DB::transaction(function () use ($report, $message, $by): MemberMeasure {
            app(MemberModeration::class)->deactivateReportedOffer($report, $by);

            return $this->issue($report->reported, MemberMeasure::OFFER_DEACTIVATED, $report, $by, $message);
        });
    }

    /** L'annonce réactivée par l'équipe : la fin de sa mesure dans le même fil, et une alerte selon ses préférences. */
    public function offerReactivated(int $offerId): void
    {
        MemberMeasure::query()->where('offer_id', $offerId)->where('kind', MemberMeasure::OFFER_DEACTIVATED)->whereNull('ended_at')
            ->each(fn (MemberMeasure $measure) => $this->end($measure));
    }

    /** Compte suspendu : son fil (lu à son retour) et l'alerte obligatoire, sans le motif interne. */
    public function suspended(User $member, ?MemberReport $report, ?User $by): MemberMeasure
    {
        $measure = $this->issue($member, MemberMeasure::SUSPENDED, $report, $by, alert: false);
        $locale = $member->preferredLocale();
        $member->notify(new MemberNotice(
            (string) __('auth::measure.suspended.subject', [], $locale),
            (string) __('auth::measure.suspended.alert', ['contact' => self::contact()], $locale),
            forced: true,
        ));

        return $measure;
    }

    /** Compte réactivé : la fin de sa suspension dans son fil, et une alerte selon ses préférences. */
    public function reactivated(User $member): void
    {
        MemberMeasure::query()->where('user_id', $member->getKey())->where('kind', MemberMeasure::SUSPENDED)->whereNull('ended_at')
            ->each(fn (MemberMeasure $measure) => $this->end($measure));
    }

    /** Compte fermé : la ligne « Compte fermé », au texte de l'e-mail, gardée pour une restauration. */
    public function closed(User $member, ?MemberReport $report, ?User $by): MemberMeasure
    {
        return $this->issue($member, MemberMeasure::CLOSED, $report, $by, alert: false);
    }

    /** Le texte de la fermeture, pour la ligne de son fil et l'e-mail. */
    public function closedText(User $member, ?MemberReport $report): string
    {
        return $this->issuedText(MemberMeasure::CLOSED, $report, $member->preferredLocale());
    }

    /** Compte restauré par l'équipe : la fin de sa fermeture dans son fil. */
    public function restored(User $member): void
    {
        MemberMeasure::query()->where('user_id', $member->getKey())->where('kind', MemberMeasure::CLOSED)->whereNull('ended_at')
            ->each(fn (MemberMeasure $measure) => $this->end($measure, alert: false));
    }

    /** Une réponse de l'équipe, signée « Stay », depuis la page du signalement ; une alerte selon « Messages ». */
    public function reply(MemberMeasure $measure, ?User $by, string $text): void
    {
        $member = $measure->user;
        $line = $this->messages->record($measure->conversationFor(), null, MemberMeasure::EVENT_REPLY, trim($text), ['by' => $by?->getKey()], $member === null ? [] : [$member]);
        $member?->notify(new MemberNotice($this->subject($measure, $member->preferredLocale()), (string) $line->body, NotificationSettings::MESSAGES));
    }

    /** Un message du membre à l'équipe. */
    public function write(MemberMeasure $measure, User $author, string $text): void
    {
        $team = MemberReport::team();
        $this->messages->send($measure->conversationFor(), $author, trim($text), $team === null || $team->is($author) ? [] : [$team]);
    }

    /** La mesure la plus récente prise sur ce signalement, à qui l'équipe répond depuis sa page. */
    public function forReport(MemberReport $report): ?MemberMeasure
    {
        return MemberMeasure::query()->where('report_id', $report->getKey())->latest('id')->first();
    }

    /** L'adresse où contester. */
    public static function contact(): string
    {
        return (string) config('auth.contact_email');
    }

    private function issue(?User $member, string $kind, ?MemberReport $report, ?User $by, ?string $message = null, bool $alert = true): MemberMeasure
    {
        abort_if($member === null, 404);

        return DB::transaction(function () use ($member, $kind, $report, $by, $message, $alert): MemberMeasure {
            $measure = MemberMeasure::query()->create([
                'user_id' => $member->getKey(),
                'kind' => $kind,
                'report_id' => $report?->getKey(),
                'offer_id' => $kind === MemberMeasure::OFFER_DEACTIVATED ? $report?->offer_id : null,
                'reason' => $report?->reason->value,
                'created_by' => $by?->getKey(),
            ]);
            $locale = $member->preferredLocale();
            $conversation = $measure->conversationFor();
            $this->messages->record($conversation, null, MemberMeasure::EVENT_ISSUED, $this->issuedText($kind, $report, $locale), null, [$member]);
            $message = trim((string) $message);
            if ($message !== '') {
                $this->messages->record($conversation, null, MemberMeasure::EVENT_TEAM_MESSAGE, $message, ['by' => $by?->getKey()], [$member]);
            }
            if ($alert) {
                $member->notify(new MemberNotice($this->subject($measure, $locale), (string) __('auth::measure.notify.see_messages', [], $locale)));
            }

            return $measure;
        });
    }

    private function end(MemberMeasure $measure, bool $alert = true): void
    {
        $measure->forceFill(['ended_at' => now()])->save();
        $member = $measure->user;
        $locale = $member?->preferredLocale();
        $text = (string) __('auth::measure.ended.'.$measure->kind.'.text', ['title' => (string) $measure->offerTitle()], $locale);
        $this->messages->record($measure->conversationFor(), null, MemberMeasure::EVENT_ENDED, $text, null, $member === null ? [] : [$member]);
        if ($alert && $member !== null && ! $member->trashed()) {
            $member->notify(new MemberNotice((string) __('auth::measure.ended.'.$measure->kind.'.label', [], $locale), $text));
        }
    }

    /** La première ligne : ce qui est fait, la règle enfreinte (avec un signalement), la suite. */
    private function issuedText(string $kind, ?MemberReport $report, ?string $locale): string
    {
        $reason = $report?->reason;
        $replace = [
            'reason' => $reason?->label($locale) ?? '',
            'rule' => $reason === null ? '' : (string) __('auth::measure.rules.'.$reason->value, [], $locale),
            'title' => (string) ($report?->offerTitle() ?? ''),
            'contact' => self::contact(),
        ];

        return trim((string) __('auth::measure.issued.'.$kind.($reason === null ? '_without_report' : ''), $replace, $locale));
    }

    private function subject(MemberMeasure $measure, ?string $locale): string
    {
        return (string) __('auth::measure.subjects.'.$measure->kind, ['title' => (string) $measure->offerTitle()], $locale);
    }
}
