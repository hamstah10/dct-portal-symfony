<?php

declare(strict_types=1);

namespace App\Portals\TuningfilesDownload\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Buchungsportal buchung.tuningfiles-download.com.
 *
 * Liefert das eigenständige React-/Vite-Frontend (Kundenportal) aus
 * public/assets/portals/tuningfiles_download/react aus. Die API-Routen
 * werden später in portal-config.json eingetragen.
 */
final class PortalSpaController extends AbstractController
{
    private const ASSET_DIR = '/public/assets/portals/tuningfiles_download/react';
    private const ASSET_URL = '/assets/portals/tuningfiles_download/react';

    #[Route('/portal-config.json', name: 'tfdl_portal_config', methods: ['GET'])]
    public function config(): Response
    {
        $content = $this->readAsset('portal-config.json');

        return new Response($content, Response::HTTP_OK, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    #[Route('/logo.png', name: 'tfdl_portal_logo', methods: ['GET'])]
    public function logo(): BinaryFileResponse
    {
        return new BinaryFileResponse($this->assetPath('logo.png'));
    }

    #[Route('/favicon.svg', name: 'tfdl_portal_favicon', methods: ['GET'])]
    public function favicon(): BinaryFileResponse
    {
        $response = new BinaryFileResponse($this->assetPath('favicon.svg'));
        $response->headers->set('Content-Type', 'image/svg+xml');
        $response->setMaxAge(86400);

        return $response;
    }

    #[Route('/{path}', name: 'tfdl_portal_spa', requirements: ['path' => '(?!api/|widget/).*'], defaults: ['path' => ''], methods: ['GET'], priority: -100)]
    public function spa(): Response
    {
        $html = str_replace(
            ['src="/assets/', 'href="/assets/'],
            ['src="' . self::ASSET_URL . '/assets/', 'href="' . self::ASSET_URL . '/assets/'],
            $this->readAsset('index.html'),
        );

        return new Response($html, Response::HTTP_OK, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, private',
        ]);
    }

    private function assetPath(string $file): string
    {
        $path = (string) $this->getParameter('kernel.project_dir') . self::ASSET_DIR . '/' . $file;
        if (!is_file($path)) {
            throw $this->createNotFoundException(sprintf('Portal-Datei "%s" fehlt.', $file));
        }

        return $path;
    }

    private function readAsset(string $file): string
    {
        return (string) file_get_contents($this->assetPath($file));
    }
}
