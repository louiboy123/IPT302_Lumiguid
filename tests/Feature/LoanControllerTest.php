<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoanControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_browse_loans_with_debtor_details(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);
        $this->insertSchedule($loanId, '2026-01-01', 8000);

        $response = $this->get(route('loans.index'));

        $response->assertOk()
            ->assertSeeText((string) $loanId)
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('weekly')
            ->assertSeeText('12')
            ->assertSeeText('₱12,000.00')
            ->assertSeeText('₱8,000.00')
            ->assertSee(route('loans.show', $loanId));
    }

    public function test_guests_can_filter_the_loan_list_by_type(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $weeklyLoanId = $this->insertLoan($debtorId);
        $monthlyLoanId = $this->insertLoan($debtorId, 'monthly');

        $this->get(route('loans.index', ['type' => 'weekly']))
            ->assertOk()
            ->assertSeeText((string) $weeklyLoanId)
            ->assertSeeText('weekly')
            ->assertDontSee(route('loans.show', $monthlyLoanId))
            ->assertDontSeeText('monthly');
    }

    public function test_the_loan_type_filter_rejects_unsupported_values(): void
    {
        $this->from(route('loans.index'))
            ->get(route('loans.index', ['type' => 'yearly']))
            ->assertRedirect(route('loans.index'))
            ->assertSessionHasErrors('type');
    }

    public function test_guests_can_view_payments_linked_to_a_loan(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);
        $otherLoanId = $this->insertLoan($debtorId, 'monthly');
        $scheduleId = $this->insertSchedule($loanId);
        $secondScheduleId = $this->insertSchedule($loanId, '2026-02-01');
        $otherScheduleId = $this->insertSchedule($otherLoanId, '2026-03-01');
        $paymentId = $this->insertPayment(9001, '2026-02-02 12:30:00', 'Ana Reyes', 2400);
        $otherPaymentId = $this->insertPayment(9002, '2026-03-02 12:30:00', 'Other Payor', 1200);
        $this->insertPaymentAllocation($paymentId, $scheduleId, 1200);
        $this->insertPaymentAllocation($paymentId, $secondScheduleId, 1200);
        $this->insertPaymentAllocation($otherPaymentId, $otherScheduleId, 1200);

        $response = $this->get(route('loans.show', $loanId));

        $response->assertOk()
            ->assertViewIs('loans.show')
            ->assertSeeText('Loan Details')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('Feb 2, 2026')
            ->assertSeeText('9001')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('₱2,400.00')
            ->assertDontSeeText('9002')
            ->assertDontSeeText('Other Payor');

        $this->assertSame(1, substr_count(strip_tags($response->getContent()), '9001'));
    }

    public function test_the_loan_page_returns_not_found_for_a_missing_loan(): void
    {
        $this->get(route('loans.show', 1))->assertNotFound();
    }

    private function insertDebtor(): int
    {
        return DB::table('debtors')->insertGetId([
            'fname' => 'Ana',
            'lname' => 'Reyes',
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => 'ana@example.test',
            'cell_no' => '09000000001',
            'reference' => 'Leo Reyes',
            'reference_no' => '09000000002',
            'occupation' => 'Teacher',
            'credit_limit' => 30000,
        ]);
    }

    private function insertLoan(int $debtorId, string $type = 'weekly'): int
    {
        return DB::table('loans')->insertGetId([
            'debtor_id' => $debtorId,
            'type' => $type,
            'principal' => 12000,
            'terms' => 12,
            'interest_rate' => 15,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'approved',
            'release_date' => '2026-01-01',
        ]);
    }

    private function insertSchedule(int $loanId, string $date = '2026-01-01', int $balance = 0): int
    {
        return DB::table('payment_schedules')->insertGetId([
            'loan_id' => $loanId,
            'date' => $date,
            'payable' => 1200,
            'principal' => 1000,
            'interest' => 200,
            'balance' => $balance,
        ]);
    }

    private function insertPayment(int $receiptNumber, string $paidAt, string $payor, int $amount): int
    {
        return DB::table('payments')->insertGetId([
            'receipt_no' => $receiptNumber,
            'paid_at' => $paidAt,
            'method' => 'cash',
            'amount' => $amount,
            'payor' => $payor,
        ]);
    }

    private function insertPaymentAllocation(int $paymentId, int $scheduleId, int $amount): void
    {
        DB::table('paid_payment_schedules')->insert([
            'payment_id' => $paymentId,
            'payment_schedule_id' => $scheduleId,
            'amount' => $amount,
            'principal' => 1000,
            'interest' => 200,
        ]);
    }
}
