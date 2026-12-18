<?php

use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.expenses.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins can record an expense and see the shared list', function () {
    $owner = User::factory()->create(['name' => 'Asha Admin']);
    $other = User::factory()->create(['name' => 'Other Admin']);
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);
    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $other->id,
        'title' => 'Taxi',
        'amount' => 40,
    ]);

    $this->actingAs($owner)
        ->post(route('admin.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $food->id,
            'title' => 'Lunch',
            'amount' => '100.50',
            'payment_method' => PaymentMethod::Upi->value,
            'description' => 'Team lunch',
        ])
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status', 'Expense submitted for approval.');

    $this->assertDatabaseHas('expenses', [
        'title' => 'Lunch',
        'created_by' => $owner->id,
        'amount' => '100.50',
    ]);

    $this->actingAs($owner)
        ->get(route('admin.expenses.index'))
        ->assertOk()
        ->assertSee('Lunch')
        ->assertSee('Taxi')
        ->assertSee('data-total="140.50"', false)
        ->assertSee(route('admin.expenses.edit', Expense::query()->where('title', 'Lunch')->first()), false)
        ->assertDontSee(route('admin.expenses.edit', Expense::query()->where('title', 'Taxi')->first()), false);
});

test('an admin cannot change someone else\'s expense', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $category = ExpenseCategory::factory()->create();
    $expense = Expense::factory()->create([
        'expense_category_id' => $category->id,
        'created_by' => $owner->id,
        'title' => 'Taxi',
        'amount' => 40,
    ]);

    $this->actingAs($other)
        ->put(route('admin.expenses.update', $expense), expensePayload($category, ['title' => 'Changed']))
        ->assertForbidden();

    $this->actingAs($other)
        ->delete(route('admin.expenses.destroy', $expense))
        ->assertForbidden();

    expect($expense->fresh()->title)->toBe('Taxi');
});

test('a super admin can update and delete any expense', function () {
    $super = User::factory()->superAdmin()->create();
    $owner = User::factory()->create();
    $category = ExpenseCategory::factory()->create();
    $expense = Expense::factory()->create([
        'expense_category_id' => $category->id,
        'created_by' => $owner->id,
        'title' => 'Taxi',
    ]);

    $this->actingAs($super)
        ->put(route('admin.expenses.update', $expense), expensePayload($category, ['title' => 'Cab']))
        ->assertRedirect(route('admin.expenses.index'));

    $fresh = $expense->fresh();

    expect($fresh->title)->toBe('Cab')
        ->and((int) $fresh->updated_by)->toBe($super->id);

    $this->actingAs($super)
        ->delete(route('admin.expenses.destroy', $expense))
        ->assertRedirect(route('admin.expenses.index'));

    $this->assertSoftDeleted($expense);
});

test('expense validation rejects bad amounts, future dates, and inactive categories', function () {
    $admin = User::factory()->create();
    $inactive = ExpenseCategory::factory()->inactive()->create();

    $this->actingAs($admin)
        ->from(route('admin.expenses.create'))
        ->post(route('admin.expenses.store'), expensePayload($inactive, [
            'amount' => '0',
            'expense_date' => now()->addDay()->toDateString(),
        ]))
        ->assertRedirect(route('admin.expenses.create'))
        ->assertSessionHasErrors(['amount', 'expense_date', 'expense_category_id']);
});

test('the expense list filters by title, category, payment method, and date', function () {
    $admin = User::factory()->create();
    $food = ExpenseCategory::factory()->create(['name' => 'Food']);
    $travel = ExpenseCategory::factory()->create(['name' => 'Transport']);

    Expense::factory()->create([
        'expense_category_id' => $food->id,
        'created_by' => $admin->id,
        'title' => 'Lunch',
        'amount' => 100,
        'payment_method' => PaymentMethod::Upi,
        'expense_date' => now()->toDateString(),
    ]);
    Expense::factory()->create([
        'expense_category_id' => $travel->id,
        'created_by' => $admin->id,
        'title' => 'Taxi',
        'amount' => 40,
        'payment_method' => PaymentMethod::Cash,
        'expense_date' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.expenses.index', ['search' => 'Lunch']))
        ->assertOk()
        ->assertSee('Lunch')
        ->assertDontSee('Taxi');

    $this->actingAs($admin)
        ->get(route('admin.expenses.index', ['category' => $travel->id]))
        ->assertOk()
        ->assertSee('Taxi')
        ->assertDontSee('Lunch');

    $this->actingAs($admin)
        ->get(route('admin.expenses.index', ['payment_method' => PaymentMethod::Cash->value]))
        ->assertOk()
        ->assertSee('Taxi')
        ->assertDontSee('Lunch');

    $this->actingAs($admin)
        ->get(route('admin.expenses.index', [
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Lunch')
        ->assertDontSee('Taxi');
});

test('ajax requests return the expense table without the layout', function () {
    $admin = User::factory()->create();
    $category = ExpenseCategory::factory()->create();
    Expense::factory()->create([
        'expense_category_id' => $category->id,
        'created_by' => $admin->id,
        'title' => 'Lunch',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.expenses.index'), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertSee('Lunch')
        ->assertDontSee('admin-shell', false);
});

test('receipts are stored privately and can be downloaded by another admin', function () {
    Storage::fake('local');

    $owner = User::factory()->create();
    $other = User::factory()->create();
    $category = ExpenseCategory::factory()->create();
    $receipt = expenseReceipt();

    $this->actingAs($owner)
        ->post(route('admin.expenses.store'), expensePayload($category, [
            'title' => 'Lunch',
            'receipt' => $receipt,
        ]))
        ->assertRedirect(route('admin.expenses.index'));

    $expense = Expense::query()->where('title', 'Lunch')->first();

    expect($expense->receipt_path)->toStartWith('receipts/');
    Storage::disk('local')->assertExists($expense->receipt_path);
    Storage::disk('public')->assertMissing($expense->receipt_path);

    $this->actingAs($other)
        ->get(route('admin.expenses.receipt', $expense))
        ->assertOk()
        ->assertDownload('receipt-'.$expense->id.'.png');

    $replacement = expenseReceipt();

    $this->actingAs($owner)
        ->post(route('admin.expenses.update', $expense), [
            '_method' => 'PUT',
            ...expensePayload($category, [
                'title' => 'Lunch',
                'receipt' => $replacement,
            ]),
        ])
        ->assertRedirect(route('admin.expenses.index'));

    $updated = $expense->fresh();

    Storage::disk('local')->assertMissing($expense->receipt_path);
    Storage::disk('local')->assertExists($updated->receipt_path);

    $this->actingAs($owner)
        ->post(route('admin.expenses.update', $updated), [
            '_method' => 'PUT',
            ...expensePayload($category, [
                'title' => 'Lunch',
                'remove_receipt' => '1',
            ]),
        ])
        ->assertRedirect(route('admin.expenses.index'));

    Storage::disk('local')->assertMissing($updated->receipt_path);
    expect($updated->fresh()->receipt_path)->toBeNull();
});

test('a script upload is rejected', function () {
    $admin = User::factory()->create();
    $category = ExpenseCategory::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.expenses.create'))
        ->post(route('admin.expenses.store'), expensePayload($category, [
            'receipt' => UploadedFile::fake()->create('shell.php', 12, 'application/x-httpd-php'),
        ]))
        ->assertRedirect(route('admin.expenses.create'))
        ->assertSessionHasErrors('receipt');
});

test('deleting an expense hides it and keeps the receipt file', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $category = ExpenseCategory::factory()->create();
    $path = 'receipts/kept.png';
    Storage::disk('local')->put($path, 'png');

    $expense = Expense::factory()->pending()->create([
        'expense_category_id' => $category->id,
        'created_by' => $admin->id,
        'title' => 'Lunch',
        'receipt_path' => $path,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.expenses.destroy', $expense))
        ->assertRedirect(route('admin.expenses.index'))
        ->assertSessionHas('status', 'Lunch deleted.');

    $this->assertSoftDeleted($expense);
    Storage::disk('local')->assertExists($path);

    $this->actingAs($admin)
        ->get(route('admin.expenses.index'))
        ->assertOk()
        ->assertSee('Lunch deleted.')
        ->assertSee('No expenses recorded yet.')
        ->assertDontSee('fw-semibold">Lunch', false);
});

function expensePayload(ExpenseCategory $category, array $overrides = []): array
{
    return [
        'expense_date' => now()->toDateString(),
        'expense_category_id' => $category->id,
        'title' => 'Lunch',
        'amount' => '25.00',
        'payment_method' => PaymentMethod::Cash->value,
        'description' => null,
        ...$overrides,
    ];
}

function expenseReceipt(): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'receipt');
    file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));

    return new UploadedFile($path, 'receipt.png', 'image/png', null, true);
}
