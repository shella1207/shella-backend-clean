@php use App\CentralLogics\Helpers; @endphp
@extends('layouts.admin.app')

@section('title', translate('messages.RegistrationActivity'))

@section('content')
    @php
        $from = session('from_date');
        $to = session('to_date');
    @endphp
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title mr-3">
                <span class="page-header-icon">
                    <img src="{{ asset('/public/assets/admin/img/icons/registration.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('messages.RegistrationActivity') }}
                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">
                    <span>{{ translate('messages.filter_options') }}</span>
                </h4>

                <form action="{{ route('admin.registration-activities.filter') }}" method="post">
                    @csrf
                    <div class="row justify-content-end align-items-end g-3">
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize" for="status">{{ translate('messages.status') }}</label>
                            @php
                                $status_filter = request()->get('status');
                            @endphp
                            <select name="status" id="status" class="form-control js-select2-custom"
                                title="{{ translate('messages.select_status') }}">
                                <option value="all">{{ translate('messages.All') }}</option>
                                <option value="started" {{ isset($status_filter) && $status_filter == 'started' ? 'selected' : '' }}>
                                    {{ translate('Started') }}
                                </option>
                                <option value="in_progress" {{ isset($status_filter) && $status_filter == 'in_progress' ? 'selected' : '' }}>
                                    {{ translate('In Progress') }}
                                </option>
                                <option value="abandoned" {{ isset($status_filter) && $status_filter == 'abandoned' ? 'selected' : '' }}>
                                    {{ translate('Abandoned') }}
                                </option>
                                <option value="success" {{ isset($status_filter) && $status_filter == 'success' ? 'selected' : '' }}>
                                    {{ translate('Success') }}
                                </option>
                            </select>
                        </div>
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize" for="type">{{ translate('messages.type') }}</label>
                            @php
                                $type_filter = request()->get('type');
                            @endphp
                            <select name="type" id="type" class="form-control js-select2-custom"
                                title="{{ translate('messages.select_type') }}">
                                <option value="all">{{ translate('messages.All') }}</option>
                                <option value="qidha" {{ isset($type_filter) && $type_filter == 'qidha' ? 'selected' : '' }}>
                                    خدمة قيدها
                                </option>
                                <option value="investor" {{ isset($type_filter) && $type_filter == 'investor' ? 'selected' : '' }}>
                                    المستثمرين
                                </option>
                                <option value="investor" {{ isset($type_filter) && $type_filter == 'portal_logistice' ? 'selected' : '' }}>
                                    بوابة التسهيل
                                </option>
                            </select>
                        </div>
                        <div class="col-lg-4">
                            <label class="text-dark text-capitalize" for="filter">{{ translate('messages.duration') }}</label>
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
        <div class="card mt-3">
            <!-- Header -->
            <div class="card-header flex-wrap gap-3 border-0">
                <div class="search--button-wrapper">
                    <h5 class="card-title">
                        <span class="card-header-icon">
                            <i class="tio-user-outlined"></i>
                        </span>
                        {{ translate('Registration Activities') }} &nbsp;
                        <span class="badge badge-soft-secondary"> {{ $activities->total() }}</span>
                    </h5>

                    <div class="min--260">
                        <form action="{{ route('admin.registration-activities.index') }}" method="get"
                            class="search-form theme-style">
                            <div class="input-group input--group">
                                <input type="search" name="search" class="form-control"
                                    placeholder="{{ translate('ex_: search_by_session_id') }}"
                                    aria-label="{{ translate('messages.search') }}" value="{{ request()?->search }}">
                                <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                            </div>
                        </form>
                    </div>
                    @if (request()->get('search'))
                        <button type="reset" class="btn btn--primary ml-2 location-reload-to-base"
                            data-url="{{ url()->full() }}">{{ translate('messages.reset') }}</button>
                    @endif
                </div>
                <!-- Unfold -->
                <div class="hs-unfold">
                    <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle min-height-40" href="javascript:;"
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
                            href="{{ route('admin.registration-activities.export', ['type' => 'excel', request()->getQueryString()]) }}">
                            <img class="avatar avatar-xss avatar-4by3 mr-2"
                                src="{{ asset('public/assets/admin') }}/svg/components/excel.svg"
                                alt="Image Description">
                            {{ translate('messages.excel') }}
                        </a>
                        <a id="export-csv" class="dropdown-item"
                            href="{{ route('admin.registration-activities.export', ['type' => 'csv', request()->getQueryString()]) }}">
                            <img class="avatar avatar-xss avatar-4by3 mr-2"
                                src="{{ asset('public/assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                alt="Image Description">
                            .{{ translate('messages.csv') }}
                        </a>
                    </div>
                </div>
                <!-- End Unfold -->
            </div>
            <!-- End Header -->

            <!-- Body -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="datatable" class="table table-thead-bordered table-align-middle card-table table-nowrap">
                        <thead class="thead-light">
                            <tr>
                                <th class="border-0">{{ translate('sl') }}</th>
                                <th class="border-0">{{ translate('Session ID') }}</th>
                                <th class="border-0">{{ translate('User') }}</th>
                                <th class="border-0">{{ translate('Status') }}</th>
                                <th class="border-0">{{ translate('Type') }}</th>
                                <th class="border-0">{{ translate('Exit Type') }}</th>
                                <th class="border-0">{{ translate('Started At') }}</th>
                                <th class="border-0">{{ translate('Last Activity') }}</th>
                                <th class="border-0">{{ translate('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activities as $k => $activity)
                                <tr scope="row">
                                    <td>{{ $k + $activities->firstItem() }}</td>
                                    <td>{{ $activity->session_id }}</td>
                                    <td>
                                        @if($activity->user_id && $activity->user)
                                            <a class="text-dark"
                                                href="{{ route('admin.users.customer.view', ['user_id' => $activity->user_id]) }}">
                                                {{ $activity->user->f_name }} {{ $activity->user->l_name }}
                                                <div> {{ $activity->user->phone }}</div>
                                            </a>
                                        @else
                                            {{ translate('Guest') }}
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-soft-{{ 
                                            $activity->status == 'success' ? 'success' : 
                                            ($activity->status == 'in_progress' ? 'info' : 
                                            ($activity->status == 'abandoned' ? 'danger' : 'primary')) 
                                        }}">
                                            {{ translate(ucfirst(str_replace('_', ' ', $activity->status))) }}

                                        </span>
                                    </td>
                                    <td>{{ translate(ucfirst($activity->type)) }}</td>
                                    <td>{{ $activity->exit_type ? translate(ucfirst(str_replace('_', ' ', $activity->exit_type))) : '-' }}</td>
                                    <td>
                                        <span class="d-block">{{ Helpers::date_format($activity->created_at) }}</span>
                                        <span class="d-block">{{ Helpers::time_format($activity->created_at) }}</span>
                                    </td>
                                    <td>
                                        <span class="d-block">{{ Helpers::date_format($activity->updated_at) }}</span>
                                        <span class="d-block">{{ Helpers::time_format($activity->updated_at) }}</span>
                                    </td>
                                    <td>
                                        <a class="btn btn-sm btn--primary btn-outline-primary action-btn"
                                            href="{{ route('admin.registration-activities.show', $activity->id) }}">
                                            <i class="tio-invisible"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- End Body -->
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
        <!-- End Card -->
    </div>
@endsection

@push('script')
    <!-- Apex Charts -->
    <script src="{{ asset('/public/assets/admin/js/apex-charts/apexcharts.js') }}"></script>
    <!-- Apex Charts -->
@endpush

@push('script_2')
    <script src="{{ asset('public/assets/admin') }}/vendor/chart.js/dist/Chart.min.js"></script>
    <script src="{{ asset('public/assets/admin') }}/vendor/chartjs-chart-matrix/dist/chartjs-chart-matrix.min.js"></script>
    <script src="{{ asset('public/assets/admin') }}/js/hs.chartjs-matrix.js"></script>

    <script>
        $(document).on('ready', function() {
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