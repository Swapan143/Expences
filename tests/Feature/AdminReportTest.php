<?php

use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.reports.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins see the daily weekly and monthly reports', function () {
    $admin = User::factory()->create();
    $ledger = reportLedger();

    $this->travelTo('2026-12-16');

    $this->actingAs($admin)
        ->get(route('admin.reports.index'))
        ->assertOk()
        ->assertSee('Daily expense report')
        ->assertSee('value="weekly"', false)
        ->assertSee('value="monthly"', false)
        ->assertDontSee('value="yearly"', false)
        ->assertDontSee('value="category"', false)
        ->assertDontSee('value="payment_method"', false)
        ->assertSee('data-report-total="100.00"', false)
        ->assertSee('data-report-count="1"', false)
        ->assertSee('Lunch')
        ->assertSee($ledger['owner']->name)
        ->assertDontSee('Tea')
        ->assertDontSee('Removed receipt')
        ->assertDontSee('999.00');

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['type' => ReportType::Weekly->value]))
        ->assertOk()
        ->assertSee('Week of 14 Dec 2026')
        ->assertSee('data-report-total="220.00"', false)
        ->assertSee('Tea')
        ->assertSee('Courier')
        ->assertDontSee('Old bill');

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['type' => ReportType::Monthly->value]))
        ->assertOk()
        ->assertSee('December 2026')
        ->assertSee('data-report-total="270.00"', false)
        ->assertSee('Old bill')
        ->assertDontSee('Last year');
});

test('admins cannot open the super admin reports', function () {
    $admin = User::factory()->create();

    foreach ([ReportType::Yearly, ReportType::Category, ReportType::PaymentMethod] as $type) {
        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['type' => $type->value]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.reports.export', ['type' => $type->value]))
            ->assertForbidden();
    }
});

test('super admins can open yearly category and payment method reports', function () {
    $super = User::factory()->superAdmin()->create();
    reportLedger();

    $this->travelTo('2026-12-16');

    $this->actingAs($super)
        ->get(route('admin.reports.index', [
            'type' => ReportType::Yearly->value,
            'from' => '2025-01-01',
            'to' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertSee('2026')
        ->assertSee('2025')
        ->assertSee('data-report-total="295.00"', false)
        ->assertSee('Last year');

    $this->actingAs($super)
        ->get(route('admin.reports.index', ['type' => ReportType::Category->value]))
        ->assertOk()
        ->assertSee('Food')
        ->assertSee('Transport')
        ->assertSee('data-report-total="270.00"', false);

    $this->actingAs($super)
        ->get(route('admin.reports.index', ['type' => ReportType::PaymentMethod->value]))
        ->assertOk()
        ->assertSee('Cash')
        ->assertSee('UPI')
        ->assertSee('Bank Transfer')
        ->assertSee('data-report-total="270.00"', false);
});

test('report filters limit the total', function () {
    $admin = User::factory()->create();
    $ledger = reportLedger();

    $this->travelTo('2026-12-16');

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'type' => ReportType::Monthly->value,
            'category' => $ledger['food']->id,
        ]))
        ->assertOk()
        ->assertSee('data-report-total="230.00"', false)
        ->assertDontSee('Courier');

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'type' => ReportType::Monthly->value,
            'payment_method' => PaymentMethod::Upi->value,
        ]))
        ->assertOk()
        ->assertSee('Tea')
        ->assertSee('data-report-total="80.00"', false)
        ->assertDontSee('Lunch');

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'type' => ReportType::Daily->value,
            'from' => '2026-12-20',
            'to' => '2026-12-14',
        ]))
        ->assertOk()
        ->assertSee('data-report-total="220.00"', false)
        ->assertSee('Courier')
        ->assertDontSee('Old bill');
});

test('an empty date range includes every recorded expense', function () {
    $admin = User::factory()->create();
    reportLedger();

    $this->actingAs($admin)
        ->get(route('admin.reports.index', [
            'from' => '',
            'to' => '',
        ]))
        ->assertOk()
        ->assertSee('Last year')
        ->assertSee('data-report-total="295.00"', false)
        ->assertDontSee('Removed receipt');
});

test('the csv download includes the filtered rows and the total', function () {
    $admin = User::factory()->create();
    reportLedger();

    $this->travelTo('2026-12-16');

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.export', ['type' => ReportType::Daily->value]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $csv = $response->streamedContent();

    expect($csv)->toContain('Lunch')
        ->and($csv)->toContain('100.00')
        ->and($csv)->toContain('Total')
        ->and($csv)->not->toContain('Removed receipt')
        ->and($csv)->not->toContain('Tea');

    $response->assertDownload('expense-report-daily-2026-12-16.csv');
});

test('a weekly settlement shows who paid and who receives', function () {
    $bina = User::factory()->create(['name' => 'Bina']);
    $mina = User::factory()->create(['name' => 'Mina']);
    $rafi = User::factory()->create(['name' => 'Rafi']);
    $nila = User::factory()->create(['name' => 'Nila']);
    $food = ExpenseCategory::factory()->create();

    foreach ([[$bina, 100], [$mina, 100], [$rafi, 200], [$nila, 0]] as [$person, $amount]) {
        if ($amount === 0) {
            continue;
        }

        Expense::factory()->create([
            'expense_category_id' => $food->id,
            'created_by' => $person->id,
            'expense_date' => '2026-12-16',
            'amount' => $amount,
            'title' => $person->name.' bill',
        ]);
    }

    $this->travelTo('2026-12-16');

    $this->actingAs($bina)
        ->get(route('admin.reports.index', ['type' => ReportType::Weekly->value]))
        ->assertOk()
        ->assertSee('Settlement')
        ->assertSee('data-paid="200.00"', false)
        ->assertSee('data-receives="100.00"', false)
        ->assertSee('data-pays="100.00"', false)
        ->assertSeeInOrder(['Mina', 'Nila', 'Rafi']);
});

/**
 * @return array{food: ExpenseCategory, owner: User}
 */
function reportLedger(): array
{
    $owner = User::factory()->create(['name' => 'Ledger Owner']);
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);
    $transport = ExpenseCategory::factory()->create(['name' => 'Transport']);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $owner->id,
        'expense_date' => '2026-12-16',
        'amount' => 100,
        'payment_method' => PaymentMethod::Cash,
        'title' => 'Lunch',
    ]);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $owner->id,
        'expense_date' => '2026-12-14',
        'amount' => 80,
        'payment_method' => PaymentMethod::Upi,
        'title' => 'Tea',
    ]);

    Expense::factory()->create([
        'expense_category_id' => $transport->id,
        'created_by' => $owner->id,
        'expense_date' => '2026-12-15',
        'amount' => 40,
        'payment_method' => PaymentMethod::BankTransfer,
        'title' => 'Courier',
    ]);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $owner->id,
        'expense_date' => '2026-12-13',
        'amount' => 50,
        'payment_method' => PaymentMethod::Cash,
        'title' => 'Old bill',
    ]);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $owner->id,
        'expense_date' => '2025-12-16',
        'amount' => 25,
        'payment_method' => PaymentMethod::Cash,
        'title' => 'Last year',
    ]);

    $removed = Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $owner->id,
        'expense_date' => '2026-12-16',
        'amount' => 999,
        'payment_method' => PaymentMethod::Cash,
        'title' => 'Removed receipt',
    ]);
    $removed->delete();

    return [
        'food' => $food,
        'owner' => $owner,
    ];
}
