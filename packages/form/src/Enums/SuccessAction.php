<?php

namespace Bza\Form\Enums;

/**
 * What the app does once a form has been sent successfully
 * (decision 2026-11-17-formulaires-profil-generiques). The app only knows these
 * values: adding one requires a new version of the app.
 */
enum SuccessAction: string
{
    /** Back to the profile, which displays the message. */
    case PROFILE = 'profile';

    /** Message, then sign-out (account deleted). */
    case SIGN_OUT = 'sign-out';

    /**
     * Back to the previous screen (a list), which displays the message and
     * reloads (decision 2026-11-18-adresses-liste-generique).
     */
    case BACK = 'back';

    /**
     * The app stays where it is and displays the message (an action under a form: "Send a new code", decision
     * 2026-11-28-actions-sous-formulaire).
     */
    case STAY = 'stay';

    /**
     * The app displays the message and reloads the same form (same name, same parameters) to show the data as it
     * now is (decision 2026-11-28-actions-sous-formulaire).
     */
    case RELOAD = 'reload';

    /**
     * The app closes the panel that shows the list or the form, and displays the message (« Enregistrer dans une
     * liste », decision 2026-12-01-panneau-favoris-servi). Outside a panel: the message only, like `stay`.
     */
    case CLOSE = 'close';

    /**
     * The app opens, in place of the sent form (in the same panel, or the same screen), the form whose app link the
     * response returns as `next` (`/profile/subscription.confirmation?record=12`) : a served step after sending, with the
     * message on it rather than in a banner (decision 2026-12-17-etape-apres-envoi). Without a link: like `close`.
     */
    case NEXT = 'next';
}
