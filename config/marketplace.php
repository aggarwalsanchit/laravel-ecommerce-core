
<?php

return [

    'staff_roles' => [
        'store_manager',
        'product_manager',
        'order_manager',
        'inventory_manager',
        'fulfillment_executive',
        'support_staff',
        'accountant',
    ],

    'protected_roles' => [
        'vendor',
        'store_owner',
    ],

    'restricted_permissions' => [
        'create_roles',
        'edit_roles',
        'delete_roles',
        'create_permissions',
        'edit_permissions',
        'delete_permissions',
        'assign_permissions',
    ],

];
