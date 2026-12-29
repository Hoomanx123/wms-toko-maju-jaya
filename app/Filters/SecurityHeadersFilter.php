<?php

namespace App\Filters;

use CodeIgniter\Filters\SecureHeaders;

class SecurityHeadersFilter extends SecureHeaders
{
    public function __construct()
    {
        $this->headers['X-Frame-Options'] = 'DENY';
    }
}
