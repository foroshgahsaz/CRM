@extends('public.layout')

@section('content')
    <div class="hs-panel max-w-xl">
        <h1 class="hs-panel-title">ثبت درخواست</h1>
        <p class="hs-panel-lead">شماره موبایل را تأیید کنید، نام خود را بنویسید؛ کارشناس‌ها با شما تماس می‌گیرند.</p>
        @include('public.partials.ticket-wizard', ['source' => 'create', 'variant' => 'crm'])
    </div>
@endsection
