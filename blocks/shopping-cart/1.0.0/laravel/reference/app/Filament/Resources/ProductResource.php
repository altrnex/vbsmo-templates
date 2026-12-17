<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages\ManageProducts;
use App\Models\Product;
use App\Support\ShopMoney;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        return auth()->user()?->hasRole('admin')
            ? parent::getAuthorizationResponse($action, $record)
            : Response::deny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->required()->regex('/^[A-Za-z0-9_-]+$/')->maxLength(255)->unique(ignoreRecord: true),
            Select::make('category_id')->relationship('category', 'name'),
            Textarea::make('description'),
            TextInput::make('price')->label('Price in minor units')->integer()->minValue(0)->maxValue(2147483647)->required(),
            FileUpload::make('image')->image()->disk('public')->visibility('public'),
            Toggle::make('active')->default(true),
            TextInput::make('stock')->integer()->minValue(0)->maxValue(2147483647),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
            TextColumn::make('category.name'),
            TextColumn::make('price')->formatStateUsing(fn (int $state, Product $record) => ShopMoney::format($state, $record->currency)),
            TextColumn::make('stock'),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProducts::route('/')];
    }
}
