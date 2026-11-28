<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PasswordCambiadaNotification extends Notification
{
    use Queueable;

    public function via($notifiable)
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title('🔑 Contraseña actualizada')
            ->icon('/icons/icon-192x192.png')
            ->body('Tu contraseña fue cambiada correctamente. Si no fuiste tú, contacta soporte inmediatamente.')
            ->action('Ir al inicio', '/')
            ->data(['url' => '/']);
    }
}