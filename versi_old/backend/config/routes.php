<?php
declare(strict_types=1);

use App\Application\Controllers\{AuthController,CategoryController,ProductController,
    SupplierController,PurchaseController,InventoryController,SaleController,
    DashboardController,ReportController,ExpenseController,OrderController,
    ShopController,NotificationController,SettingsController,UserController};
use App\Application\Middleware\{AuthMiddleware,RoleMiddleware,CsrfMiddleware};
use Slim\Routing\RouteCollectorProxy;

return function ($app) {

    // --- PUBLIC ---
    $app->post('/api/auth/login', [AuthController::class, 'login']);
    $app->post('/api/auth/logout', [AuthController::class, 'logout']);
    $app->get('/api/auth/me', [AuthController::class, 'me']);

    $app->group('/api/shop', function (RouteCollectorProxy $g) {
        $g->get('/products', [ShopController::class, 'products']);
        $g->get('/products/{id}', [ShopController::class, 'product']);
        $g->get('/categories', [ShopController::class, 'categories']);
        $g->get('/settings', [ShopController::class, 'settings']);
        $g->post('/orders', [ShopController::class, 'createOrder']);
        $g->get('/orders/{code}', [ShopController::class, 'trackOrder']);
        $g->post('/orders/{code}/proof', [ShopController::class, 'uploadProof']);
    });

    // --- AUTH ---
    $app->group('/api', function (RouteCollectorProxy $g) {
        $g->add(AuthMiddleware::class);
        $g->add(CsrfMiddleware::class);

        // Auth
        $g->get('/auth/me', [AuthController::class, 'me']);
        $g->post('/auth/change-password', [AuthController::class, 'changePassword']);

        // Users
        $g->group('/users', function (RouteCollectorProxy $u) {
            $u->get('', [UserController::class, 'index']);
            $u->post('', [UserController::class, 'store']);
            $u->patch('/{id}', [UserController::class, 'update']);
            $u->delete('/{id}', [UserController::class, 'destroy']);
        })->add(new RoleMiddleware(['owner','admin']));

        // Categories
        $g->group('/categories', function (RouteCollectorProxy $c) {
            $c->get('', [CategoryController::class, 'index']);
            $c->post('', [CategoryController::class, 'store']);
            $c->patch('/{id}', [CategoryController::class, 'update']);
            $c->delete('/{id}', [CategoryController::class, 'destroy']);
        });

        // Products
        $g->group('/products', function (RouteCollectorProxy $p) {
            $p->get('', [ProductController::class, 'index']);
            $p->get('/{id}', [ProductController::class, 'show']);
            $p->post('', [ProductController::class, 'store']);
            $p->post('/{id}', [ProductController::class, 'update']); // for multipart
            $p->delete('/{id}', [ProductController::class, 'destroy']);
            $p->post('/bulk-delete', [ProductController::class, 'bulkDestroy']);
            $p->get('/{id}/units', [ProductController::class, 'units']);
            $p->post('/{id}/units', [ProductController::class, 'storeUnit']);
            $p->delete('/{id}/units/{unitId}', [ProductController::class, 'destroyUnit']);
        });

        // Suppliers + purchases
        $g->group('/suppliers', function (RouteCollectorProxy $s) {
            $s->get('', [SupplierController::class, 'index']);
            $s->post('', [SupplierController::class, 'store']);
            $s->patch('/{id}', [SupplierController::class, 'update']);
            $s->delete('/{id}', [SupplierController::class, 'destroy']);
        });
        $g->group('/purchases', function (RouteCollectorProxy $p) {
            $p->get('', [PurchaseController::class, 'index']);
            $p->post('', [PurchaseController::class, 'store']);
        });

        // Inventory
        $g->get('/inventory/movements', [InventoryController::class, 'movements']);
        $g->post('/inventory/adjust', [InventoryController::class, 'adjust']);

        // Sales / POS
        $g->group('/sales', function (RouteCollectorProxy $s) {
            $s->get('', [SaleController::class, 'index']);
            $s->get('/{id}', [SaleController::class, 'show']);
            $s->post('', [SaleController::class, 'store']);
            $s->post('/{id}/cancel', [SaleController::class, 'cancel'])->add(new RoleMiddleware(['owner','admin']));
        });

        // Dashboard & reports
        $g->get('/dashboard', [DashboardController::class, 'index']);
        $g->get('/reports/summary', [ReportController::class, 'summary']);
        $g->get('/reports/products', [ReportController::class, 'products']);
        $g->get('/reports/transactions', [ReportController::class, 'transactions']);
        $g->get('/reports/export', [ReportController::class, 'exportCsv']);

        // Expenses
        $g->group('/expenses', function (RouteCollectorProxy $e) {
            $e->get('', [ExpenseController::class, 'index']);
            $e->post('', [ExpenseController::class, 'store']);
            $e->delete('/{id}', [ExpenseController::class, 'destroy']);
        });

        // Orders (admin)
        $g->group('/orders', function (RouteCollectorProxy $o) {
            $o->get('', [OrderController::class, 'index']);
            $o->get('/{id}', [OrderController::class, 'show']);
            $o->post('/{id}/verify-payment', [OrderController::class, 'verifyPayment']);
            $o->post('/{id}/reject-payment', [OrderController::class, 'rejectPayment']);
            $o->post('/{id}/status', [OrderController::class, 'updateStatus']);
        });

        // Notifications
        $g->get('/notifications', [NotificationController::class, 'index']);
        $g->post('/notifications/read-all', [NotificationController::class, 'readAll']);
        $g->post('/notifications/{id}/read', [NotificationController::class, 'readOne']);

        // Settings
        $g->get('/settings', [SettingsController::class, 'index']);
        $g->post('/settings', [SettingsController::class, 'update']);
    });
};