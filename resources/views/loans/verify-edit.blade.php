@extends('websnippet')
@section('title', 'Verify Loan Edit')

@section('content')
<div class="mx-auto max-w-lg rounded-xl border border-[#e3ebe5] bg-white p-6 shadow-sm">
    <a href="{{ route('loans.index') }}" class="text-sm text-[#17744a] hover:underline">&larr; Back to loans</a>
    <h1 class="mt-4 text-xl font-semibold text-[#0f3d2b]">Verify before editing {{ $loan->reference }}</h1>
    @if(session('error'))<p class="mt-3 rounded-md bg-amber-50 p-3 text-sm text-amber-800">{{ session('error') }}</p>@endif
    @if($stage === 'password')
        <p class="mt-2 text-sm text-[#5b7567]">Enter your account password to continue.</p>
        <form method="POST" action="{{ route('loans.edit.password', $loan) }}" class="mt-5 space-y-4">@csrf
            <div><label for="current_password" class="mb-1 block text-sm font-medium">Account password</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-3 text-base text-gray-900 shadow-sm focus:border-[#17744a] focus:outline-none focus:ring-2 focus:ring-[#17744a]/20">@error('current_password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
            <button class="w-full rounded-lg bg-[#17744a] px-4 py-3 font-medium text-white hover:bg-[#0f5f3b]">Continue</button>
        </form>
    @else
        <p class="mt-2 text-sm text-[#5b7567]">Enter the loan edit security code to unlock the form.</p>
        <form method="POST" action="{{ route('loans.edit.code.verify', $loan) }}" class="mt-5 space-y-4">@csrf
            <div><label for="security_code" class="mb-1 block text-sm font-medium">Security code</label><input id="security_code" name="security_code" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-3 text-base text-gray-900 shadow-sm focus:border-[#17744a] focus:outline-none focus:ring-2 focus:ring-[#17744a]/20">@error('security_code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
            <button class="w-full rounded-lg bg-[#17744a] px-4 py-3 font-medium text-white hover:bg-[#0f5f3b]">Unlock loan editing</button>
        </form>
    @endif
</div>
@endsection
