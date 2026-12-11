<?php

namespace Tfd\PartnerWizardBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardClient;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardFeature;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardPackage;

/**
 * Ordnet einem Paket Features per Titel zu und legt fehlende Features für den Client an
 * (z. B. für Seed-Commands). Vorhandene Features (Client oder global) werden wiederverwendet.
 */
final class PartnerWizardFeatureService
{
    /** @var array<string, PartnerWizardFeature> */
    private array $created = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @param string[] $titles
     */
    public function assignByTitles(PartnerWizardPackage $package, array $titles): void
    {
        foreach ($package->getFeatures()->toArray() as $feature) {
            $package->removeFeature($feature);
        }

        $client = $package->getClient();
        foreach (array_values($titles) as $index => $title) {
            $title = trim((string) $title);
            if ($title !== '') {
                $package->addFeature($this->findOrCreate($client, $title, ($index + 1) * 10));
            }
        }
    }

    public function findOrCreate(?PartnerWizardClient $client, string $title, int $priority = 100): PartnerWizardFeature
    {
        $cacheKey = spl_object_id($client ?? $this) . '|' . mb_strtolower($title);
        if (isset($this->created[$cacheKey])) {
            return $this->created[$cacheKey];
        }

        $repository = $this->em->getRepository(PartnerWizardFeature::class);
        $feature = $repository->findOneBy(['client' => $client, 'title' => $title])
            ?? $repository->findOneBy(['client' => null, 'title' => $title]);

        if (!$feature instanceof PartnerWizardFeature) {
            $feature = (new PartnerWizardFeature())
                ->setClient($client)
                ->setTitle($title)
                ->setPriority($priority)
                ->setActive(true);
            $this->em->persist($feature);
        }

        return $this->created[$cacheKey] = $feature;
    }
}
