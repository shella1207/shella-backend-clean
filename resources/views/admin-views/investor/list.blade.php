@extends('layouts.admin.app')

@section('title', translate('Investor List'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title"><i class="tio-filter-list"></i> {{ translate('messages.investors') }} <span
                    class="badge badge-soft-dark ml-2" id="itemCount">{{ $investors->total() }}</span></h1>
            <div class="page-header-select-wrapper">
                <a href="{{ route('admin.investors.create') }}" class="btn btn--primary">
                    <i class="tio-add"></i> {{ translate('messages.add_new_investor') }}
                </a>
            </div>
        </div>
        <!-- End Page Header -->

        <!-- Investor Card Wrapper -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-sm-6">
                <div class="investor-card card--bg-1">
                    @php($total_investors = \App\Models\Investor::count())
                    <h4 class="title">{{ $total_investors }}</h4>
                    <span class="subtitle">{{ translate('messages.total_investors') }}</span>
                    {{-- <img class="investor-icon" src="{{asset('/public/assets/admin/img/total-store.png')}}" alt="investor"> --}}
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="investor-card card--bg-2">
                    @php($active_investors = \App\Models\Investor::where(['status' => 1])->count())
                    <h4 class="title">{{ $active_investors }}</h4>
                    <span class="subtitle">{{ translate('messages.active_investors') }}</span>
                    {{-- <img class="investor-icon" src="{{asset('/public/assets/admin/img/active-store.png')}}" alt="investor"> --}}
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="investor-card card--bg-3">
                    @php($inactive_investors = \App\Models\Investor::where(['status' => 0])->count())
                    <h4 class="title">{{ $inactive_investors }}</h4>
                    <span class="subtitle">{{ translate('messages.inactive_investors') }}</span>
                    {{-- / <img class="investor-icon" src="{{asset('/public/assets/admin/img/close-store.png')}}" alt="investor"> --}}
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="investor-card card--bg-4">
                    @php($data = \App\Models\Investor::where('created_at', '>=', now()->subDays(30)->toDateTimeString())->count())
                    <h4 class="title">{{ $data }}</h4>
                    <span class="subtitle">{{ translate('messages.newly_joined_investors') }}</span>
                    {{-- <img class="investor-icon" src="{{asset('/public/assets/admin/img/add-store.png')}}" alt="investor"> --}}
                </div>
            </div>
        </div>
        <!-- End Investor Card Wrapper -->

        <!-- Card -->
        <div class="card">
            <!-- Header -->
            <div class="card-header py-2">
                <div class="search--button-wrapper">
                    <h5 class="card-title">{{ translate('messages.investors_list') }}</h5>

                    <form class="search-form">
                        <!-- Search -->
                        <div class="input-group input--group">
                            <input id="datatableSearch_" type="search" value="{{ request()?->search ?? null }}"
                                name="search" class="form-control"
                                placeholder="{{ translate('ex_:_Search_Investor_Name') }}"
                                aria-label="{{ translate('messages.search') }}">
                            <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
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
                            <a id="export-excel" class="dropdown-item">
                                {{-- href="{{route('admin.investor.export', ['type'=>'excel',request()->getQueryString()])}} --}}
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ asset('public/assets/admin') }}/svg/components/excel.svg"
                                    alt="Image Description">
                                {{ translate('messages.excel') }}
                            </a>
                            <a id="export-csv" class="dropdown-item">
                                {{-- href="{{route('admin.investor.export', ['type'=>'csv',request()->getQueryString()])}}" --}}
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ asset('public/assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                    alt="Image Description">
                                .{{ translate('messages.csv') }}
                            </a>
                        </div>
                    </div>
                    <!-- End Unfold -->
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
                            <th class="border-0">{{ translate('messages.status') }}</th>
                            <th class="border-0">{{ translate('messages.is_completed') }}</th>
                            <th class="text-center border-0">{{ translate('messages.action') }}</th>
                        </tr>
                    </thead>

                    <tbody id="set-rows">
                        @foreach ($investors as $key => $investor)
                            <tr>
                                <td>{{ $key + $investors->firstItem() }}</td>
                                <td>
                                    <div>
                                        <a class="table-rest-info" alt="view investor">
                                            {{-- href="{{route('admin.investor.view', $investor->id)}}" --}}

                                            <div class="info">
                                                <div title="{{ $investor->first_name }}" class="font-light">
                                                    {{ translate('messages.name') }} :
                                                    {{ $investor->first_name }}
                                                    {{ $investor->father_name }}
                                                    {{ $investor->grandfather_name }}
                                                    {{ $investor->last_name}}
                                                </div>
                                                
                                            </div>
                                        </a>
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
                                <td>
                                    <div title="{{ $investor->national_id }}" class="font-light">
                                        {{$investor->national_id }}
                                        
                                    </div>
                                </td>

                                <td>
                                    <label class="toggle-switch toggle-switch-sm" for="statusCheckbox{{ $investor->id }}">
                                        <input type="checkbox"
                                            data-url="{{ route('admin.investors.application', [$investor->id, $investor->status ? 0 : 1]) }}"
                                            data-message="{{ translate('messages.you_want_to_change_this_investor_status') }}"
                                            class="toggle-switch-input status_change_alert"
                                            id="statusCheckbox{{ $investor->id }}" {{ $investor->status ? 'checked' : '' }}>
                                        {{-- data-url="{{route('admin.investor.status',[$investor->id,$investor->status?0:1])}}"
                                    {{route('admin.investors.application',[$investor['id'],1])}} --}}
                                        <span class="toggle-switch-label">
                                            <span class="toggle-switch-indicator"></span>
                                        </span>
                                    </label>
                                </td>

                                <td>
                                    <div title="{{ $investor->is_completed }}" class="font-light">
                                        {{$investor->is_completed == 0 ? "غير مكتمل" : "مكتمل" }}
                                        
                                    </div>
                                </td>

                                <td>
                                    <div class="btn--container justify-content-center">
                                        <a href="{{ route('admin.investors.view', $investor->id) }}"
                                            class="btn action-btn btn--warning btn-outline-warning" {{-- href="{{route('admin.investor.view', $investor->id)}}" --}}
                                            title="{{ translate('messages.view') }}"><i class="tio-visible-outlined"></i>
                                        </a>

                                        <a class="btn action-btn btn--danger btn-outline-danger form-alert"
                                            href="javascript:" data-id="investor-{{ $investor['id'] }}"
                                            data-message="{{ translate('You want to remove this investor') }}"
                                            title="{{ translate('messages.delete_investor') }}"><i
                                                class="tio-delete-outlined"></i>
                                        </a>
                                        <form action="{{ route('admin.investors.delete', [$investor['id']]) }}"
                                            method="post" id="investor-{{ $investor['id'] }}">
                                            @csrf @method('delete')
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <!-- End Table -->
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
    </script>
@endpush
