<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use App\Models\Pago;

class PagoRegistradoNotification extends Notification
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
        $this->pago->loadMissing('cita.cliente');
        $clienteNombre = $this->pago->cita->cliente->nombre ?? 'un cliente';
        $monto = number_format((float) $this->pago->monto_anticipado, 2);

        return (new WebPushMessage)
            ->title('💳 Pago registrado')
            ->icon('/icons/icon-192x192.png')
            ->body("{$clienteNombre} registró un pago de \${$monto}. Pendiente de verificación.")
            ->action('Verificar pago', '/pago/verificar')
            ->data(['url' => '/pago/verificar', 'pago_id' => $this->pago->id]);
    }
}