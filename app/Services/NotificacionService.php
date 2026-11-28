<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\Notificacion;
use App\Models\Pago;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NotificacionService
{
    /* ============ Helpers ============ */

    private static function adminsYRecepcion(): Collection
    {
        return User::whereIn('rol', ['admin', 'recepcion'])->get();
    }

    private static function destinatariosInternos(Cita $cita): Collection
    {
        return self::adminsYRecepcion()
            ->when($cita->trabajador, fn ($c) => $c->push($cita->trabajador))
            ->filter()
            ->unique('id')
            ->values();
    }

    private static function trabajadoresDeCita(Cita $cita): Collection
    {
        $trabajadoresPivote = $cita->servicios()
            ->pluck('cita_servicio.trabajador_id')
            ->filter()
            ->unique()
            ->values();

        $trabajadores = User::whereIn('id', $trabajadoresPivote)->get();

        if ($trabajadores->isEmpty() && $cita->trabajador) {
            $trabajadores = collect([$cita->trabajador]);
        }

        return $trabajadores;
    }

    private static function formatearCita(Cita $cita): string
    {
        $servicio = $cita->servicio->nombre_servicio ?? 'el servicio';
        $fecha    = Carbon::parse($cita->fecha)->locale('es')->translatedFormat('d \d\e F');
        $hora     = Carbon::parse($cita->hora)->format('H:i');

        return "{$servicio} · {$fecha} a las {$hora}";
    }

    private static function crearPara(Collection $usuarios, string $tipo, string $titulo, string $mensaje, array $data = []): void
    {
        foreach ($usuarios as $u) {
            Notificacion::create([
                'user_id' => $u->id,
                'tipo'    => $tipo,
                'titulo'  => $titulo,
                'mensaje' => $mensaje,
                'data'    => $data,
            ]);
        }
    }

    /* ============ Citas ============ */

    public static function citaNueva(Cita $cita): void
    {
        $trabajadores = self::trabajadoresDeCita($cita);

        $destinatarios = self::adminsYRecepcion()
            ->merge($trabajadores)
            ->filter()
            ->unique('id')
            ->values();

        $clienteNombre = strip_tags($cita->cliente->nombre ?? 'un cliente');

        self::crearPara(
            $destinatarios,
            'cita_nueva',
            'Nueva cita agendada',
            "{$clienteNombre} agendó " . self::formatearCita($cita),
            ['cita_id' => $cita->id]
        );
    }

    public static function citaConfirmada(Cita $cita): void
    {
        $destinatarios = collect([$cita->cliente, $cita->trabajador])
            ->filter()
            ->unique('id');

        self::crearPara(
            $destinatarios,
            'cita_confirmada',
            'Cita confirmada',
            'Tu cita de ' . self::formatearCita($cita) . ' ha sido confirmada.',
            ['cita_id' => $cita->id]
        );
    }

    public static function citaCancelada(Cita $cita, ?string $motivo = null): void
    {
        $trabajadores = self::trabajadoresDeCita($cita);

        $destinatarios = collect([$cita->cliente])
            ->merge($trabajadores)
            ->merge(self::adminsYRecepcion())
            ->filter()
            ->unique('id')
            ->values();

        $motivoTexto = $motivo ? " Motivo: {$motivo}" : '';

        self::crearPara(
            $destinatarios,
            'cita_cancelada',
            'Cita cancelada',
            'La cita de ' . self::formatearCita($cita) . ' fue cancelada.' . $motivoTexto,
            ['cita_id' => $cita->id, 'motivo' => $motivo]
        );
    }

    public static function reembolsoPorDefinir(Cita $cita): Collection
    {
        $destinatarios = self::adminsYRecepcion();

        self::crearPara(
            $destinatarios,
            'reembolso_por_definir',
            'Reembolso pendiente de definir',
            "El trabajador canceló la cita de "
                . ($cita->cliente->nombre ?? 'un cliente')
                . ' y se debe indicar el importe del reembolso. Motivo: '
                . $cita->motivo_cancelacion,
            ['cita_id' => $cita->id, 'motivo' => $cita->motivo_cancelacion]
        );

        return $destinatarios;
    }

    public static function reembolsoDefinido(Pago $pago): void
    {
        $pago->loadMissing('cita.cliente');
        $cliente = $pago->cita?->cliente;

        if (!$cliente) {
            return;
        }

        $monto = number_format((float) $pago->monto_reembolso, 2);

        self::crearPara(
            collect([$cliente]),
            'reembolso_completado',
            'Reembolso definido',
            "Se ha definido un reembolso de \${$monto} para tu cita. Pronto se procesará.",
            ['cita_id' => $pago->cita_id, 'pago_id' => $pago->id, 'monto_reembolso' => $pago->monto_reembolso]
        );
    }

    public static function reembolsoCompletado(Pago $pago): void
    {
        $pago->loadMissing('cita.cliente');
        $cliente = $pago->cita?->cliente;

        if (!$cliente) {
            throw new \RuntimeException('No se pudo notificar el reembolso porque la cita no tiene un cliente asociado.');
        }

        $monto = number_format((float) $pago->monto_reembolso, 2);

        self::crearPara(
            collect([$cliente]),
            'reembolso_completado',
            'Reembolso completado',
            "El reembolso de \${$monto} por tu cita fue completado.",
            ['cita_id' => $pago->cita_id, 'pago_id' => $pago->id, 'monto_reembolso' => $pago->monto_reembolso]
        );
    }

    public static function cambioEstado(Cita $cita, string $nuevoEstado): void
    {
        $tipo = match ($nuevoEstado) {
            'confirmada' => 'cita_confirmada',
            'en curso'   => 'cita_en_curso',
            'completada' => 'cita_completada',
            'no asistida' => 'cita_no_asistida',
            default      => null,
        };

        if (!$tipo) return;

        $titulo = match ($nuevoEstado) {
            'confirmada' => 'Cita confirmada',
            'en curso'   => 'Tu cita está en curso',
            'completada' => 'Cita completada',
            'no asistida' => 'Cita no asistida',
        };

        $trabajadores = self::trabajadoresDeCita($cita);

        $destinatarios = collect([$cita->cliente])
            ->merge($trabajadores)
            ->filter()
            ->unique('id')
            ->values();

        self::crearPara(
            $destinatarios,
            $tipo,
            $titulo,
            self::formatearCita($cita),
            ['cita_id' => $cita->id, 'estado' => $nuevoEstado]
        );
    }

    /**
     * Cita reprogramada → cliente + trabajadores + admin/recepción.
     */
    public static function citaReprogramada(Cita $cita, ?string $fechaAnterior = null, ?string $horaAnterior = null): void
    {
        $trabajadores = self::trabajadoresDeCita($cita);

        $destinatarios = collect([$cita->cliente])
            ->merge($trabajadores)
            ->merge(self::adminsYRecepcion())
            ->filter()
            ->unique('id')
            ->values();

        $mensaje = 'Tu cita fue reprogramada. Nuevo horario: ' . self::formatearCita($cita) . '.';
        if ($fechaAnterior && $horaAnterior) {
            $fechaAnt = Carbon::parse($fechaAnterior)->locale('es')->translatedFormat('d \d\e F');
            $mensaje .= " Antes: {$fechaAnt} a las {$horaAnterior}.";
        }

        self::crearPara(
            $destinatarios,
            'cita_reprogramada',
            'Cita reprogramada',
            $mensaje,
            [
                'cita_id'         => $cita->id,
                'fecha_anterior'  => $fechaAnterior,
                'hora_anterior'   => $horaAnterior,
            ]
        );
    }

    /**
     * Cita pendiente de confirmación → admin + recepción (para aprobar).
     */
    public static function citaPendienteConfirmacion(Cita $cita): void
    {
        $destinatarios = self::adminsYRecepcion();

        $clienteNombre = strip_tags($cita->cliente->nombre ?? 'un cliente');

        self::crearPara(
            $destinatarios,
            'cita_pendiente_confirmacion',
            'Cita pendiente de confirmación',
            "{$clienteNombre} reservó " . self::formatearCita($cita) . '. Revisa y confirma.',
            ['cita_id' => $cita->id]
        );
    }

    /**
     * Cita asignada al terapeuta → solo al trabajador asignado.
     */
    public static function citaAsignada(Cita $cita): void
    {
        $trabajadores = self::trabajadoresDeCita($cita);

        self::crearPara(
            $trabajadores,
            'cita_asignada',
            'Nueva cita asignada',
            'Se te asignó ' . self::formatearCita($cita) . '.',
            ['cita_id' => $cita->id]
        );
    }

    /**
     * Recordatorio de cita → cliente (y opcionalmente terapeuta).
     */
    public static function recordatorioCita(Cita $cita, string $ventana = '24h'): void
    {
        $destinatarios = collect([$cita->cliente])
            ->merge(self::trabajadoresDeCita($cita))
            ->filter()
            ->unique('id')
            ->values();

        $etiqueta = $ventana === '1h' ? 'en 1 hora' : 'mañana';

        self::crearPara(
            $destinatarios,
            'recordatorio_cita',
            'Recordatorio de cita',
            'Recuerda tu cita ' . $etiqueta . ': ' . self::formatearCita($cita) . '.',
            ['cita_id' => $cita->id, 'ventana' => $ventana]
        );
    }

    /* ============ Pagos ============ */

    /**
     * Pago registrado (cliente subió comprobante) → admin + recepción.
     */
    public static function pagoRegistrado(Pago $pago): void
    {
        $pago->loadMissing('cita.cliente');
        $clienteNombre = strip_tags($pago->cita->cliente->nombre ?? 'un cliente');

        self::crearPara(
            self::adminsYRecepcion(),
            'pago_registrado',
            'Pago registrado',
            "{$clienteNombre} registró un pago. Pendiente de verificación.",
            ['pago_id' => $pago->id, 'cita_id' => $pago->cita_id]
        );
    }

    /**
     * Alias semántico: pago pendiente de verificar → admin + recepción.
     */
    public static function pagoPendienteVerificar(Pago $pago): void
    {
        $pago->loadMissing('cita.cliente');
        $clienteNombre = strip_tags($pago->cita->cliente->nombre ?? 'un cliente');

        self::crearPara(
            self::adminsYRecepcion(),
            'pago_pendiente_verificar',
            'Comprobante pendiente de verificar',
            "{$clienteNombre} subió un comprobante de pago que requiere verificación.",
            ['pago_id' => $pago->id, 'cita_id' => $pago->cita_id]
        );
    }

    /**
     * Pago aprobado → cliente + admin + recepción.
     */
    public static function pagoAprobado(Pago $pago): void
    {
        $pago->loadMissing('cita.cliente');
        $cliente = $pago->cita?->cliente;

        $destinatarios = self::adminsYRecepcion()
            ->when($cliente, fn ($c) => $c->push($cliente))
            ->filter()
            ->unique('id')
            ->values();

        $monto = number_format((float) $pago->monto_anticipado, 2);

        self::crearPara(
            $destinatarios,
            'pago_aprobado',
            'Pago aprobado',
            "El pago de \${$monto} fue aprobado correctamente.",
            ['pago_id' => $pago->id, 'cita_id' => $pago->cita_id, 'monto' => $pago->monto_anticipado]
        );
    }

    /**
     * Pago rechazado → cliente.
     */
    public static function pagoRechazado(Pago $pago, ?string $motivo = null): void
    {
        $pago->loadMissing('cita.cliente');
        $cliente = $pago->cita?->cliente;

        if (!$cliente) {
            return;
        }

        $motivoTexto = $motivo ? " Motivo: {$motivo}." : '';

        self::crearPara(
            collect([$cliente]),
            'pago_rechazado',
            'Comprobante rechazado',
            'Tu comprobante de pago no pudo ser validado.' . $motivoTexto,
            ['pago_id' => $pago->id, 'cita_id' => $pago->cita_id, 'motivo' => $motivo]
        );
    }

    /* ============ Cuenta / Usuario ============ */

    public static function bienvenida(User $user): void
    {
        self::crearPara(
            collect([$user]),
            'bienvenida',
            '¡Bienvenido a The Beauty Room!',
            'Tu cuenta ha sido creada. Explora nuestros servicios y agenda tu primera cita.',
            ['user_id' => $user->id]
        );
    }

    public static function passwordCambiada(User $user): void
    {
        self::crearPara(
            collect([$user]),
            'password_cambiada',
            'Contraseña actualizada',
            'Tu contraseña fue cambiada correctamente. Si no fuiste tú, contacta soporte.',
            ['user_id' => $user->id]
        );
    }

    public static function perfilActualizado(User $user): void
    {
        self::crearPara(
            collect([$user]),
            'perfil_actualizado',
            'Perfil actualizado',
            'Los datos de tu perfil fueron actualizados correctamente.',
            ['user_id' => $user->id]
        );
    }

    public static function cuentaVerificada(User $user): void
    {
        self::crearPara(
            collect([$user]),
            'cuenta_verificada',
            'Cuenta verificada',
            'Tu cuenta ha sido verificada. Ya puedes agendar citas sin restricciones.',
            ['user_id' => $user->id]
        );
    }

    /* ============ Sistema / Negocio ============ */

    /**
     * Nueva reseña → admin + recepción + terapeuta (si se pasa la cita).
     *
     * Firma compatible con la anterior:
     *   nuevaResena($cliente, $servicio, $estrellas)
     *   nuevaResena($cliente, $servicio, $estrellas, $cita)  ← incluye terapeuta
     */
    public static function nuevaResena(User $cliente, ?string $servicio = null, int $estrellas = 5, ?Cita $cita = null): void
    {
        $nombre  = strip_tags($cliente->nombre ?? 'un cliente');
        $detalle = $servicio ? " sobre {$servicio}" : '';

        $destinatarios = self::adminsYRecepcion();

        if ($cita && $cita->trabajador) {
            $destinatarios = $destinatarios->push($cita->trabajador);
        }

        $destinatarios = $destinatarios->filter()->unique('id')->values();

        self::crearPara(
            $destinatarios,
            'nueva_resena',
            'Nueva reseña recibida',
            "{$nombre} dejó una reseña de {$estrellas}★{$detalle}.",
            [
                'cliente_id' => $cliente->id,
                'estrellas'  => $estrellas,
                'cita_id'    => $cita?->id,
            ]
        );
    }

    public static function avisoSistema(string $titulo, string $mensaje, array $roles = ['admin', 'recepcion', 'trabajador']): void
    {
        $destinatarios = User::whereIn('rol', $roles)->get();

        self::crearPara(
            $destinatarios,
            'aviso_sistema',
            $titulo,
            $mensaje,
            []
        );
    }
}