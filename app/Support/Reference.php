<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Str;

/**
 * La référence lisible d'une réservation ou d'un abonnement (décision 2026-12-12-references) : « STAY-CMBK-7K3F9Q » — la
 * marque, puis le code du pays et le type accolés (`BK` une réservation ; `OFSB`, `PASB` l'abonnement d'une offre, d'un
 * partenaire), puis six caractères tirés au hasard parmi ceux qui ne se confondent pas (ni 0/O, ni 1/I/L). Elle ne dit
 * rien du nombre de réservations et ne se devine pas.
 */
final class Reference
{
    public const BRAND = 'STAY';

    public const BOOKING = 'BK';

    public const SUBSCRIPTION = 'SB';

    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const LENGTH = 6;

    /**
     * Une référence libre : `$taken` dit si une référence est déjà prise ; on en tire une autre tant que c'est le cas.
     *
     * @param  string|null  $country  le code du pays (« CM ») ; sans pays, le type seul
     * @param  Closure(string): bool  $taken
     */
    public static function make(?string $country, string $kind, Closure $taken): string
    {
        $prefix = self::BRAND.'-'.Str::upper((string) $country).$kind.'-';
        do {
            $code = '';
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $reference = $prefix.$code;
        } while ($taken($reference));

        return $reference;
    }
}
