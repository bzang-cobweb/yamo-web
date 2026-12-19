<?php

namespace Bza\Form\Tests;

use Bza\Form\Support\AppScreen;
use Modules\Conversation\Http\Resources\ConversationPage;

/**
 * The server reads a served link the way the app does, and says how it opens (contract
 * 2026-12-19-ouverture-servie-partout).
 */
class AppScreenTest extends TestCase
{
    public function test_each_kind_of_target_is_read_like_the_app_reads_it(): void
    {
        $this->assertSame('form', AppScreen::kind(AppScreen::form('offer.offer', 3)));
        $this->assertSame('form', AppScreen::kind('/forms/page/offer.offer'));
        $this->assertSame('list', AppScreen::kind(AppScreen::list('offer.reviews')));
        $this->assertSame('page', AppScreen::kind(AppScreen::page('offer.23')));
        $this->assertSame('member', AppScreen::kind(AppScreen::member(7)));
        $this->assertSame('screen', AppScreen::kind('/offers/12'));
        // Old profile screens that are not forms.
        $this->assertSame('screen', AppScreen::kind('/profile/code'));
    }

    public function test_an_app_screen_always_opens_as_a_page(): void
    {
        $this->assertSame(AppScreen::SHEET, AppScreen::opensIn(AppScreen::member(7), AppScreen::SHEET));
        $this->assertSame(AppScreen::PAGE, AppScreen::opensIn('/offers/12', AppScreen::SHEET));
    }

    public function test_every_link_of_a_thread_says_how_it_opens_as_before(): void
    {
        $data = ConversationPage::withOpenings([
            'link' => '/forms/offer.message?record=1',
            'secondary_link' => '/lists/offer.bookings.received',
            'heading' => ['title' => 'Studio', 'link' => '/offers/1'],
            'menu' => [['key' => 'info', 'link' => null], ['key' => 'partner', 'link' => '/pages/partner.1'], ['key' => 'x', 'link' => '/forms/a', 'opens_in' => 'page']],
            'info_lines' => [['key' => 'member', 'link' => '/members/2']],
        ]);

        // A form or a profile in a panel of the thread, the rest as a page; what is already said stays.
        $this->assertSame(['sheet', 'page', 'page'], [$data['link_opens_in'], $data['secondary_link_opens_in'], $data['heading']['opens_in']]);
        $this->assertSame([null, 'page', 'page'], array_map(fn (array $entry): ?string => $entry['opens_in'] ?? null, $data['menu']));
        $this->assertSame('sheet', $data['info_lines'][0]['opens_in']);
    }

    public function test_a_served_form_without_its_opening_gets_its_modal_as_before(): void
    {
        $payload = AppScreen::withFormOpenings(['data' => [
            ['key' => 'a', 'form' => 'auth.address'],
            ['key' => 'b', 'form' => 'auth.notifications', 'page' => true],
            ['key' => 'c', 'form' => 'offer.offer', 'opens_in' => 'sheet'],
            ['key' => 'd', 'menu' => 'offer.3'],
            ['key' => 'e', 'link' => '/forms/offer.message?record=1'],
            ['key' => 'f', 'link' => '/forms/page/offer.offer'],
            ['label' => 'Modifier', 'form' => ['form' => 'offer.offer', 'record' => '3']],
        ]]);

        // Without it: a page (decision 2026-12-19-sans-indication-une-page); so a modal is said, a page is not.
        $this->assertSame(['modal', 'page', 'sheet', null, 'modal', null, 'modal'], array_map(fn (array $node): ?string => $node['opens_in'] ?? null, $payload['data']));
        // The `{form, record}` target of an action is not a link of its own.
        $this->assertArrayNotHasKey('opens_in', $payload['data'][6]['form']);
    }
}
