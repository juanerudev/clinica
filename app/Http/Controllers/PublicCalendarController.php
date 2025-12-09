<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Citas;
use App\Notifications\AppointmentCreated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Carbon\Carbon;

class PublicCalendarController extends Controller
{
    public function index()
    {
        $doctors = Doctor::where('is_active', true)->get();
        return Inertia::render('Public/Calendar', ['doctors' => $doctors]);
    }

    public function showDoctor($slug)
    {
        $doctor = Doctor::where('slug', $slug)->with('disponibilidades')->firstOrFail();

        return Inertia::render('Public/DoctorProfile', [
            'doctor' => $doctor,
        ]);
    }

    public function getEvents(Request $request)
    {
        $doctorId = $request->query('doctor_id');
        $start = $request->query('start');
        $end = $request->query('end');

        if (!$doctorId) {
            return response()->json([]);
        }

        $doctor = Doctor::findOrFail($doctorId);
        $appointments = Citas::where('doctor_id', $doctorId)
            ->whereIn('status', ['confirmed', 'pending']) // ⬅️ Debe incluir 'pending'
            ->whereBetween('start_time', [$start, $end])
            ->get();

        $availableSlots = $this->generateAvailableSlots($doctor, $start, $end, $appointments);

        return response()->json($availableSlots);
    }

    private function generateAvailableSlots($doctor, $startDate, $endDate, $appointments)
    {
        $slots = [];
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();
        $slotDuration = (int) env('APPOINTMENT_DURATION_MINUTES', 20);

        $disponibilidades = $doctor->disponibilidades()->where('is_active', true)->get()->keyBy('day_of_week');

        $currentDate = $start->copy();

        while ($currentDate->lte($end)) {
            $dayName = strtolower($currentDate->format('l'));

            if ($disponibilidad = $disponibilidades->get($dayName)) {
                $dayStart = $currentDate->copy()->setTimeFromTimeString($disponibilidad->start_time);
                $dayEnd = $currentDate->copy()->setTimeFromTimeString($disponibilidad->end_time);

                $currentSlot = $dayStart->copy();

                while ($currentSlot->lt($dayEnd)) {
                    $slotEnd = $currentSlot->copy()->addMinutes($slotDuration);

                    $isOccupied = $appointments->contains(function ($appointment) use ($currentSlot, $slotEnd) {
                        $appointmentStart = Carbon::parse($appointment->start_time);
                        $appointmentEnd = Carbon::parse($appointment->end_time);
                        return $currentSlot->lt($appointmentEnd) && $slotEnd->gt($appointmentStart);
                    });

                    if (!$isOccupied && $currentSlot->isFuture()) {
                        $slots[] = [
                            'id' => 'slot-' . $currentSlot->timestamp,
                            'title' => 'Disponible',
                            'start' => $currentSlot->toIso8601String(),
                            'end' => $slotEnd->toIso8601String(),
                            'backgroundColor' => '#10B981',
                            'borderColor' => '#059669',
                            'display' => 'block',
                            'extendedProps' => [
                                'available' => true,
                                'startTime' => $currentSlot->toIso8601String(),
                            ]
                        ];
                    }

                    $currentSlot->addMinutes($slotDuration);
                }
            }

            $currentDate->addDay();
        }

        return $slots;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'patient_name' => 'required|string|max:255',
            'patient_email' => 'required|email|max:255',
            'patient_phone' => 'nullable|string|max:20',
            'start_time' => 'required|date|after:now',
            'notes' => 'nullable|string|max:500',
        ]);

        $startTime = Carbon::parse($validated['start_time']);
        $duration = (int) env('APPOINTMENT_DURATION_MINUTES', 20); // ⬅️ Agregar (int)
        $endTime = $startTime->copy()->addMinutes($duration);

        // Verificar conflictos
        $conflict = Citas::where('doctor_id', $validated['doctor_id'])
            ->whereIn('status', ['confirmed', 'pending'])
            ->where(function ($query) use ($startTime, $endTime) {
                $query->whereBetween('start_time', [$startTime, $endTime])
                    ->orWhereBetween('end_time', [$startTime, $endTime])
                    ->orWhere(function ($q) use ($startTime, $endTime) {
                        $q->where('start_time', '<=', $startTime)
                            ->where('end_time', '>=', $endTime);
                    });
            })
            ->exists();

        if ($conflict) {
            return response()->json([
                'success' => false,
                'message' => 'Este horario ya no está disponible.'
            ], 400);
        }

        $appointment = Citas::create([
            'doctor_id' => $validated['doctor_id'],
            'patient_name' => $validated['patient_name'],
            'patient_email' => $validated['patient_email'],
            'patient_phone' => $validated['patient_phone'] ?? null,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        // Enviar email
        Notification::route('mail', $validated['patient_email'])
            ->notify(new AppointmentCreated($appointment));

        return response()->json([
            'success' => true,
            'message' => '¡Cita agendada! Recibirás confirmación por correo.',
            'appointment' => $appointment
        ]);
    }
}
