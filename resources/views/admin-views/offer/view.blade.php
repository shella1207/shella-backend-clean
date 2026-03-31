@extends('layouts.admin.app')


@section('content')

<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center">
            <h1 class="page-header-title text-capitalize m-0">
                <span>
                    {{translate('messages.offer')}} {{$offer->reference}}
                </span>
            </h1>
        </div>
    </div>
    <div class="card mb-4">
        <div class="card-body">
            <dl class="row">

                <dt class="col-sm-3">{{ translate('messages.reference_code') }}</dt>
                <dd class="col-sm-9">{{ $offer->name ? $offer->name : $offer->reference }}</dd>

                <dt class="col-sm-3">{{ translate('messages.name') }}</dt>
                <dd class="col-sm-9">{{ $offer->name }}</dd>

                <dt class="col-sm-3">{{ translate('messages.start_date') }}</dt>
                <dd class="col-sm-9">
                    {{ $offer->start_date
                        ? $offer->start_date->format('Y-m-d')
                        : '-' }}
                </dd>

                <dt class="col-sm-3">{{ translate('messages.end_date') }}</dt>
                <dd class="col-sm-9">
                    {{ $offer->end_date
                        ? $offer->end_date->format('Y-m-d')
                        : '-' }}
                </dd>

                <dt class="col-sm-3">{{ translate('messages.discount_limit') }}</dt>
                <dd class="col-sm-9">
                    {{ number_format($offer->discount_max, 2) }}
                </dd>

                <dt class="col-sm-3">{{ translate('messages.banner_image') }}</dt>
                <dd class="col-sm-9">
                    @if($offer->banner)
                        <img src="{{ asset('storage/offers-banners/' . $offer->banner) }}"
                             alt="Banner for {{ $offer->name }}"
                             class="img-fluid"
                             style="max-width:400px;">
                    @else
                        <span class="text-muted">No banner uploaded.</span>
                    @endif
                </dd>

            </dl>
        </div>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('admin.offer.index') }}"
           class="btn btn-secondary">
            {{ translate('messages.back_to_list') }}
        </a>

        <a href="{{ route('admin.offer.edit', $offer->id) }}"
           class="btn btn-primary">
            {{ translate('messages.edit_offer') }}
        </a>
    </div>
</div>
@endsection
