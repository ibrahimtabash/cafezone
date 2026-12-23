<?php

namespace App\Filament\Resources\MenuItems\Tables;

use App\Models\Category;
use App\Models\MenuItem;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class MenuItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'extraCategories']))
            ->columns([
                TextColumn::make('category.name')
                    ->label('الأقسام')
                    ->state(fn (MenuItem $record): array => collect([$record->category])
                        ->filter()
                        ->concat($record->extraCategories)
                        ->unique('id')
                        ->map(fn (Category $category): string => $category->displayName())
                        ->values()
                        ->all())
                    ->badge()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('اسم العنصر')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('السعر')
                    ->money('ILS')
                    ->sortable(),
                ImageColumn::make('image')
                    ->label('الصورة')
                    ->disk('public')
                    ->size(50)
                    ->circular(),
                IconColumn::make('is_available')
                    ->label('متاح')
                    ->boolean(),
                IconColumn::make('is_featured')
                    ->label('مميز')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('ترتيب العرض')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('آخر تحديث')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('فلترة حسب التصنيف')
                    ->options(fn (): array => Category::groupedOptions())
                    // يشمل المنتجات المضافة إلى القسم من أقسام أخرى
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $categoryId) => $q->inCategory((int) $categoryId),
                    ))
                    ->searchable()
                    ->placeholder('كل التصنيفات'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('addToCategories')
                    ->label('إضافة إلى أقسام أخرى')
                    ->icon('heroicon-o-folder-plus')
                    ->modalDescription('تظهر المنتجات المحددة في الأقسام المختارة أيضاً، وتبقى في أقسامها الحالية.')
                    ->schema([
                        Select::make('categories')
                            ->label('الأقسام')
                            ->options(fn (): array => Category::groupedOptions())
                            ->multiple()
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        $records->each(fn (MenuItem $item) => $item->extraCategories()->syncWithoutDetaching(
                            // القسم الأساسي لا يُضاف مرة ثانية كقسم إضافي
                            array_diff($data['categories'], [$item->category_id]),
                        ));
                    })
                    ->successNotificationTitle('تمت إضافة المنتجات إلى الأقسام المختارة')
                    ->deselectRecordsAfterCompletion(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
