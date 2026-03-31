@extends('layouts.admin.app')

@section('title', translate('Registration Activity Details'))

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{ asset('public/assets/admin/img/icons/registration.png') }}" class="w--26" alt="">
                </span>
                <span>
                    {{ translate('Registration Activity Details') }}
                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-6">
                        <h4 class="mb-3">{{ translate('Basic Information') }}</h4>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ translate('Session ID') }}:</span>
                                <strong>{{ $activity->session_id }}</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ translate('User') }}:</span>
                                <strong>
                                    @if($activity->user)
                                        <a href="{{ route('admin.users.customer.view', $activity->user_id) }}">
                                            {{ $activity->user->full_name }}
                                        </a>
                                    @else
                                        {{ translate('Guest') }}
                                    @endif
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ translate('Status') }}:</span>
                                <span class="badge badge-soft-{{ 
                                    $activity->status == 'success' ? 'success' : 
                                    ($activity->status == 'in_progress' ? 'info' : 
                                    ($activity->status == 'abandoned' ? 'danger' : 'primary')) 
                                }}">
                                    {{ ucfirst(str_replace('_', ' ', $activity->status)) }}
                                </span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ translate('Type') }}:</span>
                                <strong>{{ ucfirst($activity->type) }}</strong>
                            </li>
                        </ul>
                    </div>

                    <div class="col-lg-6">
                        <h4 class="mb-3">{{ translate('Timestamps') }}</h4>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ translate('Started At') }}:</span>
                                <strong>
                                    {{ $activity->created_at->format('Y-m-d H:i:s') }}
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ translate('Last Activity') }}:</span>
                                <strong>
                                    {{ $activity->updated_at->format('Y-m-d H:i:s') }}
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ translate('Exit Type') }}:</span>
                                <strong>
                                    {{ $activity->exit_type ? ucfirst(str_replace('_', ' ', $activity->exit_type)) : 'N/A' }}
                                </strong>
                            </li>
                        </ul>
                    </div>
                </div>

                <hr class="my-4">

                <h4 class="mb-3">{{ translate('Form Data') }}</h4>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ translate('Field') }}</th>
                                <th>{{ translate('Value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($activity->form_data)
                                @foreach($activity->form_data as $key => $value)
                                    <tr>
                                        <td>{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                        <td>
                                            @if(is_array($value))
                                                {{ implode(', ', $value) }}
                                            @else
                                                {{ $value }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="2" class="text-center">{{ translate('No form data available') }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection