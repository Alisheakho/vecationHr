<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>كشف الموظفين وأرصدة الإجازات</title>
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
    <h1>كشف الموظفين وأرصدة الإجازات</h1>
    <div class="meta">تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
    <table>
        <thead>
            <tr>
                <th>الرقم الذاتي</th>
                <th>الاسم</th>
                <th>الرتبة</th>
                <th>الفرع</th>
                <th>المسمى الوظيفي</th>
                <th>طبيعة الدوام</th>
                <th>الإقامة</th>
                <th>الرصيد المتبقي</th>
                <th>التعويضي</th>
                <th>عدد الإجازات</th>
                <th>بداية آخر إجازة</th>
                <th>نهاية آخر إجازة</th>
            </tr>
        </thead>
        <tbody>
            @foreach($employees as $emp)
                <tr>
                    <td>{{ $emp->self_number }}</td>
                    <td>{{ $emp->name }}</td>
                    <td>{{ $emp->rank?->name ?? '-' }}</td>
                    <td>{{ $emp->branch?->name ?? '-' }}</td>
                    <td>{{ $emp->job_title }}</td>
                    <td>{{ $emp->work_nature?->getLabel() ?? '-' }}</td>
                    <td>{{ $emp->residence }}</td>
                    <td>{{ $emp->available_annual_balance }} يوم</td>
                    <td>{{ $emp->compensatory_balance }} يوم</td>
                    <td>{{ $emp->taken_leaves_count }}</td>
                    <td>{{ $emp->latestLeave?->start_date?->toDateString() ?? '-' }}</td>
                    <td>{{ $emp->latestLeave?->end_date?->toDateString() ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
