<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter "auth": hanya pengguna yang sudah login yang boleh lewat.
 *
 * Selain memeriksa session, filter ini membaca ulang role dari database
 * (satu query by primary key per request). Dengan begitu:
 *  - akun yang sudah dihapus tidak bisa memakai session lama, dan
 *  - perubahan role oleh Admin langsung berlaku tanpa menunggu login ulang.
 */
class AuthFilter extends ApiFilter
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $id      = $session->get('user_id');

        if ($id === null || ! ctype_digit((string) $id) || (int) $id < 1) {
            return $this->denyOrRedirect($arguments, 'Silakan login terlebih dahulu.');
        }

        $user = model(UserModel::class)->select('id, name, email, role, session_version')->find((int) $id);

        if ($user === null) {
            log_message('warning', 'AuthFilter menolak sesi akun tidak ditemukan (user_id={id}, ip={ip}, path={path})', [
                'id'   => (int) $id,
                'ip'   => $request->getIPAddress(),
                'path' => $request->getUri()->getPath(),
            ]);
            $session->destroy();

            return $this->denyOrRedirect($arguments, 'Sesi tidak valid. Silakan login kembali.');
        }

        if (! $session->has('session_version') || (int) $session->get('session_version') !== (int) ($user['session_version'] ?? 1)) {
            log_message('warning', 'AuthFilter menolak sesi version tidak cocok (user_id={id}, ip={ip}, path={path})', [
                'id'   => (int) $id,
                'ip'   => $request->getIPAddress(),
                'path' => $request->getUri()->getPath(),
            ]);
            $session->destroy();

            return $this->denyOrRedirect($arguments, 'Sesi Anda telah berakhir atau perlu login ulang. Silakan login kembali.');
        }

        if (
            $session->get('name') !== $user['name']
            || $session->get('email') !== $user['email']
            || $session->get('role') !== $user['role']
        ) {
            $session->set([
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ]);
        }

        // Bebaskan lock file session untuk API GET paralel agar request serentak tidak saling mengantre
        $isWebRoute = in_array('web', $arguments ?? [], true);
        if (! $isWebRoute && strtolower($request->getMethod()) === 'get' && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        return null;
    }

    private function denyOrRedirect(?array $arguments, string $message): ResponseInterface
    {
        if (in_array('web', $arguments ?? [], true)) {
            session()->setFlashdata('error', $message);

            return redirect()->to(site_url('login'));
        }

        return $this->deny(401, $message);
    }
}
