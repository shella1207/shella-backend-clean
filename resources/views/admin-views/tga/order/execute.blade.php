@extends('layouts.admin.app')

@section('title', 'TGA API Execute Order')

@section('content')
    <div class="content container-fluid">
        <h1>{{translate('messages.execute_order')}}</h1>
        <form id="orderExecutionForm">
            <table class="table table-borderless">
              <tr>
                <th><label for="referenceCode">{{translate('messages.reference_code')}}</label></th>
                <td><input type="text" class="form-control" id="referenceCode" name="referenceCode" required></td>
                <th><label for="executionTime">{{translate('messages.execution_time')}}</label></th>
                <td><input type="datetime-local" class="form-control" id="executionTime" name="executionTime" required></td>
              </tr>
              <tr>
                <th><label for="paymentMethodId">{{translate('messages.payment_method_id')}}</label></th>
                <td><input type="text" class="form-control" id="paymentMethodId" name="paymentMethodId" required></td>
                <th><label for="price">Price</label></th>
                <td><input type="number" step="0.01" class="form-control" id="price" name="price" required></td>
              </tr>
              <tr>
                <th><label for="priceWithoutDelivery">{{translate('messages.price_without_delivery')}}</label></th>
                <td><input type="number" step="0.01" class="form-control" id="priceWithoutDelivery" name="priceWithoutDelivery" required></td>
                <th><label for="deliveryPrice">{{translate('messages.delivery_price')}}</label></th>
                <td><input type="number" step="0.01" class="form-control" id="deliveryPrice" name="deliveryPrice" required></td>
              </tr>
              <tr>
                <th><label for="driverIncome">{{translate('messages.driver_income')}}</label></th>
                <td><input type="number" step="0.01" class="form-control" id="driverIncome" name="driverIncome" required></td>
              </tr>
              <tr>
                <td colspan="2">
                  <button type="submit" class="btn btn-primary">{{translate('messages.execute_order')}}</button>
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
        $('#orderExecutionForm').on('submit', function(e) {
          e.preventDefault();

          const data = {
            _token: "{{ csrf_token() }}",
            referenceCode: $('#referenceCode').val(),
            executionTime: $('#executionTime').val(),
            paymentMethodId: $('#paymentMethodId').val(),
            price: $('#price').val(),
            priceWithoutDelivery: $('#priceWithoutDelivery').val(),
            deliveryPrice: $('#deliveryPrice').val(),
            driverIncome: $('#driverIncome').val(),
          };

          $.post("{{ route('admin.tga.order.execute-order') }}", data)
            .done(function(response) {
                if (response.status === false) {
                    $('#responseMessage').html('<strong>Error Code:</strong> ' + response.errorCode + '<br><strong>Message:</strong> ' + response.message);
                }   else {
                    const d=response.data;
                    html = `
                    <ul class="list-unstyled mb-0">
                    <li><strong>Reference Code:</strong> ${d.referenceCode}</li>
                    <li><strong>Execution Time:</strong> ${d.executionTime}</li>
                    <li><strong>Payment Method ID:</strong> ${d.paymentMethodId}</li>
                    <li><strong>Price:</strong> ${d.price}</li>
                    <li><strong>Price Without Delivery:</strong> ${d.priceWithoutDelivery}</li>
                    <li><strong>Delivery Price:</strong> ${d.deliveryPrice}</li>
                    <li><strong>Driver Income:</strong> ${d.driverIncome}</li>
                    </ul>
                    `;
                    $('#responseMessage').html(`
                        <div>
                        <h5>Order Accepted</h5>
                        ${html}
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
