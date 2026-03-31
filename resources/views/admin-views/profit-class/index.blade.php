@extends('layouts.admin.app')
@section('title', 'Profit Classes')

@section('content')
<div class="container">
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                {{translate('messages.p_margin_classes')}}
            </h1>
        </div>
        <a href="{{ route('admin.profit-class.create') }}" class="btn btn-primary mb-3">{{translate('messages.add_new')}}</a>
        <div class="card mt-3">
            <div class="card-header py-2 border-0">

            </div>
            <div class="card-body p-0">
                <div class="table-responsive datatable-custom">
                    <table id="columnSearchDatatable"
                    class="table table-borderless table-thead-bordered table-align-middle"
                    data-hs-datatable-options = '{
                    "isResponsive": false,
                    "isShowPaging": false,
                    "paging": false,
                    }'>
                        <thead class="thead-light">
                            <tr>
                                <th class="border-0 text-center">ID</th>
                                <th class="border-0 text-center">{{translate('messages.name_reference')}}</th>
                                <th class="border-0 text-center">{{translate('messages.p_margin')}}</th>
                                <th class="border-0 text-center">{{translate('messages.category')}}</th>
                                <th class="border-0 text-center">{{translate('messages.actions')}}</th>
                            </tr>
                        </thead>
                        <tbody class="table-div">
                            @foreach($profitClasses as $profitClass)
                            <tr>
                                <td class="border-0 text-center">{{ $profitClass->id }}</td>
                                <td class="border-0 text-center">{{ $profitClass->name }}</td>
                                <td class="border-0 text-center">{{ $profitClass->p_margin }}%</td>
                                <td class="border-0 text-center">
                                    {{ $profitClass->categories->pluck('name')->implode(', ') }}
                                </td>
                                <td class="border-0">
                                    <div class="btn--container justify-content-center">
                                        <a class="btn action-btn btn--primary btn-outline-primary"
                                            href="{{route('admin.profit-class.edit',[$profitClass->id])}}" title="Edit"><i class="tio-edit"></i>
                                        </a>
                                        <a class="btn action-btn btn--danger btn-outline-danger form-alert" href="javascript:"
                                        data-id="profit-class-{{$profitClass->id}}" data-message="Do you really want to DELETE this profit class!" title="Delete"><i class="tio-delete-outlined"></i>
                                        </a>
                                        <form action="{{route('admin.profit-class.delete',[$profitClass->id])}}" method="post" id="profit-class-{{$profitClass->id}}">
                                            @csrf @method('delete')
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
