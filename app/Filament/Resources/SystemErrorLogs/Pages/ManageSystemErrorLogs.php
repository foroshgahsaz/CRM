<?php

namespace App\Filament\Resources\SystemErrorLogs\Pages;

use App\Filament\Resources\SystemErrorLogs\SystemErrorLogResource;
use App\Models\SystemErrorLog;
use App\Support\JalaliDate;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageSystemErrorLogs extends ManageRecords
{
    protected static string $resource = SystemErrorLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('دانلود CSV (۲۴ ساعت)')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn (): StreamedResponse => $this->downloadCsv()),
        ];
    }

    private function downloadCsv(): StreamedResponse
    {
        $filename = 'system-errors-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['زمان', 'سطح', 'منبع', 'پیام', 'نوع خطا', 'کاربر', 'آدرس', 'متد']);

            SystemErrorLog::query()
                ->with('user')
                ->withinRetention()
                ->orderByDesc('id')
                ->chunk(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        /** @var SystemErrorLog $row */
                        fputcsv($handle, [
                            JalaliDate::format($row->created_at),
                            $row->level,
                            $row->source,
                            $row->message,
                            $row->exception_class,
                            $row->user?->name,
                            $row->url,
                            $row->http_method,
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
