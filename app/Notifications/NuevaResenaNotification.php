<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NuevaResenaNotification extends Notification
{
    use Queueable;

    protected string $clienteNombre;
    protected ?string $servicio;
    protected int $estrellas;

    public function __construct(string $clienteNombre, ?string $servicio = null, int $estrellas = 5)
    {
        $this->clienteNombre = $clienteNombre;
        $this->servicio = $servicio;
        $this->estrellas = $estrellas;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        $detalle = $this->servicio ? " sobre {$this->servicio}" : '';

        return (new WebPushMessage)
            ->title('⭐ Nueva reseña')
            ->icon('/icons/icon-192x192.png')
            ->body("{$this->clienteNombre} dejó una reseña de {$this->estrellas}★{$detalle}.")
            ->action('Ver reportes', '/admin/reportes')
            ->data(['url' => '/admin/reportes']);
    }
}