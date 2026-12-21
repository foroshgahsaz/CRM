<?php

namespace App\Filament\Resources\SmsLogs\Pages;

use App\Filament\Resources\SmsLogs\SmsLogResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSmsLogs extends ListRecords
{
    protected static string $resource = SmsLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('همه'),
            'otp' => Tab::make('OTP')->modifyQueryUsing(
                fn (Builder $query): Builder => $query->where('event_key', 'otp'),
            ),
            'tracking' => Tab::make('کد پرونده')->modifyQueryUsing(
                fn (Builder $query): Builder => $query->where('event_key', 'request_submitted'),
            ),
        ];
    }
}
