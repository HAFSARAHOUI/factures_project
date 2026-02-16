<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Export {{ $title }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #4F46E5;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #4F46E5;
            margin: 0;
            font-size: 24px;
        }
        .header .subtitle {
            color: #6B7280;
            font-size: 14px;
            margin-top: 5px;
        }
        .info {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #F9FAFB;
            border-radius: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table th {
            background-color: #4F46E5;
            color: white;
            text-align: left;
            padding: 10px;
            font-weight: bold;
        }
        table td {
            padding: 10px;
            border-bottom: 1px solid #E5E7EB;
        }
        table tr:nth-child(even) {
            background-color: #F9FAFB;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #6B7280;
            font-size: 10px;
            border-top: 1px solid #E5E7EB;
            padding-top: 10px;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Export {{ $title }}</h1>
        <div class="subtitle">Généré le {{ $date }}</div>
    </div>
    
    <div class="info">
        <strong>Nombre d'enregistrements :</strong> {{ count($data) }}<br>
        <strong>Format :</strong> PDF<br>
        <strong>Date de génération :</strong> {{ now()->format('d/m/Y H:i:s') }}
    </div>

    <table>
        <thead>
            <tr>
                @foreach(array_keys($data[0] ?? []) as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($data as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Document généré automatiquement par le système de gestion
    </div>
</body>
</html>