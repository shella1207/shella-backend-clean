@extends('layouts.admin.app')

@section('title', 'TGA API LookUps')

@section('content')
    <div class="content container-fluid py-4">
        <h1 class="mb-4">{{translate('messages.lookUps')}}</h1>
        <div class="row g-3">
            <div class="col-md-4 col-lg-3 card">
                <form id="authoritiesLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.authorities_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card">
                <form id="canelationReasonsLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.cancelation_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card">
                <form id="regionsLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.regions_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card">
                <form id="categoriesLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.categories_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card">
                <form id="identityTypesLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.identity_types_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card">
                <form id="paymentMethodsLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.payment_methods_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card">
                <form id="carTypesLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.car_types_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card">
                <form id="countriesLookUpForm">
                    <button type="submit" class="btn btn-secondary w-100">{{translate('messages.countries_lookup')}}</button>
                </form>
            </div>
            <div class="col-md-4 col-lg-3 card mt-2">
                <form id="citiesLookUpForm">
                    <div class="form-group">
                        <label for="regionId" class="form-label">{{translate('messages.region_id')}}</label>
                        <input type="text" class="form-control" id="regionId" name="regionId" placeholder="Enter Region ID">
                    </div>
                    <button type="submit" class="btn btn-secondary w-100 mt-1">{{translate('messages.cities_lookup')}}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Response Modal --}}
    <div class="modal fade" id="responseModal" tabindex="-1" role="dialog" aria-labelledby="responseModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="responseModalLabel">{{translate('messages.response')}}</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <p id="responseMessage"></p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">{{translate('messages.close')}}</button>
            </div>
          </div>
        </div>
      </div>

          {{-- JS Libraries --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        $('#authoritiesLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.authorities') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Authorities Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Authority ID</th>
                                    <th>Authority Name (EN)</th>
                                    <th>Authority Name (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#canelationReasonsLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.cancellation-reasons') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Cancellation Reasons Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Reason ID</th>
                                    <th>Reason (EN)</th>
                                    <th>Reason (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#regionsLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.regions') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Regions Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Region ID</th>
                                    <th>Region Name (EN)</th>
                                    <th>Region Name (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#categoriesLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.categories') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Categories Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Category ID</th>
                                    <th>Category Name (EN)</th>
                                    <th>Category Name (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#identityTypesLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.identity-types') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Identity Types Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Identity Type ID</th>
                                    <th>Identity Type (EN)</th>
                                    <th>Identity Type (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#paymentMethodsLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.payment-methods') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Payment Methods Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Payment Method ID</th>
                                    <th>Payment Method (EN)</th>
                                    <th>Payment Method (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#carTypesLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.car-types') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Car Types Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Car Type ID</th>
                                    <th>Car Type (EN)</th>
                                    <th>Car Type (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#countriesLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
          };

          $.post("{{ route('admin.tga.lookup.countries') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Countries Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Country ID</th>
                                    <th>Country Name (EN)</th>
                                    <th>Country Name (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });
        $('#citiesLookUpForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
            regionId: $('#regionId').val(),
          };

          $.post("{{ route('admin.tga.lookup.cities') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d = response.data;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Cities Lookup</h5>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>City ID</th>
                                    <th>City Name (EN)</th>
                                    <th>City Name (AR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${d.map(item => `
                                    <tr>
                                        <td>${item.id}</td>
                                        <td>${item.nameEn}</td>
                                        <td>${item.nameAr}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                        </div>
                    `);
                }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              let msg = 'Request failed';
              if (xhr.responseJSON && xhr.responseJSON.message) {
                msg += ': ' + xhr.responseJSON.message;
                if (xhr.responseJSON.errorCode) {
                  msg += ' (Code ' + xhr.responseJSON.errorCode + ')';
                }
              }
              $('#responseMessage').text(msg);
              $('#responseModal').modal('show');
            });
        });

    </script>
@endsection
