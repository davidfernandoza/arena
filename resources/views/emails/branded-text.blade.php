{{-- Versión de texto plano de los correos (App\Support\BrandedMail). Sin HTML: se usa {!! !!} para no convertir & en &amp;. --}}
{!! $appName !!}

@if ($greeting !== '')
{!! $greeting !!}

@endif
@foreach ($intro as $line)
{!! $line !!}

@endforeach
@if ($code)
Tu código: {!! $code !!}

@endif
@if ($action)
{!! $action['text'] !!}: {!! $action['url'] !!}

@endif
@foreach ($outro as $line)
{!! $line !!}

@endforeach
--
Este correo lo envió {!! $appName !!} automáticamente. No respondas a este mensaje.
{!! $appUrl !!}
