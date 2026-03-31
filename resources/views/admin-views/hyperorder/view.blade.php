@extends('layouts.admin.app')

@section('title','Hyper Orders')

@section('content')
    <div class="content container-fluid">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-sm mb-2 mb-sm-0">
                    <div class="page-header-title">
                        <span class="page-header-icon">
                                <img src="{{ asset('/public/assets/admin/img/shopping-basket.png') }}" class="w--20"
                                 alt="">
                        </span>
                        <span>
                            {{translate('messages.hyper_order_details')}}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header border-0 align-items-start flex-wrap">
                <div>
                    <h1 class="page-header-title d-flex align-items-center">
                        {{translate('messages.hyper_order')}} #{{$hyperOrder->id}}
                        @if ($hyperOrder->status == 'pending')
                            <span class="badge badge-soft-warning ml-3">{{translate('messages.pending')}}</span>
                        @elseif ($hyperOrder->status == 'canceled')
                            <span class="badge badge-soft-danger ml-3">{{translate('messages.cancelled')}}</span>
                        @else
                            <span class="badge badge-soft-info ml-3">{{$hyperOrder->status}}</span>
                        @endif
                    </h1>
                    <span class="mt-2 d-block d-flex align-items-center __gap-5px">
                        <i class="tio-date-range"></i>
                        {{ date('d M Y ' . config('timeformat'), strtotime($hyperOrder['created_at'])) }}
                    </span>
                    <span class="mt-2 d-block d-flex align-items-center __gap-5px">
                        <i class="tio-map"></i>
                        {{ $hyperOrder->address }}
                    </span>
                </div>
            </div>
            <div class="card my-4">
                <div class="card-header d-flex flex-column align-items-md-start">
                    @if ($hyperOrder->order_id)
                        <div class="mb-3 d-flex align-items-center">
                            <h3 class="mb-3">
                                <a href="{{ route('admin.order.details', ['id' => $hyperOrder->order_id]) }}">
                                    {{translate('messages.original_order')}}
                                </a>
                                <span class="badge badge-info ml-2">{{ $hyperOrder->order_id }}</span>
                                <span class="badge badge-primary ml-2">
                                    {{translate('messages.total')}}: {!! App\CentralLogics\Helpers::format_currency($hyperOrder->order->order_amount - ($hyperOrder->order->delivery_charge + $hyperOrder->order->deliveryfee_tax) , true) !!}
                                </span>
                            </h3>
                        </div>
                    @endif
                        <div>
                            <h3 class="card-title mb-0">
                                {{translate('messages.order_stores_carts')}}
                                <span class="badge badge-primary ml-3">{{translate('messages.total')}}: {!! App\CentralLogics\Helpers::format_currency($hyperOrder->total_hyper , true) !!}</span>
                            </h3>
                        </div>
                </div>
                <div class="card-body">
                    @foreach ($hyperOrder->hyper_stores as $store)
                        <div class="mb-5">
                            <!-- Store Heading with Expand/Collapse Button -->
                            <h3 class="mb-3 card-title d-flex align-items-center">
                                {{ $store }} {{translate('messages.store')}}
                                <span class="badge badge-primary ml-3">{{translate('messages.total')}}: {!! App\CentralLogics\Helpers::format_currency($hyperOrder->store_totals[strtolower($store)] , true) !!}</span>
                                <div class="ml-auto">
                                    <button class="btn btn-sm"
                                        type="button"
                                        data-toggle="collapse"
                                        data-target="#storeCollapse-{{ strtolower($store) }}"
                                        aria-expanded="false"
                                        aria-controls="storeCollapse-{{ strtolower($store) }}">
                                        {{translate('messages.show_hide_cart')}}
                                    </button>
                                </div>
                            </h3>
                            @php
                                $storeCart = $hyperOrder->hyper_carts[strtolower($store)];
                            @endphp

                            <!-- Collapsible Section -->
                            <div class="collapse" id="storeCollapse-{{ strtolower($store) }}">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th scope="col">ID</th>
                                                <th scope="col">{{translate('messages.barcode')}}</th>
                                                <th scope="col">{{translate('messages.item')}}</th>
                                                <th scope="col">{{translate('messages.image')}}</th>
                                                <th scope="col">{{translate('messages.quantity')}}</th>
                                                <th scope="col">{{translate('messages.price')}}</th>
                                                <th scope="col">{{translate('messages.subtotal')}}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($storeCart as $item)
                                                <tr>
                                                    <td>{{$item['id']}}</td>
                                                    <td>{{$item['item_code']}}</td>
                                                    <td>{{ $item['name'] }}</td>
                                                    <td>
                                                        <div style="width: 60px; height: 60px;">
                                                            <img src="{{ $item['image'] }}"
                                                                alt="Image for {{ $item['name'] }}"
                                                                style="width: 100%; height: 100%; object-fit: cover;">
                                                        </div>
                                                    </td>
                                                    <td>{{ $item['quantity'] }}</td>
                                                    <td>{!! App\CentralLogics\Helpers::format_currency($item['price'], true) !!}</td>
                                                    <td>{!! App\CentralLogics\Helpers::format_currency($item['price'] * $item['quantity'], true) !!}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="2" class="text-left font-weight-bold">{{translate('messages.subtotal')}}</td>
                                                <td class="font-weight-bold">{!! App\CentralLogics\Helpers::format_currency($hyperOrder->store_totals[strtolower($store)], true) !!}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
@endsection
