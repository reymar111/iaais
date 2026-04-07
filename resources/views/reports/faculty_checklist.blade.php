<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    body   { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; margin: 0; padding: 16px; }
    h1     { font-size: 15px; margin: 0 0 4px; }
    .meta  { font-size: 9px; color: #555; margin-bottom: 14px; }
    h2     { font-size: 11px; margin: 16px 0 5px; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
    table  { width: 100%; border-collapse: collapse; margin-bottom: 14px; table-layout: fixed; }
    th     { background: #1e40af; color: #fff; text-align: center; padding: 4px 6px; font-size: 8px; word-wrap: break-word; }
    th.faculty-col { text-align: left; width: 140px; }
    td     { padding: 3px 6px; border-bottom: 1px solid #e5e7eb; text-align: center; vertical-align: middle; }
    td.faculty-name { text-align: left; }
    tr:nth-child(even) td { background: #f3f4f6; }
    .check { color: #16a34a; font-weight: bold; font-size: 11px; }
    .pending { color: #d97706; font-weight: bold; font-size: 11px; }
    .legend { font-size: 8px; color: #555; margin-bottom: 10px; }
    .legend span { margin-right: 14px; }
    .footer { margin-top: 16px; font-size: 8px; color: #888; text-align: right; }
</style>
</head>
<body>

<h1>{{ $report_title }}</h1>
<div class="meta">
    Period: {{ $period_label }} &nbsp;|&nbsp; Generated: {{ $generated_at }}
</div>

<div class="legend">
    <span><strong class="check">✓</strong> Accepted by Dean</span>
    <span><strong class="pending">!</strong> Submitted / Pending</span>
    <span>(blank) Not submitted</span>
</div>

@foreach($programs as $program)
<h2>{{ $program['code'] }} — {{ $program['name'] }}</h2>

@if(count($program['rows']) > 0)
<table>
    <thead>
        <tr>
            <th class="faculty-col">Faculty Name</th>
            @foreach($categories as $cat)
                <th>{{ $cat['name'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($program['rows'] as $row)
        <tr>
            <td class="faculty-name">{{ $row['faculty_name'] }}</td>
            @foreach($categories as $cat)
                @php $status = $row['statuses'][$cat['id']] ?? null; @endphp
                <td>
                    @if($status === 'accepted')
                        <span class="check">&#10003;</span>
                    @elseif($status !== null)
                        <span class="pending">!</span>
                    @else
                        &nbsp;
                    @endif
                </td>
            @endforeach
        </tr>
        @endforeach
    </tbody>
</table>
@else
<p style="font-size:9px;color:#888;">No faculty members on record for this program.</p>
@endif
@endforeach

<div class="footer">Saint Louis College of Bulanao — Dean of Academic Affairs Office</div>
</body>
</html>
