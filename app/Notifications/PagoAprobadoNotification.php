<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use App\Models\Pago;

class PagoAprobadoNotification extends Notification
{
    use Queueable;

    protected Pago $pago;

    public function __construct(Pago $pago)
    {
        $this->pago = $pago;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        $monto = number_format((float) $this->pago->monto_anticipado, 2);
        $esCliente = ($notifiable->id === $this->pago->cita->cliente_id);

        $body = $esCliente
            ? "Tu pago de \${$monto} fue aprobado. ¡Tu cita está confirmada!"
            : "El pago de \${$monto} fue aprobado correctamente.";

        return (new WebPushMessage)
            ->title('✅ Pago aprobado')
            ->icon('/icons/icon-192x192.png')
            ->body($body)
            ->action($esCliente ? 'Ver mis reservas' : 'Ver pagos', $esCliente ? '/mis-reservas' : '/pago/verificar')
            ->data(['url' => $esCliente ? '/mis-reservas' : '/pago/verificar', 'pago_id' => $this->pago->id]);
    }
}