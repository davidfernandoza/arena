{{--
    Plantilla HTML de todos los correos de Arena (App\Support\BrandedMail), con la
    identidad visual: índigo eléctrico + ámbar, Syne en títulos e Instrument Sans en texto
    (con fuentes del sistema de respaldo: Gmail y Outlook no cargan fuentes web).
    Tablas + estilos en línea: es lo que respetan Gmail, Outlook y Apple Mail.
    La versión de texto plano está en branded-text.blade.php (cada correo lleva las dos).
--}}
@php
    $display = "'Syne', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
    $body = "'Instrument Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
    $mono = "'JetBrains Mono', 'SFMono-Regular', Menlo, Consolas, 'Liberation Mono', monospace";
@endphp
<!DOCTYPE html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $subject }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Instrument+Sans:wght@400;600&family=JetBrains+Mono:wght@500&display=swap">
</head>
<body style="margin:0; padding:0; background-color:#f9fafc; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">
    {{-- Preheader: se ve en la bandeja junto al asunto, oculto dentro del correo. --}}
    @if ($preheader !== '')
        <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#f9fafc; opacity:0;">
            {{ $preheader }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;
        </div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f9fafc;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">
                    {{-- Encabezado: ícono del arco (PNG público; SVG no se ve en Gmail/Outlook) + "aren" y la "a" en ámbar --}}
                    <tr>
                        <td align="center" style="padding:0 0 24px 0;">
                            <a href="{{ $appUrl }}" style="text-decoration:none;">
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                    <tr>
                                        <td width="34" valign="middle">
                                            <img src="{{ $markUrl }}" width="34" height="34" alt="" style="display:block; width:34px; height:34px; border:0; border-radius:8px;">
                                        </td>
                                        <td style="padding-left:10px; font-family:{{ $display }}; font-size:26px; font-weight:800; letter-spacing:-0.5px; line-height:34px; color:{{ $brandDark }};">aren<span style="color:{{ $accentColor }};">a</span></td>
                                    </tr>
                                </table>
                            </a>
                        </td>
                    </tr>

                    {{-- Tarjeta principal con franja índigo arriba --}}
                    <tr>
                        <td style="background-color:#ffffff; border:1px solid #dbdfe8; border-top:4px solid {{ $brandColor }}; border-radius:12px; padding:40px 36px; font-family:{{ $body }}; color:#0a101d;">
                            @if ($greeting !== '')
                                <h1 style="margin:0 0 20px 0; font-family:{{ $display }}; font-size:22px; line-height:30px; font-weight:700; letter-spacing:-0.3px; color:#0a101d;">{{ $greeting }}</h1>
                            @endif

                            @foreach ($intro as $line)
                                <p style="margin:0 0 16px 0; font-size:15px; line-height:24px; color:#475369;">{{ $line }}</p>
                            @endforeach

                            @if ($code)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px 0;">
                                    <tr>
                                        <td align="center" bgcolor="{{ $brandSoft }}" style="background-color:{{ $brandSoft }}; border:1px solid #abcaff; border-radius:10px; padding:22px 12px;">
                                            <span style="font-family:{{ $mono }}; font-size:32px; line-height:40px; font-weight:500; letter-spacing:8px; color:{{ $brandColor }};">{{ $code }}</span>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @if ($action)
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:8px auto 24px auto;">
                                    <tr>
                                        <td align="center" bgcolor="{{ $brandColor }}" style="border-radius:8px;">
                                            <a href="{{ $action['url'] }}" target="_blank" style="display:inline-block; padding:13px 28px; font-family:{{ $body }}; font-size:15px; font-weight:600; line-height:20px; color:#ffffff; text-decoration:none; border-radius:8px; background-color:{{ $brandColor }};">
                                                {{ $action['text'] }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @foreach ($outro as $line)
                                <p style="margin:0 0 12px 0; font-size:14px; line-height:22px; color:#7f8696;">{{ $line }}</p>
                            @endforeach

                            @if ($action)
                                <p style="margin:24px 0 0 0; padding-top:20px; border-top:1px solid #dbdfe8; font-size:12px; line-height:18px; color:#7f8696; word-break:break-all;">
                                    Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
                                    <a href="{{ $action['url'] }}" style="color:{{ $brandColor }}; text-decoration:underline;">{{ $action['url'] }}</a>
                                </p>
                            @endif
                        </td>
                    </tr>

                    {{-- Pie --}}
                    <tr>
                        <td align="center" style="padding:24px 16px 0 16px; font-family:{{ $body }}; font-size:12px; line-height:18px; color:#7f8696;">
                            Este correo lo envió {{ $appName }} automáticamente. No respondas a este mensaje.<br>
                            &copy; {{ date('Y') }} {{ $appName }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
