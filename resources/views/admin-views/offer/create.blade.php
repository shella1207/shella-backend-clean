@extends('layouts.admin.app')

@section('content')

    <div class="content container-fluid">
        <div class="page-header">
            <div class="row align-items-center">
                <h1 class="page-header-title text-capitalize m-0">
                    <span>
                        {{ translate('messages.add_offer') }}
                    </span>
                </h1>
            </div>
        </div>
        <div class="card">

            <form action="{{ route('admin.offer.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="js-validate m-3">
                @csrf

                <div class="form-group">
                    <label for="reference">{{ translate('messages.reference_code') }}</label>
                    <input type="text" name="reference" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="name">{{ translate('messages.name') }}</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="start_date">{{ translate('messages.start_date') }}</label>
                    <input type="date" name="start_date" class="form-control">
                </div>

                <div class="form-group">
                    <label for="end_date">{{ translate('messages.end_date') }}</label>
                    <input type="date" name="end_date" class="form-control">
                </div>

                <div class="form-group">
                    <label for="discount_max">{{ translate('messages.discount_limit') }}</label>
                    <input type="number" name="discount_max"
                        class="form-control" step="0.01" required>
                </div>

                <div class="form-group">
                    <label for="banner">{{ translate('messages.banner') }}</label>
                    <input type="file" name="banner"
                        id="banner" accept="image/*" class="form-control-file">
                </div>

                <button type="submit" class="btn btn--primary">{{ translate('messages.create') }}</button>
                <a href="{{ route('admin.offer.index') }}" class="btn btn--secondary">{{ translate('messages.cancel') }}</a>
            </form>


        </div>

    </div>

@endsection
