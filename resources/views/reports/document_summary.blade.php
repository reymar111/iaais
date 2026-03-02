<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    body  { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; margin: 0; padding: 20px; }
    h1    { font-size: 16px; margin: 0 0 4px; }
    .meta { font-size: 10px; color: #555; margin-bottom: 16px; }
    h2    { font-size: 12px; margin: 18px 0 6px; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    th    { background: #1e40af; color: #fff; text-align: left; padding: 5px 8px; font-size: 10px; }
    td    { padding: 4px 8px; border-bottom: 1px solid #e5e7eb; }
    tr:nth-child(even) td { background: #f3f4f6; }
    .total { font-weight: bold; font-size: 13px; margin-bottom: 10px; }
    .footer { margin-top: 20px; font-size: 9px; color: #888; text-align: right; }
</style>
</head>
<body>

<h1>{{ $report_title }}</h1>
<div class="meta">
    Period: {{ $period_label }} &nbsp;|&nbsp; Generated: {{ $generated_at }}
</div>

<div class="total">Total Documents: {{ $total }}</div>

<h2>By Status</h2>
<table>
    <thead><tr><th>Status</th><th>Count</th></tr></thead>
    <tbody>
        @foreach($by_status as $row)
        <tr><td>{{ $row['status'] }}</td><td>{{ $row['count'] }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>By Document Category</h2>
<table>
    <thead><tr><th>Category</th><th>Count</th></tr></thead>
    <tbody>
        @foreach($by_category as $row)
        <tr><td>{{ $row['name'] }}</td><td>{{ $row['count'] }}</td></tr>
        @endforeach
    </tbody>
</table>

<h2>By Department</h2>
<table>
    <thead><tr><th>Department</th><th>Count</th></tr></thead>
    <tbody>
        @foreach($by_department as $row)
        <tr><td>{{ $row['name'] }}</td><td>{{ $row['count'] }}</td></tr>
        @endforeach
    </tbody>
</table>

<div class="footer">Saint Louis College of Bulanao — Dean of Academic Affairs Office</div>
</body>
</html>
