<?php

namespace App\Providers;

use App\Domain\Kernel\Contracts\AuditServiceInterface;
use App\Domain\Kernel\Contracts\ConversionServiceInterface;
use App\Domain\Kernel\Contracts\InventoryServiceInterface;
use App\Domain\Kernel\Contracts\PricingServiceInterface;
use App\Domain\Kernel\Contracts\PurchaseServiceInterface;
use App\Domain\Kernel\Contracts\SaleServiceInterface;
use App\Domain\Kernel\Services\AuditService;
use App\Domain\Kernel\Services\ConversionService;
use App\Domain\Kernel\Services\InventoryService;
use App\Domain\Kernel\Services\PricingService;
use App\Domain\Kernel\Services\PurchaseService;
use App\Domain\Kernel\Services\SaleService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Stateless services — safe to share a single instance per request.
        $this->app->singleton(AuditServiceInterface::class, AuditService::class);
        $this->app->singleton(ConversionServiceInterface::class, ConversionService::class);
        $this->app->singleton(PricingServiceInterface::class, PricingService::class);
        $this->app->singleton(InventoryServiceInterface::class, InventoryService::class);

        // SaleService depends on InventoryService and AuditService — resolved automatically.
        $this->app->singleton(SaleServiceInterface::class, SaleService::class);

        // PurchaseService depends on InventoryService and AuditService.
        $this->app->singleton(PurchaseServiceInterface::class, PurchaseService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
