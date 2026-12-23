<?php

namespace Tests\Feature;

use App\Filament\Resources\SettingResource\Pages\EditSettings;
use App\Models\Setting;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use Modules\Auth\Enums\PermissionEnum;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Feature\Filament\AuthFilamentTestCase;
use Modules\Location\Models\Country;

/**
 * Présentation de l'application : réglée dans le back-office (page Application),
 * servie par `GET /api/v1/app` et affichée par la page d'accueil web.
 */
class ApplicationTest extends AuthFilamentTestCase
{
    public function test_api_returns_the_name_and_no_description_by_default(): void
    {
        $this->getJson('/api/v1/app')
            ->assertOk()
            ->assertExactJson(['data' => ['name' => config('app.name'), 'description' => null, 'channels' => ['email' => true, 'phone' => true]]]);
    }

    public function test_api_returns_the_description_in_the_requested_language(): void
    {
        Setting::current()->update(['description' => ['fr' => 'Bienvenue', 'en' => 'Welcome']]);

        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/app')->assertJsonPath('data.description', 'Bienvenue');
        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/app')->assertJsonPath('data.description', 'Welcome');
    }

    public function test_home_page_shows_the_logo_files_and_the_description(): void
    {
        Setting::current()->update(['description' => ['fr' => 'Une app pour se retrouver', 'en' => 'An app to meet']]);

        $this->withHeader('Accept-Language', 'fr')->get('/')
            ->assertOk()
            ->assertSee('images/logo/stay-mot-couleur.svg')
            ->assertSee('images/logo/stay-mot-inverse.svg')
            ->assertSee('alt="'.e(config('app.name')).'"', false)
            ->assertSee('Une app pour se retrouver');
    }

    public function test_settings_page_has_no_logo_field(): void
    {
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);

        Livewire::test(EditSettings::class)->assertFormFieldDoesNotExist('logo');
    }

    public function test_home_page_offers_every_language_in_a_dropdown_above_the_logo(): void
    {
        $this->withHeader('Accept-Language', 'fr')->get('/')
            ->assertOk()
            ->assertSee('action="'.route('locale.switch').'"', false)
            ->assertSee('<option value="fr" lang="fr" selected>Français</option>', false)
            ->assertSee('<option value="en" lang="en" >English</option>', false)
            ->assertSeeInOrder(['<select', 'home__logo'], false);
    }

    public function test_home_page_has_no_language_dropdown_with_a_single_language(): void
    {
        config(['app.supported_locales' => ['fr']]);

        $this->get('/')->assertOk()->assertDontSee('<select', false);
    }

    public function test_the_chosen_language_is_kept_for_the_home_page(): void
    {
        Setting::current()->update(['description' => ['fr' => 'Bienvenue', 'en' => 'Welcome']]);

        $this->get('/locale?locale=en')->assertRedirect(route('home'))->assertSessionHas('locale', 'en');

        $this->get('/')->assertSee('Welcome')->assertDontSee('Bienvenue')->assertSee('<html lang="en">', false);
    }

    public function test_the_browser_language_applies_until_one_is_chosen(): void
    {
        Setting::current()->update(['description' => ['fr' => 'Bienvenue', 'en' => 'Welcome']]);

        $this->withHeader('Accept-Language', 'en-GB,en;q=0.9')->get('/')->assertSee('Welcome');
    }

    public function test_an_unknown_language_is_refused(): void
    {
        $this->get('/locale?locale=xx')->assertNotFound();
        $this->get('/locale')->assertNotFound();
    }

    public function test_settings_page_is_forbidden_without_permission(): void
    {
        $this->actingAsUserWith();

        Livewire::test(EditSettings::class)->assertForbidden();
    }

    public function test_settings_page_saves_the_description_per_language(): void
    {
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);

        Livewire::test(EditSettings::class)
            ->assertOk()
            ->assertSee(['Français', 'English'])
            ->fillForm(['description' => ['fr' => 'Bienvenue', 'en' => 'Welcome']])
            ->call('save')
            ->assertHasNoFormErrors();

        $setting = Setting::current();
        $this->assertSame(1, Setting::query()->count());
        $this->assertSame('Bienvenue', $setting->getTranslation('description', 'fr'));
        $this->assertSame('Welcome', $setting->getTranslation('description', 'en'));
    }

    public function test_settings_page_sets_the_display_periods(): void
    {
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        // Sans réglage, « Prolonger » 7 jours avant la fin (décision 2026-12-04-delai-prolonger-par-type).
        $this->assertSame([Setting::EXTEND_DAYS_DEFAULT, Setting::EXTEND_DAYS_DEFAULT], [Setting::offerExtendDays(), Setting::partnerExtendDays()]);

        // Plus de réglage du paiement (décisions 2026-12-03-sans-paiement-partenaires et
        // 2026-12-03-periode-a-la-publication) ; plus de durée d'affichage posée à la publication, seul un abonnement
        // validé affiche (décision 2026-12-05-sans-abonnement-gratuit).
        Livewire::test(EditSettings::class)
            ->assertDontSee('Appliquer le paiement pour les propriétaires')
            ->assertDontSee('Appliquer le paiement pour les partenaires')
            ->assertDontSee("Durée d'affichage d'une annonce")
            ->assertDontSee("Durée d'affichage d'un partenaire")
            ->assertSee("« Prolonger » d'une annonce")
            ->fillForm(['offer_extend_days' => 10, 'partner_extend_days' => 3, 'pack_ending_days' => 5])
            ->call('save')
            ->assertHasNoFormErrors();

        // « Prolonger », combien de jours avant la fin, par type (décision 2026-12-04-delai-prolonger-par-type).
        $this->assertSame([10, 3, 5], [Setting::offerExtendDays(), Setting::partnerExtendDays(), Setting::packEndingDays()]);
        // Pas servi à l'app.
        $this->getJson('/api/v1/app')->assertJsonMissingPath('data.offer_extend_days');
    }

    public function test_settings_page_sets_payment_instructions_by_country(): void
    {
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        $country = Country::factory()->create(['active' => true]);

        // Décision 2026-12-04-instructions-par-pays.
        Livewire::test(EditSettings::class)
            ->assertSee('Instructions par pays')
            // Plus d'instructions par défaut (décision 2026-12-04-sans-instructions-par-defaut).
            ->assertDontSee('Envoyées au propriétaire avec le montant')
            ->fillForm(['country_payment_instructions' => [['country_id' => $country->getKey(), 'text' => ['fr' => 'Wave : 77 000 00 00.']]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Wave : 77 000 00 00.', Setting::paymentInstructions('fr', (int) $country->getKey()));
    }

    public function test_settings_page_chooses_the_account_notified_of_partner_requests(): void
    {
        // Décision 2026-11-24-partenaire-compte-prevenu : un compte du back-office, pas un membre.
        $team = $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        $member = User::factory()->create();
        $this->assertNull(Setting::partnerNotifyUser());

        Livewire::test(EditSettings::class)
            ->assertSee('Compte des demandes de partenaire par défaut')
            ->assertFormFieldExists('partner_notify_user_id', fn (Select $field): bool => array_key_exists($team->getKey(), $field->getOptions())
                && ! array_key_exists($member->getKey(), $field->getOptions()))
            ->fillForm(['partner_notify_user_id' => $team->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($team->is(Setting::partnerNotifyUser()));
        // Pas servi à l'app.
        $this->getJson('/api/v1/app')->assertJsonMissingPath('data.partner_notify_user_id');
    }

    public function test_settings_page_chooses_the_account_notified_of_subscriptions(): void
    {
        // Décision 2026-12-04-compte-des-abonnements : un compte du back-office, pas un membre.
        $team = $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        $member = User::factory()->create();
        $this->assertNull(Setting::subscriptionNotifyUser());

        Livewire::test(EditSettings::class)
            ->assertSee('Compte des abonnements par défaut')
            ->assertFormFieldExists('subscription_notify_user_id', fn (Select $field): bool => array_key_exists($team->getKey(), $field->getOptions())
                && ! array_key_exists($member->getKey(), $field->getOptions()))
            ->fillForm(['subscription_notify_user_id' => $team->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($team->is(Setting::subscriptionNotifyUser()));
        // Pas servi à l'app.
        $this->getJson('/api/v1/app')->assertJsonMissingPath('data.subscription_notify_user_id');
    }

    public function test_settings_page_chooses_the_notified_accounts_by_country(): void
    {
        // Décision 2026-12-23-comptes-prevenus-par-pays.
        $default = $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        $local = User::factory()->create();
        $local->givePermissionTo(PermissionEnum::ACCESS_ADMIN->value);
        [$cameroon, $gabon] = [Country::factory()->create(['active' => true]), Country::factory()->create(['active' => true])];
        $row = ['country_id' => $cameroon->getKey(), 'user_id' => $local->getKey()];

        Livewire::test(EditSettings::class)
            ->assertSee('Comptes par pays')
            ->fillForm(['subscription_notify_user_id' => $default->getKey(), 'partner_notify_user_id' => $default->getKey(), 'country_subscription_notify_users' => [$row], 'country_partner_notify_users' => [$row]])
            ->call('save')
            ->assertHasNoFormErrors();
        foreach (['subscriptionNotifyUser', 'partnerNotifyUser'] as $account) {
            $this->assertTrue($local->is(Setting::{$account}((int) $cameroon->getKey())), $account);
            // Un pays sans ligne, ou aucun pays : celui par défaut.
            $this->assertTrue($default->is(Setting::{$account}((int) $gabon->getKey())), $account);
            $this->assertTrue($default->is(Setting::{$account}()), $account);
        }

        // Un pays une seule fois, avec son compte.
        Livewire::test(EditSettings::class)
            ->fillForm(['country_partner_notify_users' => [$row, $row]])->call('save')->assertHasFormErrors();
        Livewire::test(EditSettings::class)
            ->fillForm(['country_partner_notify_users' => [['country_id' => $cameroon->getKey(), 'user_id' => null]]])->call('save')->assertHasFormErrors();

        // Son compte supprimé : celui par défaut reprend.
        $local->delete();
        $this->assertTrue($default->is(Setting::partnerNotifyUser((int) $cameroon->getKey())));
    }

    public function test_settings_page_has_a_payments_tab_with_the_instructions_by_country(): void
    {
        // Décision 2026-12-23-onglet-paiements : le contenu des onglets se suit dans leur ordre.
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        app()->setLocale('fr');

        Livewire::test(EditSettings::class)
            ->assertSeeInOrder(['Abonnements', 'Paiements', 'Partenaires', __('settings.subscription_notify_user'), 'Instructions par pays', __('settings.partner_notify_user')]);
    }

    public function test_settings_page_has_a_bookings_tab_with_their_settings(): void
    {
        // Décision 2026-12-23-onglet-reservations : après « Partenaires », avant « Utilisateurs ».
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        app()->setLocale('fr');

        Livewire::test(EditSettings::class)
            ->assertSeeInOrder(['Partenaires', 'Réservations', "Délai d'annulation d'une réservation", "Rappel à l'annonceur sans réponse", "Délai de modification d'un avis", 'Âge minimum'])
            ->fillForm(['cancel_notice_hours' => 24, 'answer_reminder_hours' => 36, 'review_edit_days' => 7])
            ->call('save')
            ->assertHasNoFormErrors();

        $setting = Setting::current();
        $this->assertSame([24, 36, 7], [$setting->cancel_notice_hours, $setting->answer_reminder_hours, $setting->review_edit_days]);
    }

    public function test_settings_page_sets_how_long_a_deleted_offer_is_kept(): void
    {
        // Contrat 2026-12-23-supprimer-ou-archiver-une-annonce : 12 mois sans réglage, de 1 à 60.
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        app()->setLocale('fr');
        $this->assertSame(12, Setting::offerPurgeMonths());

        $page = Livewire::test(EditSettings::class)->assertSeeInOrder(['Annonces', "Effacement définitif d'une annonce supprimée", "Délai d'annulation d'une réservation"]);
        foreach ([0, 61] as $invalid) {
            $page->fillForm(['offer_purge_months' => $invalid])->call('save')->assertHasFormErrors(['offer_purge_months']);
        }
        $page->fillForm(['offer_purge_months' => 6])->call('save')->assertHasNoFormErrors();
        $this->assertSame(6, Setting::offerPurgeMonths());
        $page->fillForm(['offer_purge_months' => null])->call('save')->assertHasNoFormErrors();
        $this->assertSame(12, Setting::offerPurgeMonths());
    }

    public function test_settings_page_sets_the_home_counts(): void
    {
        // Décision 2026-11-23-accueil-nombres-reglables : 10 sans réglage.
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        $this->assertSame([10, 10], [Setting::homeOffersPerCity(), Setting::homePartners()]);

        Livewire::test(EditSettings::class)
            ->assertSee('Annonces par ville')
            ->fillForm(['home_offers_per_city' => 6, 'home_partners' => 4])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([6, 4], [Setting::homeOffersPerCity(), Setting::homePartners()]);

        Livewire::test(EditSettings::class)
            ->fillForm(['home_offers_per_city' => 0, 'home_partners' => 51])
            ->call('save')
            ->assertHasFormErrors(['home_offers_per_city' => 'min', 'home_partners' => 'max']);
    }

    public function test_settings_page_sets_the_featured_block_count(): void
    {
        // Décision 2026-11-25-bloc-a-la-une : 2 sans réglage, de 2 à 4.
        $this->actingAsUserWith(PermissionEnum::UPDATE_SETTINGS);
        $this->assertSame(2, Setting::homeFeatured());

        Livewire::test(EditSettings::class)
            ->assertSee('Annonces « À la une »')
            ->fillForm(['home_featured' => 4])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(4, Setting::homeFeatured());

        Livewire::test(EditSettings::class)
            ->fillForm(['home_featured' => 5])
            ->call('save')
            ->assertHasFormErrors(['home_featured' => 'max']);
        Livewire::test(EditSettings::class)
            ->fillForm(['home_featured' => 1])
            ->call('save')
            ->assertHasFormErrors(['home_featured' => 'min']);
    }
}
