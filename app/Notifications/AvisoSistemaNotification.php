<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class AvisoSistemaNotification extends Notification
{
    use Queueable;

    protected string $titulo;
    protected string $mensaje;

    public function __construct(string $titulo, string $mensaje)
    {
        $this->titulo = $titulo;
        $this->mensaje = $mensaje;
    }

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title('📢 ' . $this->titulo)
            ->icon('/icons/icon-192x192.png')
            ->body($this->mensaje)
            ->action('Abrir', '/')
            ->data(['url' => '/']);
    }
}