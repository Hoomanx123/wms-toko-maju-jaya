<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dasar filter Backend 1. Penolakan dibalas dengan format JSON yang sama
 * dengan ApiController (status, message, errors) agar frontend cukup
 * menangani satu bentuk respons.
 */
abstract class ApiFilter implements FilterInterface
{
    protected function deny(int $code, string $message): ResponseInterface
    {
        return service('response')->setStatusCode($code)->setJSON([
            'status'  => 'error',
            'message' => $message,
            'errors'  => (object) [],
        ]);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
