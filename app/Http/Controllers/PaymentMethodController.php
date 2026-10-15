<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Services\ActivityLogger;
use App\Services\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    /**
     * Display a listing of payment methods.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Unauthorized.');

        if ($request->filled('company_id')) {
            $reqId = $request->integer('company_id');
            abort_if(! $user->hasCompanyAccess($reqId), 403, 'Unauthorized company access.');
            CompanyContext::setSelectedCompanyId($reqId, $user);
        }

        $companyList = CompanyContext::getAccessibleCompanies($user);
        $companyId = CompanyContext::getSelectedCompanyId($user);

        $paymentMethods = PaymentMethod::where(function ($q) use ($companyId) {
            $q->whereNull('company_id');
            if ($companyId) {
                $q->orWhere('company_id', $companyId);
            }
        })
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->get();

        return view('settings.payment-methods', compact(
            'companyList',
            'companyId',
            'paymentMethods'
        ));
    }

    /**
     * Store a newly created payment method.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Unauthorized.');

        $companyId = CompanyContext::getSelectedCompanyId($user);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $name = trim($validated['name']);
        $code = strtoupper(Str::slug($name, '_'));

        // Check if code exists
        $existing = PaymentMethod::where('code', $code)
            ->where(function ($q) use ($companyId) {
                $q->whereNull('company_id')->orWhere('company_id', $companyId);
            })
            ->first();

        if ($existing) {
            return back()->withErrors(['name' => 'A payment method with this name already exists.'])->withInput();
        }

        $method = PaymentMethod::create([
            'company_id' => $companyId,
            'name' => $name,
            'code' => $code,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
            'is_system' => false,
        ]);

        ActivityLogger::log(
            'CREATE',
            'PaymentMethod',
            $method->id,
            $companyId ?? 0,
            null,
            $method->toArray()
        );

        return redirect()->route('settings.payment-methods.index')
            ->with('success', 'Payment method "'.$method->name.'" added successfully.');
    }

    /**
     * Update the specified payment method.
     */
    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user || $user->status !== 'ACTIVE', 403, 'Unauthorized.');

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $oldData = $paymentMethod->toArray();

        $paymentMethod->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        ActivityLogger::log(
            'UPDATE',
            'PaymentMethod',
            $paymentMethod->id,
            $paymentMethod->company_id ?? 0,
            $oldData,
            $paymentMethod->fresh()->toArray()
        );

        return redirect()->route('settings.payment-methods.index')
            ->with('success', 'Payment method updated successfully.');
    }

    /**
     * Toggle the active status of the payment method.
     */
    public function toggleStatus(PaymentMethod $paymentMethod): RedirectResponse
    {
        $oldData = $paymentMethod->toArray();
        $paymentMethod->is_active = ! $paymentMethod->is_active;
        $paymentMethod->save();

        ActivityLogger::log(
            'STATUS_CHANGE',
            'PaymentMethod',
            $paymentMethod->id,
            $paymentMethod->company_id ?? 0,
            $oldData,
            $paymentMethod->fresh()->toArray()
        );

        $statusText = $paymentMethod->is_active ? 'activated' : 'deactivated';

        return redirect()->route('settings.payment-methods.index')
            ->with('success', 'Payment method "'.$paymentMethod->name.'" has been '.$statusText.'.');
    }

    /**
     * Remove the specified payment method.
     */
    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->is_system) {
            return back()->with('error', 'System default payment methods cannot be deleted.');
        }

        $oldData = $paymentMethod->toArray();
        $id = $paymentMethod->id;
        $companyId = $paymentMethod->company_id;

        $paymentMethod->delete();

        ActivityLogger::log(
            'DELETE',
            'PaymentMethod',
            $id,
            $companyId ?? 0,
            $oldData,
            null
        );

        return redirect()->route('settings.payment-methods.index')
            ->with('success', 'Payment method deleted successfully.');
    }
}
