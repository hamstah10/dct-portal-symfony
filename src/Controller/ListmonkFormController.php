<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\ListmonkConnection;
use App\Entity\ListmonkForm;
use App\Entity\ListmonkFormLayout;
use App\Service\Listmonk\ListmonkApiException;
use App\Service\Listmonk\ListmonkService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Öffentliche Listmonk-Formulare zum Einbinden per Embed-Skript (Muster wie der Website-Widget-Konfigurator).
 */
final class ListmonkFormController extends AbstractController
{
    private const LAYOUT_PLACEHOLDER = '{{form}}';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ListmonkService $listmonk,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/form/{embedKey}/embed', name: 'app_listmonk_form_embed_js', requirements: ['embedKey' => '[A-Za-z0-9_-]+'], methods: ['GET'])]
    public function embedScript(string $embedKey): Response
    {
        $form = $this->resolveForm($embedKey);
        if (!$form instanceof ListmonkForm) {
            return new Response('console.error("Formular nicht gefunden.");', Response::HTTP_NOT_FOUND, ['Content-Type' => 'application/javascript; charset=UTF-8']);
        }

        $formUrl = $this->generateUrl('app_listmonk_form_show', ['embedKey' => $form->getEmbedKey()], UrlGeneratorInterface::ABSOLUTE_URL);
        $script = <<<'JS'
(function () {
    var currentScript = document.currentScript;
    var target = currentScript ? document.createElement('div') : null;
    if (!target) {
        return;
    }
    currentScript.parentNode.insertBefore(target, currentScript);
    var iframe = document.createElement('iframe');
    iframe.src = __FORM_URL__;
    iframe.width = '100%';
    iframe.height = '320';
    iframe.setAttribute('frameborder', '0');
    iframe.setAttribute('loading', 'lazy');
    iframe.style.border = '0';
    iframe.style.width = '100%';
    iframe.style.height = '320px';
    iframe.style.display = 'block';
    iframe.style.background = 'transparent';
    window.addEventListener('message', function (event) {
        if (event.source !== iframe.contentWindow) {
            return;
        }
        var data = event.data || {};
        if (data.type !== 'tuningfux-form-height') {
            return;
        }
        var nextHeight = Math.max(160, Math.ceil(Number(data.height) || 0));
        iframe.height = String(nextHeight);
        iframe.style.height = nextHeight + 'px';
    });
    target.appendChild(iframe);
})();
JS;

        return new Response(str_replace('__FORM_URL__', (string) json_encode($formUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG), $script), Response::HTTP_OK, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    #[Route('/form/{embedKey}', name: 'app_listmonk_form_show', requirements: ['embedKey' => '[A-Za-z0-9_-]+'], methods: ['GET'])]
    public function show(string $embedKey): Response
    {
        $form = $this->resolveForm($embedKey);
        if (!$form instanceof ListmonkForm) {
            return new Response('Formular nicht gefunden.', Response::HTTP_NOT_FOUND);
        }

        $document = '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<style>html,body{margin:0;background:transparent;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}</style>'
            .'</head><body>'.$form->getHtml().$this->submitScript($form).'</body></html>';

        return new Response($document, Response::HTTP_OK, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => 'frame-ancestors *',
        ]);
    }

    #[Route('/form/{embedKey}/seite', name: 'app_listmonk_form_page', requirements: ['embedKey' => '[A-Za-z0-9_-]+'], methods: ['GET'])]
    public function page(string $embedKey): Response
    {
        $form = $this->resolveForm($embedKey);
        if (!$form instanceof ListmonkForm) {
            return new Response('Formular nicht gefunden.', Response::HTTP_NOT_FOUND);
        }

        $layout = $this->em->getRepository(ListmonkFormLayout::class)->findOneBy(['firma' => $form->getFirma()]);
        $template = $layout instanceof ListmonkFormLayout && '' !== trim($layout->getHtml())
            ? $layout->getHtml()
            : '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'.htmlspecialchars($form->getName(), ENT_QUOTES).'</title></head><body>'.self::LAYOUT_PLACEHOLDER.'</body></html>';

        $block = $form->getHtml().$this->submitScript($form);
        $document = str_contains($template, self::LAYOUT_PLACEHOLDER)
            ? str_replace(self::LAYOUT_PLACEHOLDER, $block, $template)
            : $template.$block;

        return new Response($document, Response::HTTP_OK, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    #[Route('/form/{embedKey}/api/submit', name: 'app_listmonk_form_submit', requirements: ['embedKey' => '[A-Za-z0-9_-]+'], methods: ['POST'])]
    public function submit(string $embedKey, Request $request): JsonResponse
    {
        $form = $this->resolveForm($embedKey);
        if (!$form instanceof ListmonkForm) {
            return $this->json(['message' => 'Formular nicht gefunden.'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        $data = is_array($data) ? $data : [];
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        $action = (string) ($data['action'] ?? 'subscribe');

        if (mb_strlen($email) > 180 || false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json(['message' => 'Bitte geben Sie eine gültige E-Mail-Adresse an.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!in_array($action, ['subscribe', 'unsubscribe'], true)) {
            return $this->json(['message' => 'Ungültige Aktion.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $connection = $this->connectionFor($form);
        if (!$connection instanceof ListmonkConnection) {
            return $this->json(['message' => 'Die Anmeldung ist derzeit nicht verfügbar.'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        try {
            $service = $this->listmonk->forConnection($connection);
            if ('unsubscribe' === $action) {
                $service->unsubscribeFromLists($email, $form->getListIds());

                return $this->json(['message' => 'Sie wurden abgemeldet.']);
            }

            $result = $service->upsertSubscriber($email, $name, $form->getListIds(), [], $form->isPreconfirm());
            if ('blocklisted' === $result['action']) {
                return $this->json(['message' => 'Diese Adresse kann nicht angemeldet werden.'], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return $this->json(['message' => 'Vielen Dank! Ihre Anmeldung wurde gespeichert.']);
        } catch (ListmonkApiException $exception) {
            $this->logger->error('Listmonk-Formular konnte nicht verarbeitet werden.', ['embedKey' => $embedKey, 'error' => $exception->getMessage()]);

            return $this->json(['message' => 'Die Anmeldung ist derzeit nicht möglich. Bitte versuchen Sie es später erneut.'], Response::HTTP_BAD_GATEWAY);
        }
    }

    private function resolveForm(string $embedKey): ?ListmonkForm
    {
        $form = $this->em->getRepository(ListmonkForm::class)->findOneBy(['embedKey' => $embedKey]);

        return $form instanceof ListmonkForm && $form->isActive() ? $form : null;
    }

    private function connectionFor(ListmonkForm $form): ?ListmonkConnection
    {
        $connection = $this->em->getRepository(ListmonkConnection::class)->findOneBy(['firma' => $form->getFirma(), 'active' => true]);

        return $connection instanceof ListmonkConnection ? $connection : null;
    }

    /**
     * Fängt das Absenden im Formular-HTML ab und sendet es als JSON an die Submit-Route. Aktion je Button über data-action.
     */
    private function submitScript(ListmonkForm $form): string
    {
        $endpoint = $this->generateUrl('app_listmonk_form_submit', ['embedKey' => $form->getEmbedKey()], UrlGeneratorInterface::ABSOLUTE_PATH);
        $script = <<<'JS'
<script>
(function () {
    var endpoint = __ENDPOINT__;
    function sendHeight() {
        try {
            window.parent.postMessage({ type: 'tuningfux-form-height', height: document.documentElement.scrollHeight }, '*');
        } catch (error) {
            // Kein übergeordnetes Fenster (Seite direkt aufgerufen) – Höhe muss nicht gemeldet werden.
        }
    }
    function showStatus(form, text, ok) {
        var el = form.querySelector('[data-form-status]');
        if (!el) {
            el = document.createElement('p');
            el.setAttribute('data-form-status', '');
            form.appendChild(el);
        }
        el.textContent = text;
        el.style.color = ok ? 'inherit' : '#b91c1c';
        sendHeight();
    }
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        event.preventDefault();
        var submitter = event.submitter;
        var action = (submitter && submitter.getAttribute('data-action')) || form.getAttribute('data-action') || 'subscribe';
        var emailField = form.querySelector('[name="email"]');
        var nameField = form.querySelector('[name="name"]');
        var payload = {
            email: emailField ? emailField.value.trim() : '',
            name: nameField ? nameField.value.trim() : '',
            action: action
        };
        showStatus(form, '…', true);
        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        }).then(function (response) {
            return response.json().then(function (data) { return { ok: response.ok, data: data }; });
        }).then(function (result) {
            showStatus(form, (result.data && result.data.message) || 'Fehler', result.ok);
        }).catch(function () {
            showStatus(form, 'Die Anmeldung ist derzeit nicht möglich.', false);
        });
    }, true);
    window.addEventListener('load', sendHeight);
    if (window.ResizeObserver) {
        new ResizeObserver(sendHeight).observe(document.body);
    }
    sendHeight();
})();
</script>
JS;

        return str_replace('__ENDPOINT__', (string) json_encode($endpoint, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG), $script);
    }
}
