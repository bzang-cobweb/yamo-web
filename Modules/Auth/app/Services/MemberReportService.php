<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\MemberReport;
use Modules\Auth\Models\User;

/**
 * Faire un signalement, d'un membre, d'une annonce, d'un avis ou d'une réponse (contrat 2027-01-01-signaler-un-avis) : une seule
 * fois par chose signalée et par compte, puis son fil avec l'équipe. `$target` dit la chose (`MemberReport::targetOf…()`).
 */
final class MemberReportService
{
    public function __construct(private readonly MemberReportThreadService $threads) {}

    /**
     * @param  array<string, mixed>  $target
     * @param  array{reason: string, message: string}  $data
     * @param  string  $already  ce qui est répondu s'il l'a déjà signalée
     * @param  array<string, mixed>  $copy  ce qui est gardé de la chose signalée
     */
    public function report(User $reporter, int $reportedId, array $target, array $data, string $already, array $copy = []): MemberReport
    {
        $report = DB::transaction(function () use ($reporter, $reportedId, $target, $data, $already, $copy): MemberReport {
            // Son compte sous verrou : deux envois en même temps ne font qu'un signalement.
            User::query()->whereKey($reporter->getKey())->lockForUpdate()->first();
            if ($this->find($reporter, $target) !== null) {
                throw ValidationException::withMessages(['reason' => $already]);
            }

            return MemberReport::query()->create([
                ...$copy,
                ...$target,
                'reporter_id' => $reporter->getKey(),
                'reported_id' => $reportedId,
                'reason' => $data['reason'],
                'message' => trim($data['message']),
            ]);
        });
        $this->threads->start($report);

        return $report;
    }

    /**
     * Son signalement de cette chose, s'il l'a déjà signalée.
     *
     * @param  array<string, mixed>  $target
     */
    public function find(User $reporter, array $target): ?MemberReport
    {
        return MemberReport::query()->where('reporter_id', $reporter->getKey())->where($target)->latest('id')->first();
    }
}
