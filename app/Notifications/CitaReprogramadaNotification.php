<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use App\Models\Cita;
use Carbon\Carbon;

class CitaReprogramadaNotification extends Notification
{
    use Queueable;

    protected Cita $cita;
    protected ?string $fechaAnterior;
    protected ?string $horaAnterior;

    public function __construct(Cita $cita, ?string $fechaAnterior = null, ?string $horaAnterior = null)
    {
        $this->cita = $cita;
        $this->fechaAnterior = $fechaAnterior;
        $this->horaAnterior = $horaAnterior;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        $fecha = Carbon::parse($this->cita->fecha)->locale('es')->translatedFormat('d \d\e F');
        $hora = Carbon::parse($this->cita->hora)->format('H:i');

        $mensaje = "Tu cita fue reprogramada. Nuevo horario: {$fecha} a las {$hora}.";

        if ($this->fechaAnterior && $this->horaAnterior) {
            $fechaAnt = Carbon::parse($this->fechaAnterior)->locale('es')->translatedFormat('d \d\e F');
            $mensaje .= " Antes: {$fechaAnt} a las {$this->horaAnterior}.";
        }

        $esCliente = ($notifiable->id === $this->cita->cliente_id);

        return (new WebPushMessage)
            ->title('🔄 Cita reprogramada')
            ->icon('/icons/icon-192x192.png')
            ->body($mensaje)
            ->action($esCliente ? 'Ver mis reservas' : 'Ver agenda', $esCliente ? '/mis-reservas' : '/agenda')
            ->data(['url' => $esCliente ? '/mis-reservas' : '/agenda', 'cita_id' => $this->cita->id]);
    }
}