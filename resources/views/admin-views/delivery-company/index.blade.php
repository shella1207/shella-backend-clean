@extends('layouts.admin.app')

@section('title', translate('messages.delivery_companies'))

@section('content')
<div class="content container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">{{ translate('messages.delivery_companies') }}</h2>
        <a href="{{ route('admin.delivery-company.create') }}" class="btn btn--primary">{{ translate('messages.add_new_company') }}</a>
    </div>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-borderless mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>{{ translate('messages.name') }}</th>
                            <th>{{ translate('messages.owner') }}</th>
                            <th>{{ translate('messages.address') }}</th>
                            <th>{{ translate('messages.phone') }}</th>
                            <th>{{ translate('messages.email') }}</th>
                            <th class="text-center">{{ translate('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($companies as $company)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $company->name }}</td>
                            <td>{{ $company->owner->f_name.' '.$company->owner->l_name }}</td>
                            <td>{{ $company->address }}</td>
                            <td>{{ $company->phone }}</td>
                            <td>{{ $company->email }}</td>
                            <td>
                                <div class="btn--container justify-content-center">
                                    <a href="{{ route('admin.delivery-company.show', $company->id) }}" class="btn action-btn btn--warning btn-outline-warning" title="View"><i class="tio-visible-outlined"></i></a>
                                    <a href="{{ route('admin.delivery-company.edit', $company->id) }}" class="btn action-btn btn--primary btn-outline-primary" title="Edit"><i class="tio-edit"></i></a>
                                    <form action="{{ route('admin.delivery-company.destroy', $company->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Are you sure?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn action-btn btn--danger btn-outline-danger form-alert" title="Delete"><i class="tio-delete-outlined"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        @if($companies->isEmpty())
                        <tr>
                            <td colspan="7" class="text-center">{{ translate('No delivery companies found.') }}</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
