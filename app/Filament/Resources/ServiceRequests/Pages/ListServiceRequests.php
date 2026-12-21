<?php

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\ServiceRequest;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListServiceRequests extends ListRecords
{
    protected static string $resource = ServiceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $user = auth()->user();
        $tabs = [
            'all' => Tab::make('همه'),
        ];

        if ($user?->can('requests.take_unassigned')) {
            $tabs['unassigned'] = Tab::make('در انتظار تخصیص')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->unassignedPending())
                ->badge(fn (): int => ServiceRequest::query()->visibleTo($user)->unassignedPending()->count());
        }

        return $tabs;
    }
}
