<?php

namespace App\Http\Controllers;

use App\Enums\OtpPurpose;
use App\Exceptions\WorkflowException;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Services\CustomerSubmissionGuard;
use App\Services\OtpService;
use App\Services\RequestSubmissionService;
use App\Services\SettingsService;
use App\Support\MobileNumber;
use App\Support\TicketWizardState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function __construct(
        private OtpService $otp,
        private RequestSubmissionService $submissions,
        private CustomerSubmissionGuard $submissionGuard,
        private TicketWizardState $wizard,
    ) {}

    public function create(Request $request): View
    {
        return view('public.requests.create', $this->wizard->for($request) + [
            'source' => 'create',
            'variant' => 'crm',
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mobile' => ['required', 'string', 'max:20'],
            'source' => ['nullable', 'string', 'max:20'],
        ]);

        $mobile = MobileNumber::normalize($data['mobile']);

        if ($mobile === null) {
            return $this->redirectAfterWizard($request)
                ->withErrors(['mobile' => 'شماره موبایل باید با 09 شروع شود و ۱۱ رقم باشد.'])
                ->withInput();
        }

        $request->session()->forget(['submission.verified', 'submission.key', 'submission.prefill', 'existing_open_request', 'submission.result']);

        if ($this->otp->resendCooldownRemainingSeconds($mobile, OtpPurpose::Submit, null) > 0) {
            $this->enterOtpStep($request, $mobile);

            return $this->redirectAfterWizard($request)
                ->with('error', 'کد قبلاً برای این شماره ارسال شده است. تا پایان شمارنده صبر کنید یا همان کد را وارد کنید.');
        }

        try {
            $this->otp->issue($mobile, OtpPurpose::Submit, null, $request->ip());
        } catch (WorkflowException $exception) {
            return $this->redirectAfterWizard($request)
                ->with('error', $exception->getMessage())
                ->withInput();
        }

        $this->enterOtpStep($request, $mobile);

        return $this->redirectAfterWizard($request)->with('status', 'کد تأیید به شماره شما ارسال شد.');
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:8'],
            'source' => ['nullable', 'string', 'max:20'],
        ]);

        $mobile = $request->session()->get('submission.mobile');

        if (! is_string($mobile)) {
            return $this->redirectAfterWizard($request)->with('error', 'ابتدا شماره موبایل را وارد کنید.');
        }

        try {
            $this->otp->verify($mobile, OtpPurpose::Submit, null, $data['code']);
        } catch (WorkflowException $exception) {
            return $this->redirectAfterWizard($request)->with('error', $exception->getMessage());
        }

        $openRequest = $this->submissionGuard->openRequestForMobile($mobile);

        if ($openRequest !== null) {
            $request->session()->forget(['submission.flow_step', 'submission.verified', 'submission.key']);
            $request->session()->put('submission.mobile', $mobile);

            return $this->redirectAfterWizard($request)->with('existing_open_request', [
                'tracking_code' => $openRequest->tracking_code,
                'track_url' => route('track.show', ['tracking_code' => $openRequest->tracking_code]),
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget(['submission.flow_step', 'existing_open_request']);
        $request->session()->put('submission.mobile', $mobile);
        $request->session()->put('submission.verified', true);
        $request->session()->put('submission.key', Str::random(40));

        return $this->redirectAfterWizard($request)->with('status', 'شماره موبایل تأیید شد. نام خود را وارد کنید.');
    }

    public function editMobile(Request $request): RedirectResponse
    {
        $this->forgetWizard($request);

        return $this->redirectAfterWizard($request)
            ->withInput(['mobile' => $request->session()->get('submission.mobile')]);
    }

    public function dismiss(Request $request): RedirectResponse|JsonResponse
    {
        $this->forgetWizard($request);
        $request->session()->forget('submission.mobile');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return $this->redirectAfterWizard($request);
    }

    public function store(StoreServiceRequestRequest $request): RedirectResponse
    {
        $mobile = $request->session()->get('submission.mobile');

        if (! is_string($mobile)) {
            return $this->redirectAfterWizard($request)->with('error', 'تأیید شماره موبایل لازم است.');
        }

        $serviceRequest = $this->submissions->submitPublicCallback(
            (string) $request->validated('full_name'),
            $mobile,
            (string) $request->input('submission_key'),
        );

        $request->session()->forget(['submission.verified', 'submission.key', 'submission.mobile', 'submission.flow_step']);
        $request->session()->flash('submission.result', [
            'tracking_code' => $serviceRequest->tracking_code,
            'sms' => app(SettingsService::class)->getBool('sms_enabled', false),
        ]);

        if ($request->input('source') === 'home') {
            return redirect()->route('home');
        }

        return redirect()->route('requests.success');
    }

    public function success(Request $request): View|RedirectResponse
    {
        $result = $request->session()->get('submission.result');

        if (! is_array($result)) {
            return redirect()->route('home');
        }

        return view('public.requests.success', $result);
    }

    private function forgetWizard(Request $request): void
    {
        $request->session()->forget([
            'submission.flow_step',
            'submission.verified',
            'submission.key',
            'existing_open_request',
            'submission.result',
        ]);
    }

    private function enterOtpStep(Request $request, string $mobile): void
    {
        $request->session()->put('submission.mobile', $mobile);
        $request->session()->put('submission.flow_step', 'otp');
    }

    private function redirectAfterWizard(Request $request): RedirectResponse
    {
        if ($request->input('source') === 'home') {
            return redirect()->route('home');
        }

        return redirect()->route('requests.create');
    }
}
