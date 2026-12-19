<?php

namespace App\Controllers\Panel;

/**
 * Vista de grupos de dispositivos.
 */
class Groups extends BasePanelController
{
    public function index()
    {
        return $this->render('panel/groups', [
            'title'  => 'Grupos',
            'active' => 'groups',
        ]);
    }
}
