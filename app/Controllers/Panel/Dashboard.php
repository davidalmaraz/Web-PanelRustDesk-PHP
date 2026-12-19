<?php

namespace App\Controllers\Panel;

/**
 * Vista del dashboard.
 */
class Dashboard extends BasePanelController
{
    public function index()
    {
        return $this->render('panel/dashboard', [
            'title'  => lang('Messages.title_dashboard'),
            'active' => 'dashboard',
        ]);
    }
}
