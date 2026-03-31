@extends('layouts.admin.app')

@section('title', 'TGA API Edit Driver')


@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.edit_driver')}}</h1>
        @if(isset($response))
            <div class="alert alert-info">
                <h5>Response:</h5>
                <pre>{{ json_encode($response, JSON_PRETTY_PRINT) }}</pre>
            </div>
        @endif
        <form id="editDriverForm" method="POST">
            @csrf
            <table class="table table-borderless">
                <tbody>
                    <tr>
                        <th><label for="refrenceCode">{{translate('messages.refrence_code')}}</label></th>
                        <td>
                            <input type="text" name="refrenceCode" id="refrenceCode"
                            class="form-control" value="{{old('refrenceCode')}}" required>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="identityTypeId">{{translate('messages.identity_type_id')}}</label></th>
                        <td>
                            <input type="text" name="identityTypeId" id="identityTypeId"
                                class="form-control" value="{{ old('identityTypeId') }}" required>
                        </td>

                        <th><label for="idNumber">{{translate('messages.id_number')}}</label></th>
                        <td>
                            <input type="text" name="idNumber" id="idNumber"
                                class="form-control" value="{{ old('idNumber') }}" required>
                        </td>
                    </tr>

                    <tr>
                        <th><label for="dateOfBirth">{{translate('messages.date_of_birth')}}</label></th>
                        <td>
                            <input type="date" name="dateOfBirth" id="dateOfBirth"
                                class="form-control" value="{{ old('dateOfBirth') }}" required>
                        </td>

                        <th><label for="registrationDate">{{translate('messages.registration_date')}}</label></th>
                        <td>
                            <input type="datetime-local" name="registrationDate" id="registrationDate"
                                class="form-control" value="{{ old('registrationDate') }}" required>
                        </td>
                    </tr>

                    <tr>
                        <th><label for="mobile">{{translate('messages.mobile_number')}}</label></th>
                        <td>
                            <input type="text" name="mobile" id="mobile"
                                class="form-control" value="{{ old('mobile') }}" required>
                        </td>

                        <th><label for="regionId">{{translate('messages.region_id')}}</label></th>
                        <td>
                            <input type="text" name="regionId" id="regionId"
                                class="form-control" value="{{ old('regionId') }}" required>
                        </td>
                    </tr>

                    <tr>
                        <th><label for="carTypeId">{{translate('messages.car_type_id')}}</label></th>
                        <td>
                            <input type="text" name="carTypeId" id="carTypeId"
                                class="form-control" value="{{ old('carTypeId') }}" required>
                        </td>

                        <th><label for="cityId">{{translate('messages.city_id')}}</label></th>
                        <td>
                            <input type="text" name="cityId" id="cityId"
                                class="form-control" value="{{ old('cityId') }}" required>
                        </td>
                    </tr>

                    <tr>
                        <th><label for="carNumber">{{translate('messages.car_number')}}</label></th>
                        <td>
                            <input type="text" name="carNumber" id="carNumber"
                                class="form-control" value="{{ old('carNumber') }}" required>
                        </td>

                        <th><label for="vehicleSequenceNumber">{{translate('messages.vehicle_sequence_number')}}</label></th>
                        <td>
                            <input type="text" name="vehicleSequenceNumber" id="vehicleSequenceNumber"
                                class="form-control" value="{{ old('vehicleSequenceNumber') }}" required>
                        </td>
                    </tr>

                    <tr>
                        <td colspan="4" class="text-right">
                            <button type="submit" class="btn btn-primary">{{translate('messages.edit_driver')}}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </form>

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
    </div>
        {{-- JS Libraries --}}
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

        <script>
            $('#editDriverForm').on('submit', function(e) {
              e.preventDefault();

              const data = {
                _token: "{{ csrf_token() }}",
                refrenceCode: $('#refrenceCode').val(),
                identityTypeId: $('#identityTypeId').val(),
                idNumber: $('#idNumber').val(),
                dateOfBirth: $('#dateOfBirth').val().replace(/-/g, ''),
                registrationDate: new Date($('#registrationDate').val()).toISOString(),
                mobile: $('#mobile').val(),
                regionId: $('#regionId').val(),
                carTypeId: $('#carTypeId').val(),
                cityId: $('#cityId').val(),
                carNumber: $('#carNumber').val(),
                vehicleSequenceNumber: $('#vehicleSequenceNumber').val(),
              };

              $.post("{{ route('admin.tga.driver.edit-driver') }}", data)
                .done(function(response) {
                    if (response.status === false) {
                        $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);

                    }   else {
                        const d = response.data;
                        const listHtml = `
                        <ul class="list-unstyled mb-0">
                        <li><strong>Reference Code:</strong> ${d.refrenceCode}</li>
                        <li><strong>Identity Type ID:</strong> ${d.identityTypeId}</li>
                        <li><strong>ID Number:</strong> ${d.idNumber}</li>
                        <li><strong>Date Of Birth:</strong> ${d.dateOfBirth}</li>
                        <li><strong>Registration Date:</strong> ${d.registrationDate}</li>
                        <li><strong>Mobile:</strong> ${d.mobile}</li>
                        <li><strong>Region ID:</strong> ${d.regionId}</li>
                        <li><strong>Car Type ID:</strong> ${d.carTypeId}</li>
                        <li><strong>City ID:</strong> ${d.cityId}</li>
                        <li><strong>Car Number:</strong> ${d.carNumber}</li>
                        <li><strong>Vehicle Sequence Number:</strong> ${d.vehicleSequenceNumber}</li>
                        </ul>
                        `;

                        $('#responseMessage').html(`
                            <div>
                            <h5>Driver Edited successfully.</h5>
                            ${listHtml}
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
