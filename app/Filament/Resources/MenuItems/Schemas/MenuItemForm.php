<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Models\Category;
use App\Support\CompressedImageUploader;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('أين يظهر المنتج؟')
                    ->description('اختر القسم الأساسي، ثم علّم أي أقسام أخرى تريد أن يظهر فيها المنتج أيضاً.')
                    ->schema([
                        Select::make('category_id')
                            ->label('القسم الأساسي')
                            ->options(fn (): array => Category::groupedOptions())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                // إذا صار القسم الأساسي هو نفسه أحد الأقسام الإضافية، يُحذف من الإضافية
                                $set('extraCategories', array_values(array_diff($get('extraCategories') ?? [], [$state])));
                            })
                            ->required(),
                        CheckboxList::make('extraCategories')
                            ->label('يظهر أيضاً في')
                            ->relationship(
                                'extraCategories',
                                'name',
                                modifyQueryUsing: fn (Builder $query, Get $get) => $query
                                    ->when(
                                        $get('category_id'),
                                        fn (Builder $q, $categoryId) => $q->whereKeyNot($categoryId),
                                    )
                                    ->orderBy('categories.is_winter')
                                    ->orderBy('categories.sort_order')
                                    ->orderBy('categories.id'),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Category $record): string => $record->displayName())
                            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                            ->visible(fn (Get $get): bool => filled($get('category_id'))),
                    ])
                    ->columnSpanFull(),
                TextInput::make('name')
                    ->label('اسم المنتج')
                    ->required(),
                Textarea::make('description')
                    ->label('الوصف')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->label('السعر')
                    ->required()
                    ->numeric()
                    ->suffix('₪'),
                FileUpload::make('image')
                    ->label('الصورة')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('public')
                    ->directory('items')
                    ->maxSize(10240)
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth('1600')
                    ->imageResizeTargetHeight('1600')
                    ->imageResizeUpscale(false)
                    ->saveUploadedFileUsing(fn ($file): string => CompressedImageUploader::store($file, 'items'))
                    ->helperText('تُضغط الصورة تلقائيًا وتُحفظ بصيغة WebP. الحد الأقصى قبل الضغط 10MB.'),
                Toggle::make('is_available')
                    ->label('متاح للطلب')
                    ->required(),
                Toggle::make('is_featured')
                    ->label('منتج مميز')
                    ->required(),
                TextInput::make('sort_order')
                    ->label('ترتيب العرض')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
