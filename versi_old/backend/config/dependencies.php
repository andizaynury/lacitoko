<?php
declare(strict_types=1);

use App\Application\Services\{AuthService,ProductService,InventoryService,SaleService,
    DashboardService,ReportService,OrderService,NotificationService,SettingsService};
use App\Application\Support\{Response,Validator};
use Psr\Container\ContainerInterface;

return [
    PDO::class => function () {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $_ENV['DB_HOST'], $_ENV['DB_PORT'], $_ENV['DB_NAME']);
        return new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASS'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    },
    AuthService::class => fn(ContainerInterface $c) => new AuthService($c->get(PDO::class)),
    ProductService::class => fn(ContainerInterface $c) => new ProductService($c->get(PDO::class)),
    InventoryService::class => fn(ContainerInterface $c) => new InventoryService($c->get(PDO::class)),
    SaleService::class => fn(ContainerInterface $c) => new SaleService(
        $c->get(PDO::class), $c->get(InventoryService::class)
    ),
    DashboardService::class => fn(ContainerInterface $c) => new DashboardService($c->get(PDO::class)),
    ReportService::class => fn(ContainerInterface $c) => new ReportService($c->get(PDO::class)),
    OrderService::class => fn(ContainerInterface $c) => new OrderService(
        $c->get(PDO::class), $c->get(InventoryService::class), $c->get(NotificationService::class)
    ),
    NotificationService::class => fn(ContainerInterface $c) => new NotificationService($c->get(PDO::class)),
    SettingsService::class => fn(ContainerInterface $c) => new SettingsService($c->get(PDO::class)),
    Validator::class => fn() => new Validator(),
];