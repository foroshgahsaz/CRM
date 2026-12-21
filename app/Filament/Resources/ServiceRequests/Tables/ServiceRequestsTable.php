<?php

namespace App\Filament\Resources\ServiceRequests\Tables;

use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Exceptions\WorkflowException;
use App\Filament\Actions\DeleteRecordAction;
use App\Filament\Support\RequestTimeline;
use App\Models\OrganizationalUnit;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\AssignmentService;
use App\Support\JalaliDate;
use App\Support\StaffDisplayName;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ServiceRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->recordClasses(fn (ServiceRequest $record): ?string => self::unread($record) ? 'crm-request-unread' : null)
            ->columns([
                TextColumn::make('tracking_code')->label('کد رهگیری')->searchable()->copyable()
                    ->weight(fn (ServiceRequest $record): string => self::unread($record) ? 'bold' : 'normal')
                    ->description(fn (ServiceRequest $record): ?string => self::unread($record) ? 'مشاهده‌نشده' : null),
                TextColumn::make('requestType.name')->label('نوع')->searchable(),
                TextColumn::make('customer.full_name')->label('مشتری')->searchable()->wrap()
                    ->formatStateUsing(fn (?string $state, ServiceRequest $record): string => $record->customer?->displayName() ?: ($state ?? '—')),
                TextColumn::make('customer.mobile')->label('موبایل')->searchable()->visible(fn (): bool => auth()->user()?->can('requests.view_sensitive') ?? false),
                TextColumn::make('status')->label('وضعیت')
                    ->html()
                    ->formatStateUsing(fn (RequestStatus $state): string => RequestTimeline::statusBadgeHtml($state)),
                TextColumn::make('priority')->label('اولویت')->formatStateUsing(fn (RequestPriority $state): string => $state->label()),
                TextColumn::make('currentOwner.name')->label('مسئول')->placeholder('بدون مسئول')
                    ->formatStateUsing(fn (?string $state, ServiceRequest $record): string => StaffDisplayName::for($record->currentOwner, auth()->user(), 'بدون مسئول')),
                TextColumn::make('currentUnit.name')->label('واحد')->placeholder('—'),
                TextColumn::make('submitted_at')->label('ثبت')->formatStateUsing(fn ($state): string => JalaliDate::format($state)),
                TextColumn::make('due_at')->label('سررسید')->formatStateUsing(fn ($state): string => JalaliDate::format($state))
                    ->description(fn (ServiceRequest $record): ?string => $record->isOverdue() ? 'معوق' : null),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(collect(RequestStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])),
                SelectFilter::make('priority')->label('اولویت')->options(collect(RequestPriority::cases())->mapWithKeys(fn ($priority) => [$priority->value => $priority->label()])),
                SelectFilter::make('request_type_id')->label('نوع')->relationship('requestType', 'name'),
                SelectFilter::make('current_owner_id')->label('مسئول')
                    ->visible(fn (): bool => StaffDisplayName::viewerMaySeeStaffNames(auth()->user()))
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')),
                SelectFilter::make('current_unit_id')->label('واحد')->options(fn () => OrganizationalUnit::query()->orderBy('name')->pluck('name', 'id')),
                TernaryFilter::make('overdue')->label('معوق')->queries(
                    true: fn (Builder $query) => $query->overdue(),
                    false: fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('due_at')->orWhere('due_at', '>=', now())),
                ),
            ])
            ->recordActions([
                Action::make('takeUnassigned')
                    ->label('پذیرش درخواست')
                    ->icon(Heroicon::OutlinedHandRaised)
                    ->color('success')
                    ->visible(fn (ServiceRequest $record): bool => Gate::allows('takeUnassigned', $record))
                    ->requiresConfirmation()
                    ->modalHeading('پذیرش درخواست')
                    ->modalDescription('با پذیرش، شما مسئول فعال این پرونده می‌شوید و می‌توانید با مشتری تماس بگیرید.')
                    ->action(function (ServiceRequest $record): void {
                        try {
                            app(AssignmentService::class)->takeUnassigned($record, auth()->user());
                            Notification::make()->title('پرونده پذیرفته شد.')->success()->send();
                        } catch (AuthorizationException|WorkflowException $exception) {
                            Notification::make()->title($exception->getMessage() !== '' ? $exception->getMessage() : 'دسترسی لازم برای این عملیات وجود ندارد.')->danger()->send();
                        }
                    }),
                ViewAction::make(),
                DeleteRecordAction::make(),
            ])
            ->toolbarActions([
                DeleteRecordAction::bulkGroup(),
            ]);
    }

    private static function unread(ServiceRequest $record): bool
    {
        if ($record->current_owner_id === auth()->id()) {
            return $record->currentAssignment?->first_viewed_at === null;
        }

        return $record->current_owner_id === null
            && in_array($record->status, [
                RequestStatus::PendingAssignment,
                RequestStatus::AwaitingUnitClaim,
            ], true);
    }
}
