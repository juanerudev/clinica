<?php

namespace App\Notifications;

use App\Models\Citas;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentCreated extends Notification
{
    use Queueable;

    public function __construct(public Citas $cita)
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Cita Médica Agendada')
            ->greeting('¡Hola ' . $this->cita->patient_name . '!')
            ->line('Tu cita médica ha sido agendada exitosamente.')
            ->line('**Médico:** ' . $this->cita->doctor->name)
            ->line('**Especialidad:** ' . $this->cita->doctor->specialty)
            ->line('**Fecha y Hora:** ' . $this->cita->start_time->format('d/m/Y H:i'))
            ->line('**Estado:** Pendiente de confirmación')
            ->line('Recibirás un correo cuando tu cita sea confirmada.')
            ->salutation('Saludos cordiales');
    }
}
