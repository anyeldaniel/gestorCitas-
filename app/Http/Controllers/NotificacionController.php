<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    public function lista(Request $request)
    {
        $user = $request->user();

        $count = $user->notificacionesNoLeidas()->count();

        $items = $user->notificaciones()
            ->limit(15)
            ->get()
            ->map(fn (Notificacion $n) => [
                'id'      => $n->id,
                'tipo'    => $n->tipo,
                'icono'   => $n->icono(),
                'color'   => $n->color(),
                'titulo'  => $n->titulo,
                'mensaje' => $n->mensaje,
                'leida'   => !is_null($n->leida_at),
                'hace'    => $n->created_at->diffForHumans(),
                'url'     => $this->generarUrl($n, $user),
                'rol'     => $user->rol,
            ]);

        return response()->json(['count' => $count, 'items' => $items]);
    }

    /**
     * Genera la URL de redirección según el tipo de notificación y el rol del usuario.
     */
    private function generarUrl(Notificacion $n, $user): ?string
    {
        $rol = $user->rol;
        $esCliente = ($rol === 'cliente');
        $esStaff = in_array($rol, ['admin', 'recepcion']);
        
        // Extraer la fecha del mensaje (Ej: "28 de noviembre") para mandar a la agenda en el día correcto
        $fechaParametro = null;
        if (!empty($n->mensaje) && preg_match('/(\d{1,2}) de (enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)/i', $n->mensaje, $matches)) {
            $dia = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $meses = [
                'enero'=>'01', 'febrero'=>'02', 'marzo'=>'03', 'abril'=>'04', 'mayo'=>'05', 'junio'=>'06',
                'julio'=>'07', 'agosto'=>'08', 'septiembre'=>'09', 'octubre'=>'10', 'noviembre'=>'11', 'diciembre'=>'12'
            ];
            $mes = $meses[strtolower($matches[2])] ?? null;

            if ($mes) {
                $fechaParametro = date('Y') . "-" . $mes . "-" . $dia;
            }
        }

        return match ($n->tipo) {
            /* =========================================
             * 1. CITAS
             * ========================================= */
            'cita_cancelada',
            'cita_confirmada',
            'cita_en_curso',
            'cita_completada',
            'cita_nueva',
            'cita_reprogramada',
            'cita_no_asistida',
            'cita_pendiente_confirmacion',
            'cita_asignada',
            'recordatorio_cita' => 
                $esCliente
                    ? route('clientes.mis.reservas')
                    : ($fechaParametro ? route('agenda', ['fecha' => $fechaParametro]) : route('agenda')),

            /* =========================================
             * 2. PAGOS
             * ========================================= */
            'pago_registrado',
            'pago_pendiente_verificar',
            'pago_aprobado',
            'pago_rechazado' => 
                $esCliente
                    ? route('clientes.mis.reservas')
                    : route('pago.verificar'),

            /* =========================================
             * 3. REEMBOLSOS
             * ========================================= */
            'reembolso_por_definir' => 
                $esCliente 
                    ? route('clientes.mis.reservas') 
                    : route('pago.verificar'),
                    
            'reembolso_completado' => 
                $esCliente
                    ? route('clientes.mis.reservas')
                    : route('pago.verificar'),

            /* =========================================
             * 4. CUENTA / USUARIO
             * ========================================= */
            'bienvenida',
            'password_cambiada',
            'perfil_actualizado',
            'cuenta_verificada' => url('/'),

            /* =========================================
             * 5. SISTEMA
             * ========================================= */
            'nueva_resena' => 
                $esCliente 
                    ? route('catalogo') 
                    : route('terapeutas.index'), // <--- AQUÍ: Staff y trabajadores van a terapeutas

            'aviso_sistema' => url('/'),

            default => null,
        };
    }

    public function marcarLeida(Request $request, Notificacion $notificacion)
    {
        abort_unless($notificacion->user_id === $request->user()->id, 403);

        $notificacion->marcarLeida();

        return response()->json(['ok' => true]);
    }

    public function marcarTodas(Request $request)
    {
        $request->user()->notificacionesNoLeidas()->update(['leida_at' => now()]);

        return response()->json(['ok' => true]);
    }
}