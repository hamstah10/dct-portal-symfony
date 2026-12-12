<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\EventListener;

use App\Entity\Abo;
use App\Entity\ApiToken;
use App\Entity\ChiptuningWidgetConfig;
use App\Entity\WebsiteWidgetConfig;
use App\Portals\TuningfilesDownload\Service\PortalWidgetService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;

/**
 * Wird ein Abo gelöscht, fallen das Website-Widget und dessen API-Token weg,
 * die das Buchungsportal eigens für dieses Abo angelegt hat.
 * Übernommene, schon vorher vorhandene Widgets und geteilte Tokens bleiben unangetastet.
 */
#[AsEntityListener(event: Events::preRemove, method: 'preRemove', entity: Abo::class)]
final class AboCleanupListener
{
    public function preRemove(Abo $abo, PreRemoveEventArgs $args): void
    {
        $widgetId = PortalWidgetService::createdWidgetId($abo);
        if (null === $widgetId) {
            return;
        }

        $em = $args->getObjectManager();
        $widget = $em->find(WebsiteWidgetConfig::class, $widgetId);
        if (!$widget instanceof WebsiteWidgetConfig) {
            return;
        }

        $token = $widget->getApiToken();
        $em->remove($widget);

        if (!$token instanceof ApiToken || null === $token->getId()) {
            return;
        }
        $sharedWebsite = (int) $em->createQuery('SELECT COUNT(w.id) FROM ' . WebsiteWidgetConfig::class . ' w WHERE w.apiToken = :t AND w.id <> :id')
            ->setParameter('t', $token)->setParameter('id', $widgetId)->getSingleScalarResult();
        $sharedChiptuning = (int) $em->createQuery('SELECT COUNT(c.id) FROM ' . ChiptuningWidgetConfig::class . ' c WHERE c.apiToken = :t')
            ->setParameter('t', $token)->getSingleScalarResult();
        if (0 === $sharedWebsite && 0 === $sharedChiptuning) {
            $em->remove($token);
        }
    }
}
