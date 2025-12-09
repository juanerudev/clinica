<script setup>
import { ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import FullCalendar from '@fullcalendar/vue3';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import esLocale from '@fullcalendar/core/locales/es';

const props = defineProps({
    doctors: Array,
});

const selectedDoctor = ref(props.doctors[0]?.id || null);
const calendarRef = ref(null);
const showBookingModal = ref(false);
const selectedSlot = ref(null);
const processing = ref(false);

const form = ref({
    patient_name: '',
    patient_email: '',
    patient_phone: '',
    notes: '',
});

const calendarOptions = ref({
    plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
    initialView: 'timeGridWeek',
    locale: esLocale,
    headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'timeGridWeek,timeGridDay'
    },
    slotMinTime: '08:00:00',
    slotMaxTime: '18:00:00',
    allDaySlot: false,
    height: 'auto',
    events: fetchEvents,
    eventClick: handleEventClick,
    selectable: false,
    selectMirror: false,
});

async function fetchEvents(info, successCallback, failureCallback) {
    if (!selectedDoctor.value) {
        successCallback([]);
        return;
    }

    try {
        const params = new URLSearchParams({
            start: info.startStr,
            end: info.endStr,
            doctor_id: selectedDoctor.value
        });

        const response = await fetch(`/api/public/events?${params}`);
        const events = await response.json();
        successCallback(events);
    } catch (error) {
        console.error('Error fetching events:', error);
        failureCallback(error);
    }
}

function handleDoctorChange() {
    const calendarApi = calendarRef.value.getApi();
    calendarApi.refetchEvents();
}

function handleEventClick(info) {
    if (info.event.extendedProps.available) {
        selectedSlot.value = {
            start: info.event.start,
            startISO: info.event.extendedProps.startTime,
            doctor: props.doctors.find(d => d.id === selectedDoctor.value)
        };
        showBookingModal.value = true;
    }
}

function closeModal() {
    showBookingModal.value = false;
    selectedSlot.value = null;
    form.value = {
        patient_name: '',
        patient_email: '',
        patient_phone: '',
        notes: '',
    };
}

async function submitBooking() {
    if (processing.value) return;

    processing.value = true;

    try {
        const response = await fetch('/appointments', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.head.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({
                doctor_id: selectedDoctor.value,
                patient_name: form.value.patient_name,
                patient_email: form.value.patient_email,
                patient_phone: form.value.patient_phone,
                start_time: selectedSlot.value.startISO,
                notes: form.value.notes,
            }),
        });

        const data = await response.json();

        if (data.success) {
            alert('✅ ' + data.message);
            closeModal();
            refreshCalendar();
        } else {
            alert('❌ ' + data.message);
        }
    } catch (error) {
        console.error('Error booking appointment:', error);
        alert('❌ Error al agendar la cita. Por favor intenta nuevamente.');
    } finally {
        processing.value = false;
    }
}

function refreshCalendar() {
    const calendarApi = calendarRef.value.getApi();
    calendarApi.refetchEvents();
}

watch(selectedDoctor, handleDoctorChange);
</script>

<template>
    <Head title="Calendario de Disponibilidad" />

    <div class="min-h-screen bg-gray-900 py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-8">
                <h1 class="text-4xl font-bold text-white mb-2">
                    Agenda tu Cita Médica
                </h1>
                <p class="text-gray-400">
                    Selecciona un médico y elige un horario disponible
                </p>
            </div>

            <!-- Selector de Médico -->
            <div class="bg-gray-800 rounded-lg shadow-xl p-6 mb-6">
                <label class="block text-sm font-medium text-gray-300 mb-2">
                    Seleccionar Médico
                </label>
                <select
                    v-model="selectedDoctor"
                    class="w-full px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                >
                    <option v-for="doctor in doctors" :key="doctor.id" :value="doctor.id">
                        {{ doctor.name }} - {{ doctor.specialty }}
                    </option>
                </select>
            </div>

            <!-- Calendario -->
            <div class="bg-gray-800 rounded-lg shadow-xl p-6">
                <FullCalendar ref="calendarRef" :options="calendarOptions" />
            </div>

            <!-- Leyenda -->
            <div class="mt-6 bg-gray-800 rounded-lg shadow-xl p-4">
                <div class="flex items-center justify-center space-x-6">
                    <div class="flex items-center">
                        <div class="w-4 h-4 bg-green-500 rounded mr-2"></div>
                        <span class="text-gray-300 text-sm">Horario Disponible (Click para agendar)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Agendamiento -->
    <div
        v-if="showBookingModal"
        class="fixed inset-0 z-50 overflow-y-auto"
        @click="closeModal"
    >
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <!-- Overlay -->
            <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75"></div>

            <!-- Modal -->
            <div
                class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full"
                @click.stop
            >
                <form @submit.prevent="submitBooking">
                    <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white mb-4">
                                    Agendar Cita
                                </h3>

                                <div class="space-y-4">
                                    <!-- Info del médico y horario -->
                                    <div class="bg-blue-50 dark:bg-blue-900 p-4 rounded-lg">
                                        <p class="text-sm text-blue-800 dark:text-blue-200">
                                            <strong>Médico:</strong> {{ selectedSlot?.doctor?.name }}
                                        </p>
                                        <p class="text-sm text-blue-800 dark:text-blue-200">
                                            <strong>Especialidad:</strong> {{ selectedSlot?.doctor?.specialty }}
                                        </p>
                                        <p class="text-sm text-blue-800 dark:text-blue-200">
                                            <strong>Fecha y Hora:</strong> {{ new Date(selectedSlot?.start).toLocaleString('es-ES') }}
                                        </p>
                                    </div>

                                    <!-- Nombre -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                            Nombre Completo *
                                        </label>
                                        <input
                                            v-model="form.patient_name"
                                            type="text"
                                            required
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                                            placeholder="Juan Pérez"
                                        />
                                    </div>

                                    <!-- Email -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                            Email *
                                        </label>
                                        <input
                                            v-model="form.patient_email"
                                            type="email"
                                            required
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                                            placeholder="juan@example.com"
                                        />
                                    </div>

                                    <!-- Teléfono -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                            Teléfono
                                        </label>
                                        <input
                                            v-model="form.patient_phone"
                                            type="tel"
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                                            placeholder="+57 300 123 4567"
                                        />
                                    </div>

                                    <!-- Notas -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                            Notas o motivo de consulta
                                        </label>
                                        <textarea
                                            v-model="form.notes"
                                            rows="3"
                                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                                            placeholder="Describe brevemente el motivo de tu consulta..."
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="bg-gray-50 dark:bg-gray-900 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                        <button
                            type="submit"
                            :disabled="processing"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {{ processing ? 'Agendando...' : '📅 Agendar Cita' }}
                        </button>

                        <button
                            type="button"
                            @click="closeModal"
                            :disabled="processing"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-700 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Cancelar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<style>
/* Estilos personalizados para FullCalendar en modo oscuro */
:deep(.fc) {
    --fc-border-color: #374151;
    --fc-button-bg-color: #3b82f6;
    --fc-button-border-color: #3b82f6;
    --fc-button-hover-bg-color: #2563eb;
    --fc-button-hover-border-color: #2563eb;
    --fc-button-active-bg-color: #1d4ed8;
    --fc-button-active-border-color: #1d4ed8;
    --fc-today-bg-color: rgba(59, 130, 246, 0.1);
}

:deep(.fc .fc-button) {
    text-transform: capitalize;
}

:deep(.fc-theme-standard td),
:deep(.fc-theme-standard th) {
    border-color: #374151;
}

:deep(.fc-theme-standard .fc-scrollgrid) {
    border-color: #374151;
}

:deep(.fc .fc-col-header-cell) {
    background-color: #1f2937;
    color: #e5e7eb;
}

:deep(.fc .fc-daygrid-day) {
    background-color: #111827;
}

:deep(.fc .fc-timegrid-slot) {
    background-color: #111827;
}

:deep(.fc .fc-timegrid-slot-label) {
    color: #9ca3af;
}

:deep(.fc .fc-day-today) {
    background-color: rgba(59, 130, 246, 0.05) !important;
}

:deep(.fc .fc-event) {
    cursor: pointer;
    transition: transform 0.2s;
}

:deep(.fc .fc-event:hover) {
    transform: scale(1.02);
}

:deep(.fc .fc-event-title) {
    color: #fff;
    font-weight: 500;
}
</style>
