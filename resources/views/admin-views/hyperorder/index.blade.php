@extends('layouts.admin.app')

@section('title','Hyper Orders')

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <div class="row align-items-center">
                <h1 class="page-header-title text-capitalize m-0">
                    <span class="page-header-icon">
                        <img src="{{asset('public/assets/admin/img/order.png')}}" class="w--26" alt="">
                    </span>
                    <span>
                        {{translate('messages.hyper_orders')}}
                    </span>
                    <span class="badge badge-soft-dark ml-2">{{count($hyperOrders)}}</span>

                </h1>
            </div>
        </div>
        <div class="card">
            <div class="card-header py-1 border-0">
            </div>
            <div class="table-responsive datatable-custom">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>{{translate('messages.order_id')}}</th>
                            <th>{{translate('messages.stores_total')}}</th>
                            <th>{{translate('messages.original_total')}}</th>
                            <th>{{translate('messages.hyper_total')}}</th>
                            <th>{{translate('messages.actions')}}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hyperOrders as $order)
                            <tr>
                                <td>{{ $order->id }}</td>
                                <td>{{ $order->order_id }}</td>
                                <td>
                                    @if (isset($order->store_totals['carrefour']))
                                        <div>{{translate('messages.carrefour')}}: {!! App\CentralLogics\Helpers::format_currency($order->store_totals['carrefour'], true)  !!}</div>
                                    @endif
                                    @if (isset($order->store_totals['panda']))
                                        <div>{{translate('messages.panda')}}: {!! App\CentralLogics\Helpers::format_currency($order->store_totals['panda'], true)  !!}</div>
                                    @endif
                                </td>
                                <td>{!! App\CentralLogics\Helpers::format_currency($order->total_original, true)  !!}</td>
                                <td>{!! App\CentralLogics\Helpers::format_currency($order->total_hyper, true)  !!}</td>
                                <td>
                                    <a href="{{ route('admin.hyperorder.view', ['id' => $order->id]) }}"><i class="tio-visible-outlined"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            </div>
        </div>
    </div>

@endsection
