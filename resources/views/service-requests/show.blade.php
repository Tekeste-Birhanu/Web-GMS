<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Request') }} #{{ $serviceRequest->id }}</h2>
            <a href="{{ route('service-requests.index') }}" class="text-sm font-semibold text-teal-600 hover:text-teal-800">{{ __('Back to list') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    @if (session('status') !== 'invoice-paid')
                        x-init="setTimeout(() => show = false, 3000)"
                    @endif
                    class="rounded-md bg-green-50 p-3 text-sm text-green-700"
                >
                    {{ str_replace('-', ' ', session('status')) }}
                </div>
            @endif

            @if (session('activation_email_notice') === 'sent')
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 6000)"
                    class="rounded-md bg-green-50 p-3 text-sm text-green-800 ring-1 ring-green-200"
                    role="status"
                >
                    {{ __('An activation email with a password setup link was sent to :email.', ['email' => session('activation_email_address')]) }}
                </div>
            @elseif (session('activation_email_notice') === 'failed')
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 8000)"
                    class="rounded-md bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200"
                    role="alert"
                >
                    {{ __('We could not send the activation email to :email. The customer can use "Forgot password" on the login page, or try creating the request again later.', ['email' => session('activation_email_address')]) }}
                </div>
            @endif

            @php
                $user = auth()->user();
                $invoice = $serviceRequest->invoice;
                $partsSubtotal = $invoice ? (float) $invoice->parts_subtotal : (float) $serviceRequest->parts_subtotal;
                $laborAmount = $invoice ? (float) $invoice->labor_amount : 0;
                $otherCharges = $invoice ? (float) $invoice->other_charges : 0;
                $totalAmount = $invoice ? (float) $invoice->total_amount : ($partsSubtotal + $laborAmount + $otherCharges);

                $canManageAssignments = in_array($user->role, ['admin', 'receptionist', 'chief_mechanic'], true);
                $canAssignNow = $canManageAssignments && in_array($serviceRequest->status, ['pending', 'vehicle_received', 'assigned'], true) && ! ($serviceRequest->source === 'online' && $serviceRequest->status === 'pending');
                $canCancelNow = $user->role === 'customer' && (int) $serviceRequest->customer_id === (int) $user->id && in_array($serviceRequest->status, ['pending', 'awaiting_dropoff'], true);

                $canIssueInvoice = $user->role === 'receptionist'
                    && $serviceRequest->status === 'approved'
                    && (! $invoice || $invoice->status !== 'paid');

                $canMarkInvoicePaid = $user->role === 'receptionist'
                    && $invoice
                    && $invoice->status === 'issued';

                $feedback = $serviceRequest->feedback;
                $isCustomerOwner = $user->role === 'customer' && (int) $serviceRequest->customer_id === (int) $user->id;
                $canSubmitFeedback = $isCustomerOwner && $serviceRequest->status === 'closed';
                $chapaSecretKey = (string) config('services.chapa.secret_key');
                $canPayWithChapa = $isCustomerOwner
                    && $invoice
                    && $invoice->status === 'issued'
                    && $chapaSecretKey !== '';
                $canSubmitOfflinePaymentProof = $isCustomerOwner
                    && $invoice
                    && $invoice->status === 'issued';
                $canReviewOfflinePaymentProof = $user->role === 'receptionist'
                    && $invoice
                    && $invoice->status === 'issued'
                    && $invoice->customer_payment_status === 'pending';

                $statusClasses = [
                    'pending' => 'bg-amber-100 text-amber-800',
                    'awaiting_dropoff' => 'bg-amber-100 text-amber-800',
                    'vehicle_received' => 'bg-slate-200 text-slate-800',
                    'assigned' => 'bg-teal-100 text-teal-800',
                    'in_progress' => 'bg-teal-100 text-teal-800',
                    'pending_approval' => 'bg-yellow-100 text-yellow-800',
                    'changes_required' => 'bg-rose-100 text-rose-700',
                    'approved' => 'bg-emerald-100 text-emerald-800',
                    'closed' => 'bg-gray-200 text-gray-700',
                    'cancelled' => 'bg-rose-100 text-rose-700',
                ];

                $invoiceStatusClasses = [
                    'draft' => 'bg-gray-100 text-gray-700',
                    'issued' => 'bg-amber-100 text-amber-800',
                    'paid' => 'bg-emerald-100 text-emerald-800',
                ];
                $customerPaymentStatusClasses = [
                    'pending' => 'bg-amber-100 text-amber-800',
                    'approved' => 'bg-emerald-100 text-emerald-800',
                    'rejected' => 'bg-rose-100 text-rose-700',
                ];

                $statusOptions = [];
                $assignedTeamIds = $serviceRequest->assignedMechanics
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->values();

                if ($assignedTeamIds->isEmpty() && ! empty($serviceRequest->assigned_mechanic_id)) {
                    $assignedTeamIds = collect([(int) $serviceRequest->assigned_mechanic_id]);
                }

                $isAssignedMechanic = in_array($user->role, ['mechanic', 'chief_mechanic'], true)
                    && $assignedTeamIds->contains((int) $user->id);
                $isLeadMechanic = $isAssignedMechanic
                    && (int) $serviceRequest->assigned_mechanic_id === (int) $user->id;
                // Receptionist is the final approval reviewer.
                $isApprovalReviewer = $user->role === 'receptionist';

                if ($isLeadMechanic && $serviceRequest->status === 'assigned') {
                    $statusOptions['in_progress'] = 'In Progress';
                }

                if ($isLeadMechanic && $serviceRequest->status === 'in_progress') {
                    $statusOptions['pending_approval'] = 'Submit for Approval';
                }

                if ($isLeadMechanic && $serviceRequest->status === 'changes_required') {
                    $statusOptions['in_progress'] = 'Resume Repair';
                }

                if ($isApprovalReviewer && $serviceRequest->status === 'pending' && $serviceRequest->source === 'online') {
                    $statusOptions['awaiting_dropoff'] = 'Notify Customer for Drop-off';
                }

                if ($isApprovalReviewer && $serviceRequest->status === 'awaiting_dropoff' && $serviceRequest->source === 'online') {
                    $statusOptions['vehicle_received'] = 'Mark Vehicle Received';
                }

                if ($isApprovalReviewer && $serviceRequest->status === 'pending_approval') {
                    $statusOptions['approved'] = 'Approve & Issue Invoice';
                    $statusOptions['changes_required'] = 'Request Changes';
                }

                if ($isApprovalReviewer && $serviceRequest->status === 'approved' && $invoice && $invoice->status === 'paid') {
                    $statusOptions['closed'] = 'Confirm Vehicle Picked Up (Close)';
                }

                $hasAssignment = ! empty($serviceRequest->assigned_mechanic_id) || $serviceRequest->status === 'assigned';
                $assignHeading = $hasAssignment ? 'Re-Assign Mechanic' : 'Assign Mechanic';
                $assignDescription = $hasAssignment
                    ? 'Re-assign this request to a mechanic team and choose a lead mechanic.'
                    : 'Assign this request to one or more active mechanics and choose a lead.';
                $assignButtonText = $hasAssignment ? 'Re-Assign' : 'Assign';

                $statusActionHeading = $isApprovalReviewer && $serviceRequest->status === 'pending_approval' ? 'Approval Decision' : 'Update Status';
                $statusActionHelper = $isApprovalReviewer && $serviceRequest->status === 'pending_approval'
                    ? 'Approving this job issues the invoice in the same step. Note is required for Request Changes.'
                    : 'Only valid next status values are shown. Note is required for Request Changes.';
            @endphp

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Customer') }}</p>
                                <p class="font-semibold">{{ $serviceRequest->customer?->name }}</p>
                                <p class="text-sm text-gray-600">{{ $serviceRequest->customer?->phone }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Vehicle') }}</p>
                                <p class="font-semibold">{{ $serviceRequest->vehicle_plate }}</p>
                                <p class="text-sm text-gray-600">{{ $serviceRequest->vehicle_model ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Status') }}</p>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$serviceRequest->status] ?? 'bg-gray-100 text-gray-700' }}">{{ \Illuminate\Support\Str::headline($serviceRequest->status) }}</span>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Lead Mechanic') }}</p>
                                <p class="font-semibold">{{ $serviceRequest->mechanic?->name ?? '-' }}</p>
                                @if ($serviceRequest->assignedMechanics->isNotEmpty())
                                    <p class="mt-1 text-xs text-gray-600">{{ __('Team:') }} {{ $serviceRequest->assignedMechanics->sortBy('name')->pluck('name')->implode(', ') }}</p>
                                @endif
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Source') }}</p>
                                <p class="font-semibold">{{ \Illuminate\Support\Str::headline($serviceRequest->source) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Vehicle Dropped Off') }}</p>
                                <p class="font-semibold">{{ $serviceRequest->dropped_off_at ? $serviceRequest->dropped_off_at->format('Y-m-d H:i') : '-' }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-500">{{ __('Issue') }}</p>
                            <p class="mt-1 text-gray-800 whitespace-pre-wrap">{{ $serviceRequest->issue_description }}</p>
                        </div>

                        @if ($serviceRequest->diagnosis_notes)
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Diagnosis Notes') }}</p>
                                <p class="mt-1 text-gray-800 whitespace-pre-wrap">{{ $serviceRequest->diagnosis_notes }}</p>
                            </div>
                        @endif

                        @if ($serviceRequest->completion_notes)
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Completion Notes') }}</p>
                                <p class="mt-1 text-gray-800 whitespace-pre-wrap">{{ $serviceRequest->completion_notes }}</p>
                            </div>
                        @endif

                        @if ($serviceRequest->parts->isNotEmpty())
                            <div>
                                <p class="text-xs uppercase text-gray-500">{{ __('Parts Used') }}</p>
                                <div class="mt-2 space-y-2">
                                    @foreach ($serviceRequest->parts->sortBy('name') as $usedPart)
                                        @php
                                            $lineUnitCost = (float) ($usedPart->pivot->unit_cost_snapshot ?? $usedPart->unit_cost ?? 0);
                                            $lineTotal = $lineUnitCost * (int) $usedPart->pivot->quantity_used;
                                        @endphp
                                        <div class="rounded-md border border-gray-200 px-3 py-2 text-sm text-gray-700 flex items-center justify-between gap-3">
                                            <div>
                                                <span class="font-semibold">{{ $usedPart->name }}</span>
                                                <span class="text-gray-500">({{ $usedPart->sku }})</span>
                                                <span class="ml-2">x{{ $usedPart->pivot->quantity_used }} {{ $usedPart->unit }}</span>
                                            </div>
                                            <span class="font-semibold">ETB {{ number_format($lineTotal, 2) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="rounded-md border border-gray-200 p-3">
                            <p class="text-xs uppercase text-gray-500">{{ __('Parts Subtotal') }}</p>
                            <p class="mt-1 text-lg font-semibold text-gray-900">ETB {{ number_format($partsSubtotal, 2) }}</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="font-semibold text-gray-800">{{ __('Invoice') }}</h3>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $invoiceStatusClasses[$invoice?->status ?? 'draft'] ?? 'bg-gray-100 text-gray-700' }}">{{ ucfirst($invoice?->status ?? 'draft') }}</span>
                            </div>

                            <div class="space-y-1 text-sm text-gray-700">
                                <div class="flex items-center justify-between"><span>{{ __('Parts subtotal') }}</span><span>ETB {{ number_format($partsSubtotal, 2) }}</span></div>
                                <div class="flex items-center justify-between"><span>{{ __('Labor') }}</span><span>ETB {{ number_format($laborAmount, 2) }}</span></div>
                                <div class="flex items-center justify-between"><span>{{ __('Other charges') }}</span><span>ETB {{ number_format($otherCharges, 2) }}</span></div>
                                <div class="mt-2 border-t border-gray-200 pt-2 flex items-center justify-between font-semibold text-gray-900"><span>{{ __('Total') }}</span><span>ETB {{ number_format($totalAmount, 2) }}</span></div>
                            </div>

                            @if ($invoice)
                                <div class="text-xs text-gray-500 space-y-1">
                                    @if ($invoice->issued_at)
                                        <p>{{ __('Issued:') }} {{ $invoice->issued_at->format('Y-m-d H:i') }} @if($invoice->issuer) {{ __('by') }} {{ $invoice->issuer->name }} @endif</p>
                                    @endif
                                    @if ($invoice->paid_at)
                                        <p>{{ __('Paid:') }} {{ $invoice->paid_at->format('Y-m-d H:i') }} @if($invoice->paymentReceiver) {{ __('by') }} {{ $invoice->paymentReceiver->name }} @endif</p>
                                        <p>{{ __('Method:') }} {{ str_replace('_', ' ', ucfirst($invoice->payment_method ?? '')) }} @if($invoice->payment_reference) ({{ $invoice->payment_reference }}) @endif</p>
                                        @if ($invoice->chapa_paid_verified_at)
                                            <p class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-700">
                                                {{ __('Verified by Chapa') }}
                                            </p>
                                            <p>{{ __('Verified At:') }} {{ $invoice->chapa_paid_verified_at->format('Y-m-d H:i') }}</p>
                                            @if ($invoice->chapa_tx_ref)
                                                <p>{{ __('Chapa Tx Ref:') }} {{ $invoice->chapa_tx_ref }}</p>
                                            @endif
                                        @endif
                                    @endif
                                </div>

                                @if ($invoice->customer_payment_status)
                                    <div class="mt-2 space-y-1 rounded-md border border-gray-200 p-2 text-xs text-gray-600">
                                        <p class="flex items-center gap-2">
                                            <span class="inline-flex rounded-full px-2 py-0.5 font-semibold {{ $customerPaymentStatusClasses[$invoice->customer_payment_status] ?? 'bg-gray-100 text-gray-700' }}">
                                                {{ ucfirst($invoice->customer_payment_status) }}
                                            </span>
                                            <span>{{ __('Customer transfer proof') }}</span>
                                        </p>
                                        @if ($invoice->customer_payment_submitted_at)
                                            <p>{{ __('Submitted:') }} {{ $invoice->customer_payment_submitted_at->format('Y-m-d H:i') }}</p>
                                        @endif
                                        @if ($invoice->customer_payment_method)
                                            <p>{{ __('Method:') }} {{ str_replace('_', ' ', ucfirst($invoice->customer_payment_method)) }}</p>
                                        @endif
                                        @if ($invoice->customer_payment_reference)
                                            <p>{{ __('Reference:') }} {{ $invoice->customer_payment_reference }}</p>
                                        @endif
                                        @if ($invoice->customer_payment_proof_path)
                                            <p>
                                                <a href="{{ route('payments.offline.proof.show', $invoice) }}" class="font-semibold text-teal-600 hover:text-teal-800">
                                                    {{ __('View uploaded proof') }}
                                                </a>
                                            </p>
                                        @endif
                                        @if ($invoice->customer_payment_status === 'rejected' && $invoice->customer_payment_rejection_reason)
                                            <p class="text-rose-700">{{ __('Reason:') }} {{ $invoice->customer_payment_rejection_reason }}</p>
                                        @endif
                                    </div>
                                @endif

                                @if ($invoice->status === 'paid')
                                    <div class="mt-3 flex gap-2 border-t border-gray-200 pt-3">
                                        <a
                                            href="{{ route('receipts.show', $invoice) }}"
                                            class="inline-flex items-center rounded-md border border-teal-300 px-3 py-1.5 text-xs font-semibold text-teal-700 hover:bg-teal-50"
                                        >
                                            {{ __('View Receipt') }}
                                        </a>
                                    </div>
                                @endif
                            @endif

                            @if ($errors->has('invoice'))
                                <div class="rounded-md bg-red-50 p-2 text-sm text-red-700">{{ $errors->first('invoice') }}</div>
                            @endif

                            @if ($canPayWithChapa)
                                <div class="space-y-2 border-t border-gray-200 pt-3">
                                    <p class="text-xs font-semibold uppercase text-gray-500">{{ __('Pay Online') }}</p>
                                    <p class="text-xs text-gray-500">{{ __('You will be redirected to Chapa checkout. Payment is verified on our server before status changes.') }}</p>
                                    <form method="POST" action="{{ route('payments.chapa.initialize', $invoice) }}">
                                        @csrf
                                        <x-primary-button class="w-full justify-center">{{ __('Pay with Chapa') }}</x-primary-button>
                                    </form>
                                </div>
                            @endif

                            @if ($canSubmitOfflinePaymentProof)
                                <form method="POST" action="{{ route('payments.offline.submit', $invoice) }}" enctype="multipart/form-data" class="space-y-3 border-t border-gray-200 pt-3">
                                    @csrf
                                    <p class="text-xs font-semibold uppercase text-gray-500">{{ __('Transfer / Other Payment') }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Pay via bank transfer, mobile money, or other channel, then upload your receipt screenshot/PDF for receptionist approval.') }}</p>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Payment Method') }}</label>
                                        <select name="payment_method" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
                                            <option value="">{{ __('Select method') }}</option>
                                            <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>{{ __('Bank Transfer') }}</option>
                                            <option value="mobile_money" @selected(old('payment_method') === 'mobile_money')>{{ __('Mobile Money') }}</option>
                                            <option value="other" @selected(old('payment_method') === 'other')>{{ __('Other') }}</option>
                                        </select>
                                        <x-input-error class="mt-1" :messages="$errors->get('payment_method')" />
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Transfer Reference (Optional)') }}</label>
                                        <input type="text" name="payment_reference" value="{{ old('payment_reference', $invoice->customer_payment_reference) }}" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="{{ __('Transaction ID / slip number') }}">
                                        <x-input-error class="mt-1" :messages="$errors->get('payment_reference')" />
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Receipt Proof (Image/PDF)') }}</label>
                                        <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf,image/*,application/pdf" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-teal-700 hover:file:bg-teal-100" required>
                                        <x-input-error class="mt-1" :messages="$errors->get('payment_proof')" />
                                    </div>
                                    <x-primary-button class="w-full justify-center">{{ __('Submit Payment Proof') }}</x-primary-button>
                                </form>
                            @endif

                            @if ($canIssueInvoice)
                                <form method="POST" action="{{ route('service-requests.invoice.issue', $serviceRequest) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Labor Amount (ETB)') }}</label>
                                        <input type="number" min="0" step="0.01" name="labor_amount" value="{{ old('labor_amount', $invoice?->labor_amount ?? 0) }}" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
                                        <x-input-error class="mt-1" :messages="$errors->get('labor_amount')" />
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Other Charges (ETB)') }}</label>
                                        <input type="number" min="0" step="0.01" name="other_charges" value="{{ old('other_charges', $invoice?->other_charges ?? 0) }}" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500">
                                        <x-input-error class="mt-1" :messages="$errors->get('other_charges')" />
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Invoice Note (Optional)') }}</label>
                                        <textarea name="notes" rows="2" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500">{{ old('notes', $invoice?->notes) }}</textarea>
                                        <x-input-error class="mt-1" :messages="$errors->get('notes')" />
                                    </div>
                                    <x-primary-button class="w-full justify-center">{{ $invoice ? 'Update Invoice' : 'Issue Invoice' }}</x-primary-button>
                                </form>
                            @endif

                            @if ($canMarkInvoicePaid)
                                <form method="POST" action="{{ route('service-requests.invoice.pay', $serviceRequest) }}" class="space-y-3 border-t border-gray-200 pt-3">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Payment Method') }}</label>
                                        <select name="payment_method" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
                                            <option value="">{{ __('Select method') }}</option>
                                            <option value="cash" @selected(old('payment_method') === 'cash')>{{ __('Cash') }}</option>
                                            <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>{{ __('Bank Transfer') }}</option>
                                            <option value="mobile_money" @selected(old('payment_method') === 'mobile_money')>{{ __('Mobile Money') }}</option>
                                            <option value="other" @selected(old('payment_method') === 'other')>{{ __('Other') }}</option>
                                        </select>
                                        <x-input-error class="mt-1" :messages="$errors->get('payment_method')" />
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Reference (Optional)') }}</label>
                                        <input type="text" name="payment_reference" value="{{ old('payment_reference') }}" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="{{ __('Receipt no / note') }}">
                                        <x-input-error class="mt-1" :messages="$errors->get('payment_reference')" />
                                    </div>
                                    <x-primary-button class="w-full justify-center">{{ __('Mark as Paid (Manual)') }}</x-primary-button>
                                </form>
                            @endif

                            @if ($canReviewOfflinePaymentProof)
                                <div class="space-y-3 border-t border-gray-200 pt-3">
                                    <p class="text-xs font-semibold uppercase text-gray-500">{{ __('Customer Transfer Review') }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Customer submitted proof and is waiting for verification.') }}</p>
                                    <a href="{{ route('payments.offline.proof.show', $invoice) }}" class="inline-flex w-full items-center justify-center rounded-md border border-teal-300 px-3 py-2 text-sm font-semibold text-teal-700 hover:bg-teal-50">
                                        {{ __('Open Uploaded Proof') }}
                                    </a>
                                    <form method="POST" action="{{ route('payments.offline.approve', $invoice) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-primary-button class="w-full justify-center">{{ __('Approve and Mark Paid') }}</x-primary-button>
                                    </form>
                                    <form method="POST" action="{{ route('payments.offline.reject', $invoice) }}" class="space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label class="block text-xs text-gray-500 mb-1">{{ __('Rejection Reason') }}</label>
                                            <textarea name="rejection_reason" rows="2" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="{{ __('Why this proof is rejected') }}">{{ old('rejection_reason') }}</textarea>
                                            <x-input-error class="mt-1" :messages="$errors->get('rejection_reason')" />
                                        </div>
                                        <button type="submit" class="inline-flex w-full justify-center rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                                            {{ __('Reject Proof') }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($canSubmitFeedback || $feedback)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6 space-y-3">
                                <h3 class="font-semibold text-gray-800">{{ __('Customer Feedback') }}</h3>

                                @if ($feedback)
                                    <div class="rounded-md border border-gray-200 p-3 text-sm text-gray-700">
                                        <p><span class="font-semibold">{{ __('Rating:') }}</span> {{ $feedback->rating }}/5</p>
                                        @if ($feedback->comment)
                                            <p class="mt-2 whitespace-pre-wrap">{{ $feedback->comment }}</p>
                                        @endif
                                        <p class="mt-2 text-xs text-gray-500">{{ __('Submitted') }} {{ optional($feedback->submitted_at)->format('Y-m-d H:i') ?? optional($feedback->created_at)->format('Y-m-d H:i') }}</p>
                                    </div>
                                @endif

                                @if ($canSubmitFeedback)
                                    <form method="POST" action="{{ route('service-requests.feedback.submit', $serviceRequest) }}" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs text-gray-500 mb-1">{{ __('Rating') }}</label>
                                            <select name="rating" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
                                                <option value="">{{ __('Select rating') }}</option>
                                                @for ($i = 5; $i >= 1; $i--)
                                                    <option value="{{ $i }}" @selected((string) old('rating', (string) ($feedback?->rating ?? '')) === (string) $i)>{{ $i }} / 5</option>
                                                @endfor
                                            </select>
                                            <x-input-error class="mt-1" :messages="$errors->get('rating')" />
                                        </div>

                                        <div>
                                            <label class="block text-xs text-gray-500 mb-1">{{ __('Comment (Optional)') }}</label>
                                            <textarea name="comment" rows="3" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="{{ __('Share your service experience') }}">{{ old('comment', $feedback?->comment) }}</textarea>
                                            <x-input-error class="mt-1" :messages="$errors->get('comment')" />
                                        </div>

                                        <x-primary-button class="w-full justify-center">{{ $feedback ? __('Update Feedback') : __('Submit Feedback') }}</x-primary-button>
                                    </form>
                                @elseif ($isCustomerOwner)
                                    <p class="text-xs text-gray-500">{{ __('Feedback can be submitted once the request is closed.') }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                    @if ($canCancelNow)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">{{ __('Cancel Request') }}</h3>
                                <p class="mt-1 text-xs text-gray-500">{{ __('You can cancel only while the request is pending or awaiting drop-off.') }}</p>

                                @if ($errors->has('cancel'))
                                    <div class="mt-3 rounded-md bg-red-50 p-2 text-sm text-red-700">{{ $errors->first('cancel') }}</div>
                                @endif

                                <form method="POST" action="{{ route('service-requests.cancel', $serviceRequest) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <textarea name="cancel_note" rows="3" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="{{ __('Optional reason for cancellation') }}">{{ old('cancel_note') }}</textarea>
                                    <x-input-error class="mt-2" :messages="$errors->get('cancel_note')" />

                                    <button type="submit" class="inline-flex w-full justify-center rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700" data-confirm="{{ __('Are you sure you want to cancel this request?') }}" onclick="return confirm(this.dataset.confirm)">
                                        {{ __('Cancel Request') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($canAssignNow)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">{{ $assignHeading }}</h3>
                                <p class="mt-1 text-xs text-gray-500">{{ $assignDescription }}</p>
                                <form method="POST" action="{{ route('service-requests.assign', $serviceRequest) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    @php
                                        $selectedTeamIds = collect(old('assigned_mechanic_ids', $assignedTeamIds->all()))
                                            ->map(fn ($id) => (int) $id)
                                            ->filter(fn ($id) => $id > 0)
                                            ->unique()
                                            ->values();
                                        $selectedLeadId = (int) old('lead_mechanic_id', $serviceRequest->assigned_mechanic_id ?? ($selectedTeamIds->first() ?? 0));
                                    @endphp
                                    <div x-data="{
                                        selectedTeamIds: @js($selectedTeamIds->map(fn ($id) => (string) $id)->values()->all()),
                                        leadId: '{{ $selectedLeadId > 0 ? (string) $selectedLeadId : '' }}'
                                    }" class="space-y-3">
                                        <label class="mb-1 block text-xs text-gray-500">{{ __('Assign Team') }}</label>
                                        <div class="space-y-2 rounded-md border border-gray-200 p-3">
                                            @forelse ($mechanics as $mechanic)
                                                <label class="flex items-center justify-between gap-3 rounded-md border border-gray-100 px-3 py-2">
                                                    <span class="flex items-center gap-3">
                                                        <input type="checkbox" name="assigned_mechanic_ids[]" value="{{ $mechanic->id }}" x-model="selectedTeamIds" class="rounded border-gray-300 text-teal-600 focus:ring-teal-500">
                                                        <span class="text-sm text-gray-800">{{ $mechanic->name }} <span class="text-xs text-gray-500">({{ __('Open:') }} {{ $mechanic->open_tasks_count ?? 0 }})</span></span>
                                                    </span>
                                                    <span x-show="selectedTeamIds.length > 1 && selectedTeamIds.includes('{{ $mechanic->id }}')" class="flex items-center gap-2 text-xs text-gray-600">
                                                        <input type="radio" name="lead_mechanic_id" value="{{ $mechanic->id }}" x-model="leadId" x-bind:required="selectedTeamIds.length > 1" class="border-gray-300 text-teal-600 focus:ring-teal-500">
                                                        Lead
                                                    </span>
                                                </label>
                                            @empty
                                                <p class="text-xs text-amber-700">{{ __('No active mechanics available. Ask admin to activate/add mechanic users.') }}</p>
                                            @endforelse
                                        </div>
                                        <input type="hidden" name="lead_mechanic_id" x-show="selectedTeamIds.length === 1" x-bind:value="selectedTeamIds.length === 1 ? selectedTeamIds[0] : ''">
                                        <x-input-error class="mt-2" :messages="$errors->get('assigned_mechanic_ids')" />
                                        <x-input-error class="mt-2" :messages="$errors->get('lead_mechanic_id')" />
                                        <p class="text-xs text-gray-500">{{ __('Lead selection is required only when assigning 2 or more mechanics.') }}</p>
                                    </div>


                                    <x-primary-button class="w-full justify-center" :disabled="$mechanics->isEmpty()">{{ $assignButtonText }}</x-primary-button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($statusOptions !== [])
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">{{ $statusActionHeading }}</h3>
                                <p class="mt-1 text-xs text-gray-500">{{ $statusActionHelper }}</p>
                                <form method="POST" action="{{ route('service-requests.update-status', $serviceRequest) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
                                        <option value="">{{ __('Select new status') }}</option>
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-2" :messages="$errors->get('status')" />

                                    <textarea name="note" rows="3" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="{{ __('Optional note') }}">{{ old('note') }}</textarea>
                                    <x-input-error class="mt-2" :messages="$errors->get('note')" />

                                    @if ($isApprovalReviewer && $serviceRequest->status === 'pending_approval')
                                        <div class="space-y-3 rounded-md border border-gray-200 p-3">
                                            <p class="text-xs font-semibold uppercase text-gray-500">{{ __('Invoice Details (for approval)') }}</p>
                                            <div>
                                                <label class="mb-1 block text-xs text-gray-500">{{ __('Labor Amount (ETB)') }} <span class="text-red-600">*</span></label>
                                                <input type="number" min="0" step="0.01" name="labor_amount" value="{{ old('labor_amount', $invoice?->labor_amount ?? 0) }}" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="0.00">
                                                <x-input-error class="mt-1" :messages="$errors->get('labor_amount')" />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs text-gray-500">{{ __('Other Charges (ETB)') }}</label>
                                                <input type="number" min="0" step="0.01" name="other_charges" value="{{ old('other_charges', $invoice?->other_charges ?? 0) }}" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="0.00">
                                                <x-input-error class="mt-1" :messages="$errors->get('other_charges')" />
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs text-gray-500">{{ __('Invoice Note (Optional)') }}</label>
                                                <textarea name="invoice_notes" rows="2" class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" placeholder="{{ __('Optional invoice note') }}">{{ old('invoice_notes', $invoice?->notes) }}</textarea>
                                                <x-input-error class="mt-1" :messages="$errors->get('invoice_notes')" />
                                            </div>
                                        </div>
                                    @endif
                                    @if ($isAssignedMechanic && $serviceRequest->status === 'in_progress')
                                        <div class="space-y-3 rounded-md border border-gray-200 p-3" x-data="{
                                            rows: {{ old('part_usages') ? json_encode(array_values(old('part_usages'))) : '[{"part_id":"","quantity":""}]' }},
                                            stockByPart: @js($partsForUsage->pluck('quantity_on_hand', 'id')),
                                            partUnitByPart: @js($partsForUsage->pluck('unit', 'id')),
                                            selectedStock(partId) {
                                                const key = String(partId || '');
                                                return Number(this.stockByPart[key] ?? 0);
                                            },
                                            selectedUnit(partId) {
                                                const key = String(partId || '');
                                                return String(this.partUnitByPart[key] ?? 'pcs');
                                            },
                                            isQtyExceeding(row) {
                                                if (!row.part_id || !row.quantity) return false;
                                                return Number(row.quantity) > this.selectedStock(row.part_id);
                                            }
                                        }">
                                            <div class="flex items-center justify-between">
                                                <p class="text-xs font-semibold uppercase text-gray-500">{{ __('Parts Usage (Optional)') }}</p>
                                                <button
                                                    type="button"
                                                    class="rounded-md border border-gray-300 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                                    @click="rows.push({ part_id: '', quantity: '' })"
                                                >
                                                    + Add part
                                                </button>
                                            </div>

                                            @if ($partsForUsage->isEmpty())
                                                <p class="text-xs text-amber-700">{{ __('No active parts available in inventory.') }}</p>
                                            @else
                                                <template x-for="(row, i) in rows" :key="i">
                                                    <div class="grid grid-cols-12 items-end gap-2 text-sm">
                                                        <div class="col-span-7">
                                                            <label class="mb-1 block text-xs text-gray-500">{{ __('Part') }}</label>
                                                            <select
                                                                class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500"
                                                                :name="`part_usages[${i}][part_id]`"
                                                                x-model="row.part_id"
                                                            >
                                                                <option value="">{{ __('Select part') }}</option>
                                                                @foreach ($partsForUsage as $part)
                                                                    <option value="{{ $part->id }}">{{ $part->name }} ({{ $part->sku }}) - {{ __('Stock:') }} {{ $part->quantity_on_hand }} {{ $part->unit }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>

                                                        <div class="col-span-3">
                                                            <label class="mb-1 block text-xs text-gray-500">{{ __('Qty') }}</label>
                                                            <input
                                                                type="number"
                                                                min="1"
                                                                step="1"
                                                                class="block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500"
                                                                :name="`part_usages[${i}][quantity]`"
                                                                x-model="row.quantity"
                                                                :max="row.part_id ? selectedStock(row.part_id) : null"
                                                                :aria-invalid="isQtyExceeding(row)"
                                                                placeholder="{{ __('Qty') }}"
                                                            >
                                                            <p x-show="isQtyExceeding(row)" class="mt-1 text-xs text-rose-700">
                                                                Quantity exceeds available stock (<span x-text="selectedStock(row.part_id)"></span> <span x-text="selectedUnit(row.part_id)"></span>).
                                                            </p>
                                                        </div>

                                                        <div class="col-span-2">
                                                            <button
                                                                type="button"
                                                                class="inline-flex h-12 w-full items-center justify-center rounded-md border border-red-300 px-3 text-sm font-bold leading-none text-red-600 hover:bg-red-50 focus:border-red-500 focus:ring-red-500"
                                                                @click="rows.splice(i, 1); if (!rows.length) rows.push({ part_id: '', quantity: '' })"
                                                                title="Remove part row" aria-label="Remove part row"
                                                            >
                                                                X
                                                            </button>
                                                        </div>
                                                    </div>
                                                </template>

                                                <p class="text-xs text-gray-500">{{ __('Add only parts you actually used.') }}</p>
                                                <x-input-error class="mt-2" :messages="$errors->get('part_usages')" />
                                            @endif
                                        </div>
                                    @endif

                                    <x-primary-button class="w-full justify-center">{{ __('Update') }}</x-primary-button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if (! $canAssignNow && ! $canCancelNow && $statusOptions === [] && ! $canIssueInvoice && ! $canMarkInvoicePaid && ! $canPayWithChapa && ! $canSubmitOfflinePaymentProof && ! $canReviewOfflinePaymentProof)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">{{ __('No Available Action') }}</h3>
                                <p class="mt-2 text-sm text-gray-600">{{ __('You can view request details and timeline, but no transition is available for your role at the current status.') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="font-semibold text-gray-800">{{ __('Timeline') }}</h3>
                    <div class="mt-4 space-y-3">
                        @forelse ($serviceRequest->histories as $history)
                            <div class="rounded-md border border-gray-200 p-3">
                                <p class="text-sm font-semibold text-gray-800">{{ ucfirst(str_replace('-', ' ', $history->action)) }}</p>
                                <p class="text-xs text-gray-500">{{ $history->created_at?->format('Y-m-d H:i') }} @if($history->user) {{ __('by') }} {{ $history->user->name }} @endif</p>
                                @if($history->from_status || $history->to_status)
                                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-700">
                                            {{ $history->from_status ? \Illuminate\Support\Str::headline($history->from_status) : __('Start') }}
                                        </span>
                                        <span class="text-slate-400">&rarr;</span>
                                        <span class="rounded-full bg-teal-50 px-2.5 py-1 font-semibold text-teal-700">
                                            {{ $history->to_status ? \Illuminate\Support\Str::headline($history->to_status) : __('Current') }}
                                        </span>
                                    </div>
                                @endif
                                @if($history->note)
                                    <p class="text-sm text-gray-700 mt-1 whitespace-pre-wrap">{{ $history->note }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">{{ __('No timeline events yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>






















