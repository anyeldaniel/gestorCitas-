<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use App\Models\Cita;
use Carbon\Carbon;

class RecordatorioCitaNotification extends Notification
{
    use Queueable;

    protected Cita $cita;
    protected string $ventana;

    public function __construct(Cita $cita, string $ventana = '24h')
    {
        $this->cita = $cita;
        $this->ventana = $ventana;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        $fecha = Carbon::parse($this->cita->fecha)->locale('es')->translatedFormat('d \d\e F');
        $hora = Carbon::parse($this->cita->hora)->format('H:i');
        $etiqueta = $this->ventana === '1h' ? 'en 1 hora' : 'mañana';

        return (new WebPushMessage)
            ->title('⏰ Recordatorio de cita')
            ->icon('/icons/icon-192x192.png')
            ->body("Recuerda tu cita {$etiqueta}: {$fecha} a las {$hora}. ¡Te esperamos!")
            ->action('Ver detalles', '/mis-reservas')
            ->data(['url' => '/mis-reservas', 'cita_id' => $this->cita->id]);
    }
}