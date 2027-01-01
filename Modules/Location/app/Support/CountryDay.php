<?php

namespace Modules\Location\Support;

use Carbon\CarbonInterface;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Carbon;
use Modules\Location\Models\Country;

/**
 * « Aujourd'hui » est le jour du pays de ce dont on parle, jamais celui du serveur (contrat 2027-01-01-le-jour-du-pays). La seule règle,
 * pour un modèle chargé (`today`, `dayOf`, `midnight`) et pour une requête (`sqlToday`, `sqlMidnight`) ; les modèles y passent par
 * `App\Models\Concerns\HasLocalDay`. Un jour est une date seule, à minuit dans l'heure de l'application, comme les dates enregistrées ; un
 * instant reste dans l'heure de l'application. Sans pays ou sans fuseau : celle-ci aussi. Une instance par requête : les fuseaux sont lus
 * une fois.
 */
final class CountryDay
{
    /** @var array<int, string>|null le fuseau de chaque pays */
    private ?array $zones = null;

    /** @var array{0: int, 1: array<string, string>}|null le jour courant de chaque fuseau, calculé une fois par seconde */
    private ?array $days = null;

    /** Le jour courant du pays. */
    public function today(?int $countryId): Carbon
    {
        return self::todayIn($this->zone($countryId));
    }

    /** Le jour courant d'un fuseau, en date seule. */
    public static function todayIn(string $zone): Carbon
    {
        return Carbon::parse(Carbon::now($zone)->toDateString());
    }

    /** Le jour qu'il était dans le pays à cet instant. */
    public function dayOf(CarbonInterface $instant, ?int $countryId): Carbon
    {
        return Carbon::parse($instant->copy()->setTimezone($this->zone($countryId))->toDateString());
    }

    /** L'instant où ce jour commence dans le pays. */
    public function midnight(CarbonInterface $day, ?int $countryId): Carbon
    {
        return self::midnightIn($day, $this->zone($countryId));
    }

    /**
     * Le jour courant du pays de chaque ligne, en SQL (`'2027-01-02'`, ou un `case` quand il n'est pas le même partout) ; `$shift` le
     * décale : `fn (Carbon $today) => $today->subDays(3)`.
     *
     * @param  string  $column  la colonne du pays, jamais une saisie
     * @param  (Closure(Carbon): CarbonInterface)|null  $shift
     */
    public function sqlToday(string $column, ?Closure $shift = null): string
    {
        return $this->sql($column, $this->shifted($shift));
    }

    /**
     * L'instant où commence, dans le pays de chaque ligne, son jour courant, décalé par `$shift` : pour comparer un instant enregistré.
     *
     * @param  (Closure(Carbon): CarbonInterface)|null  $shift
     */
    public function sqlMidnight(string $column, ?Closure $shift = null): string
    {
        $application = new DateTimeZone(self::defaultZone());
        $midnights = [];
        foreach ($this->shifted($shift) as $zone => $day) {
            $midnights[$zone] = (new DateTimeImmutable($day, new DateTimeZone($zone)))->setTimezone($application)->format('Y-m-d H:i:s');
        }

        return $this->sql($column, $midnights);
    }

    /**
     * Les pays où il est `$hour` heures, et si c'est aussi le cas pour ce qui n'a pas de pays.
     *
     * @return array{0: list<int>, 1: bool}
     */
    public function atHour(int $hour): array
    {
        $isHour = fn (string $zone): bool => Carbon::now($zone)->hour === $hour;

        return [array_keys(array_filter($this->zones(), $isHour)), $isHour(self::defaultZone())];
    }

    /**
     * Une valeur par fuseau, en SQL ; celle de l'application pour le reste. Les pays de même valeur sont ensemble.
     *
     * @param  array<string, string>  $values
     */
    private function sql(string $column, array $values): string
    {
        $default = $values[self::defaultZone()];
        $groups = [];
        foreach ($this->zones() as $id => $zone) {
            if ($values[$zone] !== $default) {
                $groups[$values[$zone]][] = $id;
            }
        }
        if ($groups === []) {
            return "'{$default}'";
        }
        $cases = array_map(fn (string $of, array $ids): string => "when {$column} in (".implode(', ', $ids).") then '{$of}'", array_keys($groups), $groups);

        return '(case '.implode(' ', $cases)." else '{$default}' end)";
    }

    /**
     * Le jour courant de chaque fuseau, décalé : il n'y a jamais que trois jours à la fois, `$shift` ne sert qu'à eux.
     *
     * @param  (Closure(Carbon): CarbonInterface)|null  $shift
     * @return array<string, string>
     */
    private function shifted(?Closure $shift): array
    {
        $days = $this->days();
        if ($shift === null) {
            return $days;
        }
        $moved = [];
        foreach (array_unique($days) as $day) {
            $moved[$day] = $shift(Carbon::parse($day))->toDateString();
        }

        return array_map(fn (string $day): string => $moved[$day], $days);
    }

    /** @return array<string, string> */
    private function days(): array
    {
        $now = Carbon::now()->getTimestamp();
        if ($this->days === null || $this->days[0] !== $now) {
            $instant = new DateTimeImmutable('@'.$now);
            $days = [];
            foreach ([self::defaultZone(), ...$this->zones()] as $zone) {
                $days[$zone] ??= $instant->setTimezone(new DateTimeZone($zone))->format('Y-m-d');
            }
            $this->days = [$now, $days];
        }

        return $this->days[1];
    }

    private static function midnightIn(CarbonInterface $day, string $zone): Carbon
    {
        return Carbon::parse($day->toDateString(), $zone)->setTimezone(self::defaultZone());
    }

    private function zone(?int $countryId): string
    {
        return $countryId === null ? self::defaultZone() : ($this->zones()[$countryId] ?? self::defaultZone());
    }

    /**
     * Tous les pays ; sans fuseau, celui de l'application, pour que les tâches à une heure donnée ne les oublient pas.
     *
     * @return array<int, string>
     */
    private function zones(): array
    {
        return $this->zones ??= Country::query()->orderBy('id')->toBase()->pluck('timezone', 'id')
            ->map(fn (?string $zone): string => filled($zone) ? $zone : self::defaultZone())->all();
    }

    private static function defaultZone(): string
    {
        return (string) config('app.timezone');
    }
}
