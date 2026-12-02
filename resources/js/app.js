import Alpine from 'alpinejs';

window.kalixAvailabilityState = (config) => ({
    availabilityUrl: config.availabilityUrl,
    vehicleStatus: config.vehicleStatus || 'available',
    pickup: config.pickup,
    ret: config.ret,
    totalUnits: Number(config.totalUnits ?? 1),
    availableUnits: Number(config.availableUnits ?? 0),
    isAvailable: Boolean(config.isAvailable),
    validDates: Boolean(config.validDates),
    dateError: config.dateError || '',
    checkingAvailability: false,
    _availTimer: null,
    _availAbort: null,

    init() {
        this.$watch('pickup', () => this.scheduleAvailabilityCheck());
        this.$watch('ret', () => this.scheduleAvailabilityCheck());

        if (config.refreshOnInit) {
            this.checkAvailability();
        }

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                this.checkAvailability();
            }
        });
    },

    canBook() {
        return !this.checkingAvailability
            && this.validDates
            && this.vehicleStatus !== 'maintenance'
            && this.isAvailable
            && this.availableUnits > 0;
    },

    availabilityMessage() {
        if (this.checkingAvailability) {
            return 'Checking live unit availability...';
        }
        if (!this.validDates) {
            return this.dateError || 'Please select valid pickup and return dates.';
        }
        if (this.vehicleStatus === 'maintenance') {
            return `Currently under maintenance (0 of ${this.totalUnits} ${this.totalUnits === 1 ? 'unit' : 'units'} available).`;
        }
        if (this.availableUnits <= 0) {
            return `Fully booked for these dates (0 of ${this.totalUnits} ${this.totalUnits === 1 ? 'unit' : 'units'} available).`;
        }
        if (this.availableUnits === 1) {
            return this.totalUnits > 1
                ? `Only 1 of ${this.totalUnits} units available for these dates`
                : '1 of 1 unit available for these dates';
        }
        return `${this.availableUnits} of ${this.totalUnits} units available for these dates`;
    },

    scheduleAvailabilityCheck() {
        clearTimeout(this._availTimer);
        this._availTimer = setTimeout(() => this.checkAvailability(), 180);
    },

    async checkAvailability() {
        if (!this.pickup || !this.ret) {
            this.validDates = false;
            this.isAvailable = false;
            this.availableUnits = 0;
            this.dateError = 'Please select both pickup and return date & time.';
            return;
        }

        const p = new Date(this.pickup);
        const r = new Date(this.ret);
        if (isNaN(p) || isNaN(r) || r <= p) {
            this.validDates = false;
            this.isAvailable = false;
            this.availableUnits = 0;
            this.dateError = 'Return date & time must be after pickup date & time.';
            return;
        }

        if (this._availAbort) {
            this._availAbort.abort();
        }
        const controller = new AbortController();
        this._availAbort = controller;
        this.checkingAvailability = true;

        try {
            const url = `${this.availabilityUrl}?pickup_datetime=${encodeURIComponent(this.pickup)}&return_datetime=${encodeURIComponent(this.ret)}`;
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!res.ok || this._availAbort !== controller) return;

            const data = await res.json();
            if (this._availAbort !== controller) return;

            this.validDates = Boolean(data.valid_dates);
            this.totalUnits = Number(data.total_units ?? this.totalUnits);
            this.availableUnits = Number(data.available_units ?? 0);
            this.isAvailable = Boolean(data.is_available);
            this.vehicleStatus = data.status || this.vehicleStatus;
            this.dateError = data.error || '';
            this.$dispatch('availability-updated', data);
        } catch (err) {
            if (err.name !== 'AbortError') {
                // Keep existing state on transient network error
            }
        } finally {
            if (this._availAbort === controller) {
                this.checkingAvailability = false;
            }
        }
    },
});

window.Alpine = Alpine;
Alpine.start();
