<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>تقرير المواد المورّدة - {{ $supplier->name }}</title>
    <link rel="stylesheet" href="{{public_path('css/reports.css')}}">
    <style>
        @font-face {
            font-family: 'almarai';
            font-style: normal;
            font-weight: bold;
            src: url('{{ storage_path('fonts/Almarai-ExtraBold.ttf') }}') format('truetype');
        }
        body { font-family: 'almarai', sans-serif; color: #1a2b3c; margin: 0; padding: 0; }
        .header-container { width: 100%; margin-bottom: 20px; }
        .logo-cell { text-align: left; margin-bottom: 10px; }
        .logo { max-height: 75px; width: auto; }
        .main-title { text-align: center; font-size: 30px; font-weight: bold; color: #0f3d3e; margin: 10px 0; }
        .meta-box { border: 0px solid #2b4c59; border-radius: 8px; padding: 3px; margin: 0 auto 10px auto; width: 95%; }
        .meta-table { width: 100%; border-collapse: collapse; }
        .meta-table td { vertical-align: middle; font-size: 14px; }
        .meta-left { text-align: right; width: 45%; }
        .label-text { font-weight: bold; color: #1a2b3c; margin-left: 8px; }
        .value-text { color: #2c3e50; font-weight: bold; }
        .header-line { border-bottom: 2px solid #2b4c59; margin-bottom: 5px; width: 100%; }
        .client-name, .project-name { font-size: 14px; font-weight: bold; margin: 5px 0; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.data-table th { background-color: #f2f2f2; padding: 8px; border: 1px solid #ddd; text-align: center; font-size: 12px; }
        table.data-table td { padding: 6px 8px; border: 1px solid #ddd; text-align: center; font-size: 11px; }
        .summary-box { display: flex; justify-content: center; gap: 15px; margin: 15px 0; flex-wrap: wrap; }
        .summary-item { border: 1px solid #ddd; border-radius: 5px; padding: 10px 20px; text-align: center; }
        .summary-item .label { font-size: 12px; color: #666; }
        .summary-item .value { font-size: 18px; font-weight: bold; color: #0f3d3e; }
    </style>
</head>
<body>
    <div class="header-container">
        <div class="logo-cell">
            <img src="{{ $logo }}" class="logo" alt="شعار الشركة" />
        </div>
        <div class="main-title">تقرير المواد المورّدة</div>
        <div class="meta-box">
            <table class="meta-table">
                <tr>
                    <td class="meta-left">
                        <span class="label-text">التاريخ:</span>
                        <span class="value-text">{{ $report_date }}</span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="header-line"></div>
    </div>

    <div class="client-name">المورد: {{ $supplier->name }} - {{ $supplier->address ?? '' }} - جوال: {{ $supplier->phone ?? '' }}</div>
    <div class="project-name">جميع المشاريع
        @if($start_date || $end_date)
            - الفترة: {{ $start_date ? \Carbon\Carbon::parse($start_date)->format('d/m/Y') : '' }}
            إلى {{ $end_date ? \Carbon\Carbon::parse($end_date)->format('d/m/Y') : '' }}
        @endif
    </div>

    <div class="summary-box">
        <div class="summary-item">
            <div class="label">عدد المواد</div>
            <div class="value">{{ $summary['materials_count'] }}</div>
        </div>
        <div class="summary-item">
            <div class="label">عدد الفواتير</div>
            <div class="value">{{ $summary['invoices_count'] }}</div>
        </div>
        <div class="summary-item">
            <div class="label">إجمالي الكمية</div>
            <div class="value">{{ number_format($summary['total_quantity'], 2) }}</div>
        </div>
        <div class="summary-item">
            <div class="label">إجمالي المبلغ</div>
            <div class="value">{{ number_format($summary['total_amount'], 2) }}</div>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>الفاتورة</th>
                <th>المشروع</th>
                <th>الكود</th>
                <th>المادة</th>
                <th>التصنيف</th>
                <th>الكمية</th>
                <th>الوحدة</th>
                <th>سعر الوحدة</th>
                <th>الإجمالي</th>
                <th>العملة</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($materials as $material)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($material->expense->date)->format('d/m/Y') }}</td>
                    <td>{{ $material->expense->invoice_number ?? '-' }}</td>
                    <td>{{ $material->expense->project->name ?? '-' }}</td>
                    <td>{{ $material->material->code ?? '-' }}</td>
                    <td>{{ $material->material->name_ar ?? '-' }}</td>
                    <td>{{ $material->material->category->name_ar ?? '-' }}</td>
                    <td>{{ number_format($material->quantity, 2) }}</td>
                    <td>{{ ['piece'=>'قطعة','meter'=>'متر','square_meter'=>'متر مربع','cubic_meter'=>'متر مكعب','ton'=>'طن','kg'=>'كيلوغرام','bag'=>'كيس','liter'=>'لتر','box'=>'صندوق','roll'=>'لفة','set'=>'مجموعة'][$material->unit] ?? $material->unit }}</td>
                    <td>{{ number_format($material->unit_price, 2) }}</td>
                    <td>{{ number_format($material->total_price, 2) }}</td>
                    <td>{{ $material->expense->currency->code ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
