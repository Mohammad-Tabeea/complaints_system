<?php

namespace App\Providers;
use App\Services\ComplaintService;

use App\Contracts\ComplaintServiceInterface;
use App\Aop\Proxies\ComplaintServiceProxy;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;
use App\Aop\Proxies\EmployeeServiceProxy;
use App\Contracts\EmployeeServiceInterface;
use App\Services\EmployeeService;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register()
    {
        $this->app->bind(ComplaintServiceInterface::class, function ($app) {
            $realService = $app->make(ComplaintService::class);
            return new ComplaintServiceProxy($realService);
        });

        $this->app->bind(EmployeeServiceInterface::class, function ($app) {
            $realService = $app->make(EmployeeService::class);
            return new EmployeeServiceProxy($realService);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        Route::model('role', Role::class);


        Route::prefix('api')
            ->middleware('api')
            ->group(base_path('routes/api.php'));
    }
}
