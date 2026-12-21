@extends('public.layout-chinibazar')

@section('content')
@php
    $logoUrl = asset('images/hooman/logo.jpg');
    $avatarUrl = asset('images/hooman/support-avatar.webp');
    $tagline = $company['company_tagline'] ?: 'CARE · AFTER SALES';
@endphp
<main class="app" id="top">
    <div class="wrap">
        <header class="topbar">
            <a class="brand" href="#top">
                <span class="logo"><img src="{{ $logoUrl }}" alt="{{ $company['company_name'] }}"></span>
                <span>{{ $company['company_name'] }}<small>{{ $tagline }}</small></span>
            </a>
            <nav class="nav">
                <a href="#services">خدمات ما</a>
                <a href="{{ route('track.show') }}">پیگیری درخواست</a>
                <a href="#request" data-open-ticket>ثبت درخواست</a>
                <a href="#faq">سوالات متداول</a>
            </nav>
            <div class="top-actions">
                @if (! empty($staffPortal))
                    <a class="top-cta top-cta--secondary" href="{{ $staffPortal['dashboard_url'] }}">پنل نماینده</a>
                @else
                    <a class="top-cta top-cta--secondary" href="{{ $staffLoginUrl }}">ورود نماینده</a>
                @endif
                <a class="top-cta" href="#request" data-open-ticket>ثبت درخواست <span>↙</span></a>
            </div>
        </header>

        <section class="hero">
            <div>
                <div class="eyebrow"><span class="dot"></span> همراه شما، حتی بعد از خرید</div>
                <h1>تجربه‌ی خوب خرید،<br><span>اینجا تمام نمی‌شود.</span></h1>
                <p class="intro">برای پیگیری سفارش، درخواست خدمات یا دریافت راهنمایی درباره محصولات، کنار شما هستیم. درخواستت رو ثبت کن؛ ادامه مسیر رو با هم پیش می‌بریم.</p>
                <div class="hero-actions">
                    <a class="btn" href="#request" data-open-ticket>ثبت درخواست خدمات <span>↙</span></a>
                    <a class="btn secondary" href="{{ route('track.show') }}">پیگیری درخواست</a>
                </div>
                <div class="trust">
                    <span>✓ پیگیری شفاف درخواست</span>
                    <span>✓ راهنمایی تخصصی محصول</span>
                    <span>✓ ارتباط آسان</span>
                </div>
            </div>
            <div class="visual" aria-label="پشتیبانی آنلاین">
                <div class="plate">
                    <div class="plate-inner">
                        <img src="{{ $avatarUrl }}" alt="اپراتور پشتیبانی" width="140" height="140">
                    </div>
                </div>
                <div class="float-card fc1">
                    <strong>همراه شما هستیم</strong>
                    <span>از ثبت درخواست تا پیگیری</span>
                </div>
                <div class="float-card fc2">
                    <div class="mini-icon">✓</div>
                    <div>
                        <strong>درخواست شما</strong>
                        <span>شروع یک پیگیری ساده</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="services">
            <div class="section-head">
                <div>
                    <div class="kicker">HOW CAN WE HELP?</div>
                    <h2>چطور می‌تونیم کمکت کنیم؟</h2>
                </div>
                <p class="muted">موضوع درخواستت رو انتخاب کن تا راحت‌تر به مسیر درست راهنمایی بشی.</p>
            </div>
            <div class="services">
                @php($serviceIcons = ['♧', '✳', '↗'])
                @forelse ($types->take(3) as $index => $type)
                    <article class="service">
                        <div class="mini-icon">{{ $serviceIcons[$index] ?? '✳' }}</div>
                        <h3>{{ $type->name }}</h3>
                        <p>{{ $type->description ?: 'ثبت و پیگیری «'.$type->name.'» از همین سامانه.' }}</p>
                    </article>
                @empty
                    <article class="service">
                        <div class="mini-icon">♧</div>
                        <h3>ثبت درخواست</h3>
                        <p>شماره موبایل را تأیید کنید و نام خود را بنویسید؛ کارشناس تماس می‌گیرد.</p>
                    </article>
                    <article class="service">
                        <div class="mini-icon">✳</div>
                        <h3>پیگیری وضعیت</h3>
                        <p>با کد رهگیری از بخش «پیگیری درخواست» پرونده را ببینید.</p>
                    </article>
                    <article class="service">
                        <div class="mini-icon">↗</div>
                        <h3>پشتیبانی</h3>
                        <p>تیم ما درخواست شما را بررسی و پاسخ می‌دهد.</p>
                    </article>
                @endforelse
            </div>
        </section>
    </div>

    <section class="process" id="process">
        <div class="wrap">
            <div class="kicker">A SIMPLE PROCESS</div>
            <h2>از درخواست تا پاسخ، در ۴ قدم</h2>
            <p class="muted">فرآیند را ساده و شفاف طراحی کردیم تا بدانید قدم بعدی چیست.</p>
            <div class="steps">
                <div class="step">
                    <div class="num">مرحله ۰۱</div>
                    <h3>ثبت درخواست</h3>
                    <p>شماره موبایل را تأیید کنید و نام خود را بنویسید.</p>
                </div>
                <div class="step">
                    <div class="num">مرحله ۰۲</div>
                    <h3>بررسی اطلاعات</h3>
                    <p>جزئیات درخواست برای بررسی اولیه آماده می‌شود.</p>
                </div>
                <div class="step">
                    <div class="num">مرحله ۰۳</div>
                    <h3>تماس و هماهنگی</h3>
                    <p>برای پیگیری و مشخص شدن راه‌حل با شما هماهنگ می‌کنیم.</p>
                </div>
                <div class="step">
                    <div class="num">مرحله ۰۴</div>
                    <h3>پیگیری تا نتیجه</h3>
                    <p>وضعیت درخواست از طریق مسیر ارتباطی هماهنگ‌شده دنبال می‌شود.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="wrap">
        <section class="section request" id="request">
            <aside class="request-aside">
                <div class="eyebrow" style="background:#ffffff20;color:white">پشتیبانی {{ $company['company_name'] }}</div>
                <h2>ما برای شنیدن حرفت اینجاییم.</h2>
                <p>شماره موبایل را وارد کنید، کد تأیید را بزنید و نام خود را بنویسید. کارشناس‌ها با شما تماس می‌گیرند.</p>
                <div class="contact-line">
                    @if ($company['contact_phone'])
                        تماس: {{ $company['contact_phone'] }}<br>
                    @endif
                    پاسخ‌گویی به درخواست‌ها<br>
                    در روزها و ساعات کاری مجموعه
                </div>
            </aside>
            <div class="form-card">
                <h3>ثبت درخواست خدمات</h3>
                <p>بدون فرم طولانی. موبایل را تأیید کنید، نام خود را بنویسید؛ کد رهگیری می‌گیرید و کارشناس تماس می‌گیرد.</p>
                <button class="btn form-submit" type="button" data-open-ticket>ثبت درخواست <span>↙</span></button>
                <div class="notice">پیگیری بعدی با <a href="{{ route('track.show') }}">کد رهگیری</a> انجام می‌شود.</div>
            </div>
        </section>

        <section class="section" id="faq">
            <div class="faq">
                <div class="kicker">FAQ</div>
                <h2>سوالات پرتکرار</h2>
                <details>
                    <summary>چطور درخواست خدمات ثبت کنم؟</summary>
                    <p>روی ثبت درخواست بزنید، موبایل را با کد پیامکی تأیید کنید و نام خود را وارد کنید.</p>
                </details>
                <details>
                    <summary>برای پیگیری سفارش چه اطلاعاتی لازم است؟</summary>
                    <p>شماره تماس ثبت‌شده هنگام خرید و در صورت دسترسی، شماره سفارش را آماده داشته باش.</p>
                </details>
                <details>
                    <summary>بعد از ثبت درخواست چه اتفاقی می‌افتد؟</summary>
                    <p>کد رهگیری برای شما پیامک می‌شود و کارشناس‌های ما با همان شماره تماس می‌گیرند.</p>
                </details>
            </div>
        </section>

        <footer>
            <div class="foot">
                <span>© {{ $company['company_name'] }} — خدمات پس از فروش</span>
                <span>
                    <a href="{{ route('track.show') }}">پیگیری درخواست ↗</a>
                    　·　
                    <a href="{{ route('site.contact') }}">تماس با ما</a>
                    　·　
                    تجربه‌ای بهتر، حتی بعد از خرید
                </span>
            </div>
        </footer>
    </div>
</main>
<a class="floating-help" href="#request" data-open-ticket>✳ ثبت درخواست</a>
@include('public.partials.ticket-modal')
@endsection
