<?php

namespace App\EventListener;

use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

/**
 * Records every failed login in the "auth" log channel. Failures are not errors, so
 * the fingers_crossed prod handler never wrote them, which left login complaints
 * impossible to investigate. Covers login throttling too: it fails through this event.
 */
#[AsEventListener(LoginFailureEvent::class)]
#[WithMonologChannel('auth')]
class LoginFailureLogListener
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function __invoke(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();
        $email = $event->getPassport()?->getBadge(UserBadge::class)?->getUserIdentifier()
            ?? $request->request->getString('_username');

        $this->logger->warning('Login failed: {reason}', [
            'reason' => (new \ReflectionClass($event->getException()))->getShortName(),
            'authenticator' => (new \ReflectionClass($event->getAuthenticator()))->getShortName(),
            'route' => $request->attributes->get('_route'),
            'email_hash' => self::hashEmail($email),
            'user_agent' => $request->headers->get('User-Agent'),
        ]);
    }

    /**
     * Logs never hold an email in clear. To find a user's lines, hash their email the same way.
     */
    public static function hashEmail(?string $email): ?string
    {
        if (null === $email || '' === trim($email)) {
            return null;
        }

        return substr(hash('sha256', strtolower(trim($email))), 0, 16);
    }
}
