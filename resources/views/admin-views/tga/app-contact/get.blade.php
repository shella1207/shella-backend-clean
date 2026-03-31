@extends('layouts.admin.app')

@section('title', 'TGA API Get App Contact')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.get_app_contact')}}</h1>
        <form id="appContactInfoForm" method="POST">
            @csrf
            <table class="table table-borderless">
              <tr>
                <td colspan="2">
                  <button type="submit" class="btn btn-primary">{{translate('messages.get_app_contact')}}</button>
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
            };

          $.post("{{ route('admin.tga.app-contact.get') }}", data)
            .done(function(response) {

              if (response.status === false) {
                // error case
                $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
              } else {
                const d = response.data;
                let html = `
                    <ul class="list-unstyled mb-0">
                    <li><strong>Responsible Email:</strong> ${d.responsibleEmail}</li>
                    <li><strong>Responsible Mobile Number:</strong> ${d.responsibleMobileNumber}</li>
                    <li><strong>Responsible Name:</strong> ${d.responsibleName}</li>
                    <li><strong>Technical Name:</strong> ${d.technicalName}</li>
                    <li><strong>Technical Email:</strong> ${d.technicalEmail}</li>
                    <li><strong>Technical Mobile Number:</strong> ${d.technicalMobileNumber}</li>
                    </ul>
                `;
                $('#responseMessage').html(`
                        <div>
                        <h5>App Contact Info:</h5>
                        ${html}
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
