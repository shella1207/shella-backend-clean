@extends('layouts.admin.app')

@section('title', translate('delegate List'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush
@php
    $from = session('from_date');
    $to = session('to_date');
    $status = request()->get('status');
    $filter = request()->get('filter');
@endphp

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title mr-3">
                <span class="page-header-icon">
                    <img src="{{ asset('/public/assets/admin/img/people.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('messages.delegate') }}
                </span>
            </h1>
        </div>
        <!-- End Page Header -->
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <span>{{ translate('messages.filter_options') }}</span>
                </h4>
                <form action="{{ route('admin.users.delegates.index') }}" method="get">
                    @csrf
                    <div class="row justify-content-end align-items-end g-3">
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize"
                                for="add-fund-type">{{ translate('messages.status') }}</label>
                            <select name="status" id="add-status-type" data-url="{{ url()->full() }}" data-filter="status"
                                class="form-control set-filter js-select2-custom"
                                title="{{ translate('messages.select_status') }}">
                                <option value="all">{{ translate('messages.all_status') }}</option>
                                <option value="active" {{ $status == 'active' ? 'selected' : '' }}>
                                    {{ translate('messages.Active') }}</option>
                                <option value="rejected" {{ $status == 'rejected' ? 'selected' : '' }}>
                                    {{ translate('messages.Rejected') }}</option>
                                <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>
                                    {{ translate('messages.pending') }}</option>
                                 <option value="deactivate" {{ $status == 'deactivate' ? 'selected' : '' }}>
                                    {{ translate('messages.deactivate') }}</option>

                            </select>
                        </div>
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize"
                                for="customer">{{ translate('messages.delegate') }}</label>
                            <select id='delegate_id' name="delegate_id" data-url="{{ url()->full() }}"
                                data-filter="delegate_id" data-placeholder="{{ translate('messages.select_delegate') }}"
                                class="js-data-example-ajax form-control set-filter"
                                title="{{ translate('messages.select_delegate') }}">
                                @if (request()->get('delegate_id') && ($delegate_id = \App\Models\delegate::find(request()->get('delegate_id'))))
                                    <option value="{{ $delegate_id->id }}" selected>
                                        {{ $delegate_id->user->f_name . ' ' . $delegate_id->user->l_name }}
                                        ({{ $delegate_id->user->phone }})
                                    </option>
                                @endif
                            </select>
                        </div>
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize"
                                for="filter">{{ translate('messages.duration') }}</label>
                            <select class="form-control set-filter js-select2-custom" name="filter"
                                data-url="{{ url()->full() }}" data-filter="filter">
                                <option value="all_time" {{ isset($filter) && $filter == 'all_time' ? 'selected' : '' }}>
                                    {{ translate('messages.All Time') }}</option>
                                <option value="this_year" {{ isset($filter) && $filter == 'this_year' ? 'selected' : '' }}>
                                    {{ translate('messages.This Year') }}</option>
                                <option value="previous_year"
                                    {{ isset($filter) && $filter == 'previous_year' ? 'selected' : '' }}>
                                    {{ translate('messages.Previous Year') }}</option>
                                <option value="this_month"
                                    {{ isset($filter) && $filter == 'this_month' ? 'selected' : '' }}>
                                    {{ translate('messages.This Month') }}</option>
                                <option value="this_week" {{ isset($filter) && $filter == 'this_week' ? 'selected' : '' }}>
                                    {{ translate('messages.This Week') }}</option>
                                <option value="custom" {{ isset($filter) && $filter == 'custom' ? 'selected' : '' }}>
                                    {{ translate('messages.Custom') }}</option>
                            </select>
                        </div>
                        @if (isset($filter) && $filter == 'custom')
                            <div class="col-lg-4">

                                <input type="date" name="from" id="from_date" class="form-control"
                                    placeholder="{{ translate('Start Date') }}"
                                    {{ session()->has('from_date') ? 'value=' . session('from_date') : '' }} required>

                            </div>
                            <div class="col-lg-4">

                                <input type="date" name="to" id="to_date" class="form-control"
                                    placeholder="{{ translate('End Date') }}"
                                    {{ session()->has('to_date') ? 'value=' . session('to_date') : '' }} required>

                            </div>
                        @endif
                        <div class="col-lg-4">
                            <div class="btn--container justify-content-end">
                                <button type="reset" class="btn btn--reset location-reload-to-base"
                                    data-url="{{ url()->full() }}">{{ translate('messages.reset') }}</button>
                                <button type="submit" class="btn btn--primary">{{ translate('messages.filter') }}</button>
                            </div>
                        </div>
                    </div>
                </form>


            </div>
        </div>
        <!-- Card -->
        <div class="card">
            <!-- Header -->
            <div class="card-header border-0  py-2">
                <h3>
                    {{ translate('messages.delegate List') }} <span class="badge badge-soft-dark ml-2"
                        id="count">{{ $delegates->total() }}</span>
                </h3>
                <div class="search--button-wrapper justify-content-end">


                    <form class="search-form">
                        <!-- Search -->
                        <div class="input-group input--group">
                            <input id="datatableSearch_" type="search" name="search" class="form-control min-height-40"
                                value="{{ request()->get('search') }}"
                                placeholder="{{ translate('ex:_name_email_or_phone') }}" aria-label="Search">
                            <button type="submit" class="btn btn--secondary min-height-40"><i
                                    class="tio-search"></i></button>

                        </div>
                        <!-- End Search -->
                    </form>
                    @if (request()->get('search'))
                        <button type="reset" class="btn btn--primary ml-2 location-reload-to-base"
                            data-url="{{ url()->full() }}">{{ translate('messages.reset') }}</button>
                    @endif

                    <!-- Unfold -->
                    <div class="hs-unfold mr-2">
                        <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle min-height-40"
                            href="javascript:;"
                            data-hs-unfold-options='{
                                    "target": "#usersExportDropdown",
                                    "type": "css-animation"
                                }'>
                            <i class="tio-download-to mr-1"></i> {{ translate('messages.export') }}
                        </a>

                        <div id="usersExportDropdown"
                            class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-sm-right">
                            <span class="dropdown-header">{{ translate('messages.download_options') }}</span>
                            <a id="export-excel" class="dropdown-item"
                                href="{{ route('admin.customer.export', ['type' => 'excel', request()->getQueryString()]) }}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ asset('public/assets/admin') }}/svg/components/excel.svg"
                                    alt="Image Description">
                                {{ translate('messages.excel') }}
                            </a>
                            <a id="export-csv" class="dropdown-item"
                                href="{{ route('admin.customer.export', ['type' => 'csv', request()->getQueryString()]) }}">
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ asset('public/assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                    alt="Image Description">
                                .{{ translate('messages.csv') }}
                            </a>
                        </div>
                    </div>
                </div>
                <!-- End Row -->
            </div>
            <!-- End Header -->

            <div class="card-body p-0">
                <!-- Table -->
                <div class="table-responsive datatable-custom">
                    <table id="datatable"
                        class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table"
                        data-hs-datatables-options='{
                            "columnDefs": [{
                                "targets": [0],
                                "orderable": false
                            }],
                            "order": [],
                            "info": {
                            "totalQty": "#datatableWithPaginationInfoTotalQty"
                            },
                            "search": "#datatableSearch",
                            "entries": "#datatableEntries",
                            "pageLength": 25,
                            "isResponsive": false,
                            "isShowPaging": false,
                            "paging":false
                        }'>
                        <thead class="thead-light">
                            <tr>
                                <th class="border-0">
                                    {{ translate('sl') }}
                                </th>
                                <th class="border-0">{{ translate('messages.delegate_information') }}</th>
                                <th class="border-0">{{ translate('messages.full_name') }}</th>
                                <th class="border-0">{{ translate('messages.mobile') }}</th>
                                <th class="border-0">{{ translate('messages.id_photo') }}</th>
                                <th class="border-0">{{ translate('messages.status') }}</th>
                                <th class="border-0">{{ translate('messages.created_at') }}</th>

                                <th class="border-0">{{ translate('messages.actions') }}</th>
                            </tr>
                        </thead>
                        @php
                            $count = 0;
                        @endphp
                        <tbody id="set-rows">
                            @foreach ($delegates as $key => $delegate)
                                <tr class="">
                                    <td>{{ $key + $delegates->firstItem() }}</td>

                                    <td>
                                        <a class="text-body"
                                            href="{{ route('admin.customer.view', [$delegate->user->id]) }}">
                                            <strong>{{ $delegate->user->full_name }}</strong>
                                        </a>
                                        <a href="tel:{{ $delegate->user->phone }}">
                                            <div>{{ $delegate->user->phone }}</div>
                                        </a>
                                    </td>
                                    <td> {{ $delegate->f_name .' '. $delegate->l_name }}</td>
                                    <td> {{ $delegate->mobile  }}</td>
                                    <td> <a href="{{ asset('storage/app/public/'.$delegate->id_photo) }}" target="_blank">عرض</a></td>
                                    <td>
                                        @if ($delegate->status === 'pending')
                                            <span class="badge badge-soft-warning">قيد المراجعة</span>
                                        @elseif($delegate->status === 'active')
                                            <span class="badge badge-soft-success">مفعّلة</span>
                                        @elseif($delegate->status === 'rejected')
                                            <span class="badge badge-soft-danger">مرفوضة</span>
                                        @elseif($delegate->status === 'deactivate')
                                            <span class="badge badge-soft-secondary">غير مفعل</span>

                                        @endif

                                    </td>
                                    <td>
                                        <div>
                                            <div>{{ \App\CentralLogics\Helpers::date_format($delegate->created_at) }}</div>
                                            <div class="d-block text-uppercase">
                                                {{ \App\CentralLogics\Helpers::time_format($delegate->created_at) }}</div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn--container justify-content-center">
                                            {{-- <a class="ml-2 btn btn-sm btn--warning btn-outline-warning action-btn"
                                            href="{{route('admin.users.qidha-wallet.show', $wallet)}}">
                                            <i class="tio-invisible"></i>
                                        </a> --}}



                                            @if ($delegate->status === 'pending')
                                                <a class="ml-2 btn btn-sm btn--primary btn-outline-primary action-btn request_alert"
                                                    data-url="{{ route('admin.users.delegates.active', $delegate->id) }}"
                                                    data-message="هل تريد قبول هذا الطلب؟">
                                                    <i class="tio-checkmark-circle"></i>
                                                </a>
                                                <a class="ml-2 btn btn-sm btn--danger btn-outline-danger action-btn request_alert"
                                                    data-url="{{ route('admin.users.delegates.reject', $delegate->id) }}"
                                                    data-message="هل تريد رفض هذا الطلب؟">
                                                    <i class="tio-clear"></i>
                                                </a>
                                            @elseif($delegate->status === 'deactivate')
                                                <a class="ml-2 btn btn-sm btn--primary btn-outline-primary action-btn request_alert"
                                                    data-url="{{ route('admin.users.delegates.active', $delegate->id) }}"
                                                    data-message="هل تريد تفعيل هذا المندوب؟">
                                                    <i class="tio-checkmark-circle"></i>
                                                </a>
                                            @else
                                                <a class="ml-2 btn btn-sm  btn-outline-secondary action-btn request_alert"
                                                    data-url="{{ route('admin.users.delegates.deactivate', $delegate->id) }}"
                                                    data-message="هل تريد الغاء تفعيل هذا المندوب؟">
                                                    <i class="tio-clear"></i>
                                                </a>
                                            @endif


                                        </div>
                                    </td>


                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <!-- End Table -->
            </div>

            @if (count($delegates) !== 0)
                <hr>
            @endif
            <div class="page-area">
                {!! $delegates->withQueryString()->links() !!}
            </div>
            @if (count($delegates) === 0)
                <div class="empty--data">
                    <img src="{{ asset('/public/assets/admin/svg/illustrations/sorry.svg') }}" alt="public">
                    <h5>
                        {{ translate('no_data_found') }}
                    </h5>
                </div>
            @endif

        </div>
        <!-- End Card -->
    </div>
@endsection

@push('script')
    <!-- Apex Charts -->
    <script src="{{ asset('/public/assets/admin/js/apex-charts/apexcharts.js') }}"></script>
    <!-- Apex Charts -->
@endpush

@push('script')
    <script>
        "use strict";
        let options;
        let chart;
        options = {
            series: [],
            chart: {
                width: 180,
                type: 'donut',
            },
            labels: [
                '{{ translate('Admin Add Fund') }}',
                '{{ translate('Order Refund') }}',
                '{{ translate('Loyalty Point') }}',
                '{{ translate('Order place') }}'
            ],
            dataLabels: {
                enabled: false,
                style: {
                    colors: ['#0F4A4A', '#3F6E6E', '#6F9292', '#9FB7B7']
                }
            },
            // responsive: [{
            //     breakpoint: 1650,
            //     options: {
            //         chart: {
            //             width: 250
            //         },
            //     }
            // }],
            colors: ['rgba(0, 0, 0, 0.90)'],
            fill: {
                colors: ['#0F4A4A', '#3F6E6E', '#6F9292', '#9FB7B7']
            },
            legend: {
                show: false
            },
        };

        chart = new ApexCharts(document.querySelector("#doughnut-pie"), options);
        chart.render();
    </script>
@endpush

@push('script_2')
    <script src="{{ asset('public/assets/admin') }}/vendor/chart.js/dist/Chart.min.js"></script>
    <script src="{{ asset('public/assets/admin') }}/vendor/chartjs-chart-matrix/dist/chartjs-chart-matrix.min.js"></script>
    <script src="{{ asset('public/assets/admin') }}/js/hs.chartjs-matrix.js"></script>

    <script>
        $(document).on('ready', function() {
            $('.js-data-example-ajax').select2({
                ajax: {
                    url: '{{ route('admin.users.delegates.select-list') }}',
                    data: function(params) {
                        return {
                            q: params.term, // search term
                            all: true,
                            page: params.page
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    },
                    __port: function(params, success, failure) {
                        var $request = $.ajax(params);

                        $request.then(success);
                        $request.fail(failure);

                        return $request;
                    }
                }
            });

            // INITIALIZATION OF FLATPICKR
            // =======================================================
            $('.js-flatpickr').each(function() {
                $.HSCore.components.HSFlatpickr.init($(this));
            });


            // INITIALIZATION OF NAV SCROLLER
            // =======================================================
            $('.js-nav-scroller').each(function() {
                new HsNavScroller($(this)).init()
            });


            // INITIALIZATION OF DATERANGEPICKER
            // =======================================================
            $('.js-daterangepicker').daterangepicker();

            $('.js-daterangepicker-times').daterangepicker({
                timePicker: true,
                startDate: moment().startOf('hour'),
                endDate: moment().startOf('hour').add(32, 'hour'),
                locale: {
                    format: 'M/DD hh:mm A'
                }
            });

            var start = moment();
            var end = moment();

            function cb(start, end) {
                $('#js-daterangepicker-predefined .js-daterangepicker-predefined-preview').html(start.format(
                    'MMM D') + ' - ' + end.format('MMM D, YYYY'));
            }

            $('#js-daterangepicker-predefined').daterangepicker({
                startDate: start,
                endDate: end,
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1,
                        'month').endOf('month')]
                }
            }, cb);

            cb(start, end);


            // INITIALIZATION OF CHARTJS
            // =======================================================
            $('.js-chart').each(function() {
                $.HSCore.components.HSChartJS.init($(this));
            });

            var updatingChart = $.HSCore.components.HSChartJS.init($('#updatingData'));

            // Call when tab is clicked
            $('[data-toggle="chart"]').click(function(e) {
                let keyDataset = $(e.currentTarget).attr('data-datasets')

                // Update datasets for chart
                updatingChart.data.datasets.forEach(function(dataset, key) {
                    dataset.data = updatingChartDatasets[keyDataset][key];
                });
                updatingChart.update();
            })


            // INITIALIZATION OF MATRIX CHARTJS WITH CHARTJS MATRIX PLUGIN
            // =======================================================
            function generateHoursData() {
                var data = [];
                var dt = moment().subtract(365, 'days').startOf('day');
                var end = moment().startOf('day');
                while (dt <= end) {
                    data.push({
                        x: dt.format('YYYY-MM-DD'),
                        y: dt.format('e'),
                        d: dt.format('YYYY-MM-DD'),
                        v: Math.random() * 24
                    });
                    dt = dt.add(1, 'day');
                }
                return data;
            }

            $.HSCore.components.HSChartMatrixJS.init($('.js-chart-matrix'), {
                data: {
                    datasets: [{
                        label: 'Commits',
                        data: generateHoursData(),
                        width: function(ctx) {
                            var a = ctx.chart.chartArea;
                            return (a.right - a.left) / 70;
                        },
                        height: function(ctx) {
                            var a = ctx.chart.chartArea;
                            return (a.bottom - a.top) / 10;
                        }
                    }]
                },
                options: {
                    tooltips: {
                        callbacks: {
                            title: function() {
                                return '';
                            },
                            label: function(item, data) {
                                var v = data.datasets[item.datasetIndex].data[item.index];

                                if (v.v.toFixed() > 0) {
                                    return '<span class="font-weight-bold">' + v.v.toFixed() +
                                        ' hours</span> on ' + v.d;
                                } else {
                                    return '<span class="font-weight-bold">No time</span> on ' + v.d;
                                }
                            }
                        }
                    },
                    scales: {
                        xAxes: [{
                            position: 'bottom',
                            type: 'time',
                            offset: true,
                            time: {
                                unit: 'week',
                                round: 'week',
                                displayFormats: {
                                    week: 'MMM'
                                }
                            },
                            ticks: {
                                "labelOffset": 20,
                                "maxRotation": 0,
                                "minRotation": 0,
                                "fontSize": 12,
                                "fontColor": "rgba(22, 52, 90, 0.5)",
                                "maxTicksLimit": 12,
                            },
                            gridLines: {
                                display: false
                            }
                        }],
                        yAxes: [{
                            type: 'time',
                            offset: true,
                            time: {
                                unit: 'day',
                                parser: 'e',
                                displayFormats: {
                                    day: 'ddd'
                                }
                            },
                            ticks: {
                                "fontSize": 12,
                                "fontColor": "rgba(22, 52, 90, 0.5)",
                                "maxTicksLimit": 2,
                            },
                            gridLines: {
                                display: false
                            }
                        }]
                    }
                }
            });


            // INITIALIZATION OF CLIPBOARD
            // =======================================================
            $('.js-clipboard').each(function() {
                var clipboard = $.HSCore.components.HSClipboard.init(this);
            });


            // INITIALIZATION OF CIRCLES
            // =======================================================
            $('.js-circle').each(function() {
                var circle = $.HSCore.components.HSCircles.init($(this));
            });
        });
    </script>

    <script>
        $('#from_date,#to_date').change(function() {
            let fr = $('#from_date').val();
            let to = $('#to_date').val();
            if (fr != '' && to != '') {
                if (fr > to) {
                    $('#from_date').val('');
                    $('#to_date').val('');
                    toastr.error('Invalid date range!', Error, {
                        CloseButton: true,
                        ProgressBar: true
                    });
                }
            }

        })
    </script>
@endpush
