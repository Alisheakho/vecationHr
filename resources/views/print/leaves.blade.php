<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سجل الإجازات</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; margin: 24px; color: #111; }
        h1 { text-align: center; margin-bottom: 6px; }
        .meta { text-align: center; color: #555; font-size: 13px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #333; padding: 6px 8px; text-align: right; }
        th { background: #f0f0f0; }
        .actions { margin-bottom: 16px; text-align: left; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" style="padding:8px 16px; cursor:pointer;">طباعة</button>
    </div>
    <h1>سجل الإجازات الممنوحة</h1>
    <div class="meta">تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
    <table>
        <thead>
            <tr>
                <th>الرقم الذاتي</th>
                <th>الموظف</th>
                <th>الفرع</th>
                <th>نوع الإجازة</th>
                <th>البداية</th>
                <th>النهاية</th>
                <th>الالتحاق</th>
                <th>الأيام المحتسبة</th>
                <th>مكان الاستراحة</th>
                <th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($leaves as $leave)
                <tr>
                    <td>{{ $leave->employee?->self_number ?? '-' }}</td>
                    <td>{{ $leave->employee?->name ?? '-' }}</td>
                    <td>{{ $leave->employee?->branch?->name ?? '-' }}</td>
                    <td>{{ $leave->leave_type?->getLabel() ?? '-' }}</td>
                    <td>{{ $leave->start_date?->toDateString() }}</td>
                    <td>{{ $leave->end_date?->toDateString() }}</td>
                    <td>{{ $leave->return_date?->toDateString() }}</td>
                    <td>{{ $leave->counted_days }} يوم</td>
                    <td>{{ $leave->rest_location }}</td>
                    <td>{{ $leave->status?->getLabel() ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
