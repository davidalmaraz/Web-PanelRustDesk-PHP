<?php

namespace App\Controllers\Panel;

/**
 * Vista de equipos.
 */
class Devices extends BasePanelController
{
    public function index()
    {
        return $this->render('panel/devices', [
            'title'  => lang('Messages.title_devices'),
            'active' => 'devices',
        ]);
    }
}
