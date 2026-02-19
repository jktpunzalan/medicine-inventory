<?php

return [
    'contexts' => [
        'manager' => [
            'label' => 'Manager',
            'standards' => ['PNF', 'HOSPITAL_INTERNAL'],
        ],
        'warehouse' => [
            'label' => 'Warehouse',
            'standards' => ['WAREHOUSE_CODES', 'HOSPITAL_INTERNAL'],
        ],
        'procurement' => [
            'label' => 'Procurement',
            'standards' => ['FDA_CPR', 'HOSPITAL_INTERNAL'],
        ],
    ],

    'default_limit' => 20,
];
