<?php

namespace App\Controllers\Panel;

use App\Libraries\PanelLocale;
use App\Models\UserModel;

/**
 * Asistente de configuración inicial (solo sin usuarios).
 */
class Setup extends BasePanelController
{
    public function index()
    {
        helper('settings');

        if ((new UserModel())->countUsers() > 0) {
            return redirect()->to('/login');
        }

        return view('setup/setup', [
            'title'         => lang('Messages.setup_title'),
            'error'         => session()->getFlashdata('error'),
            'setupRequired' => true,
            'siteName'      => (string) panel_setting('site_name', 'RustPanel'),
            'themeDefault'  => (string) panel_setting('theme_default', 'dark'),
            'csrf'          => csrf_hash(),
            'locale'        => $this->locale,
            'locales'       => PanelLocale::supported(),
        ]);
    }

    public function store()
    {
        helper('settings');

        $userModel = new UserModel();

        if ($userModel->countUsers() > 0) {
            return redirect()->to('/login');
        }

        $username    = trim((string) $this->request->getPost('username'));
        $password    = (string) $this->request->getPost('password');
        $password2   = $this->request->getPost('password_confirm');
        $displayName = trim((string) $this->request->getPost('display_name'));
        $email       = trim((string) $this->request->getPost('email'));
        $siteName    = trim((string) $this->request->getPost('site_name'));
        $ip          = (string) $this->request->getIPAddress();

        $rules = [
            'username' => 'required|min_length[3]|max_length[64]|regex_match[/^[a-zA-Z0-9_.-]+$/]',
            'email'    => 'permit_empty|valid_email|max_length[190]',
        ];

        if (! $this->validateData(['username' => $username, 'email' => $email], $rules)) {
            $errors = $this->validator->getErrors();

            return redirect()->back()->withInput()->with('error', (string) reset($errors));
        }

        if (mb_strlen($password) < 10) {
            return redirect()->back()->withInput()->with('error', lang('Messages.password_min_length'));
        }

        if ($password2 !== null && $password2 !== $password) {
            return redirect()->back()->withInput()->with('error', lang('Messages.password_mismatch'));
        }

        $userId = $userModel->createUser([
            'username'     => $username,
            'password'     => $password,
            'display_name' => $displayName !== '' ? $displayName : $username,
            'email'        => $email,
            'note'         => '',
            'is_admin'     => 1,
            'status'       => 1,
        ]);

        if ($siteName !== '') {
            panel_setting_set('site_name', mb_substr($siteName, 0, 120));
        }

        $userModel->updateLastLogin($userId, $ip);

        $session = session();
        $session->regenerate();
        $session->set('user_id', $userId);

        return redirect()->to('/panel');
    }
}
