<?php

namespace App\Filament\Resources\SystemErrorLogs\Tables;

use App\Filament\Actions\DeleteRecordAction;
use App\Models\SystemErrorLog;
use App\Support\JalaliDate;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SystemErrorLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('زمان')
                    ->formatStateUsing(fn ($state): string => JalaliDate::format($state)),
                TextColumn::make('level')
                    ->label('سطح')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'critical' => 'danger',
                        'error' => 'danger',
                        'warning' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('source')
                    ->label('منبع')
                    ->searchable(),
                TextColumn::make('message')
                    ->label('پیام')
                    ->searchable()
                    ->limit(80)
                    ->tooltip(fn (SystemErrorLog $record): string => $record->message),
                TextColumn::make('exception_class')
                    ->label('نوع خطا')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '—')
                    ->toggleable(),
                TextColumn::make('user.name')
                    ->label('کاربر')
                    ->placeholder('—'),
                TextColumn::make('url')
                    ->label('آدرس')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source')
                    ->label('منبع')
                    ->options([
                        'exception' => 'استثنا',
                        'notification.sms' => 'پیامک',
                        'notification.panel' => 'اعلان پنل',
                        'application' => 'برنامه',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteRecordAction::make(),
            ])
            ->toolbarActions([
                DeleteRecordAction::bulkGroup(),
            ]);
    }
}
