<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Http\Interfaces\IMiddleware;
use Lib\Security\Csrf;

final class CsrfMiddleware implements IMiddleware
{
    public array $except = [];

    private ?IMiddleware $nextMiddleware = null;

    public function setNext(IMiddleware $next): IMiddleware
    {
        $this->nextMiddleware = $next;
        return $next;
    }

    public function process($request = null)
    {
        $request = is_array($request) ? $request : [];
        $method = strtoupper((string) ($request['method'] ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET')));
        $uri = trim((string) ($request['uri'] ?? ($_GET['url'] ?? '')), '/');

        if (!$this->requiresToken($method) || $this->isExcepted($uri)) {
            return $this->continue($request);
        }

        $submittedToken = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $sessionToken = Csrf::token();

        if (!is_string($submittedToken) || !is_string($sessionToken)
            || !hash_equals($sessionToken, $submittedToken)) {
            http_response_code(403);
            echo 'CSRF token inválido.';
            return false;
        }

        return $this->continue($request);
    }

    private function continue(array $request): mixed
    {
        return $this->nextMiddleware ? $this->nextMiddleware->process($request) : null;
    }

    private function requiresToken(string $method): bool
    {
        return in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    private function isExcepted(string $uri): bool
    {
        foreach ($this->except as $pattern) {
            $pattern = trim((string) $pattern, '/');
            if ($pattern === $uri || fnmatch($pattern, $uri)) {
                return true;
            }
        }

        return false;
    }
}