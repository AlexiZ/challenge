<?php

namespace App\Tests\Security;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

/**
 * The login page must answer the same way whether the email has an account or not,
 * and point former May challenge users (old site, accounts not migrated) to registration.
 */
class LoginMessagesTest extends WebTestCase
{
    private const OLD_SITE = 'plabennec.challenge-velo.bzh';

    public function testCredentialFailureShowsTheOldSiteNotice(): void
    {
        $crawler = $this->loginPageWithError(new BadCredentialsException());

        $alert = $crawler->filter('.alert--danger')->text();
        self::assertStringContainsString('aucun compte n\'existe avec cette adresse', $alert);
        self::assertStringContainsString(self::OLD_SITE, $alert);
    }

    public function testThrottlingKeepsItsOwnMessageWithoutTheNotice(): void
    {
        $crawler = $this->loginPageWithError(new TooManyLoginAttemptsAuthenticationException(15));

        self::assertStringNotContainsString(self::OLD_SITE, $crawler->filter('.alert--danger')->text());
    }

    public function testLoginLinkRequestShowsTheOldSiteNotice(): void
    {
        $crawler = static::createClient()->request('GET', '/connexion?link_sent=1');

        $alert = $crawler->filter('.alert--success')->text();
        self::assertStringContainsString('Si un compte existe pour cette adresse', $alert);
        self::assertStringContainsString(self::OLD_SITE, $alert);
    }

    private function loginPageWithError(AuthenticationException $error): Crawler
    {
        $client = static::createClient();
        $this->storeInSession($client, SecurityRequestAttributes::AUTHENTICATION_ERROR, $error);

        return $client->request('GET', '/connexion');
    }

    private function storeInSession(KernelBrowser $client, string $key, mixed $value): void
    {
        $session = static::getContainer()->get('session.factory')->createSession();
        $session->set($key, $value);
        $session->save();
        $client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));
    }
}
