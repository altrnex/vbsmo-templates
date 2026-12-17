<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages\ManageOrders;
use App\Models\Order;
use App\Support\ShopMoney;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        return auth()->user()?->hasRole('admin')
            ? parent::getAuthorizationResponse($action, $record)
            : Response::deny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->disabled(),
            TextInput::make('email')->disabled(),
            TextInput::make('phone')->disabled(),
            Textarea::make('address')->disabled(),
            Textarea::make('comment')->disabled(),
            Textarea::make('items')
                ->afterStateHydrated(function (Textarea $component, Order $record) {
                    $items = $record->lines->map(fn ($line) => $line->quantity.' × '.$line->name
                        .' @ '.ShopMoney::format($line->price, $record->currency));
                    $component->state($items->implode(PHP_EOL));
                })
                ->disabled(),
            Select::make('status')->options(fn (Order $record) => $record->statusOptions())->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id'),
            TextColumn::make('name'),
            TextColumn::make('email'),
            TextColumn::make('status'),
            TextColumn::make('total')->formatStateUsing(fn (int $state, Order $record) => ShopMoney::format($state, $record->currency)),
        ])->recordActions([
            EditAction::make()->using(function (Order $record, array $data): Order {
                return DB::transaction(function () use ($record, $data) {
                    $order = Order::lockForUpdate()->findOrFail($record->getKey());
                    if (! array_key_exists($data['status'], $order->statusOptions())) {
                        throw ValidationException::withMessages(['status' => 'This status transition is unavailable.']);
                    }
                    $order->update(['status' => $data['status']]);

                    return $order;
                });
            }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOrders::route('/')];
    }
}
