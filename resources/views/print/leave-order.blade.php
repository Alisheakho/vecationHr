<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>أمر إجازة #{{ $leave->id }}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Arial, sans-serif; margin: 36px; color: #111; line-height: 1.8; }
        .card { border: 2px solid #222; padding: 28px; max-width: 760px; margin: auto; }
        h1 { text-align: center; border-bottom: 1px solid #ccc; padding-bottom: 10px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; }
        .row { border-bottom: 1px dashed #ddd; padding: 6px 0; }
        .label { font-weight: bold; }
        .footer { margin-top: 40px; display: flex; justify-content: space-between; }
        .actions { max-width: 760px; margin: 0 auto 14px auto; text-align: left; }
        @media print { .actions { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()" style="padding:8px 16px; cursor:pointer;">طباعة أمر الإجازة</button>
    </div>
    <div class="card">
        <h1>أمر منح إجازة رقم ({{ $leave->id }})</h1>
        <div class="grid">
            <div class="row"><span class="label">الاسم:</span> {{ $leave->employee?->name }}</div>
            <div class="row"><span class="label">الرقم الذاتي:</span> {{ $leave->employee?->self_number }}</div>
            <div class="row"><span class="label">الرتبة:</span> {{ $leave->employee?->rank?->name }}</div>
            <div class="row"><span class="label">الفرع:</span> {{ $leave->employee?->branch?->name }}</div>
            <div class="row"><span class="label">نوع الإجازة:</span> {{ $leave->leave_type?->getLabel() }}</div>
            <div class="row"><span class="label">الأيام المحتسبة:</span> {{ $leave->counted_days }} يوم</div>
            <div class="row"><span class="label">تاريخ البداية:</span> {{ $leave->start_date?->toDateString() }}</div>
            <div class="row"><span class="label">تاريخ النهاية:</span> {{ $leave->end_date?->toDateString() }}</div>
            <div class="row"><span class="label">تاريخ الالتحاق:</span> {{ $leave->return_date?->toDateString() }}</div>
            <div class="row"><span class="label">مكان الاستراحة (للاستدعاء):</span> {{ $leave->rest_location }}</div>
        </div>
        @if($leave->notes)
            <div class="row" style="margin-top:12px;"><span class="label">ملاحظات:</span> {{ $leave->notes }}</div>
        @endif
        <div class="footer">
            <div>تاريخ الإصدار: {{ now()->format('Y-m-d') }}</div>
            <div>توقيع أدمن الموارد / القائد</div>
        </div>
    </div>
</body>
</html>
