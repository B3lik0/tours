<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\Orders\OrderCsvExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('admin.bookings.csv.action'))
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => auth()->user()?->can('export', Order::class) ?? false)
                ->action(function (): StreamedResponse {
                    Gate::authorize('export', Order::class);

                    $query = $this->getFilteredTableQuery();

                    abort_if($query === null, 500);

                    return app(OrderCsvExport::class)->download($query);
                }),
        ];
    }
}
