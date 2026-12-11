<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\EcuOptionMaster;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Ordnet Options-Bezeichnungen aus Scrapern/Anbietern einer Master-Option zu (Nomenklatur).
 * Verglichen wird normalisiert (Gross-/Kleinschreibung, Umlaute, Sonderzeichen egal) gegen Name, Slug und Aliase des Masters.
 */
final class EcuOptionMasterMatcher
{
    /** @var array<string, EcuOptionMaster>|null */
    private ?array $index = null;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public static function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = strtr($value, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', '&' => 'and', '+' => 'plus']);

        return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
    }

    public function match(?string ...$candidates): ?EcuOptionMaster
    {
        $index = $this->index();
        foreach ($candidates as $candidate) {
            $key = null === $candidate ? '' : self::normalize($candidate);
            if ('' !== $key && isset($index[$key])) {
                return $index[$key];
            }
        }

        return null;
    }

    public function reset(): void
    {
        $this->index = null;
    }

    /**
     * @return array<string, EcuOptionMaster>
     */
    private function index(): array
    {
        if (null !== $this->index) {
            return $this->index;
        }

        $index = [];
        $masters = $this->entityManager->getRepository(EcuOptionMaster::class)->findBy([], ['id' => 'ASC']);
        // Namen und Slugs haben Vorrang vor Aliasen, damit ein Alias nie einen echten Master-Namen ueberschreibt.
        foreach ($masters as $master) {
            foreach ([$master->getName(), (string) $master->getSlug()] as $label) {
                $key = self::normalize($label);
                if ('' !== $key) {
                    $index[$key] ??= $master;
                }
            }
        }
        foreach ($masters as $master) {
            foreach ($master->getAliasList() as $alias) {
                $key = self::normalize($alias);
                if ('' !== $key) {
                    $index[$key] ??= $master;
                }
            }
        }

        return $this->index = $index;
    }
}
