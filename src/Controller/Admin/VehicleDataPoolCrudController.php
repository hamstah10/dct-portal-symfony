<?php

namespace App\Controller\Admin;

use App\Entity\VehicleDataPool;
use App\Service\VehicleDataPoolPurger;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminCrud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

#[AdminCrud(routePath: '/fahrzeugdatenbank/data-pools', routeName: 'admin_vehicle_data_pool')]
final class VehicleDataPoolCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly VehicleDataPoolPurger $vehicleDataPoolPurger,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return VehicleDataPool::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        $purgePoolAction = Action::new('purgePool', 'Datenpool löschen')
            ->setIcon('iconamoon:trash-bold')
            ->setCssClass('btn btn-outline-danger')
            ->linkToCrudAction('purge')
            ->displayIf(static fn (?VehicleDataPool $pool): bool => null !== $pool);

        return $actions
            ->add(Crud::PAGE_INDEX, $purgePoolAction)
            ->add(Crud::PAGE_DETAIL, $purgePoolAction);
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Datenbestand')
            ->setEntityLabelInPlural('Datenbestände');
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm()->hideOnIndex(),
            BooleanField::new('active')
                ->renderAsSwitch(Crud::PAGE_INDEX !== $pageName)
                ->setTemplatePath(Crud::PAGE_INDEX === $pageName
                    ? 'admin/vehicle_data_pool/field/active_badge.html.twig'
                    : '@EasyAdmin/crud/field/boolean.html.twig'),
            TextField::new('name'),
            TextField::new('poolKey', 'Key'),
            TextareaField::new('description')->setRequired(false),
            AssociationField::new('vehicleTypes', 'Fahrzeugtypen'),

            FormField::addFieldset('Sichtbare Inhalte')
                ->setHelp('Steuert, welche Inhalte in der API-Antwort dieses Datenbestands enthalten sind.'),
            BooleanField::new('showPrices', 'Preise anzeigen'),
            BooleanField::new('showHints', 'Hinweise anzeigen'),
            BooleanField::new('showGearbox', 'Getriebe anzeigen'),
            BooleanField::new('showDyno', 'Dyno-Chart anzeigen'),
            BooleanField::new('showEcoStage', 'Eco-Stage anzeigen'),
        ];
    }

    #[AdminRoute(path: '/{entityId}/purge', name: 'purge', options: ['methods' => ['GET', 'POST']])]
    public function purge(AdminContext $context, Request $request): Response
    {
        $pool = $context->getEntity()->getInstance();
        $indexUrl = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(self::class)
            ->setAction(Action::INDEX)
            ->generateUrl();

        if (!$pool instanceof VehicleDataPool || null === $pool->getId()) {
            $this->addFlash('danger', 'Der ausgewählte Datenpool konnte nicht gefunden werden.');

            return $this->redirect($indexUrl);
        }

        $tokenId = 'purge_pool_' . $pool->getId();
        if (!$request->isMethod('POST')) {
            return $this->render('admin/vehicle_data_pool/purge_confirm.html.twig', [
                'pool' => $pool,
                'preview' => $this->vehicleDataPoolPurger->preview($pool),
                'csrf_token' => $this->container->get('security.csrf.token_manager')->getToken($tokenId)->getValue(),
                'cancel_url' => $indexUrl,
            ]);
        }

        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Ungültiges Sicherheits-Token.');

            return $this->redirect($indexUrl);
        }

        $force = $request->request->getBoolean('force');
        $name = $pool->getName();
        try {
            $report = $this->vehicleDataPoolPurger->purge($pool, $force);
            $this->entityManager->clear();
            $this->addFlash('success', sprintf(
                'Der Datenpool "%s" wurde vollständig entfernt. Backup: %s · %d Dateien gelöscht · Suchindex: %s',
                $name,
                $report['backup'],
                $report['files'],
                implode('; ', $report['meili'])
            ));
        } catch (\Throwable $exception) {
            $this->addFlash('danger', 'Der Datenpool konnte nicht gelöscht werden: ' . $exception->getMessage());
        }

        return $this->redirect($indexUrl);
    }
}
