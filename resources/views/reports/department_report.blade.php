<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    body  { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; margin: 0; padding: 20px; }
    h1    { font-size: 16px; margin: 0 0 4px; }
    .meta { font-size: 10px; color: #555; margin-bottom: 16px; }
    h2    { font-size: 13px; margin: 18px 0 4px; color: #1e3a8a; }
    h3    { font-size: 11px; margin: 10px 0 4px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    th    { background: #1e40af; color: #fff; text-align: left; padding: 5px 8px; font-size: 10px; }
    td    { padding: 4px 8px; border-bottom: 1px solid #e5e7eb; }
    tr:nth-child(even) td { background: #f3f4f6; }
    .total-badge { display: inline-block; background: #dbeafe; padding: 2px 8px; border-radius: 10px; font-weight: bold; margin-left: 6px; }
    .footer { margin-top: 20px; font-size: 9px; color: #888; text-align: right; }
    .dept-block { page-break-inside: avoid; }
</style>
</head>
<body>

<h1>{{ $report_title }}</h1>
<div class="meta">
    Period: {{ $period_label }} &nbsp;|&nbsp; Generated: {{ $generated_at }}
</div>

@foreach($departments as $dept)
<div class="dept-block">
    <h2>{{ $dept['code'] }} — {{ $dept['name'] }} <span class="total-badge">{{ $dept['total'] }} document(s)</span></h2>

    @if($dept['by_status']->count())
    <h3>By Status</h3>
    <table>
        <thead><tr><th>Status</th><th>Count</th></tr></thead>
        <tbody>
            @foreach($dept['by_status'] as $row)
            <tr><td>{{ $row['status'] }}</td><td>{{ $row['count'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if($dept['by_category']->count())
    <h3>By Category</h3>
    <table>
        <thead><tr><th>Category</th><th>Count</th></tr></thead>
        <tbody>
            @foreach($dept['by_category'] as $row)
            <tr><td>{{ $row['name'] }}</td><td>{{ $row['count'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(!$dept['by_status']->count())
    <p style="color:#888; font-style:italic">No documents found for this department in the selected period.</p>
    @endif
</div>
@endforeach

<div class="footer">Saint Louis College of Bulanao — Dean of Academic Affairs Office</div>
</body>
</html>
