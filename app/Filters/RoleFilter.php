<?php

namespace App\Filters;

use App\Models\SecurityAuditLogModel;
use CodeIgniter\HTTP\RequestInterface;

/**
 * Filter "role:admin" atau "role:admin,staff": membatasi akses berdasarkan role.
 * Dipasang SETELAH filter "auth" agar role di session sudah disegarkan.
 *
 * Tanpa argumen, filter menolak semua orang (gagal tertutup, bukan terbuka).
 */
class RoleFilter extends ApiFilter
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id   = session()->get('user_id');
        $role = session()->get('role');

        if ($id === null || ! is_string($role)) {
            return $this->deny(401, 'Silakan login terlebih dahulu.');
        }

        $allowed = is_array($arguments) ? $arguments : [];

        if (! in_array($role, $allowed, true)) {
            $actorId = ctype_digit((string) $id) && (int) $id > 0 ? (int) $id : null;
            model(SecurityAuditLogModel::class)->record(
                'auth.access.denied',
                $actorId,
                'route',
                $request->getUri()->getPath(),
                ['method' => strtoupper($request->getMethod()), 'role' => $role],
                $request->getIPAddress()
            );

            return $this->deny(403, 'Anda tidak memiliki hak akses untuk aksi ini.');
        }

        return null;
    }
}
