<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
<div class="row row-cols-1 row-cols-md-2 g-4">
    <div class="col">
      <div class="card">
        <div class="card-header bg-indigo"><h5 class="card-title">SIM Details</h5></div>
        <div class="card-body">
          {{-- <h5 class="card-title"></h5> --}}
          <table class="table">
            <tbody>
                <tr>
                    <th>PUK Code</th>
                    <td>{{ $simcard->puk_code }}</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        @if($simcard->status == "Allocated" )
                            <span class="badge badge-success">Allocated</span>
                        @elseif($simcard->status == "Available")
                            <span class="badge badge-primary">Available</span>
                        {{-- @elseif($simcard->status == "Lost or Stolen")
                            <span class="badge badge-warning">Lost or Stolen</span> --}}
                        @else
                            <span class="badge badge-danger">Terminated</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>SIM Number</th>
                    <td>
                        {{ $simcard->sim_card_code }}
                    </td>
                </tr>
                <tr>
                    <th>Mobile Number</th>
                    <td>
                        {{ $simcard->mobile_number }}
                    </td>
                </tr>
                <tr>
                    <th>Order At</th>
                    <td>{{ \Carbon\Carbon::parse($simcard->created_at)->format("d-m-Y") }}</td>
                </tr>
                @if(auth()->user()->tenant_role == "admin2")

                <tr>
                    <th>Reseller</th>
                    <td>{{ $simcard->reseller->reseller_name }}</td>
                </tr>
                <tr>
                    <th>Batch Number</th>
                    <td>{{ $simcard->reseller->batch_number }}</td>
                </tr>
                <tr>
                    <th>Port</th>
                    <td>
                        @if($simcard->port)
                            YES
                        @else
                            NO
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Activation Date</th>
                    <td>
                        @if($simcard->status == "Allocated" )
                            {{ \Carbon\Carbon::parse($simcard->activation_date_time)->format("d-m-Y") }}
                        @else
                            Not Allocated
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Shipping Agent</th>
                    <td>@if($simcard->shipvia_id ==1)  Telstra @elseif($simcard->shipvia_id ==2) Symbio @else Buroserv  @endif</td>
                </tr>
                @endif
            </tbody>
          </table>
        </div>
      </div>
    </div>

</div>
