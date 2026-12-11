<?php

namespace App\Controller\Admin;

use App\Entity\ListmonkConnection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\HttpFoundation\RedirectResponse;

final class ListmonkConnectionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ListmonkConnection::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Listmonk-Verbindung')
            ->setEntityLabelInPlural('Listmonk-Verbindungen')
            ->setDefaultSort(['id' => 'ASC'])
            ->setHelp('index', 'Pro Firma eine Listmonk-Verbindung. Kunden werden in die Listmonk-Instanz ihrer Firma synchronisiert (Newsletter-Seite). Mehrere Firmen können dieselbe Instanz mit eigenen Listen nutzen.');
    }

    public function configureActions(Actions $actions): Actions
    {
        $newsletter = Action::new('newsletter', 'Newsletter / Sync', 'fa fa-paper-plane')
            ->linkToCrudAction('openNewsletter');

        return $actions
            ->add(Crud::PAGE_INDEX, $newsletter)
            ->add(Crud::PAGE_EDIT, $newsletter);
    }

    public function openNewsletter(AdminContext $context): RedirectResponse
    {
        $entity = $context->getEntity()->getInstance();
        $id = $entity instanceof ListmonkConnection ? $entity->getId() : null;

        return $this->redirect($this->generateUrl('admin_support_newsletter', array_filter(['connection' => $id])));
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('firma', 'Firma')->setRequired(true);
        yield UrlField::new('apiBase', 'Listmonk-URL')
            ->setHelp('Basis-URL ohne /api, z. B. https://newsletter.no1tuningfiles.com');
        yield TextField::new('apiUser', 'API-Benutzer')
            ->setHelp('In Listmonk unter Admin → Benutzer als Typ „API“ anlegen (Rolle mit Rechten für Abonnenten, Listen, Kampagnen).')
            ->hideOnIndex();
        yield TextField::new('plainApiToken', 'API-Token')
            ->setFormType(PasswordType::class)
            ->setFormTypeOptions(['required' => Crud::PAGE_NEW === $pageName, 'always_empty' => true, 'attr' => ['autocomplete' => 'new-password']])
            ->setHelp(Crud::PAGE_EDIT === $pageName ? 'Leer lassen, um das gespeicherte Token zu behalten.' : 'Wird beim Anlegen des API-Benutzers in Listmonk angezeigt.')
            ->onlyOnForms();
        yield BooleanField::new('hasApiToken', 'Token hinterlegt')->onlyOnIndex()->renderAsSwitch(false);
        yield ChoiceField::new('authType', 'Authentifizierung')
            ->setChoices([
                'Token-Header (Listmonk ≥ v4)' => ListmonkConnection::AUTH_TOKEN,
                'Basic Auth (ältere Versionen)' => ListmonkConnection::AUTH_BASIC,
            ])
            ->hideOnIndex();
        yield ArrayField::new('defaultListIds', 'Standard-Listen (IDs)')
            ->setHelp('Listmonk-Listen-IDs, die beim Sync vorausgewählt sind. Die IDs stehen in Listmonk unter Listen.');
        yield BooleanField::new('preconfirm', 'Abos direkt bestätigen')
            ->setHelp('Aus = Listmonk verschickt bei Double-Opt-In-Listen eine Bestätigungs-Mail.')
            ->hideOnIndex();
        yield BooleanField::new('active', 'Aktiv');
        yield DateTimeField::new('updatedAt', 'Geändert')->onlyOnIndex();
    }
}
