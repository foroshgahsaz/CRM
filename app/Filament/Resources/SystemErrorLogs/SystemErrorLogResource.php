<?php

namespace App\Filament\Resources\SystemErrorLogs;

use App\Filament\Resources\SystemErrorLogs\Pages\ManageSystemErrorLogs;
use App\Filament\Resources\SystemErrorLogs\Tables\SystemErrorLogsTable;
use App\Models\SystemErrorLog;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SystemErrorLogResource extends Resource
{
    protected static ?string $model = SystemErrorLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'مرکز خطا';

    protected static ?string $modelLabel = 'خطا';

    protected static ?string $pluralModelLabel = 'خطاهای سامانه';

    protected static string|UnitEnum|null $navigationGroup = 'نظارت';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = SystemErrorLog::query()->withinRetention()->count();

        if ($count === 0) {
            return null;
        }

        return (string) $count;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'در ۲۴ ساعت گذشته خطایی رخ داده است';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')->label('زمان'),
                TextEntry::make('level')->label('سطح')->badge(),
                TextEntry::make('source')->label('منبع'),
                TextEntry::make('message')->label('پیام')->prose()->columnSpanFull(),
                TextEntry::make('exception_class')->label('کلاس استثنا')->placeholder('—'),
                TextEntry::make('file')->label('فایل')->placeholder('—')->copyable(),
                TextEntry::make('line')->label('خط')->placeholder('—'),
                TextEntry::make('url')->label('آدرس')->placeholder('—')->copyable()->columnSpanFull(),
                TextEntry::make('http_method')->label('متد HTTP')->placeholder('—'),
                TextEntry::make('user.name')->label('کاربر')->placeholder('—'),
                TextEntry::make('context')
                    ->label('جزئیات')
                    ->formatStateUsing(function (?array $state): string {
                        if ($state === null || $state === []) {
                            return '—';
                        }

                        $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

                        return is_string($json) ? $json : '—';
                    })
                    ->prose()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return SystemErrorLogsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('user')
            ->withinRetention();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSystemErrorLogs::route('/'),
        ];
    }
}
