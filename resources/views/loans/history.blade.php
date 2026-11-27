@extends('websnippet')
@section('title', 'Loan Edit History')

@section('content')
@php
    $fieldLabels = [
        'principal' => 'Loan amount', 'monthly_rate' => 'Monthly interest rate', 'calculation_type' => 'Interest calculation',
        'term_months' => 'Loan term', 'release_date' => 'Loan date', 'purpose' => 'Loan purpose', 'loan_terms' => 'Loan terms',
        'notarial_fee' => 'Notarial fee', 'inspection_fee' => 'Inspection fee', 'registration_fee' => 'Registration fee',
        'documentary_stamp_fee' => 'Documentary stamp fee', 'service_fee' => 'Service fee', 'total_charges' => 'Total charges',
        'net_proceeds' => 'Net proceeds', 'total_interest' => 'Total interest', 'total_payments' => 'Total scheduled payments',
        'schedule' => 'Repayment schedule', 'status' => 'Loan status', 'id_file_path' => 'Borrower ID upload',
        'co_borrower_id_file_path' => 'Co-borrower ID upload', 'second_co_borrower_id_file_path' => 'Second co-borrower ID upload',
    ];
@endphp
<div class="mx-auto max-w-4xl">
    <a href="{{ route('loans.disclosure', ['loan' => $loan, 'return' => 'loans']) }}" class="text-sm font-medium text-[#17744a] hover:underline">&larr; Back to loan</a>
    <div class="mb-6 mt-4">
        <h1 class="text-2xl font-semibold text-[#0f3d2b]">Edit history</h1>
        <p class="mt-1 text-sm text-[#5b7567]">{{ $loan->reference }} · {{ $loan->borrower->full_name }}</p>
    </div>

    <section class="overflow-hidden rounded-xl border border-[#e3ebe5] bg-white">
        <div class="border-b border-[#e3ebe5] bg-[#f6f9f6] px-5 py-4">
            <h2 class="font-semibold text-[#0f3d2b]">Recorded edits</h2>
            <p class="mt-1 text-sm text-[#5b7567]">Each entry shows the administrator, date and time, and fields changed.</p>
        </div>
        @forelse ($editLogs as $entry)
            <article class="border-b border-[#eef2ef] px-5 py-4 last:border-0">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 class="font-medium text-[#0f3d2b]">{{ $entry->user?->name ?? 'Administrator account unavailable' }}</h3>
                    <time class="text-sm text-[#5b7567]" datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->timezone(config('app.timezone'))->format('M j, Y · g:i A') }}</time>
                </div>
                @if (count($entry->changes ?? []))
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($entry->changes as $field)
                            @php($fieldName = preg_replace('/^(loan|borrower)\./', '', $field))
                            <li class="rounded-full bg-[#eef5f0] px-3 py-1 text-xs text-[#355d49]">{{ $fieldLabels[$fieldName] ?? \Illuminate\Support\Str::headline($fieldName) }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2 text-sm text-[#5b7567]">The loan was saved; no field changes were detected.</p>
                @endif
            </article>
        @empty
            <p class="px-5 py-8 text-sm text-[#5b7567]">No edits have been recorded for this loan.</p>
        @endforelse
    </section>
</div>
@endsection
