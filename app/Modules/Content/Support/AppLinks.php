<?php

declare(strict_types=1);

namespace Florex\Content\Support;

/**
 * The two files that let a phone open this website's links in the FLOREX app.
 *
 * Android and iOS each fetch their file from this host and follow links only if
 * it names the app: by the fingerprint of its signing key, and by the Apple
 * team. Both are public values, set in `.env` (config/api.php). Until they are,
 * there is no file and links simply stay in the browser.
 */
final class AppLinks
{
    /**
     * The pages the app has a screen for. The Android side lists the same ones
     * in the app's AndroidManifest.xml. Staff pages, checkout, payment and the
     * account-deletion page must never be added: they belong in the browser.
     */
    private const array PATHS = [
        '/shop', '/categories', '/offers', '/account/orders',
        '/product/*', '/category/*', '/offers/*', '/account/orders/*',
    ];

    /**
     * For `/.well-known/assetlinks.json`.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function android(): ?array
    {
        $fingerprints = array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) config('api.links.android_sha256')),
        )));

        if ($fingerprints === []) {
            return null;
        }

        return [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => (string) config('api.links.app_id'),
                'sha256_cert_fingerprints' => $fingerprints,
            ],
        ]];
    }

    /**
     * For `/.well-known/apple-app-site-association`.
     *
     * @return array<string, mixed>|null
     */
    public function ios(): ?array
    {
        $team = trim((string) config('api.links.apple_team_id'));

        if ($team === '') {
            return null;
        }

        return ['applinks' => ['details' => [[
            'appIDs' => [$team.'.'.config('api.links.app_id')],
            'components' => array_map(fn (string $path): array => ['/' => $path], self::PATHS),
        ]]]];
    }
}
