<?php

use App\Models\Borrower;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\User;
use App\Services\LoanReferenceGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function makeLoanRecord(string $reference, ?Borrower $borrower = null): Loan
{
    $borrower ??= Borrower::create([
        'full_name' => 'Alex Sample', 'address' => '1 Main Street', 'phone' => '09123456789',
        'date_of_birth' => '1990-01-01', 'id_type' => 'PhilID', 'id_number' => 'ID-123',
    ]);

    return Loan::create([
        'borrower_id' => $borrower->id, 'reference' => $reference, 'principal' => 10000,
        'monthly_rate' => 2, 'calculation_type' => 'flat', 'term_months' => 10,
        'release_date' => '2026-10-01', 'purpose' => 'Education', 'notarial_fee' => 0,
        'inspection_fee' => 0, 'registration_fee' => 0, 'documentary_stamp_fee' => 0,
        'service_fee' => 0, 'total_charges' => 0, 'net_proceeds' => 10000,
        'total_interest' => 2000, 'total_payments' => 12000, 'schedule' => [], 'status' => 'Active',
    ]);
}

it('requires both password and security code before allowing loan edits', function () {
    $user = User::factory()->create();
    $loan = makeLoanRecord('2026-10-001');
    $this->actingAs($user)->get(route('loans.edit', $loan))->assertRedirect(route('loans.edit.verify', $loan));
    $this->post(route('loans.edit.password', $loan), ['current_password' => 'password'])
        ->assertRedirect(route('loans.edit.code', $loan));
    $this->post(route('loans.edit.code.verify', $loan), ['security_code' => '000000'])
        ->assertSessionHasErrors('security_code');
    $this->get(route('loans.edit', $loan))->assertRedirect(route('loans.edit.verify', $loan));
    $this->post(route('loans.edit.code.verify', $loan), ['security_code' => '311727'])
        ->assertRedirect(route('loans.edit', $loan));
    $this->get(route('loans.edit', $loan))->assertOk();
});

it('allocates one sequence continuously across months and resets only for a new year', function () {
    $this->travelTo(now()->setDate(2026, 11, 27));
    makeLoanRecord('2026-10-001');
    makeLoanRecord('2026-10-002');
    makeLoanRecord('2026-11-003');

    $number = DB::transaction(fn () => app(LoanReferenceGenerator::class)->next());
    expect($number)->toBe('2026-11-004');

    $this->travelTo(now()->setDate(2027, 1, 5));
    expect(DB::transaction(fn () => app(LoanReferenceGenerator::class)->next()))->toBe('2027-01-001');
});

it('keeps the optional second co-borrower button in the loan form', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('loans.create'))
        ->assertOk()
        ->assertSee('id="addSecondCoBorrower"', false)
        ->assertSee('+ Add 2nd co-borrower (optional)');
});

it('does not show or save a second co-borrower when its section is left blank', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('loans.store'), [
        'first_name' => 'Alex', 'middle_name' => 'N/A', 'last_name' => 'Sample', 'address' => '1 Main Street',
        'phone' => '09123456789', 'date_of_birth' => '1990-01-01', 'id_type' => 'PhilID', 'id_number' => 'ID-123',
        'id_file' => UploadedFile::fake()->image('borrower-id.jpg'), 'purpose' => 'Education',
        'amount' => 10000, 'term' => 10, 'monthly_rate' => 2, 'calculation_type' => 'flat',
        'start_date' => now()->toDateString(), 'second_co_borrower_enabled' => '1',
    ])->assertRedirect(route('loans.preview'));

    $this->assertNull(session('loan_draft.second_co_borrower_name'));
    $this->get(route('loans.preview'))->assertOk();
    $this->post(route('loans.approve'), ['current_password' => 'password'])
        ->assertRedirect();

    $loan = Loan::firstOrFail();
    expect($loan->second_co_borrower_name)->toBeNull();
    $this->get(route('loans.disclosure', $loan))->assertOk()->assertDontSee('Second co-borrower');
});

it('stores and serves an uploaded repayment receipt privately', function () {
    Storage::fake('local');
    $user = User::factory()->create();
    $loan = makeLoanRecord('2026-11-030');

    $this->actingAs($user)->post(route('payments.store'), [
        'loan_id' => $loan->id,
        'amount' => 100,
        'paid_at' => now()->toDateString(),
        'payment_method' => 'Cash',
        'note' => 'Cash receipt',
        'receipt_file' => UploadedFile::fake()->image('receipt.jpg'),
    ])->assertRedirect(route('payments.index', ['loan_id' => $loan->id]));

    $payment = LoanPayment::firstOrFail();
    expect($payment->receipt_file_data)->not->toBeNull();
    expect($payment->payment_method)->toBe('Cash');
    expect(str_starts_with($payment->receipt_file_mime, 'image/'))->toBeTrue();
    $this->get(route('payments.receipt', $payment))->assertOk()->assertHeader('Content-Type', $payment->receipt_file_mime);
    $this->get(route('payments.index', ['loan_id' => $loan->id]))->assertOk()->assertSee('View receipt');
});

it('requires a receipt for bank transfer repayments', function () {
    $user = User::factory()->create();
    $loan = makeLoanRecord('2026-11-031');

    $this->actingAs($user)->post(route('payments.store'), [
        'loan_id' => $loan->id,
        'amount' => 100,
        'paid_at' => now()->toDateString(),
        'payment_method' => 'Cash',
    ])->assertRedirect(route('payments.index', ['loan_id' => $loan->id]));

    expect(LoanPayment::firstOrFail()->receipt_file_data)->toBeNull();

    $this->actingAs($user)->from(route('payments.index', ['loan_id' => $loan->id]))->post(route('payments.store'), [
        'loan_id' => $loan->id,
        'amount' => 100,
        'paid_at' => now()->toDateString(),
        'payment_method' => 'Bank transfer',
    ])->assertRedirect(route('payments.index', ['loan_id' => $loan->id]))
        ->assertSessionHasErrors('receipt_file');
});
