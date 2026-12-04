<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Raport {{ $reportData['student']->name ?? '' }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=noto-naskh-arabic:400,500,600,700&display=swap" rel="stylesheet">
    <style>
        html, body { margin: 0; padding: 0; background: #fff; }
    </style>
</head>
<body>
    @include('report-cards.partials.arabic-template', ['reportData' => $reportData])
</body>
</html>
