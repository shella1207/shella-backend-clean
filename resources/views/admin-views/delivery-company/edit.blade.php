@extends('layouts.admin.app')

@section('title', translate('messages.edit_delivery_company'))

@section('content')
<div class="content container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">{{ translate('messages.edit_delivery_company') }}</h2>
        <a href="{{ route('admin.delivery-company.index') }}" class="btn btn--secondary">{{ translate('Back to List') }}</a>
    </div>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('admin.delivery-company.update', $company->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="input-label">{{ translate('messages.name') }}</label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $company->name) }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="owner" class="input-label">{{ translate('messages.owner') }}</label>
                        <select name="owner_id" id="owner" class="form-control js-user-select" required>
                            <option value="">{{$company->owner->f_name.' '.$company->owner->l_name}}</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}"
                                    {{ old('owner_id', $company->owner->id) == $user->id ? 'selected' : '' }}>
                                    {{ $user->f_name.' '.$user->l_name }} ({{ $user->phone }}, {{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="address" class="input-label">{{ translate('messages.address') }}</label>
                        <input type="text" name="address" id="address" class="form-control" value="{{ old('address', $company->address) }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="phone" class="input-label">{{ translate('messages.phone') }}</label>
                        <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone', $company->phone) }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="email" class="input-label">{{ translate('messages.email') }}</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $company->email) }}" required>
                    </div>
                </div>
                <div class="btn--container justify-content-end">
                    <button type="reset" class="btn btn--reset">{{ translate('messages.reset') }}</button>
                    <button type="submit" class="btn btn--primary">{{ translate('messages.update') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('script_2')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.js-user-select').select2({
                placeholder: "{{$company->owner->f_name.' '.$company->owner->l_name}}",
                allowClear: true,
                matcher: function(params, data) {
                    // If there are no search terms, return all data
                    if ($.trim(params.term) === '') {
                        return data;
                    }

                    // Do not display the item if there is no 'text' property
                    if (typeof data.text === 'undefined') {
                        return null;
                    }

                    // Custom matcher: search by name, phone, or email
                    var term = params.term.toLowerCase();
                    var text = data.text.toLowerCase();

                    // Try to extract email from the option text
                    var emailMatch = text.match(/\(([^)]+)\)$/);
                    var email = '';
                    if (emailMatch && emailMatch[1]) {
                        // emailMatch[1] contains "phone, email"
                        var parts = emailMatch[1].split(',');
                        if (parts.length > 1) {
                            email = parts[1].trim();
                        }
                    }

                    if (text.indexOf(term) > -1 || email.indexOf(term) > -1) {
                        return data;
                    }

                    // Return `null` if the term should not be displayed
                    return null;
                }
            });
        });
    </script>
@endpush
