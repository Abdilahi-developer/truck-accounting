@component('mail::message')
@if ($days === 0)
# Document EXPIRED
@else
# Document expiring in {{ $days }} days
@endif

**{{ $doc->type->label() }}** for **{{ $doc->documentable?->name ?? $doc->documentable?->unit_number ?? 'Company' }}** @if ($doc->expiry_date)expires on **{{ $doc->expiry_date->format('M j, Y') }}**@endif.

@if ($days === 0)
This document has **already expired**. Loads cannot be dispatched under this record until it is renewed.
@else
Please schedule renewal before the expiry date to avoid disruption.
@endif

@if ($doc->notes)Notes: {{ $doc->notes }}@endif

Review in the {{ config('app.name') }} dashboard.
@endcomponent
