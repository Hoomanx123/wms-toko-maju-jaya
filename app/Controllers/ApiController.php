<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use JsonException;

abstract class ApiController extends BaseController
{
    public const SESSION_USER_ID = 'user_id';
    public const SESSION_ROLE    = 'role';

    protected function input(): ?array
    {
        if (str_contains(strtolower($this->request->getHeaderLine('Content-Type')), 'application/json')) {
            try {
                $input = json_decode($this->request->getBody(), true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return null;
            }
        } else {
            $input = $this->request->getPost();
        }

        if (! is_array($input)) {
            return null;
        }

        array_walk_recursive($input, static function (&$value): void {
            if (is_string($value)) {
                $value = trim($value);
            }
        });

        return $input;
    }

    protected function success(mixed $data = null, string $message = '', int $code = 200): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
        ]);
    }

    protected function failure(string $message, int $code, array $errors = []): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
            'errors'  => $errors === [] ? (object) [] : $errors,
        ]);
    }

    protected function guard(?string $role = null): ?ResponseInterface
    {
        $userId = session()->get(self::SESSION_USER_ID);
        $userRole = session()->get(self::SESSION_ROLE);

        if ($userId === null || ! ctype_digit((string) $userId) || (int) $userId < 1 || ! is_string($userRole)) {
            return $this->failure('Silakan login terlebih dahulu.', 401);
        }

        if ($role !== null && $userRole !== $role) {
            return $this->failure('Anda tidak memiliki hak akses untuk aksi ini.', 403);
        }

        return null;
    }

    protected function currentUserId(): int
    {
        return (int) session()->get(self::SESSION_USER_ID);
    }
}
