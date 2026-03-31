@extends('layouts.admin.app')

@section('title', translate('Investor Details'))

@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <h1 class="page-header-title"><i class="tio-user"></i> {{ translate('messages.investor_details') }}</h1>
    </div>

    <div class="card">
        <div class="card-body">
            <h4>{{ translate('messages.name') }}: {{ $investor->first_name }} {{ $investor->father_name }} {{ $investor->grandfather_name }} {{ $investor->last_name }}</h4>
            <p>{{ translate('messages.email') }}: {{ $investor->email }}</p>
            <p>{{ translate('messages.phone') }}: <a href="tel:{{ $investor->phone }}">{{ $investor->phone }}</a></p>
            <p>{{ translate('messages.birth_date') }}: {{ $investor->birth_date }}</p>
            <p>{{ translate('messages.national_id') }}: {{ $investor->national_id }}</p>
            <p>{{ translate('messages.national_address_email') }}: {{ $investor->national_address_email }}</p>
            <p>{{ translate('messages.region') }}: {{ $investor->region }}</p>
            <p>{{ translate('messages.bank_name') }}: {{ $investor->bank_name }}</p>
            <p>{{ translate('messages.iban') }}: {{ $investor->iban }}</p>

            <p>{{ translate('messages.status') }}:
                <span class="badge {{ $investor->status ? 'badge-success' : 'badge-danger' }}">
                    {{ $investor->status ? translate('messages.active') : translate('messages.inactive') }}
                </span>
            </p>
           
            <p>{{ translate('messages.amount') }}: {{ $investor->amount }}</p>

        </div>
    </div>
</div>
@endsection
