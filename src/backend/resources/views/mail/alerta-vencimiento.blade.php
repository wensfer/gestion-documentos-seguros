<x-mail::message>
# Alerta de vencimiento: {{ $umbral }} días

Hola, {{ $destinatario }}.

El documento **{{ $documento->codigo }} — {{ $documento->nombre }}** del cliente **{{ $cliente }}** vence el **{{ $documento->fecha_vencimiento->format('d/m/Y') }}** ({{ $diasRestantes }} {{ $diasRestantes === 1 ? 'día' : 'días' }} restantes).

Usted es el responsable de este documento. Revise su renovación con tiempo.

<x-mail::button :url="$url">
Ver el documento
</x-mail::button>

Este aviso también está en el panel de alertas del sistema.

Sistema de gestión de documentos de seguros
</x-mail::message>
