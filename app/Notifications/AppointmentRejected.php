<?php

namespace App\Notifications;

use App\Models\Citas;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentRejected extends Notification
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
            ->subject('❌ Cita No Disponible')
            ->greeting('Hola ' . $this->cita->patient_name)
            ->line('Lamentamos informarte que tu cita para el ' . $this->cita->start_time->format('d/m/Y H:i') . ' no pudo ser confirmada.')
            ->line('**Médico:** ' . $this->cita->doctor->name)
            ->line('Te invitamos a agendar otro horario disponible.')
            ->action('Ver horarios disponibles', url('/'))
            ->salutation('Disculpa las molestias');
    }
}
