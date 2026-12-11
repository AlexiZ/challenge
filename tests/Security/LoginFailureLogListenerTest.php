<?php

namespace App\Tests\Security;

use App\EventListener\LoginFailureLogListener;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

class LoginFailureLogListenerTest extends TestCase
{
    public function testFailureIsLoggedWithAHashedEmail(): void
    {
        $handler = new TestHandler();
        $listener = new LoginFailureLogListener(new Logger('auth', [$handler]));

        $listener(new LoginFailureEvent(
            new BadCredentialsException(),
            $this->createStub(AuthenticatorInterface::class),
            new Request(),
            null,
            'main',
            new SelfValidatingPassport(new UserBadge('Jane.Doe@example.com')),
        ));

        self::assertTrue($handler->hasWarningRecords());
        $record = $handler->getRecords()[0];
        self::assertSame('BadCredentialsException', $record->context['reason']);
        self::assertSame(LoginFailureLogListener::hashEmail(' jane.doe@EXAMPLE.com'), $record->context['email_hash']);
        self::assertStringNotContainsStringIgnoringCase('jane', json_encode($record->toArray()));
    }
}
