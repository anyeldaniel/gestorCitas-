<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\User;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AgendaAsignacionServiciosTest extends TestCase
{
    use RefreshDatabase;

    public function test_workers_and_admin_filter_see_appointments_assigned_through_service_pivot(): void
    {
        $this->mock(WeatherService::class)
            ->shouldReceive('obtenerClima')
            ->andReturn([
                'temp' => '--',
                'desc' => 'No disponible',
                'icono' => 'sunny',
                'ciudad' => 'Prueba',
            ]);

        $cliente = $this->crearUsuario('cliente');
        $trabajadorUno = $this->crearUsuario('trabajador');
        $trabajadorDos = $this->crearUsuario('trabajador');
        $admin = $this->crearUsuario('admin');
        $masaje = $this->crearServicio('Masaje relajante', 60);
        $facial = $this->crearServicio('Tratamiento facial', 45);
        $manicure = $this->crearServicio('Manicure', 30);
        $fecha = now()->addDay()->toDateString();

        $cita = Cita::create([
            'cliente_id' => $cliente->id,
            'trabajador_id' => $trabajadorUno->id,
            'servicio_id' => $masaje->id,
            'monto_total' => 150,
            'fecha' => $fecha,
            'hora' => '10:00',
            'estado' => 'confirmada',
        ]);
        $cita->servicios()->attach([
            $masaje->id => ['trabajador_id' => $trabajadorUno->id],
            $facial->id => ['trabajador_id' => $trabajadorDos->id],
            $manicure->id => ['trabajador_id' => $trabajadorUno->id],
        ]);

        $respuestaTrabajadorUno = $this->actingAs($trabajadorUno)
            ->get(route('agenda', ['fecha' => $fecha]))
            ->assertOk()
            ->assertSee('Masaje relajante')
            ->assertSee('Manicure')
            ->assertSee('Inicio 10:00')
            ->assertDontSee('Tratamiento facial');

        $this->assertSame(
            1,
            substr_count($respuestaTrabajadorUno->getContent(), 'data-cita-id="' . $cita->id . '"')
        );

        $this->actingAs($trabajadorDos)
            ->get(route('agenda', ['fecha' => $fecha]))
            ->assertOk()
            ->assertSee('Tratamiento facial')
            ->assertSee('Inicio 10:00')
            ->assertDontSee('Masaje relajante')
            ->assertDontSee('Manicure');

        $respuestaAdmin = $this->actingAs($admin)
            ->get(route('agenda', [
                'fecha' => $fecha,
                'terapeuta_id' => $trabajadorDos->id,
            ]))
            ->assertOk()
            ->assertSee('Masaje relajante')
            ->assertSee('Tratamiento facial')
            ->assertSee('Manicure')
            ->assertSee($trabajadorUno->nombre)
            ->assertSee($trabajadorDos->nombre)
            ->assertSee('Trabajadores');

        preg_match(
            '/<div class="detalle-item detalle-trabajadores">(.*?)<\/div>/s',
            $respuestaAdmin->getContent(),
            $trabajadoresDetalle
        );

        $this->assertNotEmpty($trabajadoresDetalle);
        $this->assertSame(1, substr_count($trabajadoresDetalle[1], $trabajadorUno->nombre));
        $this->assertSame(1, substr_count($trabajadoresDetalle[1], $trabajadorDos->nombre));

        preg_match(
            '/<div class="cita-servicio">(.*?)<\/div>\s*<div class="cita-estado">/s',
            $respuestaAdmin->getContent(),
            $serviciosCabecera
        );

        $this->assertNotEmpty($serviciosCabecera);
        $this->assertStringNotContainsString($trabajadorUno->nombre, $serviciosCabecera[1]);
        $this->assertStringNotContainsString($trabajadorDos->nombre, $serviciosCabecera[1]);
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

    private function crearServicio(string $nombre, int $duracion): Servicio
    {
        return Servicio::create([
            'nombre_servicio' => $nombre,
            'precio' => 50,
            'duracion_minutos' => $duracion,
        ]);
    }
}
