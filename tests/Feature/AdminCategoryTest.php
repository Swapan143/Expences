<?php

use App\Enums\CategoryStatus;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.categories.index'))
        ->assertRedirect(route('admin.login'));
});

test('admins cannot manage categories', function () {
    $admin = User::factory()->create();
    $category = ExpenseCategory::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.categories.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.categories.create'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Snacks',
            'status' => CategoryStatus::Active->value,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.categories.edit', $category))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('admin.categories.update', $category), [
            'name' => 'Snacks',
            'status' => CategoryStatus::Active->value,
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertForbidden();

    expect($admin->can('viewAny', ExpenseCategory::class))->toBeFalse()
        ->and($category->fresh())->not->toBeNull();
});

test('super admins can create and list categories', function () {
    $super = User::factory()->superAdmin()->create();
    $category = ExpenseCategory::factory()->create(['name' => 'Medical']);
    Expense::factory()->count(2)->create([
        'expense_category_id' => $category->id,
        'created_by' => $super->id,
    ]);

    $this->actingAs($super)
        ->post(route('admin.categories.store'), [
            'name' => 'Snacks',
            'description' => 'Tea and biscuits',
            'status' => CategoryStatus::Active->value,
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('status', 'Category created.');

    $this->assertDatabaseHas('expense_categories', [
        'name' => 'Snacks',
        'description' => 'Tea and biscuits',
        'status' => CategoryStatus::Active->value,
    ]);

    $this->actingAs($super)
        ->get(route('admin.categories.index'))
        ->assertOk()
        ->assertSee('Snacks')
        ->assertSee('Medical')
        ->assertSee('data-count="2"', false)
        ->assertSee('aria-current="page"', false);
});

test('category names must be unique and valid', function () {
    $super = User::factory()->superAdmin()->create();
    ExpenseCategory::factory()->create(['name' => 'Food']);

    $this->actingAs($super)
        ->from(route('admin.categories.create'))
        ->post(route('admin.categories.store'), [
            'name' => 'Food',
            'status' => 'archived',
        ])
        ->assertRedirect(route('admin.categories.create'))
        ->assertSessionHasErrors(['name', 'status']);
});

test('super admins can update a category without colliding with its own name', function () {
    $super = User::factory()->superAdmin()->create();
    $category = ExpenseCategory::factory()->create(['name' => 'Snacks']);
    ExpenseCategory::factory()->create(['name' => 'Food']);

    $this->actingAs($super)
        ->put(route('admin.categories.update', $category), [
            'name' => 'Snacks',
            'description' => 'Updated note',
            'status' => CategoryStatus::Inactive->value,
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('status', 'Category updated.');

    expect($category->fresh())
        ->status->toBe(CategoryStatus::Inactive)
        ->description->toBe('Updated note');

    $this->actingAs($super)
        ->from(route('admin.categories.edit', $category))
        ->put(route('admin.categories.update', $category), [
            'name' => 'Food',
            'status' => CategoryStatus::Active->value,
        ])
        ->assertRedirect(route('admin.categories.edit', $category))
        ->assertSessionHasErrors('name');
});

test('the category list filters by name and status', function () {
    $super = User::factory()->superAdmin()->create();
    ExpenseCategory::factory()->create(['name' => 'Alpha Meals']);
    ExpenseCategory::factory()->inactive()->create(['name' => 'Beta Fuel']);

    $this->actingAs($super)
        ->get(route('admin.categories.index', ['search' => 'Alpha']))
        ->assertOk()
        ->assertSee('Alpha Meals')
        ->assertDontSee('Beta Fuel');

    $this->actingAs($super)
        ->get(route('admin.categories.index', ['status' => CategoryStatus::Inactive->value]))
        ->assertOk()
        ->assertSee('Beta Fuel')
        ->assertDontSee('Alpha Meals');
});

test('unused categories are deleted and categories with expenses are deactivated', function () {
    $super = User::factory()->superAdmin()->create();
    $unused = ExpenseCategory::factory()->create(['name' => 'Unused']);
    $used = ExpenseCategory::factory()->create(['name' => 'Used']);
    $removed = Expense::factory()->create([
        'expense_category_id' => $used->id,
        'created_by' => $super->id,
    ]);
    $removed->delete();

    $this->actingAs($super)
        ->delete(route('admin.categories.destroy', $unused))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('status', 'Unused deleted.');

    $this->assertModelMissing($unused);

    $this->actingAs($super)
        ->delete(route('admin.categories.destroy', $used))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('status_level', 'warning');

    expect($used->fresh()->status)->toBe(CategoryStatus::Inactive);
});
