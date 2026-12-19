<?php

namespace App\Controllers\Panel;

use App\Libraries\ApiAuth;
use App\Libraries\PanelLocale;
use App\Models\UserModel;

/**
 * Login/logout del panel.
 */
class Auth extends BasePanelController
{
    public function loginForm()
    {
        helper('settings');

        $userModel  = new UserModel();
        $userCount  = $userModel->countUsers();
        $setupReady = $userCount === 0;

        if (! $setupReady && $this->currentUser() !== null) {
            return redirect()->to('/panel');
        }

        return view('auth/login', [
            'title'         => lang('Messages.auth_login_title'),
            'error'         => session()->getFlashdata('error'),
            'setupRequired' => $setupReady,
            'siteName'      => (string) panel_setting('site_name', 'RustPanel'),
            'themeDefault'  => (string) panel_setting('theme_default', 'dark'),
            'csrf'          => csrf_hash(),
            'locale'        => $this->locale,
            'locales'       => PanelLocale::supported(),
        ]);
    }

    public function login()
    {
        helper('settings');

        $userModel = new UserModel();

        if ($userModel->countUsers() === 0) {
            return redirect()->to('/setup');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $ip       = (string) $this->request->getIPAddress();
        $auth     = new ApiAuth($this->request);

        if ($username === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', lang('Messages.auth_credentials_required'));
        }

        if ($auth->isLoginThrottled($ip, $username)) {
            return redirect()->back()->withInput()->with('error', lang('Messages.auth_too_many_attempts'));
        }

        $user = $userModel->findByUsername($username);

        if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
            $auth->recordLoginAttempt($ip, $username, false);

            return redirect()->back()->withInput()->with('error', lang('Messages.auth_invalid_credentials'));
        }

        if ((int) $user['status'] !== 1) {
            $auth->recordLoginAttempt($ip, $username, false);

            return redirect()->back()->withInput()->with('error', lang('Messages.auth_user_disabled'));
        }

        $auth->recordLoginAttempt($ip, $username, true);

        $session = session();
        $session->regenerate();
        $session->set('user_id', (int) $user['id']);

        $userModel->updateLastLogin((int) $user['id'], $ip);

        return redirect()->to('/panel');
    }

    public function logout()
    {
        $session = session();
        $session->destroy();

        return redirect()->to('/login');
    }
}
