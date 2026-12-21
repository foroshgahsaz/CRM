<?php

namespace App\Support;

use App\Enums\OtpPurpose;
use App\Services\OtpService;
use Illuminate\Http\Request;

class TicketWizardState
{
    public function __construct(private OtpService $otp) {}

    /**
     * @return array{
     *     verified: bool,
     *     mobile: ?string,
     *     otpStep: bool,
     *     nameStep: bool,
     *     otpLength: int,
     *     resendRemaining: int,
     *     existingOpenRequest: ?array<string, mixed>,
     *     ticketResult: ?array<string, mixed>,
     *     ticketOpen: bool
     * }
     */
    public function for(Request $request): array
    {
        $verified = $request->session()->get('submission.verified') === true;
        $mobile = $request->session()->get('submission.mobile');
        $mobile = is_string($mobile) ? $mobile : null;
        $otpStep = ! $verified
            && $mobile !== null
            && $request->session()->get('submission.flow_step') === 'otp';
        $existingOpen = $request->session()->get('existing_open_request');
        $existingOpen = is_array($existingOpen) ? $existingOpen : null;
        $result = $request->session()->get('submission.result');
        $result = is_array($result) ? $result : null;
        $nameStep = $verified && $existingOpen === null && $result === null;

        return [
            'verified' => $verified,
            'mobile' => $mobile,
            'otpStep' => $otpStep,
            'nameStep' => $nameStep,
            'otpLength' => $this->otp->otpLength(),
            'resendRemaining' => $otpStep && $mobile !== null
                ? $this->otp->resendCooldownRemainingSeconds($mobile, OtpPurpose::Submit, null)
                : 0,
            'existingOpenRequest' => $existingOpen,
            'ticketResult' => $result,
            'ticketOpen' => $otpStep
                || $nameStep
                || $existingOpen !== null
                || $result !== null
                || $request->boolean('ticket'),
        ];
    }
}
