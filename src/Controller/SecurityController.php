<?php

namespace App\Controller;

use App\EventListener\LoginFailureLogListener;
use App\Repository\UserRepository;
use App\Service\UserRegistrar;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_login')]
    public function login(Request $request, AuthenticationUtils $authenticationUtils, UserRepository $userRepository): Response
    {
        $token = $request->query->get('token');
        $tokenUser = is_string($token) ? $userRepository->findOneByPersonalToken($token) : null;

        if ($tokenUser) {
            return $this->render('security/login_token_confirm.html.twig', [
                'tokenUser' => $tokenUser,
                'token' => $token,
            ]);
        }

        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
            'link_sent' => $request->query->getBoolean('link_sent'),
        ]);
    }

    #[Route('/connexion/confirmation', name: 'app_login_token_confirm', methods: ['POST'])]
    public function loginTokenConfirm(): never
    {
        throw new \LogicException('This method can be blank, it will be intercepted by the TokenLoginAuthenticator on the firewall.');
    }

    #[Route('/connexion/lien', name: 'app_login_link_send', methods: ['POST'])]
    public function sendLoginLink(Request $request, UserRepository $userRepository, UserRegistrar $userRegistrar, RateLimiterFactory $loginLinkLimiter, LoggerInterface $authLogger): Response
    {
        if (!$this->isCsrfTokenValid('authenticate', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $email = $request->request->getString('_username');
        $emailHash = LoginFailureLogListener::hashEmail($email);

        if (!$loginLinkLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            $authLogger->warning('Login link refused: rate limit reached', ['email_hash' => $emailHash]);
            throw new TooManyRequestsHttpException();
        }

        $user = $userRepository->findOneBy(['email' => $email]);
        if ($user) {
            $userRegistrar->sendMagicLinkEmail($user);
        }
        // Server side only: the user gets the same answer either way.
        $authLogger->info('Login link requested', ['email_hash' => $emailHash, 'account_found' => null !== $user]);

        // Same message whether the account exists or not, to avoid email enumeration. A query
        // flag rather than a flash: the message carries a link, and flashes are rendered escaped.
        return $this->redirectToRoute('app_login', ['link_sent' => 1]);
    }

    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): never
    {
        throw new \LogicException('This method can be blank, it will be intercepted by the logout key on the firewall.');
    }
}
