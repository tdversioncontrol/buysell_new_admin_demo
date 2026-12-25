<?php

return [
    'icon' => '/assets/images/logo/logo.png',

    'background' => '/images/default/background.jpg',

    'support_url' => 'https://join.skype.com/invite/ur5Wrt8RIAxJ',

    'server' => [
        'php'       => [
            'name'    => 'PHP Version',
            'version' => '>= 8.1.0',
            'check'   => [
                'type'  => 'php',
                'value' => 80100
            ]
        ],
        'pdo'       => [
            'name'  => 'PDO',
            'check' => [
                'type'  => 'extension',
                'value' => 'pdo_mysql'
            ]
        ],
        'mbstring'  => [
            'name'  => 'Mbstring extension',
            'check' => [
                'type'  => 'extension',
                'value' => 'mbstring'
            ]
        ],
        'fileinfo'  => [
            'name'  => 'Fileinfo extension',
            'check' => [
                'type'  => 'extension',
                'value' => 'fileinfo'
            ]
        ],
        'openssl'   => [
            'name'  => 'OpenSSL extension',
            'check' => [
                'type'  => 'extension',
                'value' => 'openssl'
            ]
        ],
        'tokenizer' => [
            'name'  => 'Tokenizer extension',
            'check' => [
                'type'  => 'extension',
                'value' => 'tokenizer'
            ]
        ],
        'json'      => [
            'name'  => 'Json extension',
            'check' => [
                'type'  => 'extension',
                'value' => 'json'
            ]
        ],
        'curl'      => [
            'name'  => 'Curl extension',
            'check' => [
                'type'  => 'extension',
                'value' => 'curl'
            ]
        ],
    ],

    'folders' => [
        'storage.framework' => [
            'name'  => '/storage/framework',
            'check' => [
                'type'  => 'directory',
                'value' => '../storage/framework'
            ]
        ],
        'storage.logs'      => [
            'name'  => '/storage/logs',
            'check' => [
                'type'  => 'directory',
                'value' => '../storage/logs'
            ],
        ],
        'storage.cache'     => [
            'name'  => '/bootstrap/cache',
            'check' => [
                'type'  => 'directory',
                'value' => '../bootstrap/cache'
            ]
        ],
    ],

    'database' => [
        'seeders' => false
    ],

    'commands' => [
        'db:seed'
    ],

    'admin_area' => [
        'user' => [
            'email'    => 'demoadmin@buysell.com',
            'password' => 'demo@123'
        ]
    ],

    // Separate full-access admin account. Unlike the demo admin above, this
    // account keeps write permissions even when DEMO_MODE=true. Credentials
    // are provided only via REAL_ADMIN_EMAIL / REAL_ADMIN_PASSWORD in .env.
    'real_admin' => [
        'email'    => env('REAL_ADMIN_EMAIL'),
        'password' => env('REAL_ADMIN_PASSWORD'),
    ],

    'demo_staff' => [
        'email' => 'staff@gmail.com',
        'password' => 'Staff@123',
    ],

    'login' => '/login'
];
