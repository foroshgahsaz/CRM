<?php

namespace Tests\Feature;

use App\Exceptions\WorkflowException;
use App\Models\MessageTemplate;
use App\Services\SettingsService;
use App\Services\SmsService;
use App\Support\SmsIrPattern;
use Illuminate\Support\Facades\Http;
use Tests\CrmTestCase;

class SmsIrPatternTest extends CrmTestCase
{
    public function test_verify_api_is_used_when_template_id_is_set(): void
    {
        config(['sms.gateway' => 'sms_ir', 'sms.smsir.api_key' => 'test-key']);

        MessageTemplate::query()->where('event_key', 'request_submitted')->update([
            'sms_ir_template_id' => 235057,
            'sms_ir_parameter_map' => ['company_name' => 'BRAND', 'tracking_code' => 'CODE'],
        ]);

        Http::fake([
            'https://api.sms.ir/v1/send/verify' => Http::response(['status' => 1, 'data' => ['messageId' => 99]], 200),
        ]);

        app(SettingsService::class)->set('sms_enabled', true, 'sms', false);

        $sent = app(SmsService::class)->deliver('09121234567', 'request_submitted', [
            'company_name' => 'آزمون',
            'tracking_code' => 'RQ-TEST',
        ], null, 'pattern-test-'.uniqid());

        $this->assertTrue($sent);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.sms.ir/v1/send/verify'
            && $request['templateId'] === 235057
            && collect($request['parameters'])->contains(fn ($p) => $p['name'] === 'CODE' && $p['value'] === 'RQ-TEST'));
    }

    public function test_brace_wrapped_tracking_code_map_still_sends_the_code(): void
    {
        config(['sms.gateway' => 'sms_ir', 'sms.smsir.api_key' => 'test-key']);

        MessageTemplate::query()->where('event_key', 'request_submitted')->update([
            'sms_ir_template_id' => 798131,
            'sms_ir_parameter_map' => ['{tracking_code}' => '{tracking_code}'],
        ]);

        Http::fake([
            'https://api.sms.ir/v1/send/verify' => Http::response(['status' => 1, 'data' => ['messageId' => 12]], 200),
        ]);

        app(SettingsService::class)->set('sms_enabled', true, 'sms', false);

        $sent = app(SmsService::class)->deliver('09121234567', 'request_submitted', [
            'company_name' => 'آزمون',
            'tracking_code' => 'RQ-W9JN4RLBAQ',
        ], null, 'pattern-braces-'.uniqid());

        $this->assertTrue($sent);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.sms.ir/v1/send/verify'
            && $request['templateId'] === 798131
            && collect($request['parameters'])->contains(fn ($p) => $p['name'] === 'tracking_code' && $p['value'] === 'RQ-W9JN4RLBAQ'));
    }

    public function test_default_parameter_map_for_otp(): void
    {
        $map = SmsIrPattern::defaultMap('otp', ['otp_code', 'company_name']);

        $this->assertSame('CODE', $map['otp_code']);
    }

    public function test_default_map_for_request_submitted_matches_code_only_sms_ir_template(): void
    {
        config(['sms.gateway' => 'sms_ir', 'sms.smsir.api_key' => 'test-key']);

        MessageTemplate::query()->where('event_key', 'request_submitted')->update([
            'sms_ir_template_id' => 708131,
            'sms_ir_parameter_map' => null,
        ]);

        Http::fake([
            'https://api.sms.ir/v1/send/verify' => Http::response(['status' => 1, 'data' => ['messageId' => 11]], 200),
        ]);

        app(SettingsService::class)->set('sms_enabled', true, 'sms', false);

        app(SmsService::class)->deliver('09121234567', 'request_submitted', [
            'company_name' => 'هومن سرویس',
            'tracking_code' => 'RQ-AB12CD34EF',
        ], null, 'code-only-map-'.uniqid());

        Http::assertSent(fn ($request) => $request->url() === 'https://api.sms.ir/v1/send/verify'
            && $request['templateId'] === 708131
            && count($request['parameters']) === 1
            && collect($request['parameters'])->contains(fn ($p) => $p['name'] === 'CODE' && $p['value'] === 'RQ-AB12CD34EF'));
    }

    public function test_hash_wrapped_code_parameter_name_is_normalized(): void
    {
        $map = SmsIrPattern::sanitizeStoredMap(['tracking_code' => '#CODE#'], ['tracking_code', 'company_name']);

        $this->assertSame(['tracking_code' => 'CODE'], $map);
    }

    public function test_sms_ir_requires_template_id(): void
    {
        config(['sms.gateway' => 'sms_ir', 'sms.smsir.api_key' => 'test-key']);

        MessageTemplate::query()->where('event_key', 'request_submitted')->update([
            'sms_ir_template_id' => null,
        ]);

        app(SettingsService::class)->set('sms_enabled', true, 'sms', false);

        $this->expectException(WorkflowException::class);
        $this->expectExceptionMessage('آی‌دی الگوی SMS.ir');

        app(SmsService::class)->deliver('09121234567', 'request_submitted', [
            'company_name' => 'آزمون',
            'tracking_code' => 'RQ-TEST',
        ], null, 'pattern-missing-'.uniqid());
    }
}
