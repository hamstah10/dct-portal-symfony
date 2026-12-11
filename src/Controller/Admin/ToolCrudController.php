<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Tool;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\UX\Dropzone\Form\DropzoneType;

/** Tools der Tool-Hersteller (z. B. Alientech: KTag, Kess2, Kess3) mit ihren Methoden. */
#[AdminCrud(routePath: '/fahrzeugdatenbank/tool', routeName: 'admin_tool')]
final class ToolCrudController extends AbstractCrudController
{
    use HandlesImageUploadsTrait;

    public static function getEntityFqcn(): string
    {
        return Tool::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Tool')
            ->setEntityLabelInPlural('Tools')
            ->setDefaultSort(['toolManufacturer' => 'ASC', 'sorting' => 'ASC', 'name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            AssociationField::new('toolManufacturer', 'Tool-Hersteller')
                ->setRequired(true),
            TextField::new('name', 'Name')->setHelp('z. B. KTag, Kess2, Kess3'),
            TextField::new('slug', 'Slug')->hideOnIndex(),
            AssociationField::new('methodes', 'Methoden')
                ->setFormTypeOption('multiple', true)
                ->setFormTypeOption('by_reference', false),
            BooleanField::new('active', 'Aktiv'),
            IntegerField::new('sorting', 'Sortierung')->hideOnIndex(),
            TextField::new('image', 'Bild')
                ->hideOnForm()
                ->renderAsHtml()
                ->formatValue(fn (?string $value): string => $this->renderImagePreview($value)),
            TextareaField::new('beschreibung', 'Beschreibung')->hideOnIndex(),
            Field::new('uploadedImage', 'Bild hochladen')
                ->onlyOnForms()
                ->setFormType(DropzoneType::class)
                ->setFormTypeOptions([
                    'required' => false,
                    'attr' => ['accept' => 'image/*'],
                ]),
        ];
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->applyUpload($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->applyUpload($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function applyUpload(object $entity): void
    {
        if (!$entity instanceof Tool) {
            return;
        }

        $path = $this->storeSingleUpload($entity->getUploadedImage(), 'uploads/tool');
        if (null !== $path) {
            $entity->setImage($path);
        }
        $entity->setUploadedImage(null);
    }

    private function renderImagePreview(?string $value): string
    {
        $path = trim((string) ($value ?? ''));
        if ('' === $path) {
            return '<span class="text-muted">Kein Bild</span>';
        }

        $url = htmlspecialchars('/'.ltrim($path, '/'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return sprintf('<img src="%s" alt="" style="width:40px;height:40px;object-fit:contain;">', $url);
    }
}
