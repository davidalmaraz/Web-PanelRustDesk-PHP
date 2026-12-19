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
            'title'  => 'Equipos',
            'active' => 'devices',
        ]);
    }
}
