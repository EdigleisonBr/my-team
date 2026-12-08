<?php

use Laravel\Fortify\Features;

return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'login',

    'email' => 'email',

    'lowercase_usernames' => true,

    // Destino padrão após o login (o LoginResponse decide entre /admin e /platform)
    'home' => '/admin',

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    'limiters' => [
        'login' => 'login',
    ],

    'views' => true,

    // Sem registro: contas só são criadas por convite (PER-01)
    'features' => [
        Features::resetPasswords(),
        Features::updatePasswords(),
    ],

];
