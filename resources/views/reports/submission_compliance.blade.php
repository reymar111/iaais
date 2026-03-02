<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    body  { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; margin: 0; padding: 20px; }
    h1    { font-size: 16px; margin: 0 0 4px; }
    .meta { font-size: 10px; color: #555; margin-bottom: 16px; }
    h2    { font-size: 12px; margin: 18px 0 6px; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    th    { background: #1e40af; color: #fff; text-align: left; padding: 5px 8px; font-size: 10px; }
    td    { padding: 4px 8px; border-bottom: 1px solid #e5e7eb; }
    tr:nth-child(even) td { background: #f3f4f6; }
    .dept-header { background: #dbeafe; font-weight: bold; }
    .compliant   { color: #16a34a; }
    .non-compliant { color: #dc2626; }
    .summary-box { background: #f0fdf4; border: 1px solid #86efac; padding: 8px 12px; border-radius: 4px; margin-bottom: 16px; }
    .summary-box strong { font-size: 14px; }
    .footer { margin-top: 20px; font-size: 9px; color: #888; text-align: right; }
</style>
</head>
<body>

<h1>{{ $report_title }}</h1>
<div class="meta">
    Period: {{ $period_label }} &nbsp;|&nbsp; Generated: {{ $generated_at }}
</div>

<div class="summary-box">
    Overall Compliance: <strong>{{ $overall_compliance_pct }}%</strong>
    &nbsp;|&nbsp; Compliant Faculty: {{ $total_compliant }} / {{ $total_faculty }}
</div>

<h2>Department Summary</h2>
<table>
    <thead>
        <tr>
            <th>Department</th>
            <th>Total Faculty</th>
            <th>Compliant Faculty</th>
            <th>Compliance %</th>
        </tr>
    </thead>
    <tbody>
        @foreach($departments as $dept)
        <tr>
            <td>{{ $dept['code'] }} — {{ $dept['name'] }}</td>
            <td>{{ $dept['total_faculty'] }}</td>
            <td>{{ $dept['faculty_submitted'] }}</td>
            <td>{{ $dept['compliance_pct'] }}%</td>
        </tr>
        @endforeach
    </tbody>
</table>

@foreach($departments as $dept)
<h2>{{ $dept['code'] }} — {{ $dept['name'] }}</h2>
<table>
    <thead>
        <tr>
            <th>Faculty Name</th>
            <th>Documents Submitted</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($dept['faculty'] as $f)
        <tr>
            <td>{{ $f['name'] }}</td>
            <td>{{ $f['submitted'] }}</td>
            <td class="{{ $f['compliant'] ? 'compliant' : 'non-compliant' }}">
                {{ $f['compliant'] ? 'Compliant' : 'Not Compliant' }}
            </td>
        </tr>
        @empty
        <tr><td colspan="3">No faculty members on record.</td></tr>
        @endforelse
    </tbody>
</table>
@endforeach

<div class="footer">Saint Louis College of Bulanao — Dean of Academic Affairs Office</div>
</body>
</html>
