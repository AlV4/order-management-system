<?php

declare(strict_types=1);

namespace Modules\Order\Filament\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\IllegalStatusTransitionException;
use Modules\Order\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Order\Filament\Resources\OrderResource\Pages\ViewOrder as ViewOrderPage;
use Modules\Order\Filament\Resources\OrderResource\RelationManagers\ItemsRelationManager;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use Modules\Shared\Exceptions\ProductOutOfStockException;
use UnitEnum;

/**
 * Filament admin resource for Orders.
 *
 * Allows admins to:
 *  - List all orders with status badge, totals, customer info
 *  - View an order's details and snapshotted items
 *  - Advance the order status via guarded transitions (confirm, ship, deliver)
 *
 * Status transitions use the same OrderService/Order::transition() guard as the domain,
 * so the admin UI can never bypass the workflow rule (ADR-0002).
 */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'Orders';

    protected static string|UnitEnum|null $navigationGroup = 'Order Management';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('Order #'),

                TextEntry::make('customer_name')
                    ->label('Customer'),

                TextEntry::make('customer_email')
                    ->label('Email'),

                TextEntry::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (OrderStatus $state): string => $state->color())
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label()),

                TextEntry::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => '$' . number_format($state / 100, 2)),

                TextEntry::make('created_at')
                    ->label('Placed At')
                    ->dateTime(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Order #')
                    ->sortable(),

                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(),

                TextColumn::make('customer_email')
                    ->label('Email')
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (OrderStatus $state): string => $state->color())
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label()),

                TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => '$' . number_format($state / 100, 2))
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Placed At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                ViewAction::make(),

                Action::make('confirm')
                    ->label('Confirm')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::Pending)
                    ->action(function (Order $record): void {
                        try {
                            app(OrderService::class)->confirmOrder($record);
                            Notification::make()
                                ->title('Order confirmed')
                                ->success()
                                ->send();
                        } catch (ProductOutOfStockException $e) {
                            Notification::make()
                                ->title('Insufficient stock')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        } catch (IllegalStatusTransitionException $e) {
                            Notification::make()
                                ->title('Invalid transition')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('ship')
                    ->label('Ship')
                    ->icon(Heroicon::OutlinedTruck)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::Confirmed)
                    ->action(function (Order $record): void {
                        try {
                            app(OrderService::class)->shipOrder($record);
                            Notification::make()
                                ->title('Order shipped')
                                ->success()
                                ->send();
                        } catch (IllegalStatusTransitionException $e) {
                            Notification::make()
                                ->title('Invalid transition')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('deliver')
                    ->label('Deliver')
                    ->icon(Heroicon::OutlinedHome)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::Shipped)
                    ->action(function (Order $record): void {
                        try {
                            app(OrderService::class)->deliverOrder($record);
                            Notification::make()
                                ->title('Order delivered')
                                ->success()
                                ->send();
                        } catch (IllegalStatusTransitionException $e) {
                            Notification::make()
                                ->title('Invalid transition')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    /** @return list<class-string> */
    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrderPage::route('/{record}'),
        ];
    }
}
