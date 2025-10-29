
@extends($theme.'layouts.error')
@section('title','500')
@section('content')
    <section class="error-section">
        <div class="container">
            <div class="row g-2 align-items-center">
                <div class="col-sm-6">
                    <div class="error-thum">
                        <img src="{{ asset($themeTrue . 'img/error/error.png') }}" alt="">
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="error-content">
                        <div class="error-title">@lang('500')</div>
                        <div class="error-info">@lang('Kesalahan Server Internal!') <br> @lang('Server mengalami kesalahan konfigurasi internal dan tidak dapat menyelesaikan permintaan Anda. Silakan hubungi administrator server.')</div>
                        <div class="btn-area">
                            <a href="{{ url('/') }}" class="cmn-btn">@lang('Kembali ke Beranda')</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
