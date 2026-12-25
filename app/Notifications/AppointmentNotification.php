<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentNotification extends Notification
{
    use Queueable;

    protected $appointment;
    protected $message;

    public function __construct($appointment, $message)
    {
        $this->appointment = $appointment;
        $this->message = $message;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $patient = $this->appointment->patient;
        $doctor = $this->appointment->doctor;

        return [
            'message' => $this->message,

            'appointment_id' => $this->appointment->id,

            'patient_name' => $patient
                ? $patient->first_name . ' ' . $patient->last_name
                : null,

            'doctor_name' => $doctor
                ? $doctor->first_name . ' ' . $doctor->last_name
                : null,

            'appointment_date' => $this->appointment->appointment_date,

            'appointment_time' => $this->appointment->appointment_time,

            'status' => $this->appointment->status,
        ];
    }
}
