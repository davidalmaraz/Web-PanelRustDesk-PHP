<?php

namespace App\Controllers\Panel;

/**
 * Vista de auditoría.
 */
class Audit extends BasePanelController
{
    public function index()
    {
        return $this->render('panel/audit', [
            'title'  => 'Auditoría',
            'active' => 'audit',
        ]);
    }
}
