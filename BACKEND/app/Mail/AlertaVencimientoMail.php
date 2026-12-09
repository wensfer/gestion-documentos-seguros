<?php

namespace App\Mail;

use App\Models\Alerta;
use App\Models\Documento;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso por correo de una alerta de vencimiento (RF-18, HU-018, SOL-17).
 *
 * Lleva los mismos datos que la alerta en el sistema (HU-008 CA-08): documento,
 * cliente, umbral, fecha de vencimiento y días restantes. No adjunta las copias
 * digitales ni datos personales del cliente más allá de su nombre (RNF-04).
 */
class AlertaVencimientoMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Alerta $alerta) {}

    public function envelope(): Envelope
    {
        $documento = $this->alerta->documento;

        return new Envelope(
            subject: "Alerta de {$this->alerta->umbral} días: {$documento->codigo} vence el {$documento->fecha_vencimiento->format('d/m/Y')}",
        );
    }

    public function content(): Content
    {
        $documento = $this->alerta->documento;

        return new Content(
            markdown: 'mail.alerta-vencimiento',
            with: [
                'destinatario' => $this->alerta->destinatario->nombreCompleto(),
                'documento' => $documento,
                'cliente' => $documento->cliente?->nombre_razon_social,
                'umbral' => $this->alerta->umbral,
                'diasRestantes' => Documento::diasRestantes($documento->fecha_vencimiento, now()),
                'url' => rtrim((string) config('app.frontend_url'), '/')."/documentos/{$documento->id}",
            ],
        );
    }
}
