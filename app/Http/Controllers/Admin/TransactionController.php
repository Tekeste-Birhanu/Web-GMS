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
        $keys = array_keys(GaragePaymentSettings::defaultCustomerMethods());
        $rules = [];
        foreach ($keys as $key) {
            $rules['methods.'.$key.'.label'] = ['required', 'string', 'max:160'];
            $rules['methods.'.$key.'.type'] = ['required', 'string', 'max:120'];
            $rules['methods.'.$key.'.account_name'] = ['nullable', 'string', 'max:160'];
            $rules['methods.'.$key.'.account_number'] = ['nullable', 'string', 'max:120'];
            $rules['methods.'.$key.'.icon'] = ['nullable', 'string', Rule::in(['bank', 'phone'])];
        }

        $validated = $request->validate($rules);
        $methods = $validated['methods'] ?? [];
        $methods = is_array($methods) ? $methods : [];

        GaragePaymentSettings::putCustomerMethods($methods);

        return redirect()
            ->route('reports.index', ['tab' => 'transactions'])
            ->with('status', 'payment-methods-updated')
            ->withFragment('payment-accounts');
    }
}
