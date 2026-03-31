@extends('layouts.admin.app')

@section('title', translate('Worker List'))

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title"><i class="tio-filter-list"></i> {{translate('messages.workers')}} <span class="badge badge-soft-dark ml-2" id="itemCount">{{$workers->total()}}</span></h1>
            <div class="page-header-select-wrapper">
            </div>
        </div>
        <!-- End Page Header -->

        <!-- Worker Card Wrapper -->
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-sm-6">
                <div class="worker-card card--bg-1">
                    @php($total_workers = \App\Models\Worker::count())
                    <h4 class="title">{{$total_workers}}</h4>
                    <span class="subtitle">{{translate('messages.total_workers')}}</span>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="worker-card card--bg-2">
                    @php($active_workers = \App\Models\Worker::where(['status'=>1])->count())
                    <h4 class="title">{{$active_workers}}</h4>
                    <span class="subtitle">{{translate('messages.active_workers')}}</span>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="worker-card card--bg-3">
                    @php($inactive_workers = \App\Models\Worker::where(['status'=>0])->count())
                    <h4 class="title">{{$inactive_workers}}</h4>
                    <span class="subtitle">{{translate('messages.inactive_workers')}}</span>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="worker-card card--bg-4">
                    @php($data = \App\Models\Worker::where('created_at', '>=', now()->subDays(30)->toDateTimeString())->count())
                    <h4 class="title">{{$data}}</h4>
                    <span class="subtitle">{{translate('messages.newly_joined_workers')}}</span>
                </div>
            </div>
        </div>
        <!-- End Worker Card Wrapper -->

        <!-- Card -->
        <div class="card">
            <!-- Header -->
            <div class="card-header py-2">
                <div class="search--button-wrapper">
                    <h5 class="card-title">{{translate('messages.workers_list')}}</h5>

                    <form class="search-form">
                        <!-- Search -->
                        <div class="input-group input--group">
                            <input id="datatableSearch_" type="search" value="{{ request()?->search ?? null }}" name="search" class="form-control"
                                    placeholder="{{translate('ex_:_Search_Worker_Name')}}" aria-label="{{translate('messages.search')}}" >
                            <button type="submit" class="btn btn--secondary"><i class="tio-search"></i></button>
                        </div>
                        <!-- End Search -->
                    </form>
                    @if(request()->get('search'))
                    <button type="reset" class="btn btn--primary ml-2 location-reload-to-base" data-url="{{url()->full()}}">{{translate('messages.reset')}}</button>
                    @endif

                    <!-- Unfold -->
                    <div class="hs-unfold mr-2">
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
                            <a id="export-excel" class="dropdown-item" >
                                <img class="avatar avatar-xss avatar-4by3 mr-2"
                                    src="{{ asset('public/assets/admin') }}/svg/components/excel.svg"
                                    alt="Image Description">
                                {{ translate('messages.excel') }}
                            </a>
                            <a id="export-csv" class="dropdown-item" >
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
                        <th class="border-0">{{translate('sl')}}</th>
                        <th class="border-0">{{translate('messages.worker_information')}}</th>
                        <th class="border-0">{{translate('messages.contact_information')}}</th>
                        <th class="border-0">{{translate('messages.status')}}</th>
                        <th class="text-center border-0">{{translate('messages.action')}}</th>
                    </tr>
                    </thead>

                    <tbody id="set-rows">
                    @foreach($workers as $key=>$worker)
                        <tr>
                            <td>{{$key+$workers->firstItem()}}</td>
                            <td>
                                <div>
                                    <a  class="table-rest-info" alt="view worker">
                                        <div class="info">
                                            <div title="{{ $worker->first_name }}" class="font-light">
                                                {{translate('messages.name')}} : {{Str::limit($worker->first_name,20,'...')}}  {{Str::limit($worker->last_name,20,'...')}}
                                            </div>
                                            <div class="font-light">
                                                {{translate('messages.id')}} : {{$worker->id}}
                                            </div>
                                            <div class="font-light">
                                                {{translate('messages.driver_type')}} : {{$worker->driver_type}}
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </td>

                            <td>
                                <span title="{{ $worker?->email }}" class="d-block font-size-sm text-body">
                                    {{Str::limit($worker->email,20,'...')}}
                                </span>
                                <div>
                                    <a href="tel:{{ $worker['phone'] }}">
                                        {{$worker['phone']}}
                                    </a>
                                </div>
                            </td>

                            <td>
                                <label class="toggle-switch toggle-switch-sm" for="statusCheckbox{{$worker->id}}">
                                    <input type="checkbox" data-url="{{route('admin.workers.application',[$worker->id,$worker->status?0:1])}}" data-message="{{translate('messages.you_want_to_change_this_worker_status')}}" class="toggle-switch-input status_change_alert" id="statusCheckbox{{$worker->id}}" {{$worker->status?'checked':''}}>
                                    <span class="toggle-switch-label">
                                        <span class="toggle-switch-indicator"></span>
                                    </span>
                                </label>
                            </td>

                            <td>
                                <div class="btn--container justify-content-center">
                                    <a href="{{route('admin.workers.view', $worker->id)}}" class="btn action-btn btn--warning btn-outline-warning"
                                            title="{{ translate('messages.view') }}"><i
                                                class="tio-visible-outlined"></i>
                                    </a>

                                    <a class="btn action-btn btn--danger btn-outline-danger form-alert" href="javascript:"
                                    data-id="worker-{{$worker['id']}}" data-message="{{translate('You want to remove this worker')}}" title="{{translate('messages.delete_worker')}}"><i class="tio-delete-outlined"></i>
                                    </a>
                                    <form action="{{route('admin.workers.delete',[$worker['id']])}}" method="post" id="worker-{{$worker['id']}}">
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
        $('.status_change_alert').on('click', function (event) {
            let url = $(this).data('url');
            let message = $(this).data('message');
            status_change_alert(url, message, event)
        })

        function status_change_alert(url, message, e) {
            e.preventDefault();
            Swal.fire({
                title: '{{ translate('Are you sure?') }}' ,
                text: message,
                type: 'warning',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: '#FC6A57',
                cancelButtonText: '{{translate('messages.no')}}',
                confirmButtonText: '{{translate('messages.yes')}}',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    location.href=url;
                }
            })
        }
    </script>
@endpush
