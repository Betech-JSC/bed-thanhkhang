<?php

return [
    'groups' => [
        'frontend' => [
            'except' => [
                'ignition.*',
                'debugbar.*',
                'sanctum.*',
                'admin.*',
                '*.admin.*',
                'sidebar.*',
                '*.sidebar.*',
                'helper.*',
                '*.helper.*',
                'password.*',
                '*.password.*',
                'login',
                '*.login',
                'logout',
                '*.logout',
                'register.*',
                '*.register.*',
                'verification.*',
                '*.verification.*',
            ],
        ],
    ],
];
