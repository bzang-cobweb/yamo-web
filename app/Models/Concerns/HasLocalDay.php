<?php

namespace App\Models\Concerns;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Location\Support\CountryDay;

/**
 * Ce qui a un pays (`country_id`) suit le jour de ce pays : « aujourd'hui » s'y lit ici, jamais par `today()`, qui est le jour du serveur
 * (contrat 2027-01-01-le-jour-du-pays).
 *
 * @property int|null $country_id
 */
trait HasLocalDay
{
    /** « Aujourd'hui » dans son pays, en date seule. */
    public function localToday(): Carbon
    {
        return app(CountryDay::class)->today($this->localDayCountry());
    }

    /** Le jour qu'il était dans son pays à cet instant. */
    public function localDayOf(CarbonInterface $instant): Carbon
    {
        return app(CountryDay::class)->dayOf($instant, $this->localDayCountry());
    }

    /** L'instant où ce jour commence dans son pays. */
    public function localMidnight(CarbonInterface $day): Carbon
    {
        return app(CountryDay::class)->midnight($day, $this->localDayCountry());
    }

    /**
     * « Aujourd'hui » dans le pays de chaque ligne, en SQL, décalé par `$shift`.
     *
     * @param  (Closure(Carbon): CarbonInterface)|null  $shift
     */
    public static function localTodaySql(?Closure $shift = null): string
    {
        return app(CountryDay::class)->sqlToday((new static)->qualifyColumn('country_id'), $shift);
    }

    /**
     * L'instant où commence ce jour dans le pays de chaque ligne, en SQL.
     *
     * @param  (Closure(Carbon): CarbonInterface)|null  $shift
     */
    public static function localMidnightSql(?Closure $shift = null): string
    {
        return app(CountryDay::class)->sqlMidnight((new static)->qualifyColumn('country_id'), $shift);
    }

    /**
     * Ceux dont le pays est à `$hour` heures : une tâche passe chaque heure et ne traite que ceux-là ; `null`, tous.
     *
     * @param  Builder<static>  $query
     */
    public function scopeAtLocalHour(Builder $query, ?int $hour): void
    {
        if ($hour === null) {
            return;
        }
        [$countries, $without] = app(CountryDay::class)->atHour($hour);
        $column = $query->qualifyColumn('country_id');
        $query->where(fn (Builder $at) => $at->whereIn($column, $countries)->when($without, fn (Builder $none) => $none->orWhereNull($column)));
    }

    private function localDayCountry(): ?int
    {
        $country = $this->getAttribute('country_id');

        return $country === null ? null : (int) $country;
    }
}
