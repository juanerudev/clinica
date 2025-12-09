<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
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
const showEventModal = ref(false);
const selectedEvent = ref(null);
const processing = ref(false);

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
    eventDisplay: 'block',
});

async function fetchEvents(info, successCallback, failureCallback) {
    try {
        const params = new URLSearchParams({
            start: info.startStr,
            end: info.endStr,
            doctor_id: selectedDoctor.value
        });

        const response = await fetch(`/api/admin/events?${params}`);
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
    selectedEvent.value = {
        id: info.event.id,
        title: info.event.title,
        start: info.event.start,
        end: info.event.end,
        ...info.event.extendedProps
    };
    showEventModal.value = true;
}

function closeModal() {
    showEventModal.value = false;
    selectedEvent.value = null;
}

async function acceptAppointment() {
    if (processing.value) return;

    processing.value = true;

    try {
        const response = await fetch(`/admin/appointments/${selectedEvent.value.id}/accept`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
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
        console.error('Error accepting appointment:', error);
        alert('❌ Error al aceptar la cita');
    } finally {
        processing.value = false;
    }
}

async function rejectAppointment() {
    if (processing.value) return;

    if (!confirm('¿Estás seguro de rechazar esta cita?')) return;

    processing.value = true;

    try {
        const response = await fetch(`/admin/appointments/${selectedEvent.value.id}/reject`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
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
        console.error('Error rejecting appointment:', error);
        alert('❌ Error al rechazar la cita');
    } finally {
        processing.value = false;
    }
}

async function cancelAppointment() {
    if (processing.value) return;

    if (!confirm('¿Estás seguro de cancelar esta cita?')) return;

    processing.value = true;

    try {
        const response = await fetch(`/admin/appointments/${selectedEvent.value.id}/cancel`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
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
        console.error('Error canceling appointment:', error);
        alert('❌ Error al cancelar la cita');
    } finally {
        processing.value = false;
    }
}

function refreshCalendar() {
    const calendarApi = calendarRef.value.getApi();
    calendarApi.refetchEvents();
}

function getStatusBadgeClass(status) {
    const classes = {
        pending: 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-300',
        confirmed: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
        rejected: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
        completed: 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-300',
    };
    return classes[status] || classes.pending;
}

function getStatusText(status) {
    const texts = {
        pending: 'Pendiente',
        confirmed: 'Confirmada',
        rejected: 'Rechazada',
        completed: 'Completada',
    };
    return texts[status] || status;
}

watch(selectedDoctor, handleDoctorChange);
</script>

<template>
    <AppLayout title="Calendario Administrativo">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Calendario de Citas
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Selector de Médico -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg p-6 mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Filtrar por Médico
                    </label>
                    <select
                        v-model="selectedDoctor"
                        class="w-full px-4 py-3 bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    >
                        <option v-for="doctor in doctors" :key="doctor.id" :value="doctor.id">
                            {{ doctor.name }} - {{ doctor.specialty }}
                        </option>
                    </select>
                </div>

                <!-- Calendario -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <FullCalendar ref="calendarRef" :options="calendarOptions" />
                </div>

                <!-- Leyenda de Estados -->
                <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg p-4">
                    <div class="flex flex-wrap items-center justify-center gap-4">
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-orange-500 rounded mr-2"></div>
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Pendiente</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-green-500 rounded mr-2"></div>
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Confirmada</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-red-500 rounded mr-2"></div>
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Rechazada</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 bg-gray-500 rounded mr-2"></div>
                            <span class="text-gray-700 dark:text-gray-300 text-sm">Completada</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Detalles -->
        <div
            v-if="showEventModal"
            class="fixed inset-0 z-50 overflow-y-auto"
            @click="closeModal"
        >
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <!-- Overlay -->
                <div class="fixed inset-0 transition-opacity bg-gray-500 dark:bg-gray-900 bg-opacity-75 dark:bg-opacity-75"></div>

                <!-- Modal -->
                <div
                    class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full"
                    @click.stop
                >
                    <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mt-3 text-center sm:mt-0 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white mb-4">
                                    Detalles de la Cita
                                </h3>

                                <div class="space-y-3">
                                    <!-- Paciente -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Paciente
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ selectedEvent?.title }}
                                        </p>
                                    </div>

                                    <!-- Médico -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Médico
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ selectedEvent?.doctor_name }}
                                        </p>
                                    </div>

                                    <!-- Email -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Email
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ selectedEvent?.patient_email }}
                                        </p>
                                    </div>

                                    <!-- Teléfono -->
                                    <div v-if="selectedEvent?.patient_phone">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Teléfono
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ selectedEvent?.patient_phone }}
                                        </p>
                                    </div>

                                    <!-- Fecha y Hora -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Fecha y Hora
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ new Date(selectedEvent?.start).toLocaleString('es-ES') }}
                                        </p>
                                    </div>

                                    <!-- Estado -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                            Estado
                                        </label>
                                        <span
                                            :class="getStatusBadgeClass(selectedEvent?.status)"
                                            class="inline-flex px-2 py-1 text-xs font-semibold rounded-full"
                                        >
                                            {{ getStatusText(selectedEvent?.status) }}
                                        </span>
                                    </div>

                                    <!-- Notas -->
                                    <div v-if="selectedEvent?.notes">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Notas
                                        </label>
                                        <p class="mt-1 text-sm text-gray-900 dark:text-white">
                                            {{ selectedEvent?.notes }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de acción -->
                    <div class="bg-gray-50 dark:bg-gray-900 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                        <!-- Botón Aceptar (solo si está pendiente) -->
                        <button
                            v-if="selectedEvent?.status === 'pending'"
                            type="button"
                            @click="acceptAppointment"
                            :disabled="processing"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-green-600 text-base font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            ✅ Aceptar
                        </button>

                        <!-- Botón Rechazar (solo si está pendiente) -->
                        <button
                            v-if="selectedEvent?.status === 'pending'"
                            type="button"
                            @click="rejectAppointment"
                            :disabled="processing"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            ❌ Rechazar
                        </button>

                        <!-- Botón Cancelar (si está confirmada) -->
                        <button
                            v-if="selectedEvent?.status === 'confirmed'"
                            type="button"
                            @click="cancelAppointment"
                            :disabled="processing"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-orange-600 text-base font-medium text-white hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            🚫 Cancelar Cita
                        </button>

                        <!-- Botón Cerrar -->
                        <button
                            type="button"
                            @click="closeModal"
                            :disabled="processing"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-700 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style>
/* Estilos para FullCalendar en modo oscuro */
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
}

:deep(.fc .fc-event-title) {
    color: #fff;
    font-weight: 500;
}
</style>
