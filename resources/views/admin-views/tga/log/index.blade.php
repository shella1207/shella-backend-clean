@extends('layouts.admin.app')
@section('title', 'TGA Requests Log')

@section('content')
<div class="container mt-5">
    <h1 class="mb-4">{{translate('messages.tga_log')}}</h1>

    <div class="card shadow-sm">
        <div class="card-body">

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.tga.log') }}" class="mb-4">
                <div class="form-row">
                    <div class="form-group col-md-2">
                        <label for="mode">{{translate('messages.mode')}}</label>
                        <input type="text" class="form-control" id="mode" name="mode" value="{{ request('mode') }}" placeholder="Enter mode">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="model">{{translate('messages.model')}}</label>
                        <input type="text" class="form-control" id="model" name="model" value="{{ request('model') }}" placeholder="Enter model">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="model_id">{{translate('messages.model_id')}}</label>
                        <input type="text" class="form-control" id="model_id" name="model_id" value="{{ request('model_id') }}" placeholder="Enter model ID">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="label">{{translate('messages.label')}}</label>
                        <input type="text" class="form-control" id="label" name="label" value="{{ request('label') }}" placeholder="Enter label">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-2">
                        <label for="error_code">{{translate('messages.error_code')}}</label>
                        <input type="text" class="form-control" id="error_code" name="error_code" value="{{ request('error_code') }}" placeholder="Enter error code">
                    </div>
                    <div class="form-group col-md-2">
                        <label for="success">{{translate('messages.success')}}</label>
                        <select class="form-control" id="success" name="success">
                            <option value="">All</option>
                            <option value="1" {{ request('success') === '1' ? 'selected' : '' }}>{{translate('messages.success')}}</option>
                            <option value="0" {{ request('success') === '0' ? 'selected' : '' }}>{{translate('messages.failed')}}</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="created_range">{{translate('messages.date_range')}}</label>
                        <input type="text" name="created_range" id="created_range" class="form-control" value="{{ request('created_range') }}" autocomplete="off">
                    </div>
                </div>
                <div class="form-row justify-content-end">
                    <div class="form-group d-flex">
                        <button type="submit" class="btn btn-primary mr-2">{{translate('messages.filter')}}</button>
                        <a href="{{ route('admin.tga.log') }}" class="btn btn-secondary">{{translate('messages.reset')}}</a>
                    </div>
                </div>
            </form>


            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>{{translate('messages.mode')}}</th>
                            <th>{{translate('messages.model')}}</th>
                            <th>{{translate('messages.model_id')}}</th>
                            <th>{{translate('messages.label')}}</th>
                            <th>{{translate('messages.success')}}</th>
                            <th>{{translate('messages.error_code')}}</th>
                            <th>{{translate('messages.error_message')}}</th>
                            <th class="text-center">{{translate('messages.payload')}}</th>
                            <th class="text-center">{{translate('messages.response')}}</th>
                            <th class="text-center">{{translate('messages.date')}}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log->id }}</td>
                            <td>{{ $log->mode }}</td>
                            <td>{{ $log->model }}</td>
                            <td>{{ $log->model_id }}</td>
                            <td>{{ $log->label }}</td>
                            <td>
                                @if($log->success)
                                    <span class="badge bg-success text-white">{{translate('messages.success')}}</span>
                                @else
                                    <span class="badge bg-danger text-white">{{translate('messages.failed')}}</span>
                                @endif
                            </td>
                            <td>{{ $log->error_code ?? '-' }}</td>
                            <td style="max-width: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
                            word-wrap: break-word; white-space: normal;">{{ $log->error_message ?? '-' }}</td>
                            <td class="text-center">
                                <a href="#" data-toggle="modal" data-target="#payloadModal{{ $log->id }}">
                                    <i class="tio-document-text-outlined"></i>
                                </a>
                            </td>
                            <td class="text-center">
                                <a href="#" data-toggle="modal" data-target="#responseModal{{ $log->id }}">
                                    <i class="tio-document-text-outlined"></i>
                                </a>
                            </td>
                            <td class="text-center">{{$log->created_at}}</td>
                        </tr>

                        <!-- Payload Modal -->
                        <div class="modal fade" id="payloadModal{{ $log->id }}" tabindex="-1" role="dialog" aria-labelledby="payloadModalLabel{{ $log->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">{{translate('messages.payload')}}</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <pre>{{ json_encode($log->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Response Modal -->
                        <div class="modal fade" id="responseModal{{ $log->id }}" tabindex="-1" role="dialog" aria-labelledby="responseModalLabel{{ $log->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">{{translate('messages.response')}}</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <pre>{{ json_encode($log->response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @endforeach
                    </tbody>
                </table>

                <!-- Pagination -->
                <div class="d-flex justify-content-center">
                    {{ $logs->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('script_2')
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

<script>
$(function() {
    $('#created_range').daterangepicker({
        autoUpdateInput: false,
        locale: {
            cancelLabel: 'Clear',
            format: 'YYYY-MM-DD'
        }
    });

    $('#created_range').on('apply.daterangepicker', function(ev, picker) {
        $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
    });

    $('#created_range').on('cancel.daterangepicker', function(ev, picker) {
        $(this).val('');
    });

    // If request has created_range, set it manually (for page reloads)
    @if(request('created_range'))
        $('#created_range').val('{{ request('created_range') }}');
    @endif
});

</script>
@endpush
