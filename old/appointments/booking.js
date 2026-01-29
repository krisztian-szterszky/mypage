// ==========================================
// APPOINTMENT BOOKING SYSTEM
// ==========================================

const appointmentBooking = {
    currentStep: 0,
    selectedService: null,
    selectedDate: null,
    selectedTime: null,
    services: [],

    init() {
        this.loadServices();
        this.setupEventListeners();
    },

    setupEventListeners() {
        const dateInput = document.getElementById('appointmentDate');
        if (dateInput) {
            // Set min date to today
            const today = new Date().toISOString().split('T')[0];
            dateInput.setAttribute('min', today);

            // Set max date to 30 days from now
            const maxDate = new Date();
            maxDate.setDate(maxDate.getDate() + 30);
            dateInput.setAttribute('max', maxDate.toISOString().split('T')[0]);

            dateInput.addEventListener('change', () => {
                this.selectedDate = dateInput.value;
                if (this.selectedDate) {
                    this.nextStep();
                }
            });
        }

        const form = document.getElementById('appointmentForm');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitBooking();
            });
        }
    },

    async loadServices() {
        try {
            const apiBase = window.appointmentApiBase || 'appointments';
            const response = await fetch(`${apiBase}/api.php?action=get_services`);
            const data = await response.json();

            if (data.success) {
                this.services = data.services;
                this.renderServices();
                this.showStep(1);
            } else {
                this.showError('Nem sikerült betölteni a szolgáltatásokat.');
            }
        } catch (error) {
            console.error('Error loading services:', error);
            this.showError('Hiba történt a szolgáltatások betöltése közben.');
        }
    },

    renderServices() {
        const container = document.getElementById('servicesList');
        if (!container) return;

        container.innerHTML = '';

        this.services.forEach(service => {
            const card = document.createElement('div');
            card.className = 'service-card';

            const priceHtml = service.price ?
                `<span><i class="fas fa-tag"></i> ${Number(service.price).toLocaleString('hu-HU')} Ft</span>` : '';

            card.innerHTML = `
                <h4>${this.escapeHtml(service.name)}</h4>
                <p>${this.escapeHtml(service.description || '')}</p>
                <div class="service-meta">
                    <span><i class="fas fa-clock"></i> ${service.duration_minutes} perc</span>
                    ${priceHtml}
                </div>
            `;

            card.addEventListener('click', () => this.selectService(service));
            container.appendChild(card);
        });
    },

    selectService(service) {
        this.selectedService = service;
        this.nextStep();
    },

    async loadTimeSlots() {
        if (!this.selectedService || !this.selectedDate) return;

        const container = document.getElementById('timeSlotsList');
        const loading = document.getElementById('timeSlotLoading');

        container.innerHTML = '';
        loading.style.display = 'block';

        try {
            const apiBase = window.appointmentApiBase || 'appointments';
            const url = `${apiBase}/api.php?action=get_available_slots&service_id=${this.selectedService.id}&date=${this.selectedDate}`;
            const response = await fetch(url);
            const data = await response.json();

            loading.style.display = 'none';

            if (data.success && data.slots && data.slots.length > 0) {
                data.slots.forEach(slot => {
                    const button = document.createElement('button');
                    button.className = 'time-slot';
                    button.textContent = slot.time;
                    button.type = 'button';

                    button.addEventListener('click', () => this.selectTime(slot.time, button));
                    container.appendChild(button);
                });
            } else {
                container.innerHTML = '<p style="text-align: center; color: #7f8c8d; padding: 40px;">Ezen a napon nincs szabad időpont. Válassz másik dátumot!</p>';
            }
        } catch (error) {
            loading.style.display = 'none';
            console.error('Error loading time slots:', error);
            this.showError('Hiba történt az időpontok betöltése közben.');
        }
    },

    selectTime(time, button) {
        // Remove previous selection
        document.querySelectorAll('.time-slot').forEach(btn => {
            btn.classList.remove('selected');
        });

        button.classList.add('selected');
        this.selectedTime = time;

        // Auto advance after short delay
        setTimeout(() => this.nextStep(), 300);
    },

    updateSummary() {
        const serviceName = this.selectedService ? this.selectedService.name : '';
        const dateFormatted = this.selectedDate ?
            new Date(this.selectedDate + 'T00:00:00').toLocaleDateString('hu-HU') : '';
        const time = this.selectedTime || '';

        document.getElementById('summaryService').textContent = serviceName;
        document.getElementById('summaryDate').textContent = dateFormatted;
        document.getElementById('summaryTime').textContent = time;
    },

    async submitBooking() {
        const submitButton = document.querySelector('#appointmentForm button[type="submit"]');
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Küldés...';

        const bookingData = {
            service_id: this.selectedService.id,
            date: this.selectedDate,
            time: this.selectedTime,
            name: document.getElementById('clientName').value,
            email: document.getElementById('clientEmail').value,
            phone: document.getElementById('clientPhone').value,
            message: document.getElementById('clientMessage').value
        };

        try {
            const apiBase = window.appointmentApiBase || 'appointments';
            const response = await fetch(`${apiBase}/api.php?action=create_booking`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(bookingData)
            });

            const data = await response.json();

            if (data.success) {
                document.getElementById('successMessage').textContent = data.message;
                this.showStep(5);
            } else {
                this.showError(data.error || 'Hiba történt a foglalás során.');
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="fas fa-check"></i> Foglalás Megerősítése';
            }
        } catch (error) {
            console.error('Error submitting booking:', error);
            this.showError('Hiba történt a foglalás során. Kérlek próbáld újra!');
            submitButton.disabled = false;
            submitButton.innerHTML = '<i class="fas fa-check"></i> Foglalás Megerősítése';
        }
    },

    showStep(stepNumber) {
        // Hide loading
        const loading = document.getElementById('appointmentLoading');
        if (loading) loading.style.display = 'none';

        // Hide all steps
        for (let i = 1; i <= 5; i++) {
            const step = document.getElementById(`step${i}`);
            if (step) step.style.display = 'none';
        }

        // Show current step
        const currentStepEl = document.getElementById(`step${stepNumber}`);
        if (currentStepEl) {
            currentStepEl.style.display = 'block';
        }

        this.currentStep = stepNumber;

        // Load data for specific steps
        if (stepNumber === 3) {
            this.loadTimeSlots();
        } else if (stepNumber === 4) {
            this.updateSummary();
        }

        // Hide error
        this.hideError();
    },

    nextStep() {
        this.showStep(this.currentStep + 1);
    },

    prevStep() {
        if (this.currentStep > 1) {
            this.showStep(this.currentStep - 1);
        }
    },

    showError(message) {
        const errorEl = document.getElementById('appointmentError');
        const messageEl = document.getElementById('errorMessage');

        if (errorEl && messageEl) {
            messageEl.textContent = message;
            errorEl.style.display = 'flex';
        }
    },

    hideError() {
        const errorEl = document.getElementById('appointmentError');
        if (errorEl) {
            errorEl.style.display = 'none';
        }
    },

    reset() {
        this.currentStep = 0;
        this.selectedService = null;
        this.selectedDate = null;
        this.selectedTime = null;

        // Reset form
        const form = document.getElementById('appointmentForm');
        if (form) form.reset();

        // Reset date input
        const dateInput = document.getElementById('appointmentDate');
        if (dateInput) dateInput.value = '';

        // Restart
        this.showStep(1);
    },

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
};

// Initialize appointment booking when DOM is loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => appointmentBooking.init());
} else {
    appointmentBooking.init();
}
