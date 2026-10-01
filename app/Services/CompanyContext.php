<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Collection;

class CompanyContext
{
    /**
     * Session key used to persist the selected company ID.
     */
    public const SESSION_KEY = 'selected_company_id';

    /**
     * Get accessible active companies for the given or current user.
     *
     * @return Collection<int, Company>
     */
    public static function getAccessibleCompanies(?User $user = null): Collection
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return collect();
        }

        if ($user->isAdmin()) {
            return Company::where('status', 'ACTIVE')->orderBy('name')->get();
        }

        return $user->accessibleCompanies()
            ->where('companies.status', 'ACTIVE')
            ->orderBy('name')
            ->get();
    }

    /**
     * Get the currently selected company ID from context/session, ensuring it is authorized.
     */
    public static function getSelectedCompanyId(?User $user = null): ?int
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return null;
        }

        $accessibleCompanies = self::getAccessibleCompanies($user);

        if ($accessibleCompanies->isEmpty()) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        $selectedId = session(self::SESSION_KEY);

        // Verify that the stored ID is valid and accessible for this user
        if ($selectedId && $accessibleCompanies->contains('id', (int) $selectedId)) {
            return (int) $selectedId;
        }

        // Otherwise, initialize to the first accessible active company and persist in session
        $firstCompany = $accessibleCompanies->first();
        $defaultId = $firstCompany ? (int) $firstCompany->id : null;

        if ($defaultId) {
            session([self::SESSION_KEY => $defaultId]);
        } else {
            session()->forget(self::SESSION_KEY);
        }

        return $defaultId;
    }

    /**
     * Set the selected company ID in session, after verifying user access.
     */
    public static function setSelectedCompanyId(int $companyId, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return false;
        }

        if (! $user->hasCompanyAccess($companyId)) {
            return false;
        }

        $accessibleCompanies = self::getAccessibleCompanies($user);
        if (! $accessibleCompanies->contains('id', $companyId)) {
            return false;
        }

        session([self::SESSION_KEY => $companyId]);

        return true;
    }

    /**
     * Get the currently selected Company model.
     */
    public static function getSelectedCompany(?User $user = null): ?Company
    {
        $id = self::getSelectedCompanyId($user);

        return $id ? Company::find($id) : null;
    }
}
