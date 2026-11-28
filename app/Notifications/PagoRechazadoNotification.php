<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use App\Models\Pago;

class PagoRechazadoNotification extends Notification
{
    use Queueable;

    protected Pago $pago;
    protected ?string $motivo;

    public function __construct(Pago $pago, ?string $motivo = null)
    {
        $this->pago = $pago;
        $this->motivo = $motivo;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        $mensaje = 'Tu comprobante de pago no pudo ser validado.';
        if ($this->motivo) {
            $mensaje .= ' Motivo: ' . $this->motivo . '.';
        }
        $mensaje .= ' Por favor, sube un comprobante válido.';

        return (new WebPushMessage)
            ->title('❌ Comprobante rechazado')
            ->icon('/icons/icon-192x192.png')
            ->body($mensaje)
            ->action('Ver mis reservas', '/mis-reservas')
            ->data(['url' => '/mis-reservas', 'pago_id' => $this->pago->id]);
    }
}