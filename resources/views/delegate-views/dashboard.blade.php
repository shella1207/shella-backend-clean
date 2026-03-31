@extends('layouts.delegate.app')

@section('title', translate('Dashboard'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">

        @if (auth('web')->check())
            <!-- Page Header -->
            <div class="page-header">
                <div class="row align-items-center">
                    <div class="col-sm">
                        <h1 class="page-header-title">
                            <span class="page-header-icon">
                                <img src="{{ asset('public/assets/admin/img/category.png') }}" class="w--20" alt="">
                            </span>
                            <span>{{ translate('Dashboard') }}</span>
                        </h1>
                    </div>

                </div>
            </div>
            <!-- End Page Header -->

            <!-- End Row -->
        @else
            <!-- Page Header -->
            <div class="page-header">
                <div class="row align-items-center">
                    <div class="col-sm mb-2 mb-sm-0">
                        {{-- <h1 class="page-header-title">{{ translate('Welcome') }}, {{auth('web')->user()->f_name}}.</h1> --}}
                        <p class="page-header-text">{{ translate('Welcome Delegate') }}</p>
                    </div>
                </div>
            </div>
            <!-- End Page Header -->
        @endif
        <!-- Stats -->
        <div class="card mb-3">
            <div class="card-body pt-2">

                <div class="row g-2" id="order_stats">

                    <div class="col-sm-6 col-lg-4">
                        <div class="__dashboard-card-2">
                            <img src="{{ asset('/public/assets/admin/img/dashboard/grocery/customers.svg') }}"
                                alt="dashboard/customers">
                            <h6 class="name">{{ translate('Customers') }}</h6>
                            <h3 class="count">{{ $customer_count }}</h3>
                            <div class="subtxt"> </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <div class="__dashboard-card-2">
                            <img src="{{ asset('/public/assets/admin/img/icons/color-icon-3.png') }}"
                                alt="dashboard/wallet">
                            <h6 class="name">{{ translate('Wallet Balance') }}</h6>
                            <h3 class="count">{{ $balance }}</h3>
                            <div class="subtxt"> </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <div class="__dashboard-card-2">
                            <img src="{{ asset('/public/assets/admin/img/icons/color-icon-4.png') }}"
                                alt="dashboard/wallet">
                            <h6 class="name">{{ translate('Earnings') }}</h6>
                            <h3 class="count">{{ $earnings }}</h3>
                            <div class="subtxt"> </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>

        <div class="row">
            <div class="col-12 mb-3">
                <h4>{{ translate('Coupons') }}</h4>
            </div>
            @forelse($coupons as $coupon)
                <div class="col-md-6 col-lg-4 mb-3">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="card-title mb-0 text-primary">{{ translate('Referral Code') }}: {{ $coupon->code }}</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-2">
                                <strong>{{ translate('Commission per Referral') }}:</strong>
                                <span class="text-success">{{ $coupon->referral_commission }} {{ translate('SAR') }}</span>
                            </p>
                            <a href="{{ route('delegate.coupon.badge.download', $coupon->id) }}"
                               class="btn btn-outline-primary btn-sm" target="_blank">
                                <i class="tio-download"></i> {{ translate('Download Badge') }}
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="empty--data text-center">
                        <img src="{{ asset('/public/assets/admin/svg/illustrations/empty-state.svg') }}" alt="no data" style="max-width: 150px;">
                        <h5 class="mt-3">{{ translate('No coupons available') }}</h5>
                    </div>
                </div>
            @endforelse
        </div>

    </div>
    <!-- End Stats -->
    </div>

@endsection

@push('script')
    <script src="{{ asset('public/assets/admin') }}/vendor/chart.js/dist/Chart.min.js"></script>
    <script src="{{ asset('public/assets/admin') }}/vendor/chart.js.extensions/chartjs-extensions.js"></script>
    <script
        src="{{ asset('public/assets/admin') }}/vendor/chartjs-plugin-datalabels/dist/chartjs-plugin-datalabels.min.js">
    </script>
@endpush


@push('script_2')
    <script>
        "use strict";
        $('#free-trial-modal').modal('show');

        Chart.plugins.unregister(ChartDataLabels);

        $('.js-chart').each(function() {
            $.HSCore.components.HSChartJS.init($(this));
        });

        let updatingChart = $.HSCore.components.HSChartJS.init($('#updatingData'));

        $('.order_stats_update').on('change', function() {
            let type = $(this).val();
            order_stats_update(type);
        })

        function order_stats_update(type) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $.post({
                url: '{{ route('vendor.dashboard.order-stats') }}',
                data: {
                    statistics_type: type
                },
                beforeSend: function() {
                    $('#loading').show()
                },
                success: function(data) {
                    insert_param('statistics_type', type);
                    $('#order_stats').html(data.view)
                },
                complete: function() {
                    $('#loading').hide()
                }
            });
        }

        function insert_param(key, value) {
            key = encodeURIComponent(key);
            value = encodeURIComponent(value);
            // kvp looks like ['key1=value1', 'key2=value2', ...]
            let kvp = document.location.search.substr(1).split('&');
            let i = 0;

            for (; i < kvp.length; i++) {
                if (kvp[i].startsWith(key + '=')) {
                    let pair = kvp[i].split('=');
                    pair[1] = value;
                    kvp[i] = pair.join('=');
                    break;
                }
            }
            if (i >= kvp.length) {
                kvp[kvp.length] = [key, value].join('=');
            }
            // can return this or...
            let params = kvp.join('&');
            // change url page with new params
            window.history.pushState('page2', 'Title', '{{ url()->current() }}?' + params);
        }

        $(document).on('click', '.reming_me_later', function() {
            $('.hide-warning').hide();
            document.cookie = "stock_out_reminder_close_btn=accepted; path=/";
        });
        if (document.cookie.indexOf("stock_out_reminder_close_btn=accepted") === -1) {
            $('.hide-warning').removeClass('d-none')
        }
        if (document.cookie.indexOf("stock_out_reminder_close_btn=accepted") !== -1) {
            $('.hide-warning').hide();
        }
    </script>
@endpush
