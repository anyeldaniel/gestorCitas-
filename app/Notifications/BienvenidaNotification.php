<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class BienvenidaNotification extends Notification
{
    use Queueable;

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title('✨ ¡Bienvenido a The Beauty Room!')
            ->icon('/icons/icon-192x192.png')
            ->body('Tu cuenta ha sido creada. Explora nuestros servicios y agenda tu primera cita.')
            ->action('Explorar catálogo', '/catalogo')
            ->data(['url' => '/catalogo']);
    }
}