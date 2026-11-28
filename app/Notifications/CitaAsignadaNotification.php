<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use App\Models\Cita;
use Carbon\Carbon;

class CitaAsignadaNotification extends Notification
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
        $servicio = $this->cita->servicio->nombre_servicio ?? 'el servicio';

        return (new WebPushMessage)
            ->title('📋 Nueva cita asignada')
            ->icon('/icons/icon-192x192.png')
            ->body("Se te asignó: {$servicio} con {$clienteNombre} el {$fecha} a las {$hora}.")
            ->action('Ver agenda', '/agenda')
            ->data(['url' => '/agenda', 'cita_id' => $this->cita->id]);
    }
}