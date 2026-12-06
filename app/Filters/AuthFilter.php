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

        $user = model(UserModel::class)->select('id, name, role')->find((int) $id);

        if ($user === null) {
            $session->destroy();

            return $this->denyOrRedirect($arguments, 'Sesi tidak valid. Silakan login kembali.');
        }

        $session->set([
            'name' => $user['name'],
            'role' => $user['role'],
        ]);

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
