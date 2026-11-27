@extends('websnippet')
@section('title', 'Payment Schedule')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-2xl font-semibold">Payments</h1><p class="mt-1 text-sm text-[#5b7567]">Search for a borrower or loan number, preview the loan, then open its payment details.</p></div>
        @if ($loans->isNotEmpty())
            <form method="GET" action="{{ route('payments.index') }}" id="paymentLoanSearchForm" class="flex w-full items-end gap-2 sm:w-auto">
                <input type="hidden" name="loan_id" id="paymentLoanId" value="{{ $loan?->id }}">
                <div class="relative min-w-0 flex-1 sm:w-96 sm:flex-none">
                    <label for="paymentLoanSearch" class="mb-1 block text-xs font-medium text-[#5b7567]">Search loaner</label>
                    <input id="paymentLoanSearch" type="search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="paymentLoanResults" placeholder="Name or loan / DV number" value="{{ $loan ? $loan->borrower->full_name.' · '.$loan->reference : '' }}" class="h-10 w-full rounded-md border border-[#dbe5de] bg-white px-3 text-sm focus:border-[#17744a] focus:outline-none focus:ring-2 focus:ring-[#17744a]/20">
                    <div id="paymentLoanResults" role="listbox" class="absolute left-0 right-0 top-full z-30 mt-1 hidden max-h-80 overflow-y-auto rounded-lg border border-[#dbe5de] bg-white shadow-lg">
                        @foreach ($loans as $option)
                            <button type="button" role="option" data-loan-option data-loan-id="{{ $option->id }}" data-name="{{ $option->borrower->full_name }}" data-reference="{{ $option->reference }}" data-principal="{{ number_format((float) $option->principal, 2) }}" data-rate="{{ number_format((float) $option->monthly_rate, 2) }}" data-term="{{ $option->term_months }}" data-status="{{ $option->status }}" class="block w-full border-b border-[#eef2ef] px-3 py-3 text-left last:border-0 hover:bg-[#f3f7f4] focus:bg-[#f3f7f4]">
                                <span class="block font-medium text-[#0f3d2b]">{{ $option->borrower->full_name }}</span>
                                <span class="mt-0.5 block text-xs text-[#5b7567]">{{ $option->reference }} · ₱{{ number_format((float) $option->principal, 2) }} · {{ $option->term_months }} months · {{ $option->status }}</span>
                            </button>
                        @endforeach
                        <p id="paymentLoanNoResults" class="hidden px-3 py-4 text-sm text-[#5b7567]">No matching loans found.</p>
                    </div>
                </div>
                <button id="paymentLoanViewButton" @disabled(!$loan) class="h-10 shrink-0 rounded-md bg-[#17744a] px-4 text-sm font-medium text-white hover:bg-[#0f5f3b] disabled:cursor-not-allowed disabled:opacity-50">View payments</button>
            </form>
        @endif
    </div>
    @if ($loans->isNotEmpty())
        <section id="paymentLoanPreview" @if(!$loan) hidden @endif class="mb-6 rounded-xl border border-[#cfe2d5] bg-[#f6faf7] p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[#5b7567]">Selected loan preview</p>
            <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div><p class="text-xs text-[#7a9186]">Borrower</p><p id="paymentPreviewName" class="font-medium text-[#0f3d2b]">{{ $loan?->borrower->full_name }}</p></div>
                <div><p class="text-xs text-[#7a9186]">Loan / DV number</p><p id="paymentPreviewReference" class="font-medium text-[#0f3d2b]">{{ $loan?->reference }}</p></div>
                <div><p class="text-xs text-[#7a9186]">Principal</p><p id="paymentPreviewPrincipal" class="font-medium text-[#0f3d2b]">{{ $loan ? '₱'.number_format((float) $loan->principal, 2) : '' }}</p></div>
                <div><p class="text-xs text-[#7a9186]">Rate and term</p><p id="paymentPreviewTerms" class="font-medium text-[#0f3d2b]">{{ $loan ? number_format((float) $loan->monthly_rate, 2).'% monthly · '.$loan->term_months.' months' : '' }}</p></div>
                <div><p class="text-xs text-[#7a9186]">Status</p><p id="paymentPreviewStatus" class="font-medium text-[#0f3d2b]">{{ $loan?->status }}</p></div>
            </div>
        </section>
    @endif    @if (!$loan)
        <div class="rounded-xl border border-[#e3ebe5] bg-white p-8 text-center"><p class="text-[#5b7567]">{{ $loans->isEmpty() ? 'No saved loans yet.' : 'Choose a loaner above to view payment information.' }}</p></div>
    @else
        @if (session('success'))<div class="mb-5 rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>@endif
        <div class="mb-6"><p class="text-sm"><span class="font-medium">{{ $loan->reference }}</span> · {{ $loan->borrower->full_name }} · {{ number_format((float) $loan->monthly_rate, 2) }}% monthly</p></div>
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5"><x-stat-card label="Scheduled Repayment" :value="'₱'.number_format((float) $loan->total_payments, 2)" /><x-stat-card label="Late Penalties" :value="'₱'.number_format($accounting['late_penalty'], 2)" tone="muted" /><x-stat-card label="Total to Be Repaid" :value="'₱'.number_format($accounting['total_due'], 2)" /><x-stat-card label="Returned to Date" :value="'₱'.number_format($returned, 2)" /><x-stat-card label="Remaining" :value="'₱'.number_format($accounting['remaining_due'], 2)" /></div>
        <section class="mb-6 rounded-xl border border-[#e3ebe5] bg-white p-5">
            <h2 class="font-semibold">Record a repayment</h2>
            <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @csrf<input type="hidden" name="loan_id" value="{{ $loan->id }}">
                <div><label for="amount" class="mb-1 block text-sm font-medium">Amount received (₱)</label><input id="amount" name="amount" type="number" min="0.01" max="{{ $accounting['remaining_due'] }}" step="0.01" required value="{{ old('amount') }}" class="h-10 w-full rounded-md border border-[#dbe5de] px-3">@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="paid_at" class="mb-1 block text-sm font-medium">Date received</label><input id="paid_at" name="paid_at" type="date" required value="{{ old('paid_at', now()->toDateString()) }}" class="h-10 w-full rounded-md border border-[#dbe5de] px-3"></div>
                <div><label for="payment_method" class="mb-1 block text-sm font-medium">Payment method</label><select id="payment_method" name="payment_method" required onchange="const required=this.value==='Bank transfer';document.getElementById('receipt_file').required=required;document.getElementById('receiptFileLabel').textContent='Receipt image or PDF ('+(required?'required':'optional')+')';" class="h-10 w-full rounded-md border border-[#dbe5de] bg-white px-3"><option value="">Select method</option><option value="Cash" @selected(old('payment_method') === 'Cash')>Cash</option><option value="Bank transfer" @selected(old('payment_method') === 'Bank transfer')>Bank transfer</option></select>@error('payment_method')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="note" class="mb-1 block text-sm font-medium">Note (optional)</label><input id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}" placeholder="Receipt or reference" class="h-10 w-full rounded-md border border-[#dbe5de] px-3"></div>
                <div><label for="receipt_file" id="receiptFileLabel" class="mb-1 block text-sm font-medium">Receipt image or PDF (@if(old('payment_method') === 'Bank transfer') required @else optional @endif)</label><input id="receipt_file" name="receipt_file" type="file" @if(old('payment_method') === 'Bank transfer') required @endif accept=".jpg,.jpeg,.png,.pdf" class="w-full rounded-md border border-[#dbe5de] px-3 py-2 text-sm">@error('receipt_file')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror<p class="mt-1 text-xs text-[#5b7567]">Optional for cash; required for bank transfer. JPG, PNG, or PDF; maximum 5 MB.</p></div>
                <div class="flex items-end"><button type="submit" @disabled($accounting['remaining_due'] <= 0.009) class="h-10 w-full rounded-md bg-[#17744a] px-4 text-sm font-medium text-white hover:bg-[#0f5f3b] disabled:cursor-not-allowed disabled:opacity-50">Save repayment</button></div>
            </form>
            @error('loan_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            @error('paid_at')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            @error('note')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        </section>
        <section class="mb-6 overflow-hidden rounded-xl border border-[#e3ebe5] bg-white">
            <h2 class="border-b border-[#e3ebe5] px-5 py-4 font-semibold">Repayments received</h2>
            @foreach ($payments as $payment)
                @if ($payment->receipt_file_mime)
                    <div class="border-b border-[#eef3ef] px-5 py-3 text-sm"><span class="mr-2">{{ $payment->paid_at->format('M j, Y') }} receipt:</span><a href="{{ route('payments.receipt', $payment) }}" target="_blank" rel="noopener" class="font-medium text-[#17744a] underline">View receipt</a></div>
                @endif
            @endforeach
            @if ($payments->isEmpty())<p class="p-5 text-sm text-[#7a9186]">No repayments have been recorded for this loan.</p>@else
                <div class="overflow-x-auto"><table class="w-full min-w-[650px] text-left text-sm"><thead class="text-xs text-[#5b7567]"><tr class="border-b border-[#e3ebe5]"><th class="px-5 py-3">Date received</th><th class="px-5 py-3">Method</th><th class="px-5 py-3">Note</th><th class="px-5 py-3 text-right">Amount</th></tr></thead><tbody>@foreach ($payments as $payment)<tr class="border-b border-[#eef3ef] last:border-0"><td class="px-5 py-3">{{ $payment->paid_at->format('M j, Y') }}</td><td class="px-5 py-3">{{ $payment->payment_method ?: 'Not recorded' }}</td><td class="px-5 py-3">{{ $payment->note ?: '—' }}</td><td class="px-5 py-3 text-right font-medium">₱{{ number_format((float) $payment->amount, 2) }}</td></tr>@endforeach</tbody></table></div>
            @endif
        </section>
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><x-stat-card label="Installments" :value="$loan->term_months" tone="muted" /><x-stat-card label="Principal" :value="'₱'.number_format((float) $loan->principal, 2)" /><x-stat-card label="Total interest" :value="'₱'.number_format((float) $loan->total_interest, 2)" tone="muted" /><x-stat-card label="Total payments" :value="'₱'.number_format((float) $loan->total_payments, 2)" /></div>
        <div class="overflow-hidden rounded-xl border border-[#e3ebe5] bg-white"><div class="overflow-x-auto"><table class="w-full min-w-[900px] text-left text-sm">
            <thead class="text-xs text-[#5b7567]"><tr class="border-b border-[#e3ebe5]"><th class="px-5 py-3">Month</th><th class="px-5 py-3">Due date</th><th class="px-5 py-3 text-right">Installment</th><th class="px-5 py-3 text-right">Paid</th><th class="px-5 py-3 text-right">Installment remaining</th><th class="px-5 py-3 text-right">Penalty</th><th class="px-5 py-3">Status</th></tr></thead>
            <tbody>
                @foreach ($accounting['installments'] as $installment)
                    <tr class="border-b border-[#eef3ef]"><td class="px-5 py-4">{{ $installment['month'] }}</td><td class="px-5 py-4">{{ \Illuminate\Support\Carbon::parse($installment['due_date'])->format('M j, Y') }}</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $installment['payment'], 2) }}</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $installment['paid_amount'], 2) }}</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $installment['remaining_due'], 2) }}</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $installment['late_penalty'], 2) }}</td><td class="px-5 py-4"><x-status-badge :status="$installment['payment_status']" /></td></tr>
                @endforeach
                <tr class="font-semibold"><td class="px-5 py-4" colspan="2">Totals</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $loan->total_payments, 2) }}</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $returned, 2) }}</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $accounting['remaining_due'], 2) }}</td><td class="px-5 py-4 text-right">₱{{ number_format((float) $accounting['late_penalty'], 2) }}</td><td class="px-5 py-4"></td></tr>
            </tbody>
        </table></div></div>
    @endif
<script>
(() => {
    const search = document.getElementById('paymentLoanSearch');
    if (!search) return;

    const results = document.getElementById('paymentLoanResults');
    const options = Array.from(results.querySelectorAll('[data-loan-option]'));
    const noResults = document.getElementById('paymentLoanNoResults');
    const loanId = document.getElementById('paymentLoanId');
    const preview = document.getElementById('paymentLoanPreview');
    const viewButton = document.getElementById('paymentLoanViewButton');
    const showResults = () => {
        results.classList.remove('hidden');
        search.setAttribute('aria-expanded', 'true');
    };
    const hideResults = () => {
        results.classList.add('hidden');
        search.setAttribute('aria-expanded', 'false');
    };
    const filterOptions = () => {
        const term = search.value.trim().toLocaleLowerCase();
        let matches = 0;
        options.forEach(option => {
            const match = `${option.dataset.name} ${option.dataset.reference} ${option.dataset.principal}`.toLocaleLowerCase().includes(term);
            option.classList.toggle('hidden', !match);
            if (match) matches++;
        });
        noResults.classList.toggle('hidden', matches > 0);
        showResults();
    };

    search.addEventListener('focus', () => {
        if (loanId.value) {
            options.forEach(option => option.classList.remove('hidden'));
            noResults.classList.add('hidden');
            showResults();
        } else {
            filterOptions();
        }
    });
    search.addEventListener('input', () => {
        loanId.value = '';
        viewButton.disabled = true;
        preview.hidden = true;
        filterOptions();
    });
    search.addEventListener('keydown', event => {
        if (event.key === 'Escape') hideResults();
        if (event.key === 'Enter' && !loanId.value) {
            event.preventDefault();
            const firstMatch = options.find(option => !option.classList.contains('hidden'));
            firstMatch?.click();
        }
    });

    options.forEach(option => option.addEventListener('click', () => {
        loanId.value = option.dataset.loanId;
        search.value = `${option.dataset.name} · ${option.dataset.reference}`;
        document.getElementById('paymentPreviewName').textContent = option.dataset.name;
        document.getElementById('paymentPreviewReference').textContent = option.dataset.reference;
        document.getElementById('paymentPreviewPrincipal').textContent = `₱${option.dataset.principal}`;
        document.getElementById('paymentPreviewTerms').textContent = `${option.dataset.rate}% monthly · ${option.dataset.term} months`;
        document.getElementById('paymentPreviewStatus').textContent = option.dataset.status;
        preview.hidden = false;
        viewButton.disabled = false;
        hideResults();
    }));

    document.addEventListener('click', event => {
        if (!event.target.closest('#paymentLoanSearchForm')) hideResults();
    });
})();
</script>
@endsection
