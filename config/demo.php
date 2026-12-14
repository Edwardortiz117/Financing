<?php

return [
    /*
    | Usuario de demostración (aplicación de un solo usuario).
    | Lo crea o actualiza Database\Seeders\DemoUserSeeder solo si las tres
    | variables tienen valor. Nunca se versionan credenciales reales.
    */
    'user' => [
        'email' => env('DEMO_USER_EMAIL'),
        'name' => env('DEMO_USER_NAME'),
        'password' => env('DEMO_USER_PASSWORD'),
    ],
];
