<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'الصلاحيات والمستخدمين';

    protected static ?string $modelLabel = 'دور وصلاحيات';

    protected static ?string $pluralModelLabel = 'الأدوار والصلاحيات';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('اسم الدور')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            Forms\Components\CheckboxList::make('permissions')
                ->label('الصلاحيات الممنوحة لهذا الدور')
                ->relationship('permissions', 'name')
                ->columns(2)
                ->searchable()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('الدور')->searchable(),
                Tables\Columns\TextColumn::make('permissions_count')->counts('permissions')->label('عدد الصلاحيات'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRoles::route('/'),
        ];
    }
}
