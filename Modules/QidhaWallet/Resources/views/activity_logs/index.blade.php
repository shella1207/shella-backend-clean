@extends('layouts.admin.app')

@section('title', translate('messages.activity_logs'))

@section('content')
    @php
        $from = session('from_date');
        $to = session('to_date');
        $activities_type = request()->get('event');
        $filter = request()->get('filter');
    @endphp
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title mr-3">
                <span class="page-header-icon">
                    <img src="{{ asset('/public/assets/admin/img/icons/wallet.png') }}" class="w--26" alt="">
                </span>
                <span>{{ translate('messages.activity_logs') }}</span>
            </h1>
        </div>
        <!-- End Page Header -->

        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <span>{{ translate('messages.filter_options') }}</span>
                </h4>
                <form action="{{ route('admin.users.qidha-wallet.activity.logs') }}" method="get">
                    @csrf
                    <div class="row justify-content-end align-items-end g-3">
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize"
                                for="add-fund-type">{{ translate('messages.event') }}</label>
                            <select name="event" id="add-event-type" data-url="{{ url()->full() }}"
                                data-filter="event" class="form-control set-filter js-select2-custom"
                                title="{{ translate('messages.select_event') }}">
                                <option value="all">{{ translate('messages.All_Event') }}</option>
                                <option value="Active" {{ $activities_type == 'Active' ? 'selected' : '' }}>
                                    {{ translate('messages.Active') }}</option>
                                <option value="Locked" {{ $activities_type == 'Locked' ? 'selected' : '' }}>
                                    {{ translate('messages.Locked') }}</option>
                                <option value="Rejected" {{ $activities_type == 'Rejected' ? 'selected' : '' }}>
                                    {{ translate('messages.Rejected') }}</option>
                                <option value="Reactivate" {{ $activities_type == 'Reactivate' ? 'selected' : '' }}>
                                    {{ translate('messages.Reactivate') }}</option>
                                <option value="Update" {{ $activities_type == 'Update' ? 'selected' : '' }}>
                                    {{ translate('messages.Update') }}</option>

                            </select>
                        </div>
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize"
                                for="customer">{{ translate('messages.customer') }}</label>
                            <select id='customer' name="customer_id" data-url="{{ url()->full() }}"
                                data-filter="customer_id" data-placeholder="{{ translate('messages.select_customer') }}"
                                class="js-data-example-ajax form-control set-filter"
                                title="{{ translate('messages.select_customer') }}">
                                @if (request()->get('customer_id') && ($customer_info = \App\Models\User::find(request()->get('customer_id'))))
                                    <option value="{{ $customer_info->id }}" selected>
                                        {{ $customer_info->f_name . ' ' . $customer_info->l_name }}
                                        ({{ $customer_info->phone }})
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

        <div class="card mt-3">
            <div class="card-header flex-wrap gap-3 border-0">
                <div class="search--button-wrapper">
                    <h5 class="card-title">
                        <i class="tio-dollar-outlined"></i>
                        {{ translate('activity_logs') }} &nbsp;
                        <span class="badge badge-soft-secondary">{{ $activities->total() }}</span>
                    </h5>

                    <div class="min--260">
                        <form action="{{ route('admin.users.qidha-wallet.activity.logs') }}" method="get"
                            class="search-form theme-style">
                            <div class="input-group input--group">
                                <input type="search" name="search" class="form-control"
                                    placeholder="{{ translate('search') }}"
                                    aria-label="{{ translate('messages.search') }}" value="{{ request('search') }}">
                                <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                            </div>
                        </form>
                    </div>

                    @if (request()->get('search'))
                        <button type="reset" class="btn btn--primary ml-2 location-reload-to-base">
                            {{ translate('messages.reset') }}</button>
                    @endif
                </div>

                <div class="hs-unfold">
                    <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle min-height-40" href="#"
                        data-hs-unfold-options='{"target": "#usersExportDropdown", "type": "css-animation"}'>
                        <i class="tio-download-to mr-1"></i> {{ translate('messages.export') }}
                    </a>

                    <div id="usersExportDropdown"
                        class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-sm-right">
                        <span class="dropdown-header">{{ translate('messages.download_options') }}</span>
                        <a class="dropdown-item"
                            href="{{ route('admin.users.customer.wallet.export', ['type' => 'excel'] + request()->query()) }}">
                            <img class="avatar avatar-xss avatar-4by3 mr-2"
                                src="{{ asset('public/assets/admin/svg/components/excel.svg') }}" alt="Excel">
                            {{ translate('messages.excel') }}
                        </a>
                        <a class="dropdown-item"
                            href="{{ route('admin.users.customer.wallet.export', ['type' => 'csv'] + request()->query()) }}">
                            <img class="avatar avatar-xss avatar-4by3 mr-2"
                                src="{{ asset('public/assets/admin/svg/components/placeholder-csv-format.svg') }}"
                                alt="CSV">
                            .{{ translate('messages.csv') }}
                        </a>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-thead-bordered table-align-middle card-table table-nowrap">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ translate('sl') }}</th>
                                <th>{{ translate('messages.created_at') }}</th>
                                <th>{{ translate('messages.user') }}</th>
                                <th>{{ translate('messages.customer') }}</th>
                                <th>{{ translate('messages.event') }}</th>
                                <th>{{ translate('messages.description') }}</th>
                                <th>{{ translate('messages.old_values') }}</th>
                                <th>{{ translate('messages.new_values') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($activities as $key => $log)
                                <tr>
                                    <td>{{ $activities->firstItem() + $key }}</td>
                                    <td>
                                        <div>
                                            <div>{{ \App\CentralLogics\Helpers::date_format($log->created_at) }}</div>
                                            <div class="d-block text-uppercase">
                                                {{ \App\CentralLogics\Helpers::time_format($log->created_at) }}</div>
                                        </div>
                                    </td>
                                    <td>{{ $log->causer?->f_name ?? translate('messages.system') }}</td>
                                    <td>{{ $log->subject?->user?->f_name . ' ' . $log->subject?->user?->l_name }}</td>
                                    <td>{{ ucfirst($log->event) }}</td>
                                    <td>{{ $log->description }}</td>
                                    <td>
                                        @if ($log->properties?->get('old'))
                                            @foreach ($log->properties['old'] as $key => $value)
                                                <div><strong>{{ translate('messages.'.$key) }}:</strong> {{ $value }}</div>
                                            @endforeach
                                        @else
                                            -
                                        @endif
                                    </td>

                                    <td>
                                        @if ($log->properties?->get('attributes'))
                                            @foreach ($log->properties['attributes'] as $key => $value)
                                                <div><strong>{{ translate('messages.'.$key) }}:</strong> {{ $value }}</div>
                                            @endforeach
                                        @else
                                            -
                                        @endif
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center">{{ translate('no_data_found') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            
            @if (count($activities) !== 0)
                <hr>
            @endif
            <div class="page-area">
                {!! $activities->withQueryString()->links() !!}
            </div>
            @if (count($activities) === 0)
                <div class="empty--data">
                    <img src="{{ asset('/public/assets/admin/svg/illustrations/sorry.svg') }}" alt="public">
                    <h5>
                        {{ translate('no_data_found') }}
                    </h5>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('script_2')
    <script src="{{ asset('public/assets/admin') }}/vendor/chart.js/dist/Chart.min.js"></script>
    <script src="{{ asset('public/assets/admin') }}/vendor/chartjs-chart-matrix/dist/chartjs-chart-matrix.min.js"></script>
    <script src="{{ asset('public/assets/admin') }}/js/hs.chartjs-matrix.js"></script>

    <script>
        $(document).on('ready', function() {
            $('.js-data-example-ajax').select2({
                ajax: {
                    url: '{{ route('admin.users.customer.select-list') }}',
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
