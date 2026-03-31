@extends('layouts.admin.app')

@section('title', translate('messages.new_joining_requests'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title"><i class="tio-filter-list"></i> {{ translate('messages.new_joining_requests') }}
            </h1>
            <div class="page-header-select-wrapper">

                @if (!isset(auth('admin')->user()->zone_id))
                    <div class="select-item">
                        <select name="zone_id" class="form-control js-select2-custom set-filter"
                            data-url="{{ url()->full() }}" data-filter="zone_id">
                            <option value="" {{ !request('zone_id') ? 'selected' : '' }}>
                                {{ translate('messages.All_Zones') }}</option>
                            @foreach (\App\Models\Zone::orderBy('name')->get() as $z)
                                <option value="{{ $z['id'] }}"
                                    {{ isset($zone) && $zone->id == $z['id'] ? 'selected' : '' }}>
                                    {{ $z['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="js-nav-scroller hs-nav-scroller-horizontal mt-2">
                        <!-- Nav -->
                        <ul class="nav nav-tabs mb-3 border-0 nav--tabs">
                            <li class="nav-item">
                                <a class="nav-link active" href="{{ route('admin.investors.pending-requests') }}"
                                    aria-disabled="true">{{ translate('messages.pending_investor') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('admin.investors.deny-requests') }}"
                                    aria-disabled="true">{{ translate('messages.denied_investor') }}</a>
                            </li>
                        </ul>
                        <!-- End Nav -->
                    </div>
                </div>
            </div>
        </div>
        <!-- End Page Header -->

        <!-- Card -->
        <div class="card">
            <!-- Header -->
            <div class="card-header py-2">
                <div class="search--button-wrapper">
                    <h5 class="card-title">{{ translate('messages.investor_list') }} <span
                            class="badge badge-soft-dark ml-2" id="itemCount"></span></h5>
                    <form action="javascript:" id="search-form" class="search-form">
                        <!-- Search -->
                        @csrf
                        <div class="input-group input--group">
                            <input id="datatableSearch_" type="search" name="search" class="form-control"
                                placeholder="{{ translate('ex_:_Search_Store_Name') }}"
                                value="{{ isset($search_by) ? $search_by : '' }}"
                                aria-label="{{ translate('messages.search') }}" required>
                            <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                        </div>
                    </form>
                    <!-- End Search -->
                </div>
            </div>
            <!-- End Header -->
            <!-- Table -->
            <div class="table-responsive datatable-custom">
                <table id="columnSearchDatatable"
                    class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table"
                    data-hs-datatables-options='{
                            "order": [],
                            "orderCellsTop": true,
                            "paging":false
                        }'>
                    <thead class="thead-light">
                        <tr>
                            <th class="border-0">{{ translate('sl') }}</th>
                            <th class="border-0">{{ translate('messages.investor_information') }}</th>
                            <th class="border-0">{{ translate('messages.contact_information') }}</th>
                            <th class="border-0">{{ translate('messages.national_id') }}</th>

                            <th class="border-0">{{ translate('messages.birth_date') }}</th>
                            <th class="border-0">{{ translate('messages.region') }}</th>
                            <th class="border-0">{{ translate('messages.national_address_email') }}</th>
                            <th class="border-0">{{ translate('messages.bank_name') }}</th>
                            <th class="border-0">{{ translate('messages.iban') }}</th>
                            <th class="border-0">{{ translate('messages.amount') }}</th>

                            <th class="border-0">{{ translate('messages.action') }}</th>
                        </tr>
                    </thead>

                    <tbody id="set-rows">
                        @foreach ($investors as $key => $investor)
                            <tr>
                                <td>{{ $key + $investors->firstItem() }}</td>
                                <td>
                                    <div class="info">
                                        <div title="{{ $investor->first_name }}" class="font-light">
                                            {{ translate('messages.name') }} :
                                            {{ $investor->first_name }}
                                            {{ $investor->father_name }}
                                            {{ $investor->grandfather_name }}
                                            {{ $investor->last_name }}
                                        </div>

                                    </div>
                                </td>
                                <td>
                                    <span title="{{ $investor?->email }}" class="d-block font-size-sm text-body">
                                        {{ Str::limit($investor->email, 20, '...') }}
                                    </span>
                                    <div>
                                        <a href="tel:{{ $investor['phone'] }}">
                                            {{ $investor['phone'] }}
                                        </a>
                                    </div>
                                </td>
                                <td>{{ $investor->national_id }}</td>

                                <td>{{ $investor->birth_date }}</td>
                                <td>{{ $investor->region }}</td>
                                <td>{{ $investor->national_address_email }}</td>
                                <td>{{ $investor->bank_name }}</td>
                                <td>{{ $investor->iban }}</td>
                                <td>{{ $investor->amount }}</td>

                                <td>
                                    <div class="btn--container">
                                        @if ($investor->status == 0)
                                            <a class="btn action-btn btn--primary btn-outline-primary float-right mr-2 request_alert"
                                                data-toggle="tooltip" data-placement="top"
                                                data-original-title="{{ translate('messages.approve') }}"
                                                data-url="{{ route('admin.investors.application', [$investor['id'], 1]) }}"
                                                data-message="{{ translate('messages.you_want_to_approve_this_application') }}"
                                                href="javascript:"><i class="tio-done font-weight-bold"></i></a>
                                        @endif
                                        @if (!isset($investor->status))
                                            <a class="btn action-btn btn--danger btn-outline-danger float-right request_alert"
                                                data-toggle="tooltip" data-placement="top"
                                                data-original-title="{{ translate('messages.deny') }}"
                                                data-url="{{ route('admin.investors.application', [$investor['id'], 0]) }}"
                                                data-message="{{ translate('messages.you_want_to_deny_this_application') }}"
                                                href="javascript:"><i class="tio-clear font-weight-bold"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>


            </div>

        </div>
        <!-- End Card -->
    </div>

@endsection

@push('script_2')
    <script>
        "use strict";
        $('.status_change_alert').on('click', function(event) {
            let url = $(this).data('url');
            let message = $(this).data('message');
            status_change_alert(url, message, event)
        })

        function status_change_alert(url, message, e) {
            e.preventDefault();
            Swal.fire({
                title: '{{ translate('Are you sure?') }}',
                text: message,
                type: 'warning',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: '#FC6A57',
                cancelButtonText: '{{ translate('messages.no') }}',
                confirmButtonText: '{{ translate('messages.yes') }}',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    location.href = url;
                }
            })
        }
        $(document).on('ready', function() {
            // INITIALIZATION OF DATATABLES
            // =======================================================
            let datatable = $.HSCore.components.HSDatatables.init($('#columnSearchDatatable'));

            $('#column1_search').on('keyup', function() {
                datatable
                    .columns(1)
                    .search(this.value)
                    .draw();
            });

            $('#column2_search').on('keyup', function() {
                datatable
                    .columns(2)
                    .search(this.value)
                    .draw();
            });

            $('#column3_search').on('keyup', function() {
                datatable
                    .columns(3)
                    .search(this.value)
                    .draw();
            });

            $('#column4_search').on('keyup', function() {
                datatable
                    .columns(4)
                    .search(this.value)
                    .draw();
            });


            // INITIALIZATION OF SELECT2
            // =======================================================
            $('.js-select2-custom').each(function() {
                let select2 = $.HSCore.components.HSSelect2.init($(this));
            });
        });

        $('.request_alert').on('click', function(event) {
            let url = $(this).data('url');
            let message = $(this).data('message');
            request_alert(url, message)
        })

        function request_alert(url, message) {
            Swal.fire({
                title: '{{ translate('messages.are_you_sure') }}',
                text: message,
                type: 'warning',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: '#FC6A57',
                cancelButtonText: '{{ translate('messages.no') }}',
                confirmButtonText: '{{ translate('messages.yes') }}',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    location.href = url;
                }
            })
        }

        $('#search-form').on('submit', function() {
            let formData = new FormData(this);
            set_filter('{!! url()->full() !!}', formData.get('search'), 'search_by')
        });
    </script>
@endpush
