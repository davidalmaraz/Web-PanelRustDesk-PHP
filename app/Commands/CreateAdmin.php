<?php

namespace App\Commands;

use App\Models\AddressBookModel;
use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Crea (o actualiza) un usuario administrador del panel.
 */
class CreateAdmin extends BaseCommand
{
    protected $group       = 'Panel';
    protected $name        = 'panel:admin';
    protected $description = 'Crea o actualiza un usuario del panel.';
    protected $usage       = 'panel:admin <username> <password> [--admin=1]';
    protected $arguments   = [
        'username' => 'Nombre de usuario',
        'password' => 'Contraseña (mínimo 10 caracteres)',
    ];
    protected $options     = [
        '--admin' => '1 = administrador (por defecto 1), 0 = usuario normal',
    ];

    public function run(array $params)
    {
        $username = isset($params[0]) ? trim((string) $params[0]) : '';
        $password = isset($params[1]) ? (string) $params[1] : '';

        if ($username === '' || $password === '') {
            CLI::error('Uso: ' . $this->usage);

            return EXIT_ERROR;
        }

        if (mb_strlen($password) < 10) {
            CLI::error('La contraseña debe tener al menos 10 caracteres.');

            return EXIT_ERROR;
        }

        $adminOpt = CLI::getOption('admin');
        $isAdmin  = 1;

        if ($adminOpt !== null) {
            $value   = $adminOpt === true ? '1' : (string) $adminOpt;
            $isAdmin = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }

        try {
            $userModel = new UserModel();
            $existing  = $userModel->findByUsername($username);

            if ($existing !== null) {
                $userModel->updateUser((int) $existing['id'], [
                    'password' => $password,
                    'is_admin' => $isAdmin,
                    'status'   => 1,
                ]);

                (new AddressBookModel())->ensureForUser((int) $existing['id']);

                CLI::write('Usuario actualizado: ' . $username . ($isAdmin ? ' (admin)' : ''), 'green');

                return EXIT_SUCCESS;
            }

            $userId = $userModel->createUser([
                'username'     => $username,
                'password'     => $password,
                'display_name' => $username,
                'email'        => '',
                'note'         => '',
                'is_admin'     => $isAdmin,
                'status'       => 1,
            ]);

            CLI::write('Usuario creado: ' . $username . ' (id ' . $userId . ')' . ($isAdmin ? ' [admin]' : ''), 'green');

            return EXIT_SUCCESS;
        } catch (Throwable $e) {
            CLI::error('Error: ' . $e->getMessage());

            return EXIT_ERROR;
        }
    }
}
