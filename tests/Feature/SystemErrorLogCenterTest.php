<?php

namespace Tests\Feature;

use App\Exceptions\WorkflowException;
use App\Filament\Resources\SystemErrorLogs\SystemErrorLogResource;
use App\Models\MessageTemplate;
use App\Models\RequestType;
use App\Models\SystemErrorLog;
use App\Services\RequestSubmissionService;
use App\Services\SettingsService;
use App\Services\SystemErrorLogger;
use Filament\Facades\Filament;
use Tests\CrmTestCase;

class SystemErrorLogCenterTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_submitted_request_is_saved_when_sms_notification_fails(): void
    {
        app(SettingsService::class)->set('sms_enabled', true, 'sms', false);
        MessageTemplate::query()->where('event_key', 'request_submitted')->update([
            'sms_ir_template_id' => null,
            'sms_ir_parameter_map' => ['tracking_code' => 'CODE'],
        ]);

        $admin = $this->staff('system_administrator');

        $request = app(RequestSubmissionService::class)->submitInternal($admin, [
            'full_name' => 'مشتری تست',
            'mobile' => '09121112233',
            'request_type_id' => RequestType::query()->firstOrFail()->id,
            'purchase_date' => now()->subDay()->toDateString(),
            'description' => 'شرح کافی برای ثبت درخواست داخلی بدون خطای صفحه.',
            'priority' => 'normal',
            'fields' => [],
        ], []);

        $this->assertNotNull($request->id);
        $this->assertTrue(
            SystemErrorLog::query()->where('source', 'notification.sms')->exists(),
            'SMS failure should be recorded in the error center.',
        );
    }

    public function test_system_error_logger_prunes_entries_older_than_one_day(): void
    {
        SystemErrorLog::factory()->create([
            'created_at' => now()->subHours(30),
            'message' => 'old',
        ]);
        SystemErrorLog::factory()->create([
            'created_at' => now()->subHour(),
            'message' => 'fresh',
        ]);

        $deleted = app(SystemErrorLogger::class)->pruneExpired();

        $this->assertSame(1, $deleted);
        $this->assertSame(1, SystemErrorLog::query()->count());
    }

    public function test_navigation_badge_shows_recent_error_count(): void
    {
        SystemErrorLog::factory()->count(2)->create([
            'created_at' => now()->subMinutes(5),
        ]);
        SystemErrorLog::factory()->create([
            'created_at' => now()->subDays(2),
        ]);

        $this->assertSame('2', SystemErrorLogResource::getNavigationBadge());
        $this->assertSame('danger', SystemErrorLogResource::getNavigationBadgeColor());
    }

    public function test_auditor_can_view_error_center(): void
    {
        $auditor = $this->staff('auditor');

        $this->assertTrue($auditor->can('system_errors.view'));
    }

    public function test_reportable_exception_is_persisted(): void
    {
        app(SystemErrorLogger::class)->record(new WorkflowException('نمونه خطای تست'), [], 'exception');

        $this->assertDatabaseHas('system_error_logs', [
            'message' => 'نمونه خطای تست',
            'source' => 'exception',
        ]);
    }
}
