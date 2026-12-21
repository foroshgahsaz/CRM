@extends('public.layout')

@section('content')
    <article class="hs-panel max-w-3xl">
        <h1 class="hs-panel-title">درباره {{ $company['company_name'] }}</h1>
        <p class="hs-panel-lead">{{ $company['company_tagline'] }}</p>

        <div class="prose-crm mt-6 space-y-4 text-sm leading-8 text-slate-700">
            <p>{{ $company['company_description'] }}</p>
            <p>
                این وب‌سایت درگاه رسمی ثبت و پیگیری درخواست مشتریان است. کاربر شماره موبایل را با رمز یک‌بارمصرف تأیید می‌کند،
                نام خود را می‌نویسد و کد رهگیری می‌گیرد؛ کارشناس تماس می‌گیرد.
            </p>
            <h2 class="text-lg font-bold text-brand-900">خدمات</h2>
            <ul class="list-disc pe-6">
                <li>ثبت درخواست با تأیید موبایل و نام</li>
                <li>پیگیری با کد رهگیری</li>
                <li>تماس کارشناس برای ادامه رسیدگی</li>
            </ul>
            <p class="text-slate-600">
                <a href="{{ route('requests.create') }}" class="font-semibold text-brand-700 underline">ثبت درخواست</a>
                ·
                <a href="{{ route('track.show') }}" class="font-semibold text-brand-700 underline">پیگیری</a>
            </p>
        </div>
    </article>
@endsection
