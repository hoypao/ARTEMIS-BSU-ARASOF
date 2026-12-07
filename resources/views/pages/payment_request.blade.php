<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Request for payment · {{ $record['reference'] }}</title>
<style>body{margin:32px auto;padding:0 18px;max-width:820px;font:16px/1.5 system-ui;color:#28232a}button{padding:8px 14px}table{width:100%;border-collapse:collapse}th,td{padding:8px;text-align:left;border-bottom:1px solid #ddd}h1{margin:.4em 0}@media print{button{display:none}}</style></head>
<body><button onclick="window.print()">Print / Save PDF</button><p>Batangas State University · Office of Culture and Arts</p>
<h1>Request for payment</h1><p>{{ $kind === 'stipend' ? 'Student stipend' : 'Trainer honorarium' }} · {{ $record['reference'] }} · {{ $record['status'] }}</p>
<h2>{{ $record['payee'] }}</h2><table><thead><tr><th>Date</th><th>Activity</th><th>Evidence</th><th>Verified hours</th></tr></thead><tbody>
@foreach ($items as $item)<tr><td>{{ $item['service_date'] }}</td><td>{{ $item['activity'] }}</td><td>{{ $item['evidence_reference'] }}</td><td>{{ $item['hours_rendered'] }}</td></tr>@endforeach
</tbody></table>@if ($record['rate'] > 0)<p>{{ $record['hours'] }} verified hours × ₱{{ number_format($record['rate'],2) }} per hour</p>
<h2>Requested amount · ₱{{ number_format($record['amount'],2) }}</h2>@else<p>Awaiting the approved hourly rate. Verified hours · {{ $record['hours'] }}</p>@endif<p>Payment follows the recorded verification, endorsement and release process.</p></body></html>
