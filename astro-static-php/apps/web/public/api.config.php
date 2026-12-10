<?php
return [
    'forms' => [
        'contact' => [
            'fields' => [
                'email' => ['type' => 'email', 'required' => true, 'max' => 254],
                'message' => ['type' => 'textarea', 'required' => true, 'max' => 2000],
            ],
        ],
    ],
];
