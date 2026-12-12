@component('mail::message')
# Invoice {{ $invoice->number }}

Attached is invoice **{{ $invoice->number }}** from {{ config('app.name') }} for {{ $invoice->broker?->name }}.

**Amount due:** ${{ number_format($invoice->total_cents / 100, 2) }}
**Issued:** {{ $invoice->issue_date->format('M j, Y') }}
**Due:** {{ $invoice->due_date->format('M j, Y') }}

@if ($invoice->loadRecord)
Load {{ $invoice->loadRecord->internal_load_number }} — {{ $invoice->loadRecord->pickup_city }}, {{ $invoice->loadRecord->pickup_state }} → {{ $invoice->loadRecord->delivery_city }}, {{ $invoice->loadRecord->delivery_state }}
@endif

@if ($invoice->isFactored())
Please remit payment directly to {{ $invoice->factoringCompany?->name }} per the Notice of Assignment attached.
@endif

Please confirm receipt of this invoice and the attached rate con, BOL, and POD.

Thank you,<br>
{{ config('app.name') }}
@endcomponent
