<?php

namespace App\Providers;

use App\Models\Employee;
use App\Observers\EmployeeObserver;
use BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Employee::observe(EmployeeObserver::class);

        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(['ar', 'en',])
                ->displayLocale('ar')
                ->flags([
                    'ar' => asset('images/ar.svg'),
                    'en' => asset('images/en.svg'),
                ]); // also accepts a closure
        });
    }
}
