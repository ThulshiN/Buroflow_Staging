@if($record->portingdetails)
    <a href="/your-path/{{ $record->id }}">{{ $record->portingdetails->mobile_number }}</a>
@else
    <a href="/your-path/{{ $record->id }}">{{ $record->mobile_number }}</a>
@endif
