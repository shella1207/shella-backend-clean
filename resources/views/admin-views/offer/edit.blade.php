@extends('layouts.admin.app')
@section('content')
<div class="content container-fluid">
    <div class="page-header">
        <div class="row align-items-center">
            <h1 class="page-header-title text-capitalize m-0">
                <span>{{ translate('messages.edit_offer') }}</span>
            </h1>
        </div>
    </div>
        <form action="{{ route('admin.offer.update', $offer->id) }}"
            method="POST"
            enctype="multipart/form-data"
            class="js-validate m-3">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="reference">{{ translate('messages.reference_code') }}</label>
                <input type="text" name="reference"
                    class="form-control"
                    value="{{ old('reference', $offer->reference) }}"
                    required>
            </div>

            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" name="name"
                    class="form-control"
                    value="{{ old('name', $offer->name) }}"
                    required>
            </div>

            <div class="form-group">
                <label for="start_date">{{ translate('messages.start_date') }}</label>
                <input type="date" name="start_date"
                    class="form-control"
                    value="{{ old('start_date', optional($offer->start_date)->format('Y-m-d')) }}">
            </div>

            <div class="form-group">
                <label for="end_date">{{ translate('messages.end_date') }}</label>
                <input type="date" name="end_date"
                    class="form-control"
                    value="{{ old('end_date', optional($offer->end_date)->format('Y-m-d')) }}">
            </div>

            <div class="form-group">
                <label for="discount_max">{{ translate('messages.discount_limit') }}</label>
                <input type="number" name="discount_max"
                    class="form-control" step="0.01"
                    value="{{ old('discount_max', $offer->discount_max) }}"
                    required>
            </div>

            @if($offer->banner)
                <div class="form-group">
                    <label>{{ translate('messages.banner') }}</label>
                    <div>
                        <img src="{{ asset('storage/' . $offer->banner) }}"
                            alt="Offer Banner"
                            style="max-width: 200px; height: auto;">
                    </div>
                </div>
            @endif

            <div class="form-group">
                <label for="banner">{{ translate('messages.update_banner') }} </label>
                <input type="file" name="banner"
                    id="banner" accept="image/*"
                    class="form-control-file">
            </div>

            <button type="submit" class="btn btn--primary">{{ translate('messages.update') }}</button>
            <a href="{{ route('admin.offer.index') }}" class="btn btn--secondary">{{ translate('messages.cancel') }}</a>
        </form>

    </div>

</div>
@endsection
