<?php

namespace Tests\Feature;

use Illuminate\Mail\Mailable;
use Modules\Auth\Mail\EmailChangedMail;
use Modules\Auth\Mail\PersonalDataMail;
use Modules\Auth\Mail\PhoneReleasedMail;
use Modules\Auth\Mail\VerificationCodeMail;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Tous les e-mails ont le même modèle (« utiliser le même template de mail pour tous les mails »). */
class SharedMailTest extends TestCase
{
    public function test_the_account_mails_use_the_template_of_the_notifications(): void
    {
        $mails = [
            new VerificationCodeMail('482913', 10),
            new EmailChangedMail('j•••@example.com'),
            new PhoneReleasedMail('+41 ••• 67'),
            new PersonalDataMail('{}'),
        ];
        foreach ($mails as $mail) {
            $this->assertSame('notifications::email', $mail->content()->markdown);
            foreach (['fr' => ['Bonjour,', "L'équipe Stay"], 'en' => ['Hello,', 'The Stay team'], 'de' => ['Hallo,', 'Das Stay-Team']] as $locale => [$greeting, $salutation]) {
                config(['app.name' => 'Stay']);
                (clone $mail)->locale($locale)->assertSeeInHtml($greeting)->assertSeeInText($salutation);
            }
        }
        // Le code, seul sur sa ligne en texte brut.
        (new VerificationCodeMail('482913', 10))->locale('fr')->assertSeeInHtml('482913')->assertSeeInText("\n482913\n");
    }

    public function test_no_mail_has_its_own_view(): void
    {
        foreach (Finder::create()->files()->in([app_path(), base_path('Modules')])->path(['Mail', 'Notifications'])->name('*.php')->notPath('tests') as $file) {
            $code = $file->getContents();
            if (! str_contains($code, 'extends '.class_basename(Mailable::class)) && ! str_contains($code, 'function toMail')) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression('/new Content\(|->(view|markdown|template|theme|text)\(/', $code, $file->getRelativePathname());
        }
    }
}
