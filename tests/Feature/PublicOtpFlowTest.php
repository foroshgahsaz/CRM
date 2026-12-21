<?php

namespace Tests\Feature;

use App\Models\RequestType;
use App\Models\ServiceRequest;
use App\Services\AssignmentService;
use App\Services\CustomerAccessService;
use App\Services\RequestSubmissionService;
use App\Sms\LogSmsGateway;
use Tests\CrmTestCase;

class PublicOtpFlowTest extends CrmTestCase
{
    public function test_submission_page_does_not_depend_on_livewire(): void
    {
        $this->get(route('requests.create'))
            ->assertOk()
            ->assertSee('action="'.route('requests.otp.send').'"', false)
            ->assertSee('name="mobile"', false)
            ->assertDontSee('wire:submit', false);
    }

    public function test_after_sending_code_phone_form_is_replaced_by_code_step(): void
    {
        $this->post(route('requests.otp.send'), ['mobile' => '09121112233'])
            ->assertRedirect(route('requests.create'));

        $this->get(route('requests.create'))
            ->assertOk()
            ->assertSee('ویرایش شماره')
            ->assertSee('name="code"', false)
            ->assertSee('data-otp-timer', false)
            ->assertDontSee('name="mobile" type="tel"', false);
    }

    public function test_full_submission_otp_flow_reaches_request_form(): void
    {
        $this->post(route('requests.otp.send'), ['mobile' => '09121112244']);

        $this->post(route('requests.otp.verify'), ['code' => $this->latestOtp()])
            ->assertRedirect(route('requests.create'));

        $this->get(route('requests.create'))
            ->assertOk()
            ->assertSee('نام و نام خانوادگی')
            ->assertSee('09121112244')
            ->assertDontSee('name="request_type_id"', false)
            ->assertDontSee('ثبت نهایی درخواست');
    }

    public function test_edit_mobile_returns_to_phone_step(): void
    {
        $this->post(route('requests.otp.send'), ['mobile' => '09121112255']);

        $this->post(route('requests.otp.edit'))->assertRedirect(route('requests.create'));

        $this->get(route('requests.create'))
            ->assertOk()
            ->assertSee('name="mobile"', false)
            ->assertDontSee('name="code"', false);
    }

    public function test_wrong_code_keeps_code_step_with_error(): void
    {
        $this->post(route('requests.otp.send'), ['mobile' => '09121112266']);

        $this->post(route('requests.otp.verify'), ['code' => '000000'])
            ->assertRedirect(route('requests.create'))
            ->assertSessionHas('error');

        $this->get(route('requests.create'))->assertSee('name="code"', false);
    }

    public function test_tracking_flow_shows_case_after_valid_code(): void
    {
        $type = RequestType::query()->where('slug', 'breakage')->firstOrFail();
        $request = app(RequestSubmissionService::class)->submitPublic([
            'full_name' => 'پیگیری سروری',
            'request_type_id' => $type->id,
            'purchase_date' => now()->subDay()->toDateString(),
            'description' => 'آزمون جریان پیگیری سمت سرور.',
            'fields' => [],
        ], $this->publicSubmissionFiles(), '09123334455', 'track-server-key');

        LogSmsGateway::$captured = [];
        $this->post(route('track.otp.send'), ['tracking_code' => $request->tracking_code])
            ->assertRedirect(route('track.show'));

        $this->get(route('track.show'))
            ->assertSee('ویرایش کد')
            ->assertSee('name="code"', false);

        $response = $this->post(route('track.otp.verify'), ['code' => $this->latestOtp()]);
        $response->assertRedirect(route('track.show'))->assertCookie(CustomerAccessService::COOKIE);

        $cookie = collect($response->headers->getCookies())
            ->first(fn ($item) => $item->getName() === CustomerAccessService::COOKIE);

        $this->disableCookieEncryption()
            ->withCookie(CustomerAccessService::COOKIE, $cookie->getValue())
            ->get(route('track.show'))
            ->assertOk()
            ->assertSee($request->tracking_code)
            ->assertDontSee('name="code"', false);
    }

    public function test_open_request_shows_modal_after_otp_and_blocks_new_form(): void
    {
        $type = RequestType::query()->where('slug', 'breakage')->firstOrFail();
        $existing = app(RequestSubmissionService::class)->submitPublic([
            'full_name' => 'مشتری باز',
            'request_type_id' => $type->id,
            'purchase_date' => now()->subDay()->toDateString(),
            'description' => 'درخواست باز برای آزمون محدودیت ثبت مجدد.',
            'fields' => [],
        ], $this->publicSubmissionFiles(), '09127778899', 'open-key-1');

        $this->post(route('requests.otp.send'), ['mobile' => '09127778899']);
        $this->post(route('requests.otp.verify'), ['code' => $this->latestOtp()])
            ->assertRedirect(route('requests.create'))
            ->assertSessionHas('existing_open_request');

        $this->get(route('requests.create'))
            ->assertOk()
            ->assertSee('درخواست باز دارید')
            ->assertSee($existing->tracking_code)
            ->assertSee('درخواست باز دارید')
            ->assertDontSee('name="full_name"', false);
    }

    public function test_same_mobile_can_submit_again_after_last_ticket_is_assigned(): void
    {
        $existing = app(RequestSubmissionService::class)->submitPublicCallback(
            'مشتری تخصیص',
            '09124445566',
            'assigned-then-new',
        );
        $admin = $this->staff('system_administrator');
        $expert = $this->staff('expert');
        app(AssignmentService::class)->assignInitial(
            $existing,
            $admin,
            $expert->id,
            null,
            null,
            'تخصیص آزمون',
        );

        $this->post(route('requests.otp.send'), ['mobile' => '09124445566']);
        $this->post(route('requests.otp.verify'), ['code' => $this->latestOtp()])
            ->assertRedirect(route('requests.create'))
            ->assertSessionMissing('existing_open_request');

        $this->get(route('requests.create'))
            ->assertOk()
            ->assertSee('نام و نام خانوادگی')
            ->assertSee('name="full_name"', false);
    }

    public function test_otp_step_primary_button_is_send_code(): void
    {
        $this->post(route('requests.otp.send'), ['mobile' => '09128889900']);

        $this->get(route('requests.create'))
            ->assertOk()
            ->assertSee('ارسال کد')
            ->assertDontSee('دریافت رمز یک‌بارمصرف');
    }

    public function test_home_popup_keeps_otp_flow_on_the_landing_page(): void
    {
        $this->post(route('requests.otp.send'), [
            'source' => 'home',
            'mobile' => '09123334455',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('ویرایش شماره')
            ->assertSee('name="code"', false)
            ->assertSee('data-ticket-modal', false);

        $this->post(route('requests.otp.verify'), [
            'source' => 'home',
            'code' => $this->latestOtp(),
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('نام و نام خانوادگی')
            ->assertDontSee('name="request_type_id"', false);
    }

    public function test_home_name_step_creates_callback_request_and_shows_tracking_code(): void
    {
        $this->post(route('requests.otp.send'), [
            'source' => 'home',
            'mobile' => '09123335566',
        ]);
        $this->post(route('requests.otp.verify'), [
            'source' => 'home',
            'code' => $this->latestOtp(),
        ]);

        $this->post(route('requests.store'), [
            'source' => 'home',
            'full_name' => 'فرزاد صدقی انتخاب ارومیه',
            'submission_key' => session('submission.key'),
        ])->assertRedirect(route('home'));

        $request = ServiceRequest::query()->firstOrFail();
        $this->assertSame('callback', $request->requestType->slug);
        $this->assertSame('فرزاد صدقی انتخاب ارومیه', $request->customer->full_name);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($request->tracking_code)
            ->assertSee('کارشناس‌های ما به‌زودی با شما تماس می‌گیرند')
            ->assertSee('data-open="1"', false)
            ->assertDontSee('ثبت درخواست دیگر');

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee($request->tracking_code)
            ->assertDontSee('data-open="1"', false);
    }

    public function test_dismissing_the_success_popup_clears_the_session(): void
    {
        $this->withSession([
            'submission.result' => [
                'tracking_code' => 'RQ-STUCKCODE1',
                'sms' => false,
            ],
        ]);

        $this->postJson(route('requests.ticket.dismiss'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertNull(session('submission.result'));
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('RQ-STUCKCODE1');
    }

    public function test_home_page_shows_track_and_submit_nav_links(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('پیگیری درخواست')
            ->assertSee('href="'.route('track.show').'"', false)
            ->assertSee('ثبت درخواست')
            ->assertSee('data-open-ticket', false)
            ->assertDontSee('name="request_type_id"', false);
    }

    private function latestOtp(): string
    {
        $message = LogSmsGateway::$captured[array_key_last(LogSmsGateway::$captured)]['message'] ?? '';
        preg_match('/\d{4,8}/', $message, $matches);
        $this->assertNotEmpty($matches[0] ?? null);

        return $matches[0];
    }
}
