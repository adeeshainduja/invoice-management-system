<?php

namespace App\Providers;

use App\Services\CompanyContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define(
            'viewActivityLogs',
            function ($user) {
                return $user->role === 'ADMIN'
                    && $user->status === 'ACTIVE';
            }
        );

        View::composer('partials.topbar', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }

            $companies = CompanyContext::getAccessibleCompanies($user);
            $selectedCompanyId = CompanyContext::getSelectedCompanyId($user);
            $currentCompany = $companies->firstWhere('id', $selectedCompanyId);

            $view->with([
                'topbarCompanies' => $companies,
                'currentCompanyId' => $selectedCompanyId,
                'currentCompanyName' => $currentCompany?->name ?? 'No Company Assigned',
                'currentCompany' => $currentCompany,
            ]);
        });
    }
}
