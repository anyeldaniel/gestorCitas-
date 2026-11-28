<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notificacion extends Model
{
    protected $table = 'notificaciones';

    protected $fillable = ['user_id', 'tipo', 'titulo', 'mensaje', 'data', 'leida_at'];

    protected $casts = [
        'data'     => 'array',
        'leida_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeNoLeidas($q)
    {
        return $q->whereNull('leida_at');
    }

    public function marcarLeida(): void
    {
        if (is_null($this->leida_at)) {
            $this->update(['leida_at' => now()]);
        }
    }

    public function icono(): string
    {
        return match ($this->tipo) {
            // Citas
            'cita_nueva'                => 'calendar-plus',
            'cita_confirmada'           => 'check-circle-2',
            'cita_cancelada'            => 'x-circle',
            'cita_en_curso'             => 'play-circle',
            'cita_completada'           => 'check-check',
            'cita_reprogramada'         => 'calendar-clock',
            'cita_no_asistida'          => 'user-x',
            'cita_pendiente_confirmacion' => 'clock',
            'cita_asignada'             => 'user-check',
            'recordatorio_cita'         => 'alarm-clock',
            // Pagos
            'pago_registrado'           => 'receipt',
            'pago_aprobado'             => 'badge-check',
            'pago_rechazado'            => 'ban',
            'pago_pendiente_verificar'  => 'hourglass',
            // Reembolsos
            'reembolso_por_definir'     => 'circle-dollar-sign',
            'reembolso_completado'      => 'hand-coins',
            // Cuenta
            'bienvenida'                => 'sparkles',
            'password_cambiada'         => 'key-round',
            'perfil_actualizado'        => 'user-pen',
            'cuenta_verificada'         => 'shield-check',
            // Sistema
            'nueva_resena'              => 'star',
            'aviso_sistema'             => 'megaphone',
            default                     => 'bell',
        };
    }

    public function color(): string
    {
        return match ($this->tipo) {
            'cita_cancelada',
            'cita_no_asistida',
            'pago_rechazado'            => 'rojo',
            'reembolso_por_definir'     => 'rojo',
            'cita_confirmada',
            'cita_completada',
            'pago_aprobado',
            'reembolso_completado',
            'cuenta_verificada'         => 'verde',
            'cita_en_curso',
            'cita_reprogramada',
            'recordatorio_cita'         => 'azul',
            'cita_nueva',
            'cita_asignada',
            'bienvenida'                => 'violeta',
            'pago_registrado',
            'pago_pendiente_verificar',
            'cita_pendiente_confirmacion' => 'amarillo',
            'nueva_resena'              => 'amarillo',
            default                     => 'gris',
        };
    }
}