<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\ApiExitException;
use Illuminate\Http\JsonResponse;

/**
 * Pont vers l'API PHP Ophtamax (legacy-api/) — même contrat /api/v1 que le front.
 */
class LegacyApiController extends Controller
{
    public function handle(?string $path = null): JsonResponse
    {
        $relative = ltrim((string) $path, '/');
        $base = base_path('legacy-api/v1');

        if ($relative === '' || $relative === '/') {
            return response()->json([
                'message' => 'Ophtamax API (Laravel)',
                'prefix' => '/api/v1',
            ]);
        }

        // Segments sûrs uniquement : bloque "..", les fichiers internes "_*.php" et tout caractère spécial
        foreach (explode('/', rtrim($relative, '/')) as $segment) {
            if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $segment)) {
                return response()->json([
                    'message' => 'Endpoint introuvable',
                    'path' => '/api/v1/'.$relative,
                ], 404);
            }
        }
        $relative = rtrim($relative, '/');

        if (! defined('OPHTAMAX_EMBEDDED')) {
            define('OPHTAMAX_EMBEDDED', true);
        }

        $exact = $base.'/'.$relative.'.php';
        if (is_file($exact)) {
            return $this->runScript($exact);
        }

        $parts = explode('/', $relative);
        if (count($parts) >= 2) {
            $nested = $base.'/'.$parts[0].'/'.$parts[1].'.php';
            if (is_file($nested)) {
                $GLOBALS['_API_RESOURCE'] = $parts[0].'/'.$parts[1];
                $GLOBALS['_API_ID'] = $parts[2] ?? null;
                $GLOBALS['_API_ACTION'] = $parts[3] ?? null;

                return $this->runScript($nested);
            }
        }

        $resource = $parts[0] ?? '';
        $id = $parts[1] ?? null;
        $action = $parts[2] ?? null;

        foreach ([
            $base.'/'.$resource.'.php',
            $base.'/'.$resource.'/index.php',
        ] as $script) {
            if (is_file($script)) {
                $GLOBALS['_API_RESOURCE'] = $resource;
                $GLOBALS['_API_ID'] = $id;
                $GLOBALS['_API_ACTION'] = $action;

                return $this->runScript($script);
            }
        }

        return response()->json([
            'message' => 'Endpoint introuvable',
            'path' => '/api/v1/'.$relative,
        ], 404);
    }

    private function runScript(string $script): JsonResponse
    {
        try {
            require $script;

            return response()->json([
                'message' => 'Réponse API vide',
                'data' => null,
            ], 500);
        } catch (ApiExitException $e) {
            return response()->json($e->payload, $e->status);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Erreur API',
                'data' => null,
                'detail' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
