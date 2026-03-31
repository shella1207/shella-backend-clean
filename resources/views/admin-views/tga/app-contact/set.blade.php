@extends('layouts.admin.app')

@section('title', 'TGA API Set App Contact')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.set_app_contact')}}</h1>
        <form id="appContactInfoForm" method="POST">
            @csrf
            <table class="table table-borderless">
              <tr>
                <th><label for="responsibleName">{{translate('messages.responsible_name')}}</label></th>
                <td><input type="text" class="form-control" id="responsibleName" name="responsibleName" required></td>
                <th><label for="responsibleEmail">{{translate('messages.responsible_email')}}</label></th>
                <td><input type="email" class="form-control" id="responsibleEmail" name="responsibleEmail" required></td>
              </tr>
              <tr>
                <th><label for="responsibleMobileNumber">{{translate('messages.responsible_mobile_number')}}</label></th>
                <td><input type="text" class="form-control" id="responsibleMobileNumber" name="responsibleMobileNumber" pattern="5\d{8}" title="Enter a valid Saudi mobile number starting with 5" required></td>
                <th><label for="technicalName">{{translate('messages.technical_name')}}</label></th>
                <td><input type="text" class="form-control" id="technicalName" name="technicalName" required></td>
              </tr>
              <tr>
                <th><label for="technicalEmail">{{translate('messages.technical_email')}}</label></th>
                <td><input type="email" class="form-control" id="technicalEmail" name="technicalEmail" required></td>
                <th><label for="technicalMobileNumber">{{translate('messages.technical_mobile_number')}}</label></th>
                <td><input type="text" class="form-control" id="technicalMobileNumber" name="technicalMobileNumber" pattern="5\d{8}" title="Enter a valid Saudi mobile number starting with 5" required></td>
              </tr>
              <tr>
                <td colspan="2">
                  <button type="submit" class="btn btn-primary">{{translate('submit')}}</button>
                </td>
              </tr>
            </table>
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
        $('#appContactInfoForm').on('submit', function (e) {
          e.preventDefault();

          const data = {
                _token: "{{ csrf_token() }}",
                responsibleName: $('#responsibleName').val(),
                responsibleEmail: $('#responsibleEmail').val(),
                responsibleMobileNumber: $('#responsibleMobileNumber').val(),
                technicalName: $('#technicalName').val(),
                technicalEmail: $('#technicalEmail').val(),
                technicalMobileNumber: $('#technicalMobileNumber').val(),
            };

          $.post("{{ route('admin.tga.app-contact.set') }}", data)
            .done(function(response) {

              if (response.status === false) {
                // error case
                $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
              } else {

                $('#responseMessage').html(`
                        <div>
                        <h5>${response.message}</h5>
                        </div>
                    `);
              }
              $('#responseModal').modal('show');
            })
            .fail(function(xhr) {
              $('#responseMessage').text('Request faileddddd: ' + xhr.statusText);
              $('#responseModal').modal('show');
            });
        });
      </script>
@endsection
