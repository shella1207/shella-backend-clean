@extends('layouts.admin.app')

@section('title', 'TGA API Edit Order Address')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.edit_order_address')}}</h1>
        <form id="editOrderAddressForm">
            <table class="table table-borderless">
              <tr>
                <th><label for="referenceCode">{{translate('messages.reference_id')}}</label></th>
                <td><input type="text" class="form-control" id="referenceCode" name="referenceCode" required></td>
                <th><label for="regionId">{{translate('messages.region_id')}}</label></th>
                <td><input type="text" class="form-control" id="regionId" name="regionId" required></td>
              </tr>
              <tr>
                <th><label for="cityId">{{translate('messages.city_id')}}</label></th>
                <td><input type="text" class="form-control" id="cityId" name="cityId" required></td>
                <th><label for="coordinates">{{translate('messages.coordinates')}}</label></th>
                <td><input type="number" class="form-control" id="coordinates" name="coordinates" required></td>
              </tr>
              <tr>
                <th><label for="storeLocation">{{translate('messages.store_location')}}</label></th>
                <td><input type="text" class="form-control" id="storeLocation" name="storeLocation" required></td>
              </tr>
              <tr>
                <td colspan="2">
                  <button type="submit" class="btn btn-primary">{{translate('messages.edit')}}</button>
                </td>
              </tr>
            </table>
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
        $('#editOrderAddressForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
            referenceCode: $('#referenceCode').val(),
            regionId: $('#regionId').val(),
            cityId: $('#cityId').val(),
            coordinates: $('#coordinates').val(),
            storeLocation: $('#storeLocation').val(),
          };

          $.post("{{ route('admin.tga.order.edit-order-address') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    $('#responseMessage').html(`
                        <div>
                        <h5>Order Address Updated.</h5>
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
