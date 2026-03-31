@extends('layouts.admin.app')

@section('title', translate('Worker Details'))

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <h1 class="page-header-title"><i class="tio-user"></i> {{ translate('messages.worker_details') }}</h1>
    </div>

    <div class="card">
        <div class="card-body">
            <h4>{{ translate('messages.name') }}: {{ $worker->first_name }} {{ $worker->last_name }}</h4>
            <p>{{ translate('messages.email') }}: {{ $worker->email }}</p>
            <p>{{ translate('messages.status') }}:
                <span class="badge {{ $worker->status ? 'badge-success' : 'badge-danger' }}">
                    {{ $worker->status ? translate('messages.active') : translate('messages.inactive') }}
                </span>
            </p>
            <p>{{ translate('messages.driver_type') }}: {{ $worker->driver_type }}</p>
            <p>{{ translate('messages.area') }}: {{ $worker->area }}</p>
            <p>{{ translate('messages.vehicle_type') }}: {{ $worker->vehicle_type }}</p>
            <p>{{ translate('messages.id_type') }}: {{ $worker->id_type }}</p>
            <p>{{ translate('messages.id_number') }}: {{ $worker->id_number }}</p>
            <p>{{ translate('messages.id_image') }}:</p>
            @if($worker->id_image)
                <img src="{{ asset('storage/' . $worker->id_image) }}" alt="ID Image" class="img-fluid" style="max-width: 300px;">
            @else
                <p>{{ translate('messages.no_image_available') }}</p>
            @endif
        </div>
    </div>
</div>
@endsection
