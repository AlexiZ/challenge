<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\SupportReportType;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Backs the "Un problème ?" widget of the login and registration pages. Returns HTML fragments that
 * assets/js/support-widget.js puts in the dialog. The form is fetched when the dialog
 * opens, not rendered in the layout, so pages do not start a session for its CSRF token.
 */
class SupportController extends AbstractController
{
    #[Route('/signalement', name: 'app_support_report', methods: ['GET', 'POST'])]
    public function report(
        Request $request,
        MailerInterface $mailer,
        RateLimiterFactory $supportReportLimiter,
        string $mailerFromAddress,
        string $supportEmail,
    ): Response {
        $user = $this->getUser();
        $form = $this->createForm(SupportReportType::class, ['email' => $user instanceof User ? $user->getEmail() : null], [
            'action' => $this->generateUrl('app_support_report'),
        ]);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            return $this->render('support/_form.html.twig', ['form' => $form]);
        }

        if ($form->get('website')->getData()) {
            return $this->render('support/_sent.html.twig');
        }

        if (!$form->isValid()) {
            return $this->render('support/_form.html.twig', ['form' => $form], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
        }

        if (!$supportReportLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            return $this->render('support/_form.html.twig', [
                'form' => $form,
                'error' => 'Vous avez déjà envoyé plusieurs signalements. Merci de réessayer dans une heure.',
            ], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
        }

        $data = $form->getData();
        $email = (new TemplatedEmail())
            ->from(new Address($mailerFromAddress, 'Challenge à Pied et à Vélo'))
            ->to($supportEmail)
            ->replyTo($data['email'])
            ->subject('[Signalement] ' . (parse_url((string) $data['url'], \PHP_URL_PATH) ?: 'page inconnue'))
            // Text only: BrevoTemplateListener wraps HTML bodies in the public email template.
            ->textTemplate('emails/support_report.txt.twig')
            ->context([
                'report' => $data,
                'reporter' => $user,
                'userAgent' => $request->headers->get('User-Agent'),
            ]);

        $screenshot = $data['screenshot'];
        if ($screenshot instanceof UploadedFile) {
            $email->attachFromPath($screenshot->getPathname(), 'capture.' . ($screenshot->guessExtension() ?? 'png'), $screenshot->getMimeType());
        }

        $mailer->send($email);

        return $this->render('support/_sent.html.twig');
    }
}
