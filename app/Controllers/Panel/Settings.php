<?php

namespace App\Controllers\Panel;

/**
 * Vista de ajustes del panel (solo admin).
 */
class Settings extends BasePanelController
{
    public function index()
    {
        return $this->render('panel/settings', [
            'title'  => lang('Messages.settings_title'),
            'active' => 'settings',
        ]);
    }
}
