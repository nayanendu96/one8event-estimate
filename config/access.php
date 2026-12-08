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
                'view' => ['label' => 'View the item list', 'roles' => ['admin' => true, 'manager' => false]],
                'add' => ['label' => 'Add an item', 'roles' => ['admin' => true, 'manager' => false]],
                'edit' => ['label' => 'Open an item to edit', 'roles' => ['admin' => true, 'manager' => false]],
                'update' => ['label' => 'Save changes to an item', 'roles' => ['admin' => true, 'manager' => false]],
                'delete' => ['label' => 'Hide or restore an item', 'roles' => ['admin' => true, 'manager' => false]],
            ],
        ],
        'categories' => [
            'label' => 'Item categories',
            'abilities' => [
                'view' => ['label' => 'View item categories', 'roles' => ['admin' => true, 'manager' => false]],
                'add' => ['label' => 'Add an item category', 'roles' => ['admin' => true, 'manager' => false]],
                'edit' => ['label' => 'Open an item category to edit', 'roles' => ['admin' => true, 'manager' => false]],
                'update' => ['label' => 'Save changes to an item category, including the order', 'roles' => ['admin' => true, 'manager' => false]],
                'delete' => ['label' => 'Delete an item category', 'roles' => ['admin' => true, 'manager' => false]],
            ],
        ],
        'parties' => [
            'label' => 'Parties',
            'abilities' => [
                'view' => ['label' => 'View parties', 'roles' => ['admin' => true, 'manager' => false]],
                'add' => ['label' => 'Add a party', 'roles' => ['admin' => true, 'manager' => false]],
                'edit' => ['label' => 'Open a party to edit', 'roles' => ['admin' => true, 'manager' => false]],
                'update' => ['label' => 'Save changes to a party', 'roles' => ['admin' => true, 'manager' => false]],
                'delete' => ['label' => 'Delete a party', 'roles' => ['admin' => true, 'manager' => false]],
            ],
        ],
        'vendors' => [
            'label' => 'Vendors',
            'abilities' => [
                'view' => ['label' => 'View vendors', 'roles' => ['admin' => true, 'manager' => false]],
                'add' => ['label' => 'Add a vendor', 'roles' => ['admin' => true, 'manager' => false]],
                'edit' => ['label' => 'Open a vendor to edit', 'roles' => ['admin' => true, 'manager' => false]],
                'update' => ['label' => 'Save changes to a vendor', 'roles' => ['admin' => true, 'manager' => false]],
                'delete' => ['label' => 'Delete a vendor', 'roles' => ['admin' => true, 'manager' => false]],
                'global_add' => ['label' => 'Add a global vendor, including sync from the Google Sheet', 'roles' => ['admin' => true, 'manager' => false]],
                'global_edit' => ['label' => 'Open a global vendor to edit', 'roles' => ['admin' => true, 'manager' => false]],
                'global_update' => ['label' => 'Save changes to a global vendor', 'roles' => ['admin' => true, 'manager' => false]],
                'global_delete' => ['label' => 'Delete a global vendor', 'roles' => ['admin' => true, 'manager' => false]],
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
