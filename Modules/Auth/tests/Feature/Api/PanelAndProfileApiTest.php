<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Enums\IdentityDocumentType;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Masks;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Auth\Tests\Concerns\SignsUpWithCode;
use Modules\Location\Models\Country;
use Tests\TestCase;

/**
 * Textes du panneau de connexion, lignes du menu du profil, pseudonyme (contrat `specs/2026-11-28-panneau-et-profil.md`,
 * section « API », points 2 à 4 ; décisions 2026-11-28-formulaire-sans-bouton et 2026-11-28-menu-profil-ligne).
 */
class PanelAndProfileApiTest extends TestCase
{
    use CapturesVerificationCodes;
    use RefreshDatabase;
    use SignsUpWithCode;

    private Country $switzerland;

    protected function setUp(): void
    {
        parent::setUp();
        $this->captureVerificationCodes();
        $this->switzerland = Country::factory()->create(['code' => 'CH', 'dial_code' => '+41', 'name' => ['fr' => 'Suisse', 'en' => 'Switzerland'], 'native_name' => 'Schweiz']);
    }

    private function asUser(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('iPhone')->plainTextToken)->withHeader('Accept-Language', 'fr');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function personalLinks(User $user): array
    {
        return collect($this->asUser($user)->getJson('/api/v1/auth/me/menu/personal')->assertOk()->json('data'))->keyBy('key')->all();
    }

    // 2. Le formulaire du code

    public function test_the_code_form_has_no_button_no_label_and_without_a_challenge_no_title(): void
    {
        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.code')->assertOk()
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.subtitle', null)
            // Centré, comme à la connexion (décision 2026-11-30-code-centre).
            ->assertJsonPath('data.title_align', 'center')
            ->assertJsonPath('data.fields.0.name', 'code')
            ->assertJsonPath('data.fields.0.label_hidden', true)
            ->assertJsonPath('data.submit', ['label' => 'Valider', 'hidden' => true]);

        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.code?challenge=unknown')->assertOk()
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.subtitle', null);
    }

    public function test_a_sign_in_challenge_titles_the_code_form_and_tells_where_the_code_went(): void
    {
        $challenge = $this->startWith(['email' => 'lea@example.com']);

        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.code?challenge='.$challenge)->assertOk()
            ->assertJsonPath('data.title', "Confirmez qu'il s'agit bien de vous")
            ->assertJsonPath('data.subtitle', 'Nous avons envoyé un code à l•••@example.com.');

        $bySms = $this->startWith(['phone' => '079 123 45 67', 'phone_country' => 'CH']);
        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/forms/auth.code?challenge='.$bySms)->assertOk()
            ->assertJsonPath('data.title', "Confirm it's you")
            ->assertJsonPath('data.subtitle', 'We sent a text message to +41 ••• 67.');

        // Le code validé, le défi n'attend plus de code : ni titre ni sous-titre.
        $this->verifyCodeFor($challenge, ['email' => 'lea@example.com'])->assertOk();
        $this->getJson('/api/v1/forms/auth.code?challenge='.$challenge)->assertOk()->assertJsonPath('data.subtitle', null);
    }

    public function test_a_profile_challenge_has_no_title_and_is_shown_to_its_account_only(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $challenge = $this->asUser($user)->postJson('/api/v1/auth/me/email', ['email' => 'nouvelle@example.com'])->assertAccepted()->json('challenge');

        // L'adresse actuelle est vérifiée : le premier code part vers elle (décision 2026-11-29-changement-email-securise).
        $this->asUser($user)->getJson('/api/v1/forms/auth.code?challenge='.$challenge)->assertOk()
            ->assertJsonPath('data.title', null)
            // Le premier code, à l'adresse actuelle, masquée (décision 2026-11-29-sous-titres-des-codes).
            ->assertJsonPath('data.subtitle', "Saisir le code de confirmation envoyé à l'adresse e-mail actuelle ".Masks::email($user->email));

        $this->asUser(User::factory()->create())->getJson('/api/v1/forms/auth.code?challenge='.$challenge)->assertOk()
            ->assertJsonPath('data.subtitle', null);
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->getJson('/api/v1/forms/auth.code?challenge='.$challenge)->assertOk()
            ->assertJsonPath('data.subtitle', null);
    }

    // Les actions sous le code (décision 2026-11-28-actions-sous-formulaire)

    public function test_a_sign_in_challenge_only_offers_a_new_code_without_a_panel_title(): void
    {
        $challenge = $this->startWith(['email' => 'nina@example.com']);

        $data = $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.code?challenge='.$challenge)->assertOk()->json('data');
        $actions = $data['after_submit'];

        $this->assertNull($data['navigation_title']);
        $this->assertSame(['resend'], array_column($actions, 'key'));
        $this->assertSame('link', $actions[0]['type']);
        $this->assertSame("Vous ne l'avez pas reçu ?", $actions[0]['prefix']);
        $this->assertSame('Envoyer un nouveau code', $actions[0]['label']);
        $this->assertSame('POST', $actions[0]['submission']['method']);
        $this->assertSame('/v1/auth/codes/resend', $actions[0]['submission']['endpoint']);
        $this->assertSame(['challenge' => $challenge], $actions[0]['submission']['body']);
        $this->assertSame('stay', $actions[0]['submission']['success']['action']);
        $this->assertSame(__('auth::mobile.auth.resent', [], 'fr'), $actions[0]['submission']['success']['message']);
    }

    public function test_a_profile_challenge_only_offers_a_new_code_and_no_challenge_offers_nothing(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);
        $challenge = $this->asUser($user)->postJson('/api/v1/auth/me/email', ['email' => 'nouvelle@example.com'])->assertAccepted()->json('challenge');

        $code = $this->asUser($user)->getJson('/api/v1/forms/auth.code?challenge='.$challenge)->assertOk()->json('data');
        $actions = $code['after_submit'];
        $this->assertSame(['resend'], array_column($actions, 'key'));
        // Dans une modale du profil, le titre, le sous-titre et les notes à gauche ; la connexion reste centrée
        // (décision 2026-11-29-code-retour-et-alignement).
        $this->assertSame('start', $code['title_align']);
        $this->assertSame(['challenge' => $challenge], $actions[0]['submission']['body']);

        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->getJson('/api/v1/forms/auth.code')->assertOk()->assertJsonPath('data.after_submit', []);
        $this->getJson('/api/v1/forms/auth.code?challenge=unknown')->assertOk()->assertJsonPath('data.after_submit', []);
    }

    // 3. Les formulaires et les textes du panneau

    public function test_the_login_and_code_are_centered_the_other_steps_on_the_left_and_the_panel_titles_are_served(): void
    {
        // Centrés : la connexion, le code, le mot de passe d'un compte, l'inscription (décisions 2026-11-30-code-centre,
        // 2026-11-30-mot-de-passe-centre, 2026-11-30-inscription-centree) ; le nouveau mot de passe est testé à part.
        foreach (['auth.login', 'auth.code', 'auth.session.password', 'auth.register'] as $form) {
            $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/'.$form)->assertOk()->assertJsonPath('data.title_align', 'center');
        }
        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.session.new-password')->assertOk()->assertJsonPath('data.title_align', 'start');

        foreach (['fr' => ['Se connecter', "S'inscrire"], 'en' => ['Sign in', 'Sign up'], 'de' => ['Anmelden', 'Registrieren']] as $locale => [$signIn, $signUp]) {
            config(['app.supported_locales' => ['fr', 'en', 'de']]);
            $messages = $this->withHeader('Accept-Language', $locale)->getJson('/api/v1/messages')->assertOk()->json('data.messages');
            $this->assertSame($signIn, $messages['auth.panel.signIn']);
            $this->assertSame($signUp, $messages['auth.panel.signUp']);
        }
    }

    public function test_the_password_of_an_existing_account_has_no_label_shown(): void
    {
        $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.session.password')->assertOk()
            ->assertJsonPath('data.fields.0.name', 'password')
            ->assertJsonPath('data.fields.0.label_hidden', true)
            ->assertJsonPath('data.fields.0.placeholder', __('auth::user.password', [], 'fr'));
    }

    public function test_each_sign_in_form_serves_the_title_of_the_panel(): void
    {
        $this->withHeader('Accept-Language', 'fr');
        $this->getJson('/api/v1/forms/auth.login')->assertOk()->assertJsonPath('data.navigation_title', "Se connecter ou s'inscrire");
        $this->getJson('/api/v1/forms/auth.session.password')->assertOk()->assertJsonPath('data.navigation_title', 'Se connecter');
        $this->getJson('/api/v1/forms/auth.register')->assertOk()->assertJsonPath('data.navigation_title', "S'inscrire");

        // Le nouveau mot de passe : « S'inscrire » pour un nouveau compte, sinon « Se connecter ».
        User::factory()->create(['email' => 'nina@example.com']);
        $signIn = $this->startWith(['email' => 'nina@example.com']);
        $register = $this->startWith(['email' => 'nouveau@example.com']);
        $this->getJson('/api/v1/forms/auth.session.new-password?challenge='.$signIn)->assertOk()->assertJsonPath('data.navigation_title', 'Se connecter');
        $this->getJson('/api/v1/forms/auth.session.new-password?challenge='.$register)->assertOk()->assertJsonPath('data.navigation_title', "S'inscrire");
        $this->getJson('/api/v1/forms/auth.session.new-password')->assertOk()->assertJsonPath('data.navigation_title', 'Se connecter');
    }

    public function test_the_password_step_offers_the_forgotten_password_form_with_its_challenge(): void
    {
        User::factory()->create(['email' => 'nina@example.com', 'password' => 'Ancien-mot-2026!']);
        $challenge = $this->startWith(['email' => 'nina@example.com']);
        $this->verifyCodeFor($challenge, ['email' => 'nina@example.com'])->assertOk();

        // Code déjà validé : l'action reste servie.
        $actions = $this->withHeader('Accept-Language', 'fr')->getJson('/api/v1/forms/auth.session.password?challenge='.$challenge)->assertOk()->json('data.after_submit');
        $this->assertSame([
            ['type' => 'link', 'key' => 'forgot-password', 'label' => __('auth::mobile.auth.forgotPassword', [], 'fr'), 'form' => ['name' => 'auth.session.new-password', 'params' => ['challenge' => $challenge, 'reset' => 1]]],
        ], $actions);

        // Sans défi lisible : rien.
        $this->getJson('/api/v1/forms/auth.session.password')->assertOk()->assertJsonPath('data.after_submit', []);
        $this->getJson('/api/v1/forms/auth.session.password?challenge=unknown')->assertOk()->assertJsonPath('data.after_submit', []);
    }

    public function test_the_new_password_form_carries_the_reset_flag_in_a_hidden_field(): void
    {
        $reset = collect($this->getJson('/api/v1/forms/auth.session.new-password?reset=1')->assertOk()->json('data.fields'))->firstWhere('name', 'reset');
        $this->assertSame('hidden', $reset['type']);
        $this->assertTrue($reset['default']);

        $reset = collect($this->getJson('/api/v1/forms/auth.session.new-password')->assertOk()->json('data.fields'))->firstWhere('name', 'reset');
        $this->assertFalse($reset['default']);

        // « Mot de passe oublié ? » : centré ; sinon à gauche (décision 2026-11-30-mot-de-passe-oublie-centre).
        $this->getJson('/api/v1/forms/auth.session.new-password?reset=1')->assertOk()->assertJsonPath('data.title_align', 'center');
        $this->getJson('/api/v1/forms/auth.session.new-password')->assertOk()->assertJsonPath('data.title_align', 'start');
    }

    // 4. Les lignes du menu

    public function test_each_personal_link_shows_the_current_value_masked_or_not_provided(): void
    {
        $user = User::factory()->create([
            'locale' => 'fr', 'name' => 'lealune', 'first_name' => 'Léa', 'last_name' => 'Martin', 'password' => null,
            'email' => 'lea@example.com', 'email_verified_at' => null,
            'phone' => null,
        ]);
        $user->forceFill(['identity_country_id' => null, 'identity_document_type' => null])->save();

        $links = $this->personalLinks($user);
        $this->assertSame('Léa Martin', $links['details']['description']);
        $this->assertSame("Nom d'utilisateur", $links['preferred-name']['label']);
        $this->assertSame('lealune', $links['preferred-name']['description']);
        $this->assertSame('auth.profile.preferred-name', $links['preferred-name']['form']);
        $this->assertSame('Adresse e-mail', $links['email']['label']);
        $this->assertSame('l•••@example.com · non vérifiée', $links['email']['description']);
        $this->assertSame('Numéro de téléphone', $links['phone']['label']);
        $this->assertSame('Non renseigné', $links['phone']['description']);
        // Plus de lien « Numéros supplémentaires » (décision 2026-11-29-sans-lien-numeros-supplementaires).
        $this->assertArrayNotHasKey('extra-phones', $links);
        // Toujours renseigné, et le lien s'appelle « Mot de passe » (décision 2026-11-29-mot-de-passe-toujours-renseigne).
        $this->assertSame('Mot de passe', $links['password']['label']);
        $this->assertSame('••••••••', $links['password']['description']);
        $this->assertSame('Non renseigné', $links['residence']['description']);
        $this->assertSame('Non renseigné', $links['emergency-contact']['description']);
        $this->assertSame('Identification', $links['identity']['label']);
        $this->assertSame('Non renseigné', $links['identity']['description']);

        // Tout renseigné.
        $user->forceFill([
            'password' => 'un-mot-de-passe-long', 'email_verified_at' => now(),
            'phone' => '+41791234567', 'phone_country_id' => $this->switzerland->getKey(), 'phone_verified_at' => null,
            'identity_country_id' => $this->switzerland->getKey(), 'identity_document_type' => IdentityDocumentType::PASSPORT,
        ])->save();
        $this->asUser($user)->putJson('/api/v1/auth/me/residence', [
            'country_id' => (string) $this->switzerland->getKey(), 'street' => 'Rue du Lac 4', 'zip' => '1200',
            'region' => (string) $this->regionOf($this->switzerland), 'city' => 'Genève',
        ])->assertNoContent();
        $this->asUser($user)->putJson('/api/v1/auth/me/emergency-contact', [
            'name' => 'Paul Martin', 'phone' => '079 765 43 21', 'phone_country' => 'CH', 'locale' => 'fr',
        ])->assertNoContent();

        $links = $this->personalLinks($user->fresh());
        $this->assertSame('l•••@example.com', $links['email']['description']);
        $this->assertSame('+41 ••• 67 · non vérifié', $links['phone']['description']);
        $this->assertSame('••••••••', $links['password']['description']);
        $this->assertSame('Genève, '.$this->switzerland->label(), $links['residence']['description']);
        $this->assertSame('+41 ••• 21', $links['emergency-contact']['description']);
        $this->assertSame($this->switzerland->label().' · '.IdentityDocumentType::PASSPORT->label(), $links['identity']['description']);
    }

    public function test_links_without_a_value_line_serve_null(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $menu = $this->asUser($user)->getJson('/api/v1/auth/me/menu')->assertOk()->json('data');
        $this->assertSame([null], array_values(array_unique(array_column($menu, 'description'))));
        $privacy = $this->asUser($user)->getJson('/api/v1/auth/me/menu/privacy')->assertOk()->json('data');
        $this->assertSame([null], array_values(array_unique(array_column($privacy, 'description'))));
    }

    // Le pseudonyme

    public function test_the_preferred_name_form_changes_the_pseudonym_and_keeps_it_when_empty(): void
    {
        $user = User::factory()->create(['locale' => 'fr', 'name' => 'lealune']);
        User::factory()->create(['name' => 'pris']);

        $this->asUser($user)->getJson('/api/v1/forms/auth.profile.preferred-name')->assertOk()
            ->assertJsonPath('data.navigation_title', "Nom d'utilisateur")
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.fields.*.name', ['name'])
            ->assertJsonPath('data.fields.0.label', 'Pseudonyme')
            ->assertJsonPath('data.fields.0.required', false)
            ->assertJsonPath('data.fields.0.default', 'lealune')
            ->assertJsonPath('data.submit.method', 'PATCH')
            ->assertJsonPath('data.submit.endpoint', '/v1/auth/me/preferred-name')
            ->assertJsonPath('data.submit.label', 'Confirmer');

        $this->asUser($user)->patchJson('/api/v1/auth/me/preferred-name', ['name' => ''])->assertOk();
        $this->assertSame('lealune', $user->fresh()->name);

        $this->asUser($user)->patchJson('/api/v1/auth/me/preferred-name', ['name' => 'pris'])->assertUnprocessable()->assertJsonValidationErrors('name');
        // Le sien, renvoyé tel quel : accepté.
        $this->asUser($user)->patchJson('/api/v1/auth/me/preferred-name', ['name' => 'lealune'])->assertOk();

        $this->asUser($user)->patchJson('/api/v1/auth/me/preferred-name', ['name' => 'lea'])->assertOk();
        $this->assertSame('lea', $user->fresh()->name);

        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->patchJson('/api/v1/auth/me/preferred-name', ['name' => 'x'])->assertUnauthorized();
    }

    public function test_the_personal_form_no_longer_takes_the_pseudonym(): void
    {
        // Le pseudonyme a son formulaire, `auth.profile.preferred-name` (décision 2026-11-28-profil-pages).
        $user = User::factory()->create(['locale' => 'fr', 'name' => 'pseudo-actuel']);

        $fields = $this->asUser($user)->getJson('/api/v1/forms/auth.profile.personal')->assertOk()->json('data.fields');
        $this->assertNotContains('name', array_column($fields, 'name'));

        // Envoyé par une ancienne version de l'app : ignoré.
        $this->asUser($user)->patchJson('/api/v1/auth/me/personal-info', ['first_name' => 'Ana', 'last_name' => 'Test', 'name' => 'autre-pseudo'])->assertOk();
        $this->assertSame('pseudo-actuel', $user->fresh()->name);
        $this->assertSame('Ana', $user->fresh()->first_name);
    }
}
