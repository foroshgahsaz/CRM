@php
    $source = $source ?? 'create';
    $variant = $variant ?? 'crm';
    $premium = $variant === 'premium';
    $inputClass = $premium ? '' : 'crm-input';
    $btnClass = $premium ? 'btn form-submit' : 'crm-btn-solid mt-1';
@endphp

<div class="ticket-wizard">
    @if (session('status'))
        <div class="{{ $premium ? 'cb-flash cb-flash-success' : 'rounded-xl bg-[#e2ede6] px-4 py-3 text-sm text-[#1e4d3e]' }}" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="{{ $premium ? 'cb-flash cb-flash-error' : 'rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800' }}" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="{{ $premium ? 'cb-flash cb-flash-error' : 'rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800' }}" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if ($ticketResult)
        <div class="ticket-success text-center">
            <p class="ticket-kicker">درخواست ثبت شد</p>
            <h3 class="ticket-title">کد رهگیری شما</h3>
            <p class="crm-tracking-code ticket-code" dir="ltr">{{ $ticketResult['tracking_code'] }}</p>
            <p class="ticket-copy">کارشناس‌های ما به‌زودی با شما تماس می‌گیرند. این کد را نگه دارید.</p>
            @if ($ticketResult['sms'] ?? false)
                <p class="ticket-copy">پیامک کد رهگیری به شماره شما ارسال می‌شود.</p>
            @endif
            <a href="{{ route('track.show') }}" class="{{ $btnClass }}">پیگیری درخواست</a>
            <form method="POST" action="{{ route('requests.otp.edit') }}" class="mt-3">
                @csrf
                <input type="hidden" name="source" value="{{ $source }}">
                <button type="submit" class="ticket-link">ثبت درخواست دیگر</button>
            </form>
        </div>
    @elseif ($existingOpenRequest)
        <div class="ticket-success text-center">
            <h3 class="ticket-title">درخواست باز دارید</h3>
            <p class="ticket-copy">برای این شماره یک پرونده هنوز بسته نشده است. تا پایان رسیدگی، ثبت درخواست جدید ممکن نیست.</p>
            <p class="crm-tracking-code ticket-code" dir="ltr">{{ $existingOpenRequest['tracking_code'] }}</p>
            <a href="{{ $existingOpenRequest['track_url'] }}" class="{{ $btnClass }}">رفتن به پیگیری</a>
            <form method="POST" action="{{ route('requests.otp.edit') }}" class="mt-3">
                @csrf
                <input type="hidden" name="source" value="{{ $source }}">
                <button type="submit" class="ticket-link">بستن</button>
            </form>
        </div>
    @elseif ($nameStep)
        <ol class="ticket-steps">
            <li class="is-done">۱. موبایل</li>
            <li class="is-done">۲. رمز تأیید</li>
            <li class="is-current">۳. نام</li>
        </ol>
        <p class="ticket-copy">شماره تأییدشده: <strong dir="ltr">{{ $mobile }}</strong></p>
        <form method="POST" action="{{ route('requests.store') }}" class="ticket-form">
            @csrf
            <input type="hidden" name="source" value="{{ $source }}">
            <input type="hidden" name="submission_key" value="{{ session('submission.key') }}">
            <label class="{{ $premium ? 'field full' : 'grid gap-1.5 text-sm font-semibold text-brand-900' }}" for="ticket_full_name_{{ $source }}">نام و نام خانوادگی
                <input id="ticket_full_name_{{ $source }}" name="full_name" value="{{ old('full_name') }}" class="{{ $inputClass }}" autocomplete="name" required autofocus>
            </label>
            <button type="submit" class="{{ $btnClass }}">ثبت درخواست</button>
        </form>
    @elseif ($otpStep)
        <ol class="ticket-steps">
            <li class="is-done">۱. موبایل</li>
            <li class="is-current">۲. رمز تأیید</li>
            <li>۳. نام</li>
        </ol>
        <div class="ticket-mobile-row">
            <span>کد به <strong dir="ltr">{{ $mobile }}</strong> ارسال شد.</span>
            <form method="POST" action="{{ route('requests.otp.edit') }}">
                @csrf
                <input type="hidden" name="source" value="{{ $source }}">
                <button type="submit" class="ticket-link">ویرایش شماره</button>
            </form>
        </div>
        <form method="POST" action="{{ route('requests.otp.verify') }}" class="ticket-form">
            @csrf
            <input type="hidden" name="source" value="{{ $source }}">
            <label class="{{ $premium ? 'field full' : 'grid gap-1.5 text-sm font-semibold text-brand-900' }}" for="ticket_code_{{ $source }}">رمز یک‌بارمصرف
                <input id="ticket_code_{{ $source }}" name="code" type="text" dir="ltr" inputmode="numeric" autocomplete="one-time-code"
                       maxlength="{{ $otpLength }}" placeholder="{{ str_repeat('·', $otpLength) }}"
                       class="{{ $inputClass }} text-center tracking-[0.45em]" autofocus required>
            </label>
            <button type="submit" class="{{ $btnClass }}">ارسال کد</button>
        </form>
        @include('public.partials.otp-resend-timer', [
            'remaining' => $resendRemaining,
            'resendAction' => route('requests.otp.send'),
            'resendFields' => ['mobile' => $mobile, 'source' => $source],
        ])
    @else
        <ol class="ticket-steps">
            <li class="is-current">۱. موبایل</li>
            <li>۲. رمز تأیید</li>
            <li>۳. نام</li>
        </ol>
        <form method="POST" action="{{ route('requests.otp.send') }}" class="ticket-form">
            @csrf
            <input type="hidden" name="source" value="{{ $source }}">
            <label class="{{ $premium ? 'field full' : 'grid gap-1.5 text-sm font-semibold text-brand-900' }}" for="ticket_mobile_{{ $source }}">شماره موبایل
                <input id="ticket_mobile_{{ $source }}" name="mobile" type="tel" dir="ltr" inputmode="numeric" autocomplete="tel"
                       value="{{ old('mobile', $mobile) }}" class="{{ $inputClass }}" placeholder="09123456789" autofocus required>
            </label>
            <button type="submit" class="{{ $btnClass }}">دریافت رمز یک‌بارمصرف</button>
        </form>
    @endif
</div>
