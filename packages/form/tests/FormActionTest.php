<?php

namespace Bza\Form\Tests;

use Bza\Form\Enums\SuccessAction;
use Bza\Form\Support\FormAction;
use Bza\Form\Support\Submission;

/**
 * An action under a form serializes only what is set, besides its type, key and label.
 */
class FormActionTest extends TestCase
{
    public function test_a_bare_link_or_button_has_only_its_type_key_and_label(): void
    {
        $this->assertSame(['type' => 'link', 'key' => 'help', 'label' => 'Help'], FormAction::link('Help')->key('help')->toArray());
        $this->assertSame(['type' => 'button', 'key' => 'more', 'label' => 'More'], FormAction::button('More')->key('more')->toArray());
    }

    public function test_a_submission_carries_its_body_and_stays_on_success(): void
    {
        $action = FormAction::link('Send again')->key('resend')->prefix('Nothing?')
            ->submission(Submission::toRoute(config('form.routes.name').'v1.forms.show', SuccessAction::STAY, 'Sent again', parameters: ['form' => 'test.contact']))
            ->body(['challenge' => 'abc'])
            ->toArray();

        $this->assertSame('Nothing?', $action['prefix']);
        $this->assertSame(['action' => 'stay', 'message' => 'Sent again'], $action['submission']['success']);
        $this->assertSame(['challenge' => 'abc'], $action['submission']['body']);
        $this->assertArrayNotHasKey('form', $action);
    }

    public function test_a_spaced_action_says_so_and_others_do_not(): void
    {
        $this->assertTrue(FormAction::button('Another way')->key('other')->spaced()->toArray()['spaced']);
        $this->assertArrayNotHasKey('spaced', FormAction::link('Forgot?')->key('forgot')->toArray());
    }

    public function test_a_form_carries_its_params(): void
    {
        $action = FormAction::link('Forgot?')->key('forgot')->form('test.private', ['challenge' => 'abc', 'reset' => 1])->toArray();

        $this->assertSame(['type' => 'link', 'key' => 'forgot', 'label' => 'Forgot?', 'form' => ['name' => 'test.private', 'params' => ['challenge' => 'abc', 'reset' => 1]]], $action);
        $this->assertArrayNotHasKey('submission', $action);
    }

    public function test_a_form_opens_over_its_panel_when_asked_and_an_action_can_be_centered(): void
    {
        $action = FormAction::link('Delete')->key('delete')->centered()->form('test.private', ['record' => '9'], 'sheet')->toArray();

        $this->assertTrue($action['centered']);
        $this->assertSame(['name' => 'test.private', 'params' => ['record' => '9'], 'opens_in' => 'sheet'], $action['form']);
    }

    public function test_a_form_without_params_serializes_them_as_an_object(): void
    {
        $this->assertSame('{"type":"link","key":"open","label":"Open","form":{"name":"test.private","params":{}}}', json_encode(FormAction::link('Open')->key('open')->form('test.private')->toArray()));
    }

    public function test_a_submission_can_reload_the_form(): void
    {
        $action = FormAction::button('Refresh')->key('refresh')
            ->submission(Submission::toRoute(config('form.routes.name').'v1.forms.show', SuccessAction::RELOAD, 'Refreshed', parameters: ['form' => 'test.contact']))
            ->toArray();

        $this->assertSame(['action' => 'reload', 'message' => 'Refreshed'], $action['submission']['success']);
    }
}
