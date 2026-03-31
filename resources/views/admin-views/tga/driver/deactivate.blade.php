@extends('layouts.admin.app')

@section('title', 'TGA API Deactivate Driver')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.deactivate_driver')}}</h1>
        <form id="deactivateDriverForm" action="{{route('admin.tga.driver.deactivate-driver')}}" method="POST">
            @csrf
            <div class="col-lg-3 col-sm-6 form-group">
                <label for="idNumber">{{translate('messages.id_number')}}</label>
                <input type="text" name="idNumber" id="idNumber" class="form-control" value="{{ old('idNumber') }}" required>
            </div>
            <button type="submit" class="btn btn-danger mt-2">{{translate('messages.deactivate_driver')}}</button>
        </form>
    </div>
        <!-- Repsponse Modal for showing response -->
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

    <!-- Include the necessary JS libraries for Ajax and Modal -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        $('#deactivateDriverForm').on('submit', function (e) {
          e.preventDefault();

          $.post("{{ route('admin.tga.driver.deactivate-driver') }}", {
              _token: "{{ csrf_token() }}",
              idNumber: $('#idNumber').val()
            })
            .done(function(response) {
              if (response.status === false) {
                // error case
                $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
              } else {
                // success: show driver data
                let d = response.data;
                let html = `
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
                        <h5>Driver deactivated successfully.</h5>
                        ${html}
                        </div>
                    `);
              }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              $('#responseMessage').text('Request failed: ' + xhr.statusText);
              $('#responseModal').modal('show');
            });
        });
      </script>
@endsection
