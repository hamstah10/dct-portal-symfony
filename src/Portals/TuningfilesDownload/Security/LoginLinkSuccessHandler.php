<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Security;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

final class LoginLinkSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        $user = $token->getUser();
        if ($user instanceof TuningfilesDownloadPortalCustomerUser) {
            $user->getCustomer()->setLastLoginAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }

        return new RedirectResponse('/');
    }
}
