@extends('layouts.admin.app')

@section('title', 'TGA API Get Order')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.get_order')}}</h1>
        <form id="getOrderForm">
            <div class="col-lg-3 col-sm-6">
                <div class="form-group">
                    <label for="refrenceCode">{{translate('messages.reference_code')}}</label>
                    <input type="text" class="form-control" id="refrenceCode" name="refrenceCode" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">{{translate('messages.get_order')}}</button>
                </div>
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
        $('#getOrderForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
            refrenceCode: $('#refrenceCode').val(),
          };

          $.post("{{ route('admin.tga.order.get-order') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);

                }   else {
                    const d = response.data;
                    const listHtml = `
                    <ul class="list-unstyled mb-0">
                    <li><strong>Reference Code:</strong> ${d.referenceCode}</li>
                    <li><strong>Order Number:</strong> ${d.orderNumber}</li>
                    <li><strong>Order Date:</strong> ${d.orderDate}</li>
                    <li><strong>Recipient Mobile Number:</strong> ${d.recipientMobileNumber}</li>
                    <li><strong>Status:</strong> ${d.status}</li>
                    <li><strong>Store Name:</strong> ${d.storetName}</li>
                    <li><strong>Store Location:</strong> ${d.storeLocation}</li>
                    <li><strong>Region ID:</strong> ${d.regionId}</li>
                    <li><strong>Driver Reference Code:</strong> ${d.driverReferenceCode}</li>
                    <li><strong>City ID:</strong> ${d.cityId}</li>
                    <li><strong>Delivery Time:</strong> ${d.deliveryTime}</li>
                    <li><strong>Authority ID:</strong> ${d.authorityId}</li>
                    <li><strong>Category ID:</strong> ${d.categoryId}</li>
                    <li><strong>Coordinates:</strong> ${d.coordinates}</li>
                    <li><strong>Assignation Time:</strong> ${d.assignationTime}</li>
                    <li><strong>Execution Time:</strong> ${d.executionTime}</li>
                    <li><strong>Category ID:</strong> ${d.categoryId}</li>
                    </ul>
                    `;

                    $('#responseMessage').html(`
                        <div>
                        <h5>Order Details</h5>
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
