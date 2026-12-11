<?php

declare(strict_types=1);

namespace App\Portals\SuperadminPortal\Controller;

use App\Brand\Common\Context\SystemType;
use App\Brand\Common\Portal\PortalRuntimeResolver;
use App\Entity\Firma;
use App\Entity\ListmonkConnection;
use App\Entity\ListmonkForm;
use App\Entity\ListmonkFormLayout;
use App\Entity\Portal;
use App\Service\Listmonk\ListmonkApiException;
use App\Service\Listmonk\ListmonkService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Formulare im Superadmin unter Kontakt: Listmonk-Anmeldeformulare je Firma und firmenspezifische Seitenvorlagen.
 */
final class ListmonkFormApiController extends AbstractController
{
    private const MAX_HTML_LENGTH = 200_000;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ListmonkService $listmonk,
        private readonly PortalRuntimeResolver $portalRuntimeResolver,
    ) {
    }

    #[Route('/operations-api/forms', name: 'superadmin_portal_forms_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $criteria = [];
        if ($request->query->has('company_id')) {
            $criteria['firma'] = $this->firmaOrFail($request->query->getInt('company_id'));
        }

        $forms = $this->em->getRepository(ListmonkForm::class)->findBy($criteria, ['name' => 'ASC']);

        return $this->json(['data' => array_map(fn (ListmonkForm $form): array => $this->formatForm($request, $form), $forms)]);
    }

    #[Route('/operations-api/forms', name: 'superadmin_portal_forms_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $form = new ListmonkForm();
        $form->setEmbedKey(bin2hex(random_bytes(12)));
        try {
            $this->applyPayload($form, $this->payload($request));
        } catch (\InvalidArgumentException|NotFoundHttpException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->persist($form);
        $this->em->flush();

        return $this->json(['data' => $this->formatForm($request, $form)], Response::HTTP_CREATED);
    }

    #[Route('/operations-api/forms/{id}', name: 'superadmin_portal_forms_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $form = $this->formOrFail($id);
        try {
            $this->applyPayload($form, $this->payload($request));
        } catch (\InvalidArgumentException|NotFoundHttpException $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->flush();

        return $this->json(['data' => $this->formatForm($request, $form)]);
    }

    #[Route('/operations-api/forms/{id}', name: 'superadmin_portal_forms_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(int $id, Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $this->em->remove($this->formOrFail($id));
        $this->em->flush();

        return $this->json(['data' => ['deleted' => true]]);
    }

    #[Route('/operations-api/forms/lists', name: 'superadmin_portal_forms_lists', methods: ['GET'])]
    public function lists(Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $connection = $this->connectionOrFail($request->query->getInt('company_id'));

        try {
            $lists = $this->listmonk->forConnection($connection)->lists();
        } catch (ListmonkApiException $exception) {
            return $this->json(['message' => 'Listen konnten nicht geladen werden: '.$exception->getMessage()], Response::HTTP_BAD_GATEWAY);
        }

        return $this->json(['data' => array_values(array_map(static fn (array $list): array => [
            'id' => (int) $list['id'],
            'name' => (string) ($list['name'] ?? ''),
            'type' => (string) ($list['type'] ?? ''),
            'optin' => (string) ($list['optin'] ?? ''),
        ], array_filter($lists, static fn ($list): bool => is_array($list) && isset($list['id']))))]);
    }

    #[Route('/operations-api/forms/layouts/{companyId}', name: 'superadmin_portal_forms_layout_show', requirements: ['companyId' => '\d+'], methods: ['GET'])]
    public function showLayout(int $companyId, Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $firma = $this->firmaOrFail($companyId);

        return $this->json(['data' => ['company_id' => $companyId, 'html' => $this->layoutFor($firma)?->getHtml() ?? '']]);
    }

    #[Route('/operations-api/forms/layouts/{companyId}', name: 'superadmin_portal_forms_layout_update', requirements: ['companyId' => '\d+'], methods: ['PUT'])]
    public function updateLayout(int $companyId, Request $request): JsonResponse
    {
        $this->assertOperationsRequest($request);
        $firma = $this->firmaOrFail($companyId);
        $data = $this->jsonBody($request);
        $html = trim((string) ($data['html'] ?? ''));
        if ('' === $html || strlen($html) > self::MAX_HTML_LENGTH) {
            return $this->json(['message' => 'Das Layout-HTML ist leer oder zu groß.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $layout = $this->layoutFor($firma);
        if (!$layout instanceof ListmonkFormLayout) {
            $layout = (new ListmonkFormLayout())->setFirma($firma);
            $this->em->persist($layout);
        }
        $layout->setHtml($html);
        $this->em->flush();

        return $this->json(['data' => ['company_id' => $companyId, 'html' => $html]]);
    }

    private function assertOperationsRequest(Request $request): void
    {
        if (SystemType::SUPERADMIN === (string) $request->attributes->get('_brand_system_type', '')) {
            return;
        }

        $portal = $this->portalRuntimeResolver->requirePortalSystem($request);
        if (Portal::TYPE_SUPERADMIN_PORTAL !== $portal->getPortalType()) {
            throw new NotFoundHttpException('Superadmin operations API not available for this portal.');
        }
    }

    /**
     * @return array{name: string, company_id: int, list_ids: list<int>, preconfirm: bool, active: bool, html: string}
     */
    private function payload(Request $request): array
    {
        $data = $this->jsonBody($request);
        $name = trim((string) ($data['name'] ?? ''));
        $html = trim((string) ($data['html'] ?? ''));
        $listIds = array_values(array_unique(array_map('intval', is_array($data['list_ids'] ?? null) ? $data['list_ids'] : [])));
        $listIds = array_values(array_filter($listIds, static fn (int $id): bool => $id > 0));
        $companyId = (int) ($data['company_id'] ?? 0);

        if ('' === $name || mb_strlen($name) > 180) {
            throw new \InvalidArgumentException('Bitte einen Namen für das Formular angeben.');
        }
        if ('' === $html || strlen($html) > self::MAX_HTML_LENGTH) {
            throw new \InvalidArgumentException('Das Formular-HTML ist leer oder zu groß.');
        }
        if ([] === $listIds) {
            throw new \InvalidArgumentException('Bitte mindestens eine Liste auswählen.');
        }
        $this->connectionOrFail($companyId);

        return [
            'name' => $name,
            'company_id' => $companyId,
            'list_ids' => $listIds,
            'preconfirm' => (bool) ($data['preconfirm'] ?? false),
            'active' => (bool) ($data['active'] ?? true),
            'html' => $html,
        ];
    }

    /**
     * @param array{name: string, company_id: int, list_ids: list<int>, preconfirm: bool, active: bool, html: string} $payload
     */
    private function applyPayload(ListmonkForm $form, array $payload): void
    {
        $form
            ->setName($payload['name'])
            ->setFirma($this->firmaOrFail($payload['company_id']))
            ->setListIds($payload['list_ids'])
            ->setPreconfirm($payload['preconfirm'])
            ->setActive($payload['active'])
            ->setHtml($payload['html']);
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonBody(Request $request): array
    {
        $data = json_decode($request->getContent(), true);

        return is_array($data) ? $data : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatForm(Request $request, ListmonkForm $form): array
    {
        $showUrl = $this->generateUrl('app_listmonk_form_show', ['embedKey' => $form->getEmbedKey()], UrlGeneratorInterface::ABSOLUTE_URL);
        $embedUrl = $this->generateUrl('app_listmonk_form_embed_js', ['embedKey' => $form->getEmbedKey()], UrlGeneratorInterface::ABSOLUTE_URL);

        return [
            'id' => $form->getId(),
            'name' => $form->getName(),
            'company_id' => $form->getFirma()?->getId(),
            'company_name' => $form->getFirma()?->getName(),
            'list_ids' => $form->getListIds(),
            'preconfirm' => $form->isPreconfirm(),
            'active' => $form->isActive(),
            'html' => $form->getHtml(),
            'embed_key' => $form->getEmbedKey(),
            'show_url' => $showUrl,
            'page_url' => $this->generateUrl('app_listmonk_form_page', ['embedKey' => $form->getEmbedKey()], UrlGeneratorInterface::ABSOLUTE_URL),
            'embed_code' => sprintf('<script src="%s" async></script>', $embedUrl),
            'updated_at' => ($form->getUpdatedAt() ?? $form->getCreatedAt())->format(\DATE_ATOM),
        ];
    }

    private function formOrFail(int $id): ListmonkForm
    {
        return $this->em->getRepository(ListmonkForm::class)->find($id)
            ?? throw new NotFoundHttpException('Formular nicht gefunden.');
    }

    private function firmaOrFail(int $id): Firma
    {
        return $this->em->getRepository(Firma::class)->find($id)
            ?? throw new NotFoundHttpException('Firma nicht gefunden.');
    }

    private function connectionOrFail(int $companyId): ListmonkConnection
    {
        $connection = $this->em->getRepository(ListmonkConnection::class)->findOneBy(['firma' => $this->firmaOrFail($companyId), 'active' => true]);

        return $connection instanceof ListmonkConnection
            ? $connection
            : throw new NotFoundHttpException('Für diese Firma ist keine aktive Listmonk-Verbindung hinterlegt.');
    }

    private function layoutFor(Firma $firma): ?ListmonkFormLayout
    {
        return $this->em->getRepository(ListmonkFormLayout::class)->findOneBy(['firma' => $firma]);
    }
}
