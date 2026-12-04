document.addEventListener('DOMContentLoaded', function () {
    var roomGalleries = document.querySelectorAll('[data-room-gallery]');
    if (window.bootstrap && window.bootstrap.Carousel) {
        Array.prototype.forEach.call(roomGalleries, function (gallery) {
            window.bootstrap.Carousel.getOrCreateInstance(gallery, {
                interval: false,
                ride: false,
                touch: true
            });
        });
    }

    var passwordButtons = document.querySelectorAll('[data-toggle-password]');

    Array.prototype.forEach.call(passwordButtons, function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) {
                return;
            }

            var showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-label', showPassword ? 'Sembunyikan password' : 'Tampilkan password');
            button.innerHTML = showPassword
                ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>'
                : '<i class="bi bi-eye" aria-hidden="true"></i>';
        });
    });

    var bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
        var roomSelect = document.getElementById('id_room');
        var bookingRoomGalleries = document.querySelectorAll('[data-booking-room-gallery]');
        var bookingGalleryEmpty = document.getElementById('booking-gallery-empty');
        var dateInput = document.getElementById('tanggal_reservasi');
        var timeSelect = document.getElementById('jam_mulai');
        var durationSelect = document.getElementById('durasi_jam');
        var priceOutput = document.getElementById('booking-total-preview');
        var pricePerHourOutput = document.getElementById('booking-price-per-hour');
        var durationOutput = document.getElementById('booking-duration-preview');
        var endOutput = document.getElementById('booking-end-preview');
        var scheduleGrid = document.getElementById('availability-grid');
        var slotStartAllowed = {};
        var availabilityRequestNumber = 0;

        function selectedRoomOption() {
            return roomSelect.options[roomSelect.selectedIndex];
        }

        function updateBookingRoomGallery() {
            var selectedRoomId = roomSelect.value;
            var hasGallery = false;

            Array.prototype.forEach.call(bookingRoomGalleries, function (gallery) {
                var isSelected = gallery.getAttribute('data-booking-room-gallery') === selectedRoomId;
                gallery.hidden = !isSelected;
                hasGallery = hasGallery || isSelected;
            });

            if (bookingGalleryEmpty) {
                bookingGalleryEmpty.hidden = hasGallery;
            }
        }

        function updateBookingPreview() {
            var option = selectedRoomOption();
            var price = option && option.getAttribute('data-price')
                ? parseFloat(option.getAttribute('data-price'))
                : 0;
            var duration = parseInt(durationSelect.value, 10) || 0;
            var time = timeSelect.value;

            if (priceOutput) {
                priceOutput.textContent = 'Rp' + Math.round(price * duration).toLocaleString('id-ID');
            }
            if (pricePerHourOutput) {
                pricePerHourOutput.textContent = price
                    ? 'Rp' + Math.round(price).toLocaleString('id-ID') + ' / jam'
                    : 'Pilih ruangan';
            }
            if (durationOutput) {
                durationOutput.textContent = duration ? duration + ' jam' : 'Pilih durasi';
            }

            if (endOutput && time && duration) {
                var endHour = parseInt(time.substring(0, 2), 10) + duration;
                endOutput.textContent = endHour <= 23
                    ? (endHour < 10 ? '0' : '') + endHour + '.00'
                    : '-';
            } else if (endOutput) {
                endOutput.textContent = '-';
            }
        }

        function renderAvailability(payload) {
            while (scheduleGrid.firstChild) {
                scheduleGrid.removeChild(scheduleGrid.firstChild);
            }
            slotStartAllowed = {};

            payload.slots.forEach(function (slot) {
                slotStartAllowed[slot.jam_mulai] = slot.start_allowed;
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'schedule-slot ' + (slot.occupied
                    ? 'schedule-slot--occupied'
                    : (slot.start_allowed ? 'schedule-slot--available' : 'schedule-slot--unavailable'));
                button.disabled = !slot.start_allowed;
                button.setAttribute('aria-pressed', timeSelect.value === slot.jam_mulai ? 'true' : 'false');

                var time = document.createElement('strong');
                time.textContent = slot.label_jam;
                var status = document.createElement('span');
                status.textContent = slot.status;
                button.appendChild(time);
                button.appendChild(status);

                button.addEventListener('click', function () {
                    if (!slot.start_allowed) {
                        return;
                    }
                    timeSelect.value = slot.jam_mulai;
                    Array.prototype.forEach.call(scheduleGrid.querySelectorAll('.schedule-slot'), function (item) {
                        item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
                    });
                    updateBookingPreview();
                });
                scheduleGrid.appendChild(button);
            });

            scheduleGrid.setAttribute('aria-busy', 'false');
            var message = document.getElementById('availability-message');
            if (message) {
                message.textContent = 'Pilih jam mulai yang berstatus Tersedia. Ketersediaan akan diperiksa kembali saat reservasi dikonfirmasi.';
            }
            Array.prototype.forEach.call(timeSelect.options, function (option) {
                if (!option.value) {
                    return;
                }
                option.disabled = slotStartAllowed[option.value] !== true;
            });
            if (timeSelect.value && slotStartAllowed[timeSelect.value] !== true) {
                timeSelect.value = '';
            }
            updateBookingPreview();
        }

        function loadAvailability() {
            availabilityRequestNumber += 1;
            var requestNumber = availabilityRequestNumber;
            var roomId = roomSelect.value;
            var date = dateInput.value;
            var message = document.getElementById('availability-message');

            if (!roomId || !date) {
                if (message) {
                    message.textContent = 'Pilih ruangan dan tanggal untuk melihat ketersediaan.';
                }
                while (scheduleGrid.firstChild) {
                    scheduleGrid.removeChild(scheduleGrid.firstChild);
                }
                slotStartAllowed = {};
                Array.prototype.forEach.call(timeSelect.options, function (option) {
                    if (option.value) {
                        option.disabled = false;
                    }
                });
                updateBookingPreview();
                return;
            }

            while (scheduleGrid.firstChild) {
                scheduleGrid.removeChild(scheduleGrid.firstChild);
            }
            slotStartAllowed = {};
            Array.prototype.forEach.call(timeSelect.options, function (option) {
                if (option.value) {
                    option.disabled = true;
                }
            });

            var request = new XMLHttpRequest();
            var endpoint = bookingForm.getAttribute('data-availability-url');
            request.open('GET', endpoint + '?id_room=' + encodeURIComponent(roomId)
                + '&tanggal=' + encodeURIComponent(date), true);
            request.setRequestHeader('Accept', 'application/json');
            scheduleGrid.setAttribute('aria-busy', 'true');
            if (message) {
                message.textContent = 'Memeriksa jadwal...';
            }
            request.onreadystatechange = function () {
                if (request.readyState !== 4 || requestNumber !== availabilityRequestNumber) {
                    return;
                }
                if (request.status >= 200 && request.status < 300) {
                    try {
                        var payload = JSON.parse(request.responseText);
                        if (!payload.success || !Array.isArray(payload.slots)) {
                            throw new Error('Availability response is invalid.');
                        }
                        renderAvailability(payload);
                    } catch (error) {
                        scheduleGrid.setAttribute('aria-busy', 'false');
                        Array.prototype.forEach.call(timeSelect.options, function (option) {
                            if (option.value) {
                                option.disabled = false;
                            }
                        });
                        if (message) {
                            message.textContent = 'Jadwal belum dapat dimuat. Silakan coba kembali.';
                        }
                    }
                } else {
                    scheduleGrid.setAttribute('aria-busy', 'false');
                    if (message) {
                        message.textContent = 'Jadwal belum dapat dimuat. Silakan coba kembali.';
                    }
                }
            };
            request.send();
        }

        roomSelect.addEventListener('change', function () {
            updateBookingRoomGallery();
            loadAvailability();
        });
        dateInput.addEventListener('change', loadAvailability);
        durationSelect.addEventListener('change', updateBookingPreview);
        timeSelect.addEventListener('change', updateBookingPreview);
        updateBookingRoomGallery();
        loadAvailability();
    }

    window.setTimeout(function () {
        Array.prototype.forEach.call(document.querySelectorAll('[data-auto-dismiss]'), function (alert) {
            if (window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        });
    }, 5000);
});
