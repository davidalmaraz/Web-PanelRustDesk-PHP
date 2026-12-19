<?php

namespace App\Controllers\Panel;

/**
 * Vista de la libreta de direcciones.
 */
class AddressBook extends BasePanelController
{
    public function index()
    {
        return $this->render('panel/addressbook', [
            'title'  => lang('Messages.title_addressbook'),
            'active' => 'addressbook',
        ]);
    }
}
