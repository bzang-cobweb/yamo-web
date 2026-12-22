<?php

namespace Modules\Auth\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\User;
use Modules\Auth\Support\Pseudonyms;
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
            ->assertJsonPath('data.subtitle', "C'est ainsi que votre nom apparaîtra aux annonceurs et aux voyageurs.")
            ->assertJsonPath('data.fields.0.name', 'name')
            ->assertJsonPath('data.fields.0.label_hidden', true)
            ->assertJsonPath('data.fields.0.placeholder', "Nom d'utilisateur");
    }

    public function test_a_member_name_is_at_most_30_characters(): void
    {
        // « limiter à 30 caractère le nom d'un membre ».
        $user = User::factory()->create(['locale' => 'fr']);
        $api = $this->withToken($user->createToken('test')->plainTextToken)->withHeader('Accept-Language', 'fr');

        $api->patchJson('/api/v1/auth/me/preferred-name', ['name' => str_repeat('a', 31)])->assertUnprocessable()->assertJsonValidationErrors('name');
        $api->patchJson('/api/v1/auth/me/preferred-name', ['name' => str_repeat('b', 30)])->assertOk();
        $this->assertSame(str_repeat('b', 30), $user->fresh()->name);

        // Tiré du prénom et du nom à l'inscription : jamais plus de 30, suffixe compris.
        $long = Pseudonyms::generate('Marie-Bernadette', 'Ngo Ndjock Mbarga Essomba');
        $this->assertSame(30, strlen($long));
        User::factory()->create(['name' => $long]);
        $next = Pseudonyms::generate('Marie-Bernadette', 'Ngo Ndjock Mbarga Essomba');
        $this->assertSame([30, '2'], [strlen($next), substr($next, -1)]);
    }
}
