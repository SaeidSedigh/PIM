<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Serves uploaded media files.
 * Unauthenticated by design — media must be visible to WooCommerce during sync
 * and to customers when displayed on the shop.
 *
 * For production scale, replace with direct Nginx file serving (see nginx.conf
 * snippet in the delivery) — this controller is a safe MVP default.
 */
final class MediaController extends AbstractController
{
    private const ALLOWED_MIME_PREFIXES = ['image/', 'video/', 'application/pdf'];
    private const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif',
        'mp4', 'webm', 'mov',
        'pdf',
    ];

    #[Route('/media/{path}', name: 'media_serve', requirements: ['path' => '.+'], methods: ['GET'])]
    public function serve(string $path, Request $request): Response
    {
        // Sanitize: prevent directory traversal
        $path = str_replace(['..', "\0"], '', $path);
        $path = ltrim($path, '/');

        if ($path === '' || !preg_match('/^[a-zA-Z0-9_\-\/\.]+$/', $path)) {
            throw $this->createNotFoundException();
        }

        // Extension whitelist
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw $this->createNotFoundException();
        }

        $storageRoot = $this->getParameter('kernel.project_dir') . '/var/storage';
        $fullPath = $storageRoot . '/' . $path;

        // Double-check the resolved path stays inside storage root
        $realPath = realpath($fullPath);
        $realRoot = realpath($storageRoot);
        if ($realPath === false || $realRoot === false || !str_starts_with($realPath, $realRoot)) {
            throw $this->createNotFoundException();
        }

        if (!is_file($realPath)) {
            throw $this->createNotFoundException();
        }

        $mimeType = mime_content_type($realPath) ?: 'application/octet-stream';
        $allowed = false;
        foreach (self::ALLOWED_MIME_PREFIXES as $prefix) {
            if (str_starts_with($mimeType, $prefix)) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($realPath);
        $response->headers->set('Content-Type', $mimeType);
        $response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            basename($realPath),
        );

        // Support conditional requests (browser + CDN caching)
        $response->setLastModified(new \DateTimeImmutable('@' . filemtime($realPath)));
        $response->setPublic();
        $response->isNotModified($request);

        return $response;
    }
}