<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardRevenueTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_projects_saved_amounts_and_falls_back_to_associated_service_prices(): void
    {
        $admin = $this->crearUsuario('admin');
        $cliente = $this->crearUsuario('cliente');
        $trabajador = $this->crearUsuario('trabajador');
        $servicioPrincipal = $this->crearServicio('Servicio principal', 25);
        $servicioAdicional = $this->crearServicio('Servicio adicional', 45);
        $fechaMesActual = now()->toDateString();

        $citaConMontoGuardado = $this->crearCita(
            $cliente,
            $trabajador,
            $servicioPrincipal,
            $fechaMesActual,
            120
        );
        $citaConMontoCero = $this->crearCita(
            $cliente,
            $trabajador,
            $servicioPrincipal,
            $fechaMesActual,
            0
        );
        $citaConMontoCero->servicios()->attach([
            $servicioPrincipal->id => ['trabajador_id' => $trabajador->id],
            $servicioAdicional->id => ['trabajador_id' => $trabajador->id],
        ]);

        $this->crearCita($cliente, $trabajador, $servicioPrincipal, $fechaMesActual, null);
        $this->crearCita(
            $cliente,
            $trabajador,
            $servicioAdicional,
            $fechaMesActual,
            500,
            'cancelada'
        );
        $this->crearCita(
            $cliente,
            $trabajador,
            $servicioAdicional,
            now()->addMonthNoOverflow()->toDateString(),
            900
        );

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalCitas', 3)
            ->assertViewHas(
                'ingresosEstimados',
                fn ($ingresos): bool => abs((float) $ingresos - 215.0) < 0.001
            )
            ->assertSee('$215.00');
    }

    private function crearUsuario(string $rol): User
    {
        return User::create([
            'nombre' => ucfirst($rol) . uniqid(),
            'correo' => $rol . uniqid() . '@example.test',
            'contraseña' => Hash::make('password'),
            'rol' => $rol,
        ]);
    }

    private function crearServicio(string $nombre, float $precio): Servicio
    {
        return Servicio::create([
            'nombre_servicio' => $nombre,
            'precio' => $precio,
            'duracion_minutos' => 60,
        ]);
    }

    private function crearCita(
        User $cliente,
        User $trabajador,
        Servicio $servicio,
        string $fecha,
        ?float $montoTotal,
        string $estado = 'confirmada'
    ): Cita {
        return Cita::create([
            'cliente_id' => $cliente->id,
            'trabajador_id' => $trabajador->id,
            'servicio_id' => $servicio->id,
            'monto_total' => $montoTotal,
            'fecha' => $fecha,
            'hora' => '10:00',
            'estado' => $estado,
        ]);
    }
}
