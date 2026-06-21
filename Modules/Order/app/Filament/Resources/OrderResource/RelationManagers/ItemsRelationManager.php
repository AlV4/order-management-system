<?php

declare(strict_types=1);

namespace Modules\Order\Filament\Resources\OrderResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Read-only relation manager showing the snapshotted order items.
 *
 * Items are immutable after creation (they are historical snapshots).
 * No create/edit/delete actions — the admin can only view them.
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Order Items (Snapshot)';

    public function form(Schema $schema): Schema
    {
        return $schema;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_id')
                    ->label('Product ID')
                    ->sortable(),

                TextColumn::make('product_name')
                    ->label('Product')
                    ->searchable(),

                TextColumn::make('unit_price')
                    ->label('Unit Price')
                    ->formatStateUsing(fn (int $state): string => '$' . number_format($state / 100, 2))
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label('Qty')
                    ->sortable(),

                TextColumn::make('line_total')
                    ->label('Line Total')
                    ->state(fn (mixed $record): string => '$' . number_format(($record->unit_price * $record->quantity) / 100, 2)),
            ])
            ->headerActions([])   // snapshots are immutable
            ->actions([])
            ->bulkActions([]);
    }
}
