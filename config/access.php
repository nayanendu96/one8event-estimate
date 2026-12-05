<?php

/*
| Access catalog.
|
| Add a module here when you build one. The true/false values are the
| starting permissions. After that, change them on the Users page.
| Saved choices are stored per role and are what the app enforces.
|
| Guard new routes with Access::allows($user->role, 'module.ability')
| or the "access:module.ability" middleware.
*/

return [
    'roles' => [
        'admin' => 'Admin',
        'manager' => 'Manager',
    ],

    'modules' => [
        'users' => [
            'label' => 'Users',
            'abilities' => [
                'manage' => [
                    'label' => 'View users and change their access',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
            ],
        ],
        'estimates' => [
            'label' => 'Quotations',
            'abilities' => [
                'list' => [
                    'label' => 'View the quotation list',
                    'roles' => [
                        'admin' => true,
                        'manager' => true,
                    ],
                ],
                'create' => [
                    'label' => 'Create and edit a quotation',
                    'roles' => [
                        'admin' => true,
                        'manager' => true,
                    ],
                ],
                'copy' => [
                    'label' => 'Copy a quotation',
                    'roles' => [
                        'admin' => true,
                        'manager' => true,
                    ],
                ],
                'rates' => [
                    'label' => 'See rates and amounts',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
                'status' => [
                    'label' => 'Change quotation status',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
                'fields' => [
                    'label' => 'Choose the project owner and phone, and see them in the list',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
                'lock' => [
                    'label' => 'Lock and unlock a quotation',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
                'delete' => [
                    'label' => 'Delete a quotation',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
                'calculator' => [
                    'label' => 'Use the profit calculator',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
            ],
        ],
        'planning' => [
            'label' => 'Planning',
            'abilities' => [
                'manage' => [
                    'label' => 'Plan an accepted quotation',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
            ],
        ],
        'items' => [
            'label' => 'Items',
            'abilities' => [
                'manage' => [
                    'label' => 'View, add, edit, hide, and restore items',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
            ],
        ],
        'parties' => [
            'label' => 'Parties',
            'abilities' => [
                'manage' => [
                    'label' => 'View, add, edit, and delete parties',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
            ],
        ],
        'vendors' => [
            'label' => 'Vendors',
            'abilities' => [
                'manage' => [
                    'label' => 'View, add, edit, and delete vendors',
                    'roles' => [
                        'admin' => true,
                        'manager' => false,
                    ],
                ],
            ],
        ],
        'vendor' => [
            'label' => 'Vendor requirement',
            'abilities' => [
                'view' => [
                    'label' => 'View and export a vendor requirement',
                    'roles' => [
                        'admin' => true,
                        'manager' => true,
                    ],
                ],
            ],
        ],
    ],
];
