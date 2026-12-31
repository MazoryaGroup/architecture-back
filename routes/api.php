<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Middleware\EnsureClientIsActive;
use App\Http\Controllers\Api\ClientProfileController;
use App\Http\Controllers\Api\ClientPasswordController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\SiteSettingController;
use App\Http\Controllers\Api\ClientProjectController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\ClientQuestionnaireController;
use App\Http\Controllers\Api\ClientProjectFileController;
use App\Http\Controllers\Api\ClientNotificationController;
use App\Http\Controllers\Api\ClientDashboardController;
use App\Http\Controllers\Api\ClientAiDesignController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\SubscriptionCheckoutController;
use App\Http\Controllers\Api\SubscriptionInvoiceController;
use App\Http\Controllers\Api\ClientReferralController;
use App\Http\Controllers\Api\GalleryController;


Route::prefix('v1/auth')->group(function () {

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware(
            app()->environment('local')
                ? 'throttle:60,1'
                : 'throttle:5,1'
        );
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
    Route::post('/refresh', [AuthController::class, 'refresh'])
        ->middleware('throttle:20,1');
    Route::post('/forgot-password', [
        ClientPasswordController::class,
        'forgot'
    ])->middleware('throttle:5,1');

    Route::post('/reset-password', [
        ClientPasswordController::class,
        'reset'
    ])->middleware('throttle:5,1');

    Route::middleware('auth:client')->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);

        Route::middleware(EnsureClientIsActive::class)
            ->group(function () {

                Route::get('/me', [AuthController::class, 'me']);

            });
    });
});
Route::prefix('v1/client')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::get('/profile', [
            ClientProfileController::class,
            'show'
        ]);

        Route::patch('/profile', [
            ClientProfileController::class,
            'update'
        ]);
        Route::post('/change-password', [
            ClientProfileController::class,
            'changePassword'
        ])->middleware('throttle:5,1');
        Route::get(
            'subscription',
            [SubscriptionController::class, 'current']
        );

        Route::get(
            'subscriptions',
            [SubscriptionController::class, 'history']
        );

    });

Route::prefix('v1/projects')->group(function () {

    Route::get('/', [
        ProjectController::class,
        'index'
    ]);

    Route::get('/categories', [
        ProjectController::class,
        'categories'
    ]);

    Route::get('/{slug}', [
        ProjectController::class,
        'show'
    ]);

});
Route::prefix('v1/services')->group(function () {

    Route::get('/', [
        ServiceController::class,
        'index'
    ]);

    Route::get('/{slug}', [
        ServiceController::class,
        'show'
    ]);


});

Route::prefix('v1/blogs')->group(function () {

    Route::get('/', [
        BlogController::class,
        'index'
    ]);

    Route::get('/categories', [
        BlogController::class,
        'categories'
    ]);

    Route::get('/{slug}', [
        BlogController::class,
        'show'
    ]);

});

Route::post('v1/contact', [
    ContactController::class,
    'store'
])->middleware('throttle:5,1');


Route::get('v1/site-settings', [
    SiteSettingController::class,
    'index'
]);
Route::prefix('v1/client/projects')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::get('/', [
            ClientProjectController::class,
            'index'
        ]);

        Route::post('/', [
            ClientProjectController::class,
            'store'
        ])->middleware('throttle:10,1');

        Route::get('/{id}', [
            ClientProjectController::class,
            'show'
        ])->whereNumber('id');

        Route::patch('/{id}', [
            ClientProjectController::class,
            'update'
        ])->whereNumber('id');

        Route::post('/{id}/submit', [
            ClientProjectController::class,
            'submit'
        ])->whereNumber('id');

        Route::post('/{id}/cancel', [
            ClientProjectController::class,
            'cancel'
        ])->whereNumber('id');

    });
Route::prefix('v1/client/consultations')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::get('/', [
            ConsultationController::class,
            'index'
        ]);

        Route::post('/', [
            ConsultationController::class,
            'store'
        ])->middleware('throttle:5,1');

        Route::get('/{id}', [
            ConsultationController::class,
            'show'
        ])->whereNumber('id');

        Route::post('/{id}/cancel', [
            ConsultationController::class,
            'cancel'
        ])->whereNumber('id');

    });

Route::prefix('v1/client/projects/{id}/questionnaire')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::get('/', [
            ClientQuestionnaireController::class,
            'show'
        ])->whereNumber('id');

        Route::post('/', [
            ClientQuestionnaireController::class,
            'start'
        ])->whereNumber('id');
        Route::patch('/steps/{step}', [
            ClientQuestionnaireController::class,
            'saveStep'
        ])->whereNumber(['id', 'step']);

        Route::post('/submit', [
            ClientQuestionnaireController::class,
            'submit'
        ])->whereNumber('id');

    });
Route::prefix('v1/client/projects/{id}/files')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::get('/', [
            ClientProjectFileController::class,
            'index'
        ])->whereNumber('id');

        Route::post('/', [
            ClientProjectFileController::class,
            'store'
        ])->whereNumber('id')
            ->middleware('throttle:10,1');

        Route::get('/{file}/download', [
            ClientProjectFileController::class,
            'download'
        ])->whereNumber(['id', 'file']);

        Route::delete('/{file}', [
            ClientProjectFileController::class,
            'destroy'
        ])->whereNumber(['id', 'file']);

    });

Route::prefix('v1/client/notifications')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::get('/', [
            ClientNotificationController::class,
            'index'
        ]);

        Route::get('/unread-count', [
            ClientNotificationController::class,
            'unreadCount'
        ]);

        Route::patch('/read-all', [
            ClientNotificationController::class,
            'markAllAsRead'
        ]);

        Route::patch('/{id}/read', [
            ClientNotificationController::class,
            'markAsRead'
        ])->whereNumber('id');

    });
Route::get(
    'v1/client/dashboard',
    [ClientDashboardController::class, 'index']
)->middleware([
    'auth:client',
    EnsureClientIsActive::class,
]);


Route::prefix('v1/client/projects/{project}/ai')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::post('/analysis', [
            ClientAiDesignController::class,
            'analyze',
        ])->whereNumber('project')
            ->middleware('throttle:3,1');

        Route::get('/jobs', [
            ClientAiDesignController::class,
            'index',
        ])->whereNumber('project');

        Route::get('/jobs/{job}', [
            ClientAiDesignController::class,
            'show',
        ])->whereNumber('project')
            ->whereNumber('job');
        Route::post('/jobs/{job}/image', [
            ClientAiDesignController::class,
            'generateImage',
        ])->whereNumber('project')
            ->whereNumber('job')
            ->middleware('throttle:3,1');
        Route::post('/jobs/{job}/panorama', [
            ClientAiDesignController::class,
            'generatePanorama',
        ])->whereNumber('project')
            ->whereNumber('job')
            ->middleware('throttle:3,1');
        Route::get('/jobs/{job}/results/{result}/file', [
            ClientAiDesignController::class,
            'downloadResult',
        ])
            ->whereNumber('project')
            ->whereNumber('job')
            ->whereNumber('result')
            ->name('client.ai.results.file');


    });

Route::prefix('v1/client')
    ->middleware([
        'auth:client',
        EnsureClientIsActive::class,
    ])
    ->group(function () {

        Route::get('/ai/quota', [
            ClientAiDesignController::class,
            'quota',
        ]);
        Route::get(
            'ai/history',
            [ClientAiDesignController::class, 'history']
        );
        Route::get(
            'referral',
            [ClientReferralController::class, 'summary']
        );

        Route::post(
            'referral/code',
            [ClientReferralController::class, 'createCode']
        );

        Route::get(
            'referrals',
            [ClientReferralController::class, 'index']
        );
        Route::prefix('subscription-orders')->group(function () {

            Route::post(
                '/',
                [SubscriptionCheckoutController::class, 'store']
            );

            Route::get(
                '/',
                [SubscriptionCheckoutController::class, 'index']
            );

            Route::get(
                '/{order}',
                [SubscriptionCheckoutController::class, 'show']
            )->whereUuid('order');

            Route::post(
                '/{order}/pay',
                [SubscriptionCheckoutController::class, 'pay']
            )->whereUuid('order');


        });
        Route::prefix('invoices')->group(function () {

            Route::get(
                '/',
                [SubscriptionInvoiceController::class, 'index']
            );

            Route::get(
                '/{invoice}',
                [SubscriptionInvoiceController::class, 'show']
            )->whereUuid('invoice');
            Route::get(
                '/{invoice}/pdf',
                [SubscriptionInvoiceController::class, 'download']
            )->whereUuid('invoice');



        });
    });
Route::prefix('v1')->group(function () {

    Route::get(
        'gallery/categories',
        [GalleryController::class, 'categories']
    );

    Route::get(
        'gallery',
        [GalleryController::class, 'index']
    );

    Route::get(
        'subscription-plans',
        [SubscriptionController::class, 'plans']
    );
    Route::get(
        'payments/zarinpal/callback',
        [SubscriptionCheckoutController::class, 'callback']
    )->name('payments.zarinpal.callback');
});

