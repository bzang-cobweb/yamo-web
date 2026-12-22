<?php

namespace Modules\Auth\Tests\Feature\Api;

use App\Support\LegalDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Auth\Tests\Concerns\CapturesVerificationCodes;
use Modules\Auth\Tests\Concerns\SignsUpWithCode;
use Tests\TestCase;

/**
 * Les conditions d'utilisation et la politique de confidentialité (décision 2026-11-29-consentements) : acceptées à
 * l'inscription (version et date enregistrées), lisibles en pages publiques, rappelées dans « Confidentialité ».
 */
class LegalConsentTest extends TestCase
{
    use CapturesVerificationCodes;
    use RefreshDatabase;
    use SignsUpWithCode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->captureVerificationCodes();
    }

    public function test_registering_needs_the_terms_accepted_and_keeps_their_version_and_date(): void
    {
        $this->withHeader('Accept-Language', 'fr');
        $form = $this->getJson('/api/v1/forms/auth.register?channel=email')->assertOk()->json('data');
        $accept = collect($form['fields'])->firstWhere('name', 'accept_terms');
        $this->assertSame(['checkbox', true], [$accept['type'], $accept['required']]);
        // Les deux textes, en liens sous le formulaire.
        $this->assertSame(['terms', 'privacy'], array_column($form['after_submit'], 'key'));
        $this->assertStringEndsWith('/legal/terms?lang=fr', $form['after_submit'][0]['url']);

        $this->signUp(['email' => 'nouveau@example.test'], ['accept_terms' => false])->assertUnprocessable()->assertJsonValidationErrors('accept_terms');

        $this->travel(61)->seconds();
        $this->signUp(['email' => 'nouveau@example.test'])->assertCreated();
        $user = User::query()->where('email', 'nouveau@example.test')->sole();
        $this->assertSame(config('legal.version'), $user->terms_version);
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_the_documents_are_public_pages_in_each_language(): void
    {
        $this->get('/legal/terms?lang=fr')->assertOk()->assertSee("Conditions d'utilisation", false);
        $this->get('/legal/privacy?lang=en')->assertOk()->assertSee('Privacy Policy');
        $this->get('/legal/privacy?lang=de')->assertOk();
        $this->get('/legal/unknown')->assertNotFound();
    }

    public function test_the_terms_exclude_payments_between_members(): void
    {
        foreach (['fr' => 'Les paiements entre membres', 'en' => 'Payments between members', 'de' => 'Zahlungen zwischen Mitgliedern'] as $locale => $title) {
            $this->assertStringContainsString($title, (string) LegalDocuments::html('terms', $locale));
        }
    }

    public function test_the_documents_name_the_application_from_its_setting(): void
    {
        config(['app.name' => 'Nom Réglé']);

        foreach (['fr', 'en', 'de'] as $locale) {
            foreach (['terms', 'privacy'] as $document) {
                $this->get("/legal/{$document}?lang={$locale}")->assertOk()->assertSee('Nom Réglé')->assertDontSee(':app');
            }
        }
    }

    public function test_the_privacy_menu_shows_the_accepted_version_and_the_links(): void
    {
        $user = User::factory()->create(['locale' => 'fr', 'terms_version' => '1.0', 'terms_accepted_at' => '2026-12-01 10:00:00']);

        $form = $this->withToken($user->createToken('test')->plainTextToken)->withHeader('Accept-Language', 'fr')
            ->getJson('/api/v1/forms/auth.profile.legal')->assertOk()->json('data');

        $this->assertSame('Conditions et confidentialité', $form['navigation_title']);
        $this->assertSame('Version 1.0, acceptée le 1 décembre 2026.', $form['subtitle']);
        $this->assertSame([], $form['fields']);
        $this->assertTrue($form['submit']['hidden']);
        $this->assertSame(['terms', 'privacy'], array_column($form['after_submit'], 'key'));
    }
}
