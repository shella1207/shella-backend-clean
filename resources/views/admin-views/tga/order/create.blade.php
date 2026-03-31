@extends('layouts.admin.app')

@section('title', 'TGA API Create Order')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.create_order')}}</h1>
        <form id="createOrderForm">
            <table class="table table-borderless">
              <tr>
                <th><label for="orderNumber">{{translate('messages.order_number')}}</label></th>
                <td><input type="text" class="form-control" id="orderNumber" name="orderNumber" required></td>
                <th><label for="authorityId">{{translate('messages.authority_id')}}</label></th>
                <td><input type="text" class="form-control" id="authorityId" name="authorityId"></td>
              </tr>
              <tr>
                <td><label for="deliveryTime">{{translate('messages.delivery_time')}}</label></td>
                <td><input type="datetime-local" class="form-control" id="deliveryTime" name="deliveryTime"></td>
                <td><label for="regionId">{{translate('messages.region_id')}}</label></td>
                <td><input type="text" class="form-control" id="regionId" name="regionId"></td>
              </tr>
              <tr>
                <td><label for="cityId">{{translate('messages.city_id')}}</label></td>
                <td><input type="text" class="form-control" id="cityId" name="cityId"></td>
                <td><label for="coordinates">{{translate('messages.coordinates')}}</label></td>
                <td><input type="text" class="form-control" id="coordinates" name="coordinates"></td>
              </tr>
              <tr>
                <td><label for="storetName">{{translate('messages.store_name')}}</label></td>
                <td><input type="text" class="form-control" id="storetName" name="storetName"></td>
                <td><label for="storeLocation">{{translate('messages.store_location')}}</label></td>
                <td><input type="text" class="form-control" id="storeLocation" name="storeLocation"></td>
              </tr>
              <tr>
                <td><label for="categoryId">{{translate('messages.category_id')}}</label></td>
                <td><input type="text" class="form-control" id="categoryId" name="categoryId"></td>
                <td><label for="orderDate">{{translate('messages.order_date')}}</label></td>
                <td><input type="datetime-local" class="form-control" id="orderDate" name="orderDate"></td>
              </tr>
              <tr>
                <td><label for="recipientMobileNumber">{{translate('messages.recipient_mobile_number')}}</label></td>
                <td><input type="text" class="form-control" id="recipientMobileNumber" name="recipientMobileNumber"></td>
              </tr>
              <tr>
                <td colspan="2">
                  <button type="submit" class="btn btn-primary">{{translate('messages.submit')}}</button>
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
        $('#createDriverForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
            orderNumber: $('#orderNumber').val(),
            authorityId: $('#authorityId').val(),
            deliveryTime: $('#deliveryTime').val().replace(/-/g, ''),
            regionId: new Date($('#regionId').val()).toISOString(),
            cityId: $('#cityId').val(),
            coordinates: $('#coordinates').val(),
            storetName: $('#storetName').val(),
            storeLocation: $('#storeLocation').val(),
            categoryId: $('#categoryId').val(),
            orderDate: $('#orderDate').val(),
            recipientMobileNumber: $('#recipientMobileNumber').val(),
          };

          $.post("{{ route('admin.tga.order.create-driver') }}", data)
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
                    </ul>
                    `;

                    $('#responseMessage').html(`
                        <div>
                        <h5>Order created successfully.</h5>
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
