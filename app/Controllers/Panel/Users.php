<?php

namespace App\Controllers\Panel;

/**
 * Vista de administración de usuarios (solo admin).
 */
class Users extends BasePanelController
{
    public function index()
    {
        return $this->render('panel/users', [
            'title'  => lang('Messages.title_users'),
            'active' => 'users',
        ]);
    }
}
