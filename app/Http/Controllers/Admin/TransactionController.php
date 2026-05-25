<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\GaragePaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('reports.index', ['tab' => 'transactions']);
    }

    public function updatePaymentMethods(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'accounts'                  => ['required', 'array', 'min:1', 'max:20'],
            'accounts.*.label'          => ['required', 'string', 'max:160'],
            'accounts.*.type'           => ['required', 'string', 'max:120'],
            'accounts.*.account_name'   => ['nullable', 'string', 'max:160'],
            'accounts.*.account_number' => ['nullable', 'string', 'max:120'],
            'accounts.*.icon'           => ['nullable', 'string', Rule::in(['bank', 'phone'])],
        ]);

        GaragePaymentSettings::putCustomerMethods($validated['accounts']);

        return redirect()
            ->route('admin.website.homepage.edit', ['tab' => 'payment-accounts'])
            ->with('status', 'payment-methods-updated');
    }
}
