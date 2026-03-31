@extends('layouts.admin.app')

@section('title', 'TGA API Accept Order')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.accept_order')}}</h1>
        <form id="acceptOrderForm">
            <div class="col-lg-3 col-sm-6">
                <div class="form-group">
                    <label for="referenceCode">{{translate('messages.reference_code')}}</label>
                    <input type="text" class="form-control" id="referenceCode" name="referenceCode" required>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="form-group">
                    <label for="acceptanceDateTime">{{translate('messages.acceptance_date')}}</label>
                    <input type="text" class="form-control" id="acceptanceDateTime" name="acceptanceDateTime" required>
                    {{-- Didn't work with type="datetime-local"--}}
                </div>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">{{translate('messages.accept_order')}}</button>
            </div>
        </form>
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
        $('#acceptOrderForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
            referenceCode: $('#referenceCode').val(),
            acceptanceDateTime: $('#acceptanceDateTime').val(),
          };

          $.post("{{ route('admin.tga.order.accept-order') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    $('#responseMessage').html(`
                        <div>
                        <h5>Order Accepted</h5>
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
