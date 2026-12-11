<?php

namespace Tfd\PartnerWizardBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Tfd\PartnerWizardBundle\Entity\PartnerWizardService;

/**
 * Findet Leistungen per Schlüssel und legt fehlende mit Standardtexten an (Seed-Commands).
 */
final class PartnerWizardServiceCatalog
{
    /** @var array<string, array{0: string, 1: string}> */
    public const DEFAULTS = [
        'stage1' => ['Stage 1', 'Leistungsoptimierung für Kundenfahrzeuge.'],
        'stage2' => ['Stage 2', 'Erweiterte Optimierungen und Umbauten.'],
        'eco' => ['Eco Tuning', 'Verbrauchsoptimierte Abstimmung.'],
        'adblue' => ['AdBlue OFF', 'SCR/AdBlue-bezogene Anfragen.'],
        'dpf' => ['DPF OFF', 'DPF-bezogene Anfragen.'],
        'agr' => ['AGR OFF', 'AGR-bezogene Anfragen.'],
        'vmax' => ['VMax OFF', 'VMax-bezogene Anfragen.'],
        'pops' => ['Pops & Bangs', 'Sound- und Motorsport-Features.'],
        'hardcut' => ['Hardcut', 'Hardcut / Drehzahlbegrenzung.'],
        'dsg' => ['DSG / Getriebe', 'Getriebe- und DSG-Anpassungen.'],
        'diagnose' => ['Diagnose', 'Diagnose- und Fehlersuche-Anfragen.'],
        'coding' => ['Codierung', 'Codierungs- und Anpassungs-Anfragen.'],
    ];

    /** @var array<string, PartnerWizardService> */
    private array $cache = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @param string[] $keys
     * @return PartnerWizardService[]
     */
    public function resolve(array $keys): array
    {
        return array_map(fn (string $key) => $this->get($key), array_values(array_unique($keys)));
    }

    public function get(string $key): PartnerWizardService
    {
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $service = $this->em->getRepository(PartnerWizardService::class)->findOneBy(['serviceKey' => $key]);
        if (!$service instanceof PartnerWizardService) {
            [$title, $text] = self::DEFAULTS[$key] ?? [$key, null];
            $position = array_search($key, array_keys(self::DEFAULTS), true);
            $service = (new PartnerWizardService())
                ->setServiceKey($key)
                ->setTitle($title)
                ->setText($text)
                ->setPriority($position === false ? 500 : ($position + 1) * 10)
                ->setActive(true);
            $this->em->persist($service);
        }

        return $this->cache[$key] = $service;
    }
}
