<?php

namespace App\Http\Middleware;

use App\Services\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentCompany
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            // If the user explicitly provided a company_id in the query string (e.g., from top navigation company selector)
            if ($request->isMethod('GET') && $request->has('company_id') && $request->query('company_id') !== null && $request->query('company_id') !== '') {
                $requestedCompanyId = $request->integer('company_id');

                if (! $user->hasCompanyAccess($requestedCompanyId)) {
                    abort(403, 'Unauthorized company access.');
                }

                CompanyContext::setSelectedCompanyId($requestedCompanyId, $user);
            } else {
                // Read/initialize the current company context from session
                CompanyContext::getSelectedCompanyId($user);
            }
        }

        return $next($request);
    }
}
