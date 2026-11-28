<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Cita;
use App\Models\Servicio;
use App\Services\NotificacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function dashboard()
    {
        $trabajadores = User::where('rol', 'trabajador')->get();
        $mesActual  = now()->month;
        $anioActual = now()->year;

        foreach ($trabajadores as $trabajador) {
            $listaEspecialidades = DB::table('especialidades')
                ->join('trabajador_especialidad', 'especialidades.id', '=', 'trabajador_especialidad.especialidad_id')
                ->where('trabajador_especialidad.usuario_id', $trabajador->id)
                ->pluck('especialidades.nombre_especialidad')
                ->toArray();
            $trabajador->especialidades = implode(', ', $listaEspecialidades);

            $trabajador->citas_mes = Cita::where('trabajador_id', $trabajador->id)
                ->whereMonth('fecha', $mesActual)
                ->whereYear('fecha', $anioActual)
                ->where('estado', '!=', 'cancelada')
                ->count();
        }

        $recepcionistas = User::where('rol', 'recepcion')->get();
        $citasDelMes = Cita::whereMonth('fecha', $mesActual)
            ->whereYear('fecha', $anioActual)
            ->where('estado', '!=', 'cancelada');

        $totalCitas = (clone $citasDelMes)->count();
        $ingresosEstimados = (clone $citasDelMes)
            ->with(['servicio:id,precio', 'servicios:id,precio'])
            ->get(['id', 'servicio_id', 'monto_total'])
            ->sum(function (Cita $cita): float {
                $montoGuardado = (float) $cita->monto_total;

                if ($montoGuardado > 0) {
                    return $montoGuardado;
                }

                $servicios = $cita->servicios;
                if ($cita->servicio && !$servicios->contains('id', (int) $cita->servicio_id)) {
                    $servicios->push($cita->servicio);
                }

                return (float) $servicios->sum('precio');
            });

        return view('admin.dashboard', compact('trabajadores', 'recepcionistas', 'totalCitas', 'ingresosEstimados'));
    }

    private function normalizarContacto(Request $request): void
    {
        $request->merge([
            'email'    => $request->filled('email') ? strtolower(trim($request->input('email'))) : $request->input('email'),
            'telefono' => $request->filled('telefono') ? preg_replace('/\D+/', '', (string) $request->input('telefono')) : $request->input('telefono'),
        ]);
    }

    public function reportes() { return view('admin.reportes'); }

    public function reportesDatos(Request $request)
    {
        $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin'    => 'nullable|date',
        ]);

        $fechaInicio = $request->input('fecha_inicio', now()->startOfMonth()->toDateString());
        $fechaFin    = $request->input('fecha_fin', now()->endOfMonth()->toDateString());
        if ($fechaInicio > $fechaFin) {
            [$fechaInicio, $fechaFin] = [$fechaFin, $fechaInicio];
        }

        if (\Carbon\Carbon::parse($fechaInicio)->diffInDays(\Carbon\Carbon::parse($fechaFin)) > 366) {
            return response()->json(['error' => 'El rango máximo para reportes es de 1 año.'], 422);
        }

        $servicios = Servicio::withCount(['citas' => function ($q) use ($fechaInicio, $fechaFin) {
            $q->whereBetween('fecha', [$fechaInicio, $fechaFin])->where('estado', '!=', 'cancelada');
        }])->orderBy('nombre_servicio')->get();

        $citas = Cita::whereBetween('fecha', [$fechaInicio, $fechaFin])->where('estado', '!=', 'cancelada')->get();
        $flujo = $this->agruparPorSemana($citas, $fechaInicio, $fechaFin);

        return response()->json([
            'servicios' => ['labels' => $servicios->pluck('nombre_servicio'), 'data' => $servicios->pluck('citas_count')],
            'flujo' => $flujo,
        ]);
    }

    private function agruparPorSemana($citas, $fechaInicio, $fechaFin)
    {
        $inicio = \Carbon\Carbon::parse($fechaInicio);
        $fin    = \Carbon\Carbon::parse($fechaFin);
        $labels = []; $data = []; $numSemana = 1;
        $cursor = $inicio->copy();
        while ($cursor->lte($fin)) {
            $finBloque = $cursor->copy()->addDays(6);
            if ($finBloque->gt($fin)) $finBloque = $fin->copy();
            $count = $citas->filter(function ($cita) use ($cursor, $finBloque) {
                $f = \Carbon\Carbon::parse($cita->fecha);
                return $f->gte($cursor) && $f->lte($finBloque);
            })->count();
            $labels[] = "Semana {$numSemana}"; $data[] = $count;
            $cursor->addDays(7); $numSemana++;
        }
        return ['labels' => $labels, 'data' => $data];
    }

    public function CreateTrabajador(Request $request)
    {
        $this->normalizarContacto($request);
        $validatedData = $request->validate([
            'nombre'         => 'required|string|min:3|max:100',
            'email'          => 'required|string|email|max:255|unique:usuarios,correo',
            'telefono'       => 'required|string|min:7|max:20|unique:usuarios,telefono',
            'descripcion'    => 'nullable|string|max:500',
            'password'       => [
                'required',
                'string',
                'min:8',
                'max:20',
                'regex:/[a-zA-Z]/',
                'regex:/[0-9]/',
                'regex:/[!@#$%^&*(),.?":{}|<>]/',
                'confirmed',
            ],
            'password_confirmation' => 'required|string|min:8|max:20',
            'especialidades' => 'nullable|string',
            'foto'           => 'nullable|image|max:10240',
        ], [
            'nombre.required'    => 'El nombre es obligatorio.',
            'nombre.min'         => 'El nombre debe tener al menos 3 caracteres.',
            'email.required'     => 'El correo es obligatorio.',
            'email.unique'       => 'Este correo ya está registrado.',
            'telefono.unique' => 'Este número de teléfono ya está registrado.',
            'telefono.required'  => 'El teléfono es obligatorio.',
            'telefono.min'       => 'El teléfono debe tener al menos 7 caracteres.',
            'password.required'  => 'La contraseña es obligatoria.',
            'password.min'       => 'La contraseña debe tener al menos 8 caracteres.',
            'password.max'       => 'La contraseña no puede tener más de 20 caracteres.',
            'password.regex'     => 'La contraseña debe incluir letras, números y un carácter especial.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password_confirmation.required' => 'Debes confirmar la contraseña.',
            'password_confirmation.same' => 'Las contraseñas no coinciden.',
            'foto.image'         => 'El archivo debe ser una imagen válida.',
            'foto.max'           => 'La imagen no debe superar los 10 MB.',
        ]);

        $rutaFoto = null;
        if ($request->hasFile('foto')) $rutaFoto = $request->file('foto')->store('terapeutas', 'public');

        $trabajador = User::create([
            'nombre'      => $validatedData['nombre'],
            'correo'      => $validatedData['email'],
            'telefono'    => $validatedData['telefono'],
            'contraseña'  => Hash::make($validatedData['password']),
            'descripcion' => $validatedData['descripcion'] ?? null,
            'rol'         => 'trabajador',
            'foto'        => $rutaFoto,
        ]);

        if ($request->filled('especialidades')) {
            $listaEspecialidades = explode(',', $request->especialidades);
            foreach ($listaEspecialidades as $nombreEspecialidad) {
                $nombreLimpio = trim($nombreEspecialidad);
                if (!empty($nombreLimpio)) {
                    $especialidad = DB::table('especialidades')->where('nombre_especialidad', $nombreLimpio)->first();
                    $especialidadId = $especialidad ? $especialidad->id : DB::table('especialidades')->insertGetId(['nombre_especialidad' => $nombreLimpio]);
                    DB::table('trabajador_especialidad')->insert(['usuario_id' => $trabajador->id, 'especialidad_id' => $especialidadId]);
                }
            }
        }

        // 🆕 NOTIFICACIONES
        try {
            NotificacionService::bienvenida($trabajador);
            $trabajador->notify(new \App\Notifications\BienvenidaNotification());
        } catch (\Throwable $e) {
            report($e);
        }

        $origen = $request->input('origen', 'dashboard');
        if ($origen === 'terapeutas') {
            return redirect()->route('terapeutas.index')->with('success', 'Especialista registrado exitosamente.');
        }
        return redirect()->route('admin.dashboard')->with('success', 'Especialista registrado exitosamente.');
    }

    public function CreateRecepcionista(Request $request)
    {
        $validatedData = $request->validate([
            'nombre'   => 'required|string|max:255',
            'email'    => 'required|email|unique:usuarios,correo',
            'telefono' => 'required|string|min:7|max:20|unique:usuarios,telefono',
            'password' => [
                'required',
                'string',
                'min:8',
                'max:20',
                'regex:/[a-zA-Z]/',
                'regex:/[0-9]/',
                'regex:/[!@#$%^&*(),.?":{}|<>]/',
                'confirmed',
            ],
            'password_confirmation' => 'required|string|min:8|max:20',
        ], [
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.max' => 'La contraseña no puede tener más de 20 caracteres.',
            'password.regex' => 'La contraseña debe incluir letras, números y un carácter especial.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password_confirmation.required' => 'Debes confirmar la contraseña.',
            'email.unique'    => 'Este correo ya está registrado.',
            'telefono.unique' => 'Este número de teléfono ya está registrado.',
        ]);

        // 🆕 Guardamos en variable para poder notificar
        $recepcionista = User::create([
            'nombre'     => $validatedData['nombre'],
            'correo'     => $validatedData['email'],
            'telefono'   => $validatedData['telefono'],
            'contraseña' => Hash::make($validatedData['password']),
            'rol'        => 'recepcion',
        ]);

        // 🆕 NOTIFICACIONES
        try {
            NotificacionService::bienvenida($recepcionista);
            $recepcionista->notify(new \App\Notifications\BienvenidaNotification());
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('admin.dashboard')->with('success', 'Recepcionista registrado exitosamente.');
    }

    public function servicios() { return view('admin.servicios'); }

    public function destroyUsuario($id)
    {
        $usuario = User::findOrFail($id);

        if ((int) $usuario->id === (int) auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta de administrador.');
        }

        if (!in_array($usuario->rol, ['trabajador', 'recepcion'], true)) {
            return back()->with('error', 'Solo se pueden eliminar cuentas de trabajadores o recepcionistas desde este panel.');
        }

        // 🆕 Aviso ANTES de eliminar (después ya no existe el registro)
        try {
            $usuario->notify(new \App\Notifications\AvisoSistemaNotification(
                'Cuenta eliminada',
                'Tu cuenta fue eliminada del sistema. Contacta a administración si fue un error.'
            ));
            NotificacionService::avisoSistema(
                'Cuenta eliminada',
                "La cuenta de {$usuario->nombre} ({$usuario->rol}) fue eliminada.",
                ['admin']
            );
        } catch (\Throwable $e) {
            report($e);
        }

        if ($usuario->foto && Storage::disk('public')->exists($usuario->foto)) {
            Storage::disk('public')->delete($usuario->foto);
        }

        $usuario->delete();
        return back()->with('success', 'Usuario eliminado exitosamente.');
    }

    public function updateTrabajador(Request $request, $id)
    {
        $trabajador = User::where('rol', 'trabajador')->findOrFail($id);

        $validatedData = $request->validate([
            'nombre'      => 'required|string|max:255',
            'email'       => 'required|email|unique:usuarios,correo,' . $id,
            'telefono' => 'required|string|min:7|max:20|unique:usuarios,telefono,' . $id,
            'descripcion' => 'nullable|string',
            'password'    => [
                'nullable',
                'string',
                'min:8',
                'max:20',
                'regex:/[a-zA-Z]/',
                'regex:/[0-9]/',
                'regex:/[!@#$%^&*(),.?":{}|<>]/',
                'confirmed',
            ],
            'foto'        => 'nullable|image|max:10240',
        ], [
            'foto.image' => 'El archivo debe ser una imagen válida.',
            'foto.max'   => 'La imagen no debe superar los 10 MB.',
        ]);

        $datosActualizar = [
            'nombre'      => $validatedData['nombre'],
            'correo'      => $validatedData['email'],
            'telefono'    => $validatedData['telefono'],
            'descripcion' => $validatedData['descripcion'] ?? null,
        ];

        if ($request->hasFile('foto')) {
            if ($trabajador->foto && Storage::disk('public')->exists($trabajador->foto)) Storage::disk('public')->delete($trabajador->foto);
            $datosActualizar['foto'] = $request->file('foto')->store('terapeutas', 'public');
        }

        $passwordCambiada = false;
        if ($request->filled('password')) {
            $datosActualizar['contraseña'] = Hash::make($validatedData['password']);
            $passwordCambiada = true;
        }
        $trabajador->update($datosActualizar);

        if ($request->has('especialidades')) {
            DB::table('trabajador_especialidad')->where('usuario_id', $trabajador->id)->delete();
            if ($request->filled('especialidades')) {
                $listaEspecialidades = explode(',', $request->especialidades);
                foreach ($listaEspecialidades as $nombreEspecialidad) {
                    $nombreLimpio = trim($nombreEspecialidad);
                    if (!empty($nombreLimpio)) {
                        $especialidad = DB::table('especialidades')->where('nombre_especialidad', $nombreLimpio)->first();
                        $especialidadId = $especialidad ? $especialidad->id : DB::table('especialidades')->insertGetId(['nombre_especialidad' => $nombreLimpio]);
                        DB::table('trabajador_especialidad')->insert(['usuario_id' => $trabajador->id, 'especialidad_id' => $especialidadId]);
                    }
                }
            }
        }

        // 🆕 Si le cambiaron la contraseña desde admin, avisamos
        if ($passwordCambiada) {
            try {
                NotificacionService::passwordCambiada($trabajador);
                $trabajador->notify(new \App\Notifications\PasswordCambiadaNotification());
            } catch (\Throwable $e) { report($e); }
        }

        $origen = $request->input('origen', 'dashboard');
        if ($origen === 'terapeutas') {
            return redirect()->route('terapeutas.index')->with('success', 'Especialista actualizado con éxito.');
        }
        return redirect()->route('admin.dashboard')->with('success', 'Especialista actualizado con éxito.');
    }

    public function updateRecepcionista(Request $request, $id)
    {
        $recepcionista = User::where('rol', 'recepcion')->findOrFail($id);
        $validatedData = $request->validate([
            'nombre'   => 'required|string|max:255',
            'email'    => 'required|email|unique:usuarios,correo,' . $id,
            'telefono' => 'required|string|min:7|max:20|unique:usuarios,telefono,' . $id,
            'password' => [
                'nullable',
                'string',
                'min:8',
                'max:20',
                'regex:/[a-zA-Z]/',
                'regex:/[0-9]/',
                'regex:/[!@#$%^&*(),.?":{}|<>]/',
                'confirmed',
            ],
        ]);

        $datosActualizar = [
            'nombre'   => $validatedData['nombre'],
            'correo'   => $validatedData['email'],
            'telefono' => $validatedData['telefono'],
        ];

        $passwordCambiada = false;
        if ($request->filled('password')) {
            $datosActualizar['contraseña'] = Hash::make($validatedData['password']);
            $passwordCambiada = true;
        }
        $recepcionista->update($datosActualizar);

        if ($passwordCambiada) {
            try {
                NotificacionService::passwordCambiada($recepcionista);
                $recepcionista->notify(new \App\Notifications\PasswordCambiadaNotification());
            } catch (\Throwable $e) { report($e); }
        }

        return redirect()->route('admin.dashboard')->with('success', 'Recepcionista actualizado con éxito.');
    }
}