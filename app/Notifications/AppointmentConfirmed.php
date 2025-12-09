<?php

namespace App\Notifications;

use App\Models\Citas;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentConfirmed extends Notification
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
            ->subject('✅ Cita Confirmada')
            ->greeting('¡Hola ' . $this->cita->patient_name . '!')
            ->line('Tu cita médica ha sido **confirmada**.')
            ->line('**Médico:** ' . $this->cita->doctor->name)
            ->line('**Fecha y Hora:** ' . $this->cita->start_time->format('d/m/Y H:i'))
            ->line('Por favor, llega 10 minutos antes de tu cita.')
            ->action('Ver detalles', url('/'))
            ->salutation('Nos vemos pronto');
    }
}
