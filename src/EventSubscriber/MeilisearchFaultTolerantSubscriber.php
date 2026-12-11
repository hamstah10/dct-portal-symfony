<?php

namespace App\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Meilisearch\Bundle\SearchManagerInterface;
use Psr\Log\LoggerInterface;

final class MeilisearchFaultTolerantSubscriber
{
    private const BATCH_SIZE = 500;

    private bool $suspended = false;

    /** @var array<class-string, array<int|string, true>> Während der Aussetzung gespeicherte Entitäten (Klasse → IDs). */
    private array $pending = [];

    public function __construct(
        private readonly SearchManagerInterface $searchManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Setzt die Einzel-Indizierung aus (z. B. für große Scraper-Importe); gespeicherte Entitäten werden nur gemerkt.
     * Mit resume() werden sie gesammelt nachindiziert.
     */
    public function suspend(): void
    {
        $this->suspended = true;
        $this->pending = [];
    }

    /**
     * Beendet die Aussetzung und indiziert die gemerkten Entitäten in Blöcken nach.
     *
     * @return int Anzahl nachindizierter Entitäten
     */
    public function resume(EntityManagerInterface $entityManager): int
    {
        $this->suspended = false;
        $pending = $this->pending;
        $this->pending = [];

        $count = 0;
        foreach ($pending as $class => $ids) {
            foreach (array_chunk(array_keys($ids), self::BATCH_SIZE) as $chunk) {
                try {
                    $entities = $entityManager->getRepository($class)->findBy(['id' => $chunk]);
                    if ([] !== $entities) {
                        $this->searchManager->index($entities);
                        $count += \count($entities);
                    }
                } catch (\Throwable $e) {
                    $this->logger->warning(sprintf('Meilisearch indexing failed (resume %s): %s', $class, $e->getMessage()));
                }
            }
        }

        return $count;
    }

    public function postUpdate(LifecycleEventArgs $args): void
    {
        $this->indexOrRemember($args->getObject(), 'postUpdate');
    }

    public function postPersist(LifecycleEventArgs $args): void
    {
        $this->indexOrRemember($args->getObject(), 'postPersist');
    }

    public function preRemove(LifecycleEventArgs $args): void
    {
        $object = $args->getObject();
        if ($this->suspended) {
            // Gelöschte Entitäten lassen sich später nicht mehr laden; aus der Merkliste nehmen und sofort entfernen.
            $id = method_exists($object, 'getId') ? $object->getId() : null;
            if (null !== $id) {
                unset($this->pending[$object::class][$id]);
            }
        }

        try {
            $this->searchManager->remove($object);
        } catch (\Throwable $e) {
            $this->logger->warning('Meilisearch indexing failed (preRemove): ' . $e->getMessage());
        }
    }

    private function indexOrRemember(object $object, string $event): void
    {
        if ($this->suspended) {
            if ($this->searchManager->isSearchable($object) && method_exists($object, 'getId') && null !== $object->getId()) {
                $this->pending[$object::class][$object->getId()] = true;
            }

            return;
        }

        try {
            $this->searchManager->index($object);
        } catch (\Throwable $e) {
            $this->logger->warning(sprintf('Meilisearch indexing failed (%s): %s', $event, $e->getMessage()));
        }
    }
}
