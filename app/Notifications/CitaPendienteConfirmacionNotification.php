<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use App\Models\Cita;
use Carbon\Carbon;

class CitaPendienteConfirmacionNotification extends Notification
{
    use Queueable;

    protected Cita $cita;

    public function __construct(Cita $cita)
    {
        $this->cita = $cita;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        $fecha = Carbon::parse($this->cita->fecha)->locale('es')->translatedFormat('d \d\e F');
        $hora = Carbon::parse($this->cita->hora)->format('H:i');
        $clienteNombre = $this->cita->cliente->nombre ?? 'un cliente';

        return (new WebPushMessage)
            ->title('⏳ Cita pendiente de confirmación')
            ->icon('/icons/icon-192x192.png')
            ->body("{$clienteNombre} reservó para el {$fecha} a las {$hora}. Revisa y confirma.")
            ->action('Revisar agenda', '/agenda')
            ->data(['url' => '/agenda', 'cita_id' => $this->cita->id]);
    }
}