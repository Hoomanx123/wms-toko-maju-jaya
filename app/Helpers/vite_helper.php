<?php

if (! function_exists('vite_assets')) {
    /**
     * Render Vite HMR scripts when public/hot exists (non-production only),
     * or built manifest assets in production.
     */
    function vite_assets(string $entry = 'resources/ts/main.tsx'): string
    {
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'testing') {
            return '';
        }

        $isProduction = defined('ENVIRONMENT') && ENVIRONMENT === 'production';
        $hotFile      = FCPATH . 'hot';

        if (! $isProduction && is_file($hotFile)) {
            $rawUrl = rtrim(trim((string) file_get_contents($hotFile)), '/');
            if ($rawUrl === '') {
                $rawUrl = 'http://localhost:5173';
            }

            $parts  = parse_url($rawUrl);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host   = strtolower((string) ($parts['host'] ?? ''));
            $port   = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
            $portSuffix = isset($parts['port']) ? ':' . $port : '';

            $allowedHosts = ['localhost', '127.0.0.1', '[::1]', '::1'];
            $devServerUp  = false;
            if (filter_var($rawUrl, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true) && in_array($host, $allowedHosts, true)) {
                $probeHosts = $host === 'localhost' ? ['127.0.0.1', '[::1]'] : [$host];
                foreach ($probeHosts as $probeHost) {
                    $conn = @fsockopen($probeHost, $port, $errno, $errstr, 0.15);
                    if (is_resource($conn)) {
                        fclose($conn);
                        $devServerUp = true;
                        break;
                    }
                }
            }

            if ($devServerUp) {
                $origin   = "{$scheme}://{$host}{$portSuffix}";
                $wsOrigin = ($scheme === 'https' ? 'wss' : 'ws') . "://{$host}{$portSuffix}";

                $csp      = service('response')->getCSP();
                $nonceTag = '';
                if ($csp->enabled()) {
                    $csp->addScriptSrc($origin);
                    $csp->addScriptSrcElem($origin);
                    $csp->addStyleSrc($origin);
                    $csp->addStyleSrcElem($origin);
                    $csp->addConnectSrc([$origin, $wsOrigin]);
                    $nonceTag = '<meta property="csp-nonce" {csp-style-nonce}>';
                }

                $escapedOrigin = esc($origin, 'attr');
                $escapedEntry  = esc($entry, 'attr');
                $jsOrigin      = esc($origin, 'js');

                return <<<HTML
                    {$nonceTag}
                    <script type="module" {csp-script-nonce}>
                        import RefreshRuntime from '{$jsOrigin}/@react-refresh';
                        RefreshRuntime.injectIntoGlobalHook(window);
                        window.\$RefreshReg\$ = () => {};
                        window.\$RefreshSig\$ = () => (type) => type;
                        window.__vite_plugin_react_preamble_installed__ = true;
                    </script>
                    <script type="module" src="{$escapedOrigin}/@vite/client"></script>
                    <script type="module" src="{$escapedOrigin}/{$escapedEntry}"></script>
                    HTML;
            }
        }

        $manifestPath = FCPATH . 'build/.vite/manifest.json';
        if (! is_file($manifestPath)) {
            return '<!-- Vite manifest not found. Run npm run dev or npm run build. -->';
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest) || ! isset($manifest[$entry]) || ! is_array($manifest[$entry])) {
            return '<!-- Vite entry not found in manifest: ' . esc($entry) . ' -->';
        }

        $isSafeAsset = static fn (string $path): bool => $path !== ''
            && ! str_starts_with($path, '//')
            && ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)
            && ! str_contains($path, '..');

        $tags       = [];
        $cssFiles   = [];
        $collectCss = static function (string $key) use (&$collectCss, $manifest, &$cssFiles): void {
            $item = $manifest[$key] ?? null;
            if (! is_array($item)) {
                return;
            }
            foreach ($item['css'] ?? [] as $css) {
                $cssFiles[(string) $css] = true;
            }
            foreach ($item['imports'] ?? [] as $importKey) {
                $collectCss((string) $importKey);
            }
        };

        $collectCss($entry);

        foreach (array_keys($cssFiles) as $css) {
            $cleanCss = ltrim((string) $css, '/');
            if ($isSafeAsset($cleanCss)) {
                $cssPath = parse_url(base_url('build/' . $cleanCss), PHP_URL_PATH) ?: ('/build/' . $cleanCss);
                $tags[]  = '<link rel="stylesheet" href="' . esc($cssPath, 'attr') . '">';
            }
        }

        $entryFile = ltrim((string) ($manifest[$entry]['file'] ?? ''), '/');
        if ($isSafeAsset($entryFile)) {
            $entryPath = parse_url(base_url('build/' . $entryFile), PHP_URL_PATH) ?: ('/build/' . $entryFile);
            $tags[]    = '<script type="module" src="' . esc($entryPath, 'attr') . '"></script>';
        }

        return implode("\n    ", $tags);
    }
}
