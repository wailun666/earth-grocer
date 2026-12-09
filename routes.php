<?php

$routes = [
    'dashboard' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'index',
                'stats'
            ]
        ]
    ],
    'home' => [
        'frontend' => [
            'role' => 'guest',
            'actions' => [
                'home',
                'about_us',
                'contact',
                'search'
            ]
        ]
    ],
    'auth' => [
        'frontend' => [
            'role' => 'guest',
            'actions' => [
                'login',
                'logout',
                'signup',
                'verify',
                'forgot-password',
                'reset-password',
                'setup-password',
                'success'
            ]
        ],
        'backend' => [
            'role' => 'guest',
            'actions' => [
                'cms_login',
                'cms_logout'
            ]
        ]
    ],
    'profile' => [
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'view',
                'update',
                'change-password',
                'change-email',
                'verify-new-email',
                'shipping',
                'wallet'
            ]
        ]
    ],
    'product' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
               'list',
               'new',
               'edit',
               'create',
               'update',
               'delete_image',
               'product_update_status'
            ]
        ],
        'frontend' => [
            'role' => 'guest',
            'actions' => [
                'shop',
                'view',
                'search_suggest'
            ]
        ]
    ],
    'category' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'category_list',
                'category_add',
                'category_edit',
                'category_create',
                'category_update',
                'category_update_status'
            ]
        ],
        'frontend' => [
            'role' => 'guest',
            'actions' => [
                'list',
                'view_products'
            ]
        ]
    ],
    'brand' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'brand_list',
                'brand_add',
                'brand_edit',
                'brand_create',
                'brand_update',
                'brand_delete',
                'brand_delete_image',
                'brand_update_status'
            ]
        ],
        'frontend' => [
            'role' => 'guest',
            'actions' => [
                'shop',
                'view_products'
            ]
        ]
    ],
    'promotion' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'list',
                'new',
                'edit',
                'new_submit',
                'edit_submit',
                'update_status'
            ]
            ],
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'apply_code'
            ]
        ]
    ],
    'cart' => [
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'list',
                'item_count',
                'add_to_cart',
                'update_item',
                'remove_item',
                'save_cart_to_session',
                'remove_ordered_item'
            ]
        ]
    ],
    'checkout' => [
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'checkout',
                'checkout_success'
            ]
        ]
    ],

    'order' => [
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'details',
                'tracking',
                'complete_order',
                'cancel_order',
                'create_order',
                'update_order_status',
                'get_order_amount',
                'download_receipt'
            ]
        ],
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'cms_order_list',
                'cms_create_order',
                'cms_update_order'
            ]
        ]
    ],
    'rating' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'rating_list',
                'rating_update'
            ]
        ],
        'frontend' => [
            'role' => 'member', 
            'actions' => [
                'submit_rating',
                'get_user_rating'
            ]
        ]
    ],
    'admin' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'admin_list',
                'admin_create',
                'admin_profile',
                'admin_update_profile', 
                'admin_deactivate'
            ]
        ]
    ],
    'shipping' => [
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'list',
                'create',
                'update',
                'delete',
                'set-default',
                'get_checkout_addresses'
            ]
        ]
    ],
    'wallet' => [
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'topup',
                'create_payment_intent',
                'confirm_payment',
                'get_publishable_key',
                'withdraw',
                'get_wallet',
                'pay_with_wallet'
            ]
        ]
    ],
    'wishlist' => [
        'frontend' => [
            // Allow guests to access read-only wishlist endpoints like `counts`, `ids`, `check`.
            // Mutating actions (`add`, `remove`, `toggle`) and `view` still enforce login inside WishlistController.
            'role' => 'guest',
            'actions' => [
                'add',
                'remove',
                'toggle',
                'check',
                'ids',
                'counts',
                'view'
            ]
        ]
    ],
    'payment' => [
        'frontend' => [
            'role' => 'member',
            'actions' => [
                'create_payment_intent',
                'get_publishable_key',
                'record_transaction'
            ]
        ]
    ],
    'member' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'customer_list',
                'customer_add',
                'customer_edit',
                'customer_create',
                'customer_update',
                'customer_activate',
                'customer_deactivate',
                'customer_update_email'
            ]
        ]
    ],
    'membershipLevel' => [
        'backend' => [
            'role' => 'admin',
            'actions' => [
                'level_list',
                'level_add',
                'level_edit',
                'level_create',
                'level_update',
                'level_delete'
            ]
        ]
    ]
];
