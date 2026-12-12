<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Security;

use App\Entity\Kunde;
use App\Repository\KundeRepository;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

final class TuningfilesDownloadPortalUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly KundeRepository $kundeRepository,
        private readonly TuningfilesDownloadPortalAccessChecker $accessChecker,
    ) {
    }

    public function findCustomer(string $email): ?Kunde
    {
        $email = mb_strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $customers = $this->kundeRepository->createQueryBuilder('k')
            ->innerJoin('k.firma', 'f')
            ->andWhere('LOWER(k.email) = :email')
            ->andWhere('UPPER(f.kuerzel) = :code')
            ->setParameter('email', $email)
            ->setParameter('code', TuningfilesDownloadPortalAccessChecker::COMPANY_CODE)
            ->orderBy('k.id', 'ASC')
            ->getQuery()
            ->getResult();

        foreach ($customers as $customer) {
            if ($customer instanceof Kunde && $this->accessChecker->canAccess($customer)) {
                return $customer;
            }
        }

        return null;
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $customer = $this->findCustomer($identifier);
        if (!$customer instanceof Kunde) {
            $exception = new UserNotFoundException('Customer was not found for this portal.');
            $exception->setUserIdentifier($identifier);

            throw $exception;
        }

        return new TuningfilesDownloadPortalCustomerUser($customer);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof TuningfilesDownloadPortalCustomerUser) {
            throw new UnsupportedUserException(sprintf('Unsupported user class "%s".', $user::class));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return $class === TuningfilesDownloadPortalCustomerUser::class;
    }
}
