@extends('layouts.admin.app')
@section('title' , 'Tax Classes')

@section('content')
<div class="container">
    <div class="content container-fluid">
        <div class="page-header">
            <h1 class="page-header-title">
                {{translate('messages.tax_classes')}}
            </h1>
        </div>
        <a href="{{ route(name: 'admin.tax-class.create') }}" class="btn btn-primary mb-3">{{translate('messages.add_new')}}</a>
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
                            <th class="border-0 text-center">{{translate('messages.tax')}}</th>
                            <th class="border-0 text-center">{{translate('messages.tax_cal')}}</th>
                            <th class="border-0">{{translate('messages.store')}}</th>
                            <th class="border-0 text-center">{{translate('messages.actions')}}</th>
                        </tr>
                    </thead>
                    <tbody class="table-div">
                        @foreach($taxClasses as $taxClass)
                        <tr>
                            <td class="border-0 text-center">{{ $taxClass->id }}</td>
                            <td class="border-0 text-center">{{ $taxClass->name }}</td>
                            <td class="border-0 text-center">{{ $taxClass->tax }}%</td>
                            <td class="border-0 text-center">
                                <span class="badge badge-success">
                                    @if ($taxClass->tax_cal == 'on_total_price')
                                        {{translate('messages.on_total_price')}}
                                    @elseif ($taxClass->tax_cal == 'on_p_margin')
                                        {{translate('messages.on_p_margin')}}
                                    @elseif ($taxClass->tax_cal == 'default')
                                        {{translate('messages.default')}}
                                    @else
                                        {{translate('messages.on_both')}}
                                    @endif
                                </span>
                            </td>
                            <td class="border-0">{{ $taxClass->store->name ?? 'N/A' }}
                                @if ($taxClass->tax_cal == 'default')
                                    <span class="badge badge-success ml-2">
                                        @if ($taxClass->store->tax_cal == 'on_total_price')
                                            {{translate('messages.on_total_price')}}
                                        @elseif ($taxClass->store->tax_cal == 'on_p_margin')
                                            {{translate('messages.on_p_margin')}}
                                        @else
                                            {{translate('messages.on_both')}}
                                        @endif
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="btn--container justify-content-center">
                                    <a class="btn action-btn btn--primary btn-outline-primary"
                                        href="{{route('admin.tax-class.edit',[$taxClass['id']])}}" title="Edit"><i class="tio-edit"></i>
                                    </a>
                                    <a class="btn action-btn btn--danger btn-outline-danger form-alert" href="javascript:"
                                    data-id="tax-class-{{$taxClass['id']}}" data-message="Do you really want to DELETE this profit class!" title="Delete"><i class="tio-delete-outlined"></i>
                                    </a>
                                    <form action="{{route('admin.tax-class.delete',[$taxClass['id']])}}" method="post" id="tax-class-{{$taxClass['id']}}">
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
