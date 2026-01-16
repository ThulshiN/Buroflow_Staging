<!-- resources/views/unit_types.blade.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unit Types</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #3730A2; /* Indigo background color */
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center; /* Center align content horizontally */
            align-items: center; /* Center align content vertically */
            height: 100vh; /* Full viewport height */
        }
        .container {
            max-width: 800px; /* Max width of the content */
            width: 100%;
            background-color: #fff; /* White background */
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1); /* Light shadow */
            text-align: center; /* Center align text */
        }
        .container h1 {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        th, td {
            border: 1px solid #ddd; /* Light gray border */
            padding: 12px;
            text-align: left;
        }
        /* Four-column layout for table rows */
        tbody {
            column-count: 4;
            column-gap: 20px;
        }
        /* Ensure rows break correctly between columns */
        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Unit Types</h1>
        <table>
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Description</th>
                    <th>Key</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">APT</td>
                    <td class="py-2 px-4 border-b border-gray-200">Apartment</td>
                    <td class="py-2 px-4 border-b border-gray-200">B</td>
                    <td class="py-2 px-4 border-b border-gray-200">Basement</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">BG</td>
                    <td class="py-2 px-4 border-b border-gray-200">Building</td>
                    <td class="py-2 px-4 border-b border-gray-200">BS</td>
                    <td class="py-2 px-4 border-b border-gray-200">Barracks</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">CB</td>
                    <td class="py-2 px-4 border-b border-gray-200">Chambers</td>
                    <td class="py-2 px-4 border-b border-gray-200">CN</td>
                    <td class="py-2 px-4 border-b border-gray-200">Counter</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">CTGE</td>
                    <td class="py-2 px-4 border-b border-gray-200">Cottage</td>
                    <td class="py-2 px-4 border-b border-gray-200">CX</td>
                    <td class="py-2 px-4 border-b border-gray-200">Complex</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">DUP</td>
                    <td class="py-2 px-4 border-b border-gray-200">Duplex</td>
                    <td class="py-2 px-4 border-b border-gray-200">F</td>
                    <td class="py-2 px-4 border-b border-gray-200">Flat</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">FL</td>
                    <td class="py-2 px-4 border-b border-gray-200">Floor</td>
                    <td class="py-2 px-4 border-b border-gray-200">FY</td>
                    <td class="py-2 px-4 border-b border-gray-200">Factory</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">G</td>
                    <td class="py-2 px-4 border-b border-gray-200">Ground Floor</td>
                    <td class="py-2 px-4 border-b border-gray-200">GATE</td>
                    <td class="py-2 px-4 border-b border-gray-200">Gate</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">HR</td>
                    <td class="py-2 px-4 border-b border-gray-200">Hangar</td>
                    <td class="py-2 px-4 border-b border-gray-200">HSE</td>
                    <td class="py-2 px-4 border-b border-gray-200">House</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">JY</td>
                    <td class="py-2 px-4 border-b border-gray-200">Jetty</td>
                    <td class="py-2 px-4 border-b border-gray-200">KSK</td>
                    <td class="py-2 px-4 border-b border-gray-200">Kiosk</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">L</td>
                    <td class="py-2 px-4 border-b border-gray-200">Level</td>
                    <td class="py-2 px-4 border-b border-gray-200">LG</td>
                    <td class="py-2 px-4 border-b border-gray-200">Lower ground floor</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">LOT</td>
                    <td class="py-2 px-4 border-b border-gray-200">Lot</td>
                    <td class="py-2 px-4 border-b border-gray-200">M</td>
                    <td class="py-2 px-4 border-b border-gray-200">Mezzanine</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">MB</td>
                    <td class="py-2 px-4 border-b border-gray-200">Marine Berth</td>
                    <td class="py-2 px-4 border-b border-gray-200">MSNT</td>
                    <td class="py-2 px-4 border-b border-gray-200">Maisonette</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">OFF</td>
                    <td class="py-2 px-4 border-b border-gray-200">Office</td>
                    <td class="py-2 px-4 border-b border-gray-200">PIER</td>
                    <td class="py-2 px-4 border-b border-gray-200">Pier</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">PTHS</td>
                    <td class="py-2 px-4 border-b border-gray-200">Penthouse</td>
                    <td class="py-2 px-4 border-b border-gray-200">RE</td>
                    <td class="py-2 px-4 border-b border-gray-200">Residence</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">RM</td>
                    <td class="py-2 px-4 border-b border-gray-200">Room</td>
                    <td class="py-2 px-4 border-b border-gray-200">SE</td>
                    <td class="py-2 px-4 border-b border-gray-200">Suite</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">SHED</td>
                    <td class="py-2 px-4 border-b border-gray-200">Shed</td>
                    <td class="py-2 px-4 border-b border-gray-200">SHOP</td>
                    <td class="py-2 px-4 border-b border-gray-200">Shop</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">ST</td>
                    <td class="py-2 px-4 border-b border-gray-200">Store</td>
                    <td class="py-2 px-4 border-b border-gray-200">SU</td>
                    <td class="py-2 px-4 border-b border-gray-200">Suite</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">U</td>
                    <td class="py-2 px-4 border-b border-gray-200">Unit</td>
                    <td class="py-2 px-4 border-b border-gray-200">UN</td>
                    <td class="py-2 px-4 border-b border-gray-200">Units</td>
                </tr>
                <tr>
                    <td class="py-2 px-4 border-b border-gray-200">UPPER</td>
                    <td class="py-2 px-4 border-b border-gray-200">Upper Level</td>
                    <td class="py-2 px-4 border-b border-gray-200">WARE</td>
                    <td class="py-2 px-4 border-b border-gray-200">Warehouse</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
