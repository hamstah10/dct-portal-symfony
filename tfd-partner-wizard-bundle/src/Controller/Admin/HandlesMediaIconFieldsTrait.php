<?php

namespace Tfd\PartnerWizardBundle\Controller\Admin;

use App\Entity\MediaAsset;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Icon-Felder (Media Manager, Upload, URL) für Entitäten mit
 * getMediaAsset()/setMediaAsset(), getIcon()/setIcon(), getUploadedIcon()/setUploadedIcon() und getTitle().
 */
trait HandlesMediaIconFieldsTrait
{
    use HandlesImageUploadsTrait;

    /**
     * @return iterable<object>
     */
    protected function mediaIconFields(): iterable
    {
        yield TextField::new('mediaAsset', 'Icon')
            ->onlyOnIndex()
            ->renderAsHtml()
            ->formatValue(fn (mixed $value, object $entity): string => $this->renderIconThumb($entity));
        yield AssociationField::new('mediaAsset', 'Icon (Media Manager)')
            ->renderAsNativeWidget()
            ->onlyOnForms()
            ->setRequired(false)
            ->setFormTypeOption('placeholder', 'Icon auswaehlen')
            ->setFormTypeOption('attr', [
                'data-stage-icon-media-select' => '1',
                'data-placeholder' => 'Icon auswaehlen',
            ])
            ->setFormTypeOption('choice_attr', static function (?MediaAsset $mediaAsset, string $key, mixed $value): array {
                if (!$mediaAsset instanceof MediaAsset) {
                    return [];
                }

                $filePath = trim((string) $mediaAsset->getFilePath());
                if ('' === $filePath) {
                    return [];
                }

                if (!str_starts_with($filePath, '/') && !preg_match('#^https?://#i', $filePath)) {
                    $filePath = '/' . $filePath;
                }

                return [
                    'data-image' => $filePath,
                    'data-name' => $mediaAsset->getName(),
                ];
            })
            ->setQueryBuilder(static function (QueryBuilder $queryBuilder): QueryBuilder {
                $rootAlias = (string) (current($queryBuilder->getRootAliases()) ?: 'entity');

                return $queryBuilder
                    ->resetDQLPart('orderBy')
                    ->andWhere(sprintf('%s.active = :active', $rootAlias))
                    ->andWhere(sprintf('%s.mediaType IN (:mediaTypes)', $rootAlias))
                    ->setParameter('active', true)
                    ->setParameter('mediaTypes', [MediaAsset::TYPE_ICON, MediaAsset::TYPE_IMAGE])
                    ->orderBy(sprintf('%s.name', $rootAlias), 'ASC');
            });
        yield TextField::new('icon', 'Icon-URL (manuell)')->onlyOnForms()->setHelp('Alternative zum Media Manager oder Datei-Upload: direkte Bild-URL.');
        yield Field::new('uploadedIcon', 'Icon hochladen')
            ->onlyOnForms()
            ->setFormType(FileType::class)
            ->setFormTypeOptions([
                'required' => false,
                'attr' => ['accept' => 'image/*'],
            ])
            ->setHelp('Wird im Media Manager abgelegt und als Icon gesetzt.');
        yield TextField::new('mediaAsset', 'Icon Vorschau')
            ->onlyOnDetail()
            ->renderAsHtml()
            ->formatValue(fn (mixed $value, object $entity): string => $this->renderSingleImagePreview($entity->getMediaAsset()?->getFilePath() ?? $entity->getIcon()));
    }

    protected function renderIconThumb(object $entity): string
    {
        $path = $entity->getMediaAsset()?->getFilePath() ?? $entity->getIcon();
        if (null === $path || '' === trim($path)) {
            return '<span class="text-muted">–</span>';
        }

        $url = preg_match('#^https?://#i', $path) ? $path : '/' . ltrim(trim($path), '/');

        return sprintf('<img src="%s" alt="" style="width:32px;height:32px;object-fit:contain;">', htmlspecialchars($url, ENT_QUOTES, 'UTF-8'));
    }

    protected function handleMediaIconUpload(object $entity, EntityManagerInterface $entityManager, string $uploadDir, string $fallbackName): void
    {
        $upload = $entity->getUploadedIcon();
        if (!$upload instanceof UploadedFile || !$upload->isValid()) {
            return;
        }

        $mimeType = $upload->getClientMimeType() ?: $upload->getMimeType();
        if (!str_starts_with((string) $mimeType, 'image/')) {
            return;
        }

        // Größe vor dem Verschieben lesen – danach existiert die Temp-Datei nicht mehr.
        $fileSize = $upload->getSize();
        $path = $this->storeSingleUpload($upload, $uploadDir);
        if (null === $path) {
            return;
        }

        $title = trim((string) $entity->getTitle());
        $asset = new MediaAsset();
        $asset->setName($title !== '' ? $title . ' Icon' : $fallbackName);
        $asset->setFilePath($path);
        $asset->setMimeType(trim((string) $mimeType) !== '' ? trim($mimeType) : null);
        $asset->setFileSize(is_int($fileSize) ? $fileSize : null);
        $asset->setMediaType(MediaAsset::TYPE_IMAGE);

        $entityManager->persist($asset);
        $entity->setMediaAsset($asset);
        $entity->setUploadedIcon(null);
    }
}
