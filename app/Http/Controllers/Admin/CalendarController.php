<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Citas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentRejected;
use Inertia\Inertia;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $doctors = Doctor::where('is_active', true)->get();

        return Inertia::render('Admin/Calendar', [
            'doctors' => $doctors,
        ]);
    }

    public function getEvents(Request $request)
    {
        $doctorId = $request->query('doctor_id');
        $start = $request->query('start');
        $end = $request->query('end');

        $query = Citas::with('doctor')
            ->whereBetween('start_time', [$start, $end]);

        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }

        $appointments = $query->get(); // Mostrar todas las citas sin filtrar por estado

        return response()->json(
            $appointments->map(function ($appointment) {
                return [
                    'id' => $appointment->id,
                    'title' => $appointment->patient_name,
                    'start' => $appointment->start_time->toIso8601String(),
                    'end' => $appointment->end_time->toIso8601String(),
                    'backgroundColor' => $appointment->color,
                    'borderColor' => $appointment->color,
                    'extendedProps' => [
                        'patient_email' => $appointment->patient_email,
                        'patient_phone' => $appointment->patient_phone,
                        'doctor_name' => $appointment->doctor->name,
                        'status' => $appointment->status,
                        'notes' => $appointment->notes,
                    ],
                ];
            })
        );
    }

    public function accept($id)
    {
        $cita = Citas::findOrFail($id);
        if ($cita->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden aceptar citas pendientes.'
            ], 400);
        }

        $cita->update(['status' => 'confirmed']);

        Notification::route('mail', $cita->patient_email)
            ->notify(new AppointmentConfirmed($cita));

        return response()->json([
            'success' => true,
            'message' => 'Cita confirmada exitosamente.',
        ]);
    }

    public function reject($id)
    {
        $cita = Citas::findOrFail($id);
        if ($cita->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden rechazar citas pendientes.'
            ], 400);
        }

        $cita->update(['status' => 'rejected']);

        // Enviar email - Cambiar $appointment por $cita
        Notification::route('mail', $cita->patient_email)
            ->notify(new AppointmentRejected($cita));

        return response()->json([
            'success' => true,
            'message' => 'Cita rechazada.',
        ]);
    }

    public function cancel($id)
    {
        $cita = Citas::findOrFail($id);
        if ($cita->status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden cancelar citas completadas.'
            ], 400);
        }

        $cita->update(['status' => 'rejected']);

        return response()->json([
            'success' => true,
            'message' => 'Cita cancelada.',
        ]);
    }
}
