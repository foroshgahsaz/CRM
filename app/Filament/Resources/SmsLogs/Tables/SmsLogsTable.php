<?php

namespace App\Filament\Resources\SmsLogs\Tables;

use App\Enums\SmsStatus;
use App\Filament\Actions\DeleteRecordAction;
use App\Models\SmsLog;
use App\Support\JalaliDate;
use App\Support\MessageTemplateCatalog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SmsLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('event_key')
                    ->label('نوع')
                    ->badge()
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => MessageTemplateCatalog::eventLabel($state))
                    ->color(fn (SmsLog $record): string => match ($record->event_key) {
                        'otp' => 'info',
                        'request_submitted' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('recipient')->label('گیرنده')->searchable()->copyable(),
                TextColumn::make('serviceRequest.tracking_code')
                    ->label('کد پرونده')
                    ->placeholder('—')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('status')->label('وضعیت')->formatStateUsing(fn (SmsStatus $state): string => $state->label())->badge(),
                TextColumn::make('provider')->label('درگاه'),
                TextColumn::make('error_code')->label('کد خطا')->placeholder('—'),
                TextColumn::make('error_message')->label('خطا')->limit(80)->placeholder('—'),
                TextColumn::make('attempt')->label('تلاش'),
                TextColumn::make('sent_at')->label('ارسال')->formatStateUsing(fn ($state): string => JalaliDate::format($state)),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(collect(SmsStatus::cases())->mapWithKeys(fn (SmsStatus $status) => [$status->value => $status->label()])),
                SelectFilter::make('event_key')->label('نوع')->options(MessageTemplateCatalog::eventLabels()),
            ])
            ->recordActions([
                DeleteRecordAction::make(),
            ])
            ->toolbarActions([
                DeleteRecordAction::bulkGroup(),
            ]);
    }
}
