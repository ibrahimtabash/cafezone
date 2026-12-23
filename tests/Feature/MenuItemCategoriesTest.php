<?php

use App\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use App\Filament\Resources\MenuItems\Pages\EditMenuItem;
use App\Filament\Resources\MenuItems\Pages\ListMenuItems;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $make = fn (string $name, string $slug, bool $winter) => Category::query()->create([
        'name' => $name, 'slug' => $slug, 'sort_order' => 1, 'is_active' => true, 'is_winter' => $winter,
    ]);
    $this->regular = $make('مشروبات ساخنة', 'hot', false);
    $this->winter = $make('مشروبات ساخنة', 'hot-winter', true);
    $this->sweets = $make('حلويات', 'sweets', false);

    $this->item = MenuItem::query()->create([
        'category_id' => $this->regular->id, 'name' => 'سحلب', 'price' => 8,
        'is_available' => true, 'is_featured' => false, 'sort_order' => 1,
    ]);
});

it('separates same-named regular and winter categories in the options', function () {
    expect(Category::groupedOptions())->toBe([
        'أقسام المنيو' => [$this->regular->id => 'مشروبات ساخنة', $this->sweets->id => 'حلويات'],
        '❄️ الأقسام الشتوية' => [$this->winter->id => '❄️ مشروبات ساخنة (شتوي)'],
    ]);
});

it('creates an item in several categories', function () {
    Livewire::test(CreateMenuItem::class)
        ->fillForm(['category_id' => $this->regular->id])
        ->fillForm([
            'extraCategories' => [$this->winter->id, $this->sweets->id],
            'name' => 'كاكاو', 'price' => 10, 'is_available' => true, 'is_featured' => false, 'sort_order' => 0,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $item = MenuItem::query()->where('name', 'كاكاو')->sole();
    expect($item->category_id)->toBe($this->regular->id)
        ->and($item->extraCategories->modelKeys())->toEqualCanonicalizing([$this->winter->id, $this->sweets->id]);
});

it('does not keep the main category as an extra one after switching', function () {
    $this->item->extraCategories()->attach([$this->winter->id, $this->sweets->id]);

    Livewire::test(EditMenuItem::class, ['record' => $this->item->getKey()])
        ->fillForm(['category_id' => $this->winter->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->item->refresh()->category_id)->toBe($this->winter->id)
        ->and($this->item->extraCategories()->pluck('categories.id')->all())->toBe([$this->sweets->id]);
});

it('adds selected items to other categories and filters by them', function () {
    Livewire::test(ListMenuItems::class)
        ->selectTableRecords([$this->item->getKey()])
        ->callAction(TestAction::make('addToCategories')->table()->bulk(), [
            'categories' => [$this->regular->id, $this->winter->id],
        ])
        ->assertHasNoFormErrors()
        ->assertSee('❄️ مشروبات ساخنة (شتوي)')
        ->filterTable('category_id', $this->winter->id)
        ->assertCanSeeTableRecords([$this->item])
        ->filterTable('category_id', $this->sweets->id)
        ->assertCanNotSeeTableRecords([$this->item]);

    expect($this->item->extraCategories()->pluck('categories.id')->all())->toBe([$this->winter->id]);
});
