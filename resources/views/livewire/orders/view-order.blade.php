{{-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous"> --}}
<link rel="stylesheet" href='./css/bootstrap4.min.css' >
<!-- Nav tabs -->
<?php
    // $cost_centre = $order->getCostCentre($order->cost_centre);
    $selcommUserResponse = $order->getSelcommUser($order->customer_id);
    $selcommUser = $selcommUserResponse['body'];
    $address_line_one = isset($selcommUser['StreetAddress']['Address1'])? (string) $selcommUser['StreetAddress']['Address1']: "";
                    $address_line_two = isset($selcommUser['StreetAddress']['Address2'])? (string) $selcommUser['StreetAddress']['Address2']: "";
                    $suburb= isset($selcommUser['StreetAddress']['Suburb'])? (string) $selcommUser['StreetAddress']['Suburb']: "";
                    $city = isset($selcommUser['StreetAddress']['City'])? (string) $selcommUser['StreetAddress']['City']: "";
                    $state = isset($selcommUser['StreetAddress']['State'])? (string) $selcommUser['StreetAddress']['State']: "";
                    $post_code = isset($selcommUser['StreetAddress']['Postcode'])? (string) $selcommUser['StreetAddress']['Postcode']: "";
?>
<div class="row row-cols-1 row-cols-md-2 g-4">
    <div class="col">
      <div class="card">
        <div class="card-header bg-indigo"><h5 class="card-title">Order Details</h5></div>
        <div class="card-body">
          {{-- <h5 class="card-title"></h5> --}}
          <table class="table">
            <tbody>
                <tr>
                    <th>Order ID</th>
                    <td>{{ $order->order_id }}</td>
                </tr>
                <tr>
                    <th>Cost Centre</th>
                    <td>

                        @if($order->cost_centre_name != null)  {{ $order->cost_centre_name }}   @endif
                    </td>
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
                    <th>Date Ordered</th>
                    <td>{{ \Carbon\Carbon::parse($order->created_at)->format("d-m-Y") }}</td>
                </tr>
                @if(auth()->user()->tenant_role == "admin2")
                @php
                    $vendor_product = $order->getVendorProduct($order);

                @endphp
                <tr>
                    <th>Reseller</th>
                    <td>{{ $order->reseller->reseller_name }}</td>
                </tr>
                @if (tenant()->id === 'admin2')
                <tr>
                    <th>Vendor Plan</th>
                    <td>{{ $vendor_product->vendor_product_name }}</td>
                </tr>
                @endif
                @endif
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col">
        <div class="card">
            <div class="card-header"><h5 class="card-title">Plan Details</h5></div>
          <div class="card-body">
            <table class="table">
                <tbody>

                    <tr>
                        <th>Wholesale Package</th>
                        <td>@if($order->wholesalepackage ) {{ $order->wholesalepackage->wholesale_package_name }} @else No wholesale package selected  @endif</td>
                    </tr>
                    <tr>
                        <th>Wholesale Package Option</th>
                        <td>@if($order->wholesalepackageoption ) {{ $order->wholesalepackageoption->wholesale_package_option_name }} @else No wholesale package option selected  @endif</td>
                    </tr>
                    
                @if ($order->reseller->retail_billing == 'yes')
                    <tr>
                        <th>Retail Package</th>
                        <td>@if($order->retailpackage ) {{ $order->retailpackage->retail_package_name }} @else No Retail package selected  @endif</td>
                    </tr>
                    <tr>
                        <th>Retail Package Option</th>
                        <td>@if($order->retailpackageoption ) {{ $order->retailpackageoption->retail_package_option_name }} @else No Retail package option selected  @endif</td>
                    </tr>
                    <tr>
                        <th>Retail MRC Discount</th>
                        <td>@if($order->retails_discount_mrc_dollar != null ) ${{ $order->retails_discount_mrc_dollar }} @elseif($order->retails_discount_mrc_precentage != null ) {{ $order->retails_discount_mrc_precentage }}% @else No Retail MRC added  @endif</td>
                    </tr>
                 @endif
                </tbody>
              </table>
          </div>
        </div>
      </div>
</div>
<div class="row row-cols-1 row-cols-md-2 g-4">
@if ($order->reseller->retail_billing == 'yes')
    <div class="col">
      <div class="card">
        <div class="card-header"><h5 class="card-title">Account Details</h5></div>
        <div class="card-body">
          {{-- <h5 class="card-title">Account Details</h5> --}}
          <table class="table">
            <tbody>

                <tr>
                    <th>Retail Account</th>
                    <td>@if($selcommUser != null ) {{ $selcommUser['Id'] }} @else No Retail Account selected  @endif</td>
                </tr>
                <tr>
                    <th>Retail Account Name</th>
                    <td>@if($selcommUser != null) {{ $selcommUser['FirstName'] }} {{ $selcommUser['Name'] }}  @else No Retail Account selected  @endif</td>
                </tr>
                <tr>
                    <th>Retail Account Address</th>
                    <td>@if($selcommUser != null)  {{ $address_line_one }} {{ $address_line_two }} {{ $city }} {{ $suburb }} {{ $state }}  {{ $post_code }}  @endif</td>
                </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
 @endif
    <div class="col">
        <div class="card">
            <div class="card-header"><h5 class="card-title">End User Details</h5></div>
          <div class="card-body">
            <table class="table">
                <tbody>

                    <tr>
                        <th>End Username</th>
                        <td>{{ $order->end_user_name }}</td>
                    </tr>
                    <tr>
                        <th>End User Email</th>
                        <td>{{ $order->end_user_email }}</td>
                    </tr>
                    <tr>
                        <th>End User DOB</th>
                        <td>{{ \Carbon\Carbon::parse($order->end_user_date_of_birth)->format("d-m-Y") }}</td>
                    </tr>
                </tbody>
              </table>
          </div>
        </div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-2 g-4">

    <div class="col">
      <div class="card">
        <div class="card-header"><h5 class="card-title">Porting Details</h5></div>
        <div class="card-body">
            <table class="table">
                <tbody>
                    @if($order->portingdetails)
                        <tr>
                            <th>Mobile Number</th>
                            <td>
                                @php
                                    $mobileNumber = $order->portingdetails->mobile_number;
                                    $formattedNumber = (substr($mobileNumber, 0, 1) !== '0') ? '0'.$mobileNumber : $mobileNumber;
                                @endphp
                                {{ $formattedNumber }}
                            </td>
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
                            <th>DOB of End User</th>
                            <td>@if($order->portingdetails->date_of_birth !== null)  {{ \Carbon\Carbon::parse($order->portingdetails->date_of_birth)->format("d-m-Y") }} @else 01-01-1970  @endif</td>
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
  </div>
