<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Нова заявка з сайту #{{ $submission->id }}</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #1a1a1a; border-bottom: 2px solid #eee; padding-bottom: 10px;">
        Нова заявка #{{ $submission->id }} ({{ $submission->form_name ?: 'Форма сайту' }})
    </h2>
    
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
        <tr>
            <td style="padding: 8px 0; font-weight: bold; width: 140px;">Ім'я:</td>
            <td style="padding: 8px 0;">{{ $submission->name ?: '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Телефон:</td>
            <td style="padding: 8px 0;">{{ $submission->phone ?: '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Email:</td>
            <td style="padding: 8px 0;">{{ $submission->email ?: '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Джерело:</td>
            <td style="padding: 8px 0;">{{ $submission->source ?: 'site' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Форма:</td>
            <td style="padding: 8px 0;">{{ $submission->form_name ?: '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 8px 0; font-weight: bold;">Дата / Час:</td>
            <td style="padding: 8px 0;">{{ $submission->created_at ? $submission->created_at->format('Y-m-d H:i:s') : date('Y-m-d H:i:s') }}</td>
        </tr>
    </table>

    @if(!empty($submission->payload) && is_array($submission->payload))
        <h3 style="color: #444; margin-top: 20px;">Додаткові дані:</h3>
        <table style="width: 100%; border-collapse: collapse; background: #f9f9f9; padding: 10px;">
            @foreach($submission->payload as $key => $value)
                @if(!in_array($key, ['_token', 'name', 'phone', 'email', 'form', 'source']))
                    <tr>
                        <td style="padding: 6px 10px; font-weight: bold; border-bottom: 1px solid #eee;">{{ $key }}:</td>
                        <td style="padding: 6px 10px; border-bottom: 1px solid #eee;">
                            @if(is_array($value))
                                <pre style="margin: 0; font-size: 12px;">{{ json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                            @else
                                {{ $value }}
                            @endif
                        </td>
                    </tr>
                @endif
            @endforeach
        </table>
    @endif
</body>
</html>
