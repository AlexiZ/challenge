<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SupportControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The limiter state lives in the cache and would survive between test runs.
        static::getContainer()->get('limiter.support_report')->create('127.0.0.1')->reset();
    }

    public function testReportIsMailedWithContextAndScreenshot(): void
    {
        $png = sys_get_temp_dir() . '/support-test.png';
        imagepng(imagecreatetruecolor(10, 10), $png);

        $this->submit(
            ['email' => 'jane@example.com', 'message' => 'Le lien de connexion n\'arrive pas.', 'url' => 'https://challenge.papav.fr/connexion'],
            ['screenshot' => new UploadedFile($png, 'capture.png', 'image/png', null, true)],
        );

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert--success', 'Merci');
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'To', 'challenge@papav.fr');
        self::assertEmailAddressContains($email, 'Reply-To', 'jane@example.com');
        self::assertEmailHeaderSame($email, 'Subject', '[Signalement] /connexion');
        self::assertEmailTextBodyContains($email, 'Le lien de connexion n\'arrive pas.');
        self::assertEmailTextBodyContains($email, 'non connecté');
        self::assertEmailAttachmentCount($email, 1);
    }

    public function testInvalidReportShowsTheFormAgain(): void
    {
        $this->submit(['email' => 'not-an-email', 'message' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('form.support-form');
        self::assertEmailCount(0);
    }

    public function testHoneypotIsSilentlyDropped(): void
    {
        $this->submit(['email' => 'bot@example.com', 'message' => 'Spam', 'website' => 'https://spam.example']);

        self::assertResponseIsSuccessful();
        self::assertEmailCount(0);
    }

    public function testRateLimitStopsTheSixthReport(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->submit(['email' => 'jane@example.com', 'message' => 'Message ' . $i]);
        }

        self::assertResponseStatusCodeSame(429);
        self::assertEmailCount(0);
    }

    private function submit(array $fields, array $files = []): void
    {
        $token = $this->client->request('GET', '/signalement')
            ->filter('input[name="support_report[_token]"]')->attr('value');

        $this->client->request('POST', '/signalement', ['support_report' => $fields + ['_token' => $token]], ['support_report' => $files]);
    }
}
