<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Tests\TestCase;

/**
 * « Nom d'utilisateur » (`auth.profile.preferred-name`) : son titre, son sous-titre qui dit à qui le nom se montre,
 * son champ sans libellé affiché (décisions 2026-11-29-prenom-d-usage-sous-titre, 2026-11-29-nom-d-utilisateur).
 */
class PreferredNameFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_subtitle_says_who_sees_the_name(): void
    {
        $user = User::factory()->create(['locale' => 'fr']);

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson('/api/v1/forms/auth.profile.preferred-name', ['Accept-Language' => 'fr'])
            ->assertOk()
            ->assertJsonPath('data.navigation_title', "Nom d'utilisateur")
            ->assertJsonPath('data.title', null)
            ->assertJsonPath('data.subtitle', "C'est ainsi que votre nom apparaîtra aux hôtes et aux voyageurs.")
            ->assertJsonPath('data.fields.0.name', 'name')
            ->assertJsonPath('data.fields.0.label_hidden', true)
            ->assertJsonPath('data.fields.0.placeholder', "Nom d'utilisateur");
    }
}
