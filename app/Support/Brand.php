<?php

namespace App\Support;

/**
 * Couleurs de marque. Le violet est celui du logo Stay (`public/images/logo/stay-*`),
 * pour l'action principale ; le rose d'accent et le violet profond viennent de
 * l'ancien logo et ne servent pas côté serveur. Mêmes valeurs dans l'app mobile
 * (`src/shared/theme/theme.ts`).
 */
final class Brand
{
    /** Violet du logo. */
    public const PRIMARY = '#7B5CFA';

    /** Rose d'accent (ancien logo). */
    public const ACCENT = '#FF5A7A';

    /** Violet profond (ancien logo, recouvrement des deux cercles). */
    public const DEEP = '#3E1F9E';

    /** Variantes sur fond sombre ; `PRIMARY_ON_DARK` est le violet du logo Stay « inverse ». */
    public const PRIMARY_ON_DARK = '#9C82FF';

    public const ACCENT_ON_DARK = '#FF7A93';
}
