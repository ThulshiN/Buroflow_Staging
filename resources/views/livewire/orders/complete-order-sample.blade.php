<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Include Bootstrap Toggle CSS -->
    <link href="https://gitcdn.github.io/bootstrap-toggle/2.2.2/css/bootstrap-toggle.min.css" rel="stylesheet">
<?php
$total = 100;
$used = 36;
$labels = ['Used', 'Remaining'];
$data = [$used, $total-$used];

?>
<div class="row">
    <div class="col-sm-4">
      <div class="card">
        <div class="card-body">
            <table class="table table-bordered">
                <tbody>
                    <tr>
                        <th>Service Status</th>
                        <td>@if($order->order_status == "completed" ) <span class="badge badge-success">Active</span>  @else <span class="badge badge-danger">Suspendad</span>  @endif</td>
                    </tr>
                    <tr>
                        <th>Order ID</th>
                        <td>{{ $order->order_id }}</td>
                    </tr>
                    <tr>
                        <th>Ordered By</th>
                        <td>
                            @if($order->order_by_user !== null)
                                {{ ucfirst($order->order_by_user) }}
                            @else
                                Admin
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Ordered By Contact</th>
                        <td>{{ $order->reseller->reseller_email_address  }}</td>
                    </tr>
                    <tr>
                        <th>Ordered at</th>
                        <td>{{ $order->created_at }}</td>
                    </tr>
                    <tr>
                        <th>Site Name</th>
                        <td>@if($order->cost_centre == 'default')  DEFAULT @else {{ $order->cost_centre }}  @endif</td>
                    </tr>
                    <tr>
                        <th>Site Address	</th>
                        <td>@if($order->customer && $order->customer->addresses)  {{ $order->customer->addresses->line_one }} , {{ $order->customer->addresses->line_two }} , {{ $order->customer->addresses->line_three }} , {{ $order->customer->addresses->city }} , {{ $order->customer->addresses->state }} , {{ $order->customer->addresses->postal_code }}@endif</td>
                    </tr>
                    <tr>
                        <th>Delivery Address</th>
                        <td>@if($order->customer && $order->customer->addresses)  {{ $order->customer->addresses->line_one }} , {{ $order->customer->addresses->line_two }} , {{ $order->customer->addresses->line_three }} , {{ $order->customer->addresses->city }} , {{ $order->customer->addresses->state }} , {{ $order->customer->addresses->postal_code }}  @endif</td>
                    </tr>
                    <tr>
                        <th>End-User</th>
                        <td>@if($order->customer && $order->customer->customercontactinfos )  {{ $order->customer->customercontactinfos->first_name }}  {{ $order->customer->customercontactinfos->last_name }}@endif</td>
                    </tr>
                    <tr>
                        <th>End-User DOB</th>
                        <td>@if($order->customer && $order->customer->customercontactinfos && $order->customer->customercontactinfos->date_of_birth !== null)  {{ \Carbon\Carbon::parse($order->customer->customercontactinfos->date_of_birth)->format("d-m-Y") }} @else 01-01-1970  @endif</td>
                    </tr>
                    <tr>
                        <th>Delivery Address	</th>
                        <td>@if($order->customer && $order->customer->addresses)  {{ $order->customer->addresses->line_one }} , {{ $order->customer->addresses->line_two }} , {{ $order->customer->addresses->line_three }} , {{ $order->customer->addresses->city }} , {{ $order->customer->addresses->state }} , {{ $order->customer->addresses->postal_code }}  @endif</td>
                    </tr>
                    <tr>
                        <th>Delivery Tracking ID</th>
                        <td></td>
                        {{-- <td>@if($order->wholesalepackage ) {{ $order->wholesalepackage->wholesale_package_name }} @else No wholesale package selected  @endif</td> --}}
                    </tr>
                    <tr>
                        <th>Port</th>
                        <td>@if($order->portingdetails !== null) YES @else NO @endif</td>
                        {{-- <td>@if($order->wholesalepackageoption ) {{ $order->wholesalepackageoption->wholesale_package_option_name }} @else No wholesale package option selected  @endif</td> --}}
                    </tr>
                    <tr>
                        <th>Package</th>
                        <td>
                            @if($order->wholesalepackage )
                                {{ $order->wholesalepackage->wholesale_package_name }}
                            @else
                                @if($order->retailpackage )
                                    {{ $order->retailpackage->retail_package_name }}
                                @else
                                    No package selected
                                @endif
                            @endif</td>
                    </tr>
                    <tr>
                        <th>Sim Card Number</th>
                        <td>
                            @if($order->portingdetails !== null)
                                @php
                                    $simcard_deatils = $order->simcard($order->portingdetails->mobile_number);
                                @endphp
                                    @if( $simcard_deatils != null)
                                        {{ $simcard_deatils->sim_card_code }}
                                    @endif
                                @endphp
                            @else
                                @php
                                    $simcard_deatils = $order->simcard($order->mobile_number);
                                @endphp
                                @if( $simcard_deatils != null)
                                    {{ $simcard_deatils->sim_card_code }}
                                @endif

                            @endif

                        </td>
                    </tr>
                    <tr>
                        <th>Mobile Number	</th>
                        <td>{{ $order->mobile_number }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
      </div>
    </div>
    <div class="col-sm-4">
        <div class="card">
          <div class="card-body">
            <canvas id="myChart" width="200" height="200"></canvas><br><br>
            <table class="table table-bordered">
                <tbody>
                    <tr>
                        <th>Total Allowance</th>
                        <td>0</td>
                    </tr>
                    <tr>
                        <th>Used</th>
                        <td>0</td>
                    </tr>
                    <tr>
                        <th>Remaining</th>
                        <td>0</td>
                    </tr>

                </tbody>
              </table>
          </div>
        </div>
      </div>
      <div class="col-sm-4">
        <div class="card">
          <div class="card-body">

                <table class="table table-bordered">
                    <form class="needs-validation form-check form-switch" novalidate>
                    <tbody>
                        <tr>
                            <th>Prepaid</th>
                            <td>No</td>
                        </tr>
                        <tr>
                            <th>PUK Code</th>
                            <td>34534</td>
                        </tr>
                        <tr>
                            <th>Service Start Date</th>
                            <td>21/02/2024</td>
                        </tr>
                        <tr>
                            <th>Service Status</th>
                            <td>active</td>
                        </tr>
                        <tr>
                            <th>SIM number</th>
                            <td>435245234523</td>
                        </tr>
                        <tr>
                            <th>International Call</th>
                            <td>
                                <input type="checkbox" data-toggle="toggle" name="international_call" data-on="Enabled" data-off="Disabled"
                                       {{ $order->order_status ? 'checked' : '' }}
                                       data-onstyle="success" data-offstyle="danger">
                            </td>
                        </tr>
                        <tr>
                            <th>Outgoing Call</th>
                            <td>
                                <input type="checkbox" data-toggle="toggle" name="outgoing" data-on="Enabled" data-off="Disabled"
                                       {{ $order->order_status ? 'checked' : '' }}
                                       data-onstyle="success" data-offstyle="danger">
                            </td>
                        </tr>
                        <tr>
                            <th>Voice Mail</th>
                            <td>
                                <input type="checkbox" data-toggle="toggle" name="voice_mail" data-on="Enabled" data-off="Disabled"
                                       {{ $order->order_status ? 'checked' : '' }}
                                       data-onstyle="success" data-offstyle="danger">
                            </td>
                        </tr>
                        <tr>
                            <th>Roaming </th>
                            <td>
                                <input type="checkbox" data-toggle="toggle" name="roaming" data-on="Enabled" data-off="Disabled"
                                       {{ $order->order_status ? 'checked' : '' }}
                                       data-onstyle="success" data-offstyle="danger">
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" ><button type="submit" class="btn btn-primary" style="float:right" class="float-right">Save</button> </td>

                        </tr>
                    </tbody>
                </form>

                </table>
          </div>
        </div>
      </div>
</div>
  {{-- <div class="row">

    <div class="col-sm-12">
        <div class="card">
          <div class="card-body">
              <h5 class="card-title"> Porting</h5>
              <table class="table table-bordered">
                  <tbody>
                    @if($order->portingdetails)
                    <tr>
                      <th>Mobile Number</th>
                      <td>{{ $order->portingdetails->mobile_number }}</td>
                    </tr>
                    <tr>
                      <th>Losing Carrier</th>
                      <td>{{ $order->portingdetails->loosing_carrier }}</td>
                    </tr>
                    <tr>
                      <th>Losing Carrier Account</th>
                      <td>{{ $order->portingdetails->loosing_carrier_account }}</td>
                    </tr>
                    <tr>
                      <th>DOB aas Appear with Losing carrier</th>
                      <td>@if($order->portingdetails->date_of_birth !== null)  {{ $order->portingdetails->date_of_birth }} @else 1970-01-01  @endif</td>
                    </tr>
                    @else
                    <tr>
                        <th style="  background-color: black;
                        color: white;">Not Porting</th>
                      </tr>
                    @endif
                  </tbody>
                </table>
          </div>
        </div>
      </div>
  </div> --}}
  <script src="{{ asset('node_modules/chart.js/dist/chart.min.js') }}"></script>

  <script>
    var ctx = document.getElementById('myChart').getContext('2d');
    var myChart = new Chart(ctx, {
        type: 'pie', // Change the type as needed (line, pie, etc.)
        data: {
            labels: {!! json_encode($labels) !!}, // Pass PHP variable to JavaScript
            datasets: [{
                label: '# of Votes',
                data: {!! json_encode($data) !!},
                backgroundColor: [
                        'rgba(26,116,189,255)',
                        'rgba(255, 255, 0, 0.9)',
                        'rgba(255, 206, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)',
                    ],
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>
