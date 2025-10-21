window.BookingUI = {
    init(container) {
        console.log("BookingUI initialized");

        // Wait for DOM elements to be available
        setTimeout(() => {
            try {
                this.initializeElements();
                this.setupEventListeners();
                this.fetchData();
                console.log("✅ BookingUI fully initialized");
            } catch (error) {
                console.error("❌ BookingUI initialization error:", error);
            }
        }, 100);
    },

    initializeElements() {
        this.tableBody = document.getElementById('users-table-body');
        this.addBookingBtn = document.getElementById('add-booking-btn');
        this.crudModal = document.getElementById('crud-modal');
        this.modalTitle = document.getElementById('modal-title');
        this.closeModalBtn = document.querySelector('.close-btn');
        this.bookingForm = document.getElementById('booking-form');
        this.searchInput = document.getElementById('search-input');
        this.genderFilter = document.getElementById('gender-filter');
        this.ageFilter = document.getElementById('age-filter');
        this.saveBtn = document.getElementById('save-btn');
        this.refreshButton = document.getElementById('refreshButton');
        
        // Webcam elements
        this.webcamToggleBtn = document.getElementById('webcam-toggle-btn');
        this.webcamInterface = document.getElementById('webcam-interface');
        this.webcamVideo = document.getElementById('webcam-video');
        this.captureBtn = document.getElementById('capture-btn');
        this.closeWebcamBtn = document.getElementById('close-webcam-btn');
        this.capturedImagesContainer = document.getElementById('captured-images-container');
        this.noCapturedImages = document.getElementById('no-captured-images');
        this.mugshotsInput = document.getElementById('mugshots');
        
        // Fingerprint scanner elements
        this.fingerprintScanBtn = document.getElementById('fingerprint-scan-btn');
        this.fingerprintScannerInterface = document.getElementById('fingerprint-scanner-interface');
        this.fingerprintScanner = document.getElementById('fingerprint-scanner');
        this.startFingerprintScanBtn = document.getElementById('start-fingerprint-scan-btn');
        this.closeFingerprintScannerBtn = document.getElementById('close-fingerprint-scanner-btn');
        this.scannedFingerprintsContainer = document.getElementById('scanned-fingerprints-container');
        this.noScannedFingerprints = document.getElementById('no-scanned-fingerprints');
        this.fingerprintsInput = document.getElementById('fingerprints');
        
        // Medical record webcam elements
        this.medicalWebcamToggleBtn = document.getElementById('medical-webcam-toggle-btn');
        this.medicalWebcamInterface = document.getElementById('medical-webcam-interface');
        this.medicalWebcamVideo = document.getElementById('medical-webcam-video');
        this.medicalCaptureBtn = document.getElementById('medical-capture-btn');
        this.medicalCloseWebcamBtn = document.getElementById('medical-close-webcam-btn');
        this.medicalCapturedImagesContainer = document.getElementById('medical-captured-images-container');
        this.noMedicalCapturedImages = document.getElementById('no-medical-captured-images');
        this.medicalRecordsInput = document.getElementById('medical-records');
        
        // Evidence webcam elements
        this.evidenceWebcamToggleBtn = document.getElementById('evidence-webcam-toggle-btn');
        this.evidenceWebcamInterface = document.getElementById('evidence-webcam-interface');
        this.evidenceWebcamVideo = document.getElementById('evidence-webcam-video');
        this.evidenceCaptureBtn = document.getElementById('evidence-capture-btn');
        this.evidenceCloseWebcamBtn = document.getElementById('evidence-close-webcam-btn');
        this.evidenceCapturedImagesContainer = document.getElementById('evidence-captured-images-container');
        this.noEvidenceCapturedImages = document.getElementById('no-evidence-captured-images');
        this.evidenceFilesInput = document.getElementById('evidence-files');
        this.evidenceDescriptionsContainer = document.getElementById('evidence-descriptions-container');
        this.noEvidenceDescriptions = document.getElementById('no-evidence-descriptions');
        
        // Webcam state
        this.stream = null;
        this.capturedImages = [];
        
        // Medical webcam state
        this.medicalStream = null;
        this.medicalCapturedImages = [];
        
        // Evidence webcam state
        this.evidenceStream = null;
        this.evidenceCapturedImages = [];
        
        // Fingerprint scanner state
        this.fingerprintScannerActive = false;
        this.scannedFingerprints = [];
    },

    setupEventListeners() {
        this.API_ENDPOINT = "../Booking/api.php";
    this.bookings = [];
        this.currentBookingId = null;
        this.currentAction = 'add';

        if (this.refreshButton) {
            this.refreshButton.addEventListener('click', () => window.location.reload());
        }

        if (this.addBookingBtn) {
            this.addBookingBtn.addEventListener('click', () => this.openAddModal());
        }

        if (this.closeModalBtn) {
            this.closeModalBtn.addEventListener('click', () => this.closeModal());
        }

        if (this.bookingForm) {
            this.bookingForm.addEventListener('submit', (e) => this.handleFormSubmit(e));
        }

        if (this.searchInput) {
            this.searchInput.addEventListener('input', () => this.fetchData());
        }

        if (this.genderFilter) {
            this.genderFilter.addEventListener('change', () => this.fetchData());
        }

        if (this.ageFilter) {
            this.ageFilter.addEventListener('change', () => this.fetchData());
        }

        // Add age field validation
        const ageField = document.getElementById('age');
        if (ageField) {
            ageField.addEventListener('input', () => this.validateAgeField());
            ageField.addEventListener('blur', () => this.validateAgeField());
        }

        
        // Webcam event listeners
        if (this.webcamToggleBtn) {
            this.webcamToggleBtn.addEventListener('click', () => this.toggleWebcam());
        }
        
        if (this.captureBtn) {
            this.captureBtn.addEventListener('click', () => this.capturePhoto());
        }
        
        if (this.closeWebcamBtn) {
            this.closeWebcamBtn.addEventListener('click', () => this.closeWebcam());
        }
        
        // Medical record webcam event listeners
        if (this.medicalWebcamToggleBtn) {
            this.medicalWebcamToggleBtn.addEventListener('click', () => this.toggleMedicalWebcam());
        }
        
        if (this.medicalCaptureBtn) {
            this.medicalCaptureBtn.addEventListener('click', () => this.captureMedicalRecord());
        }
        
        if (this.medicalCloseWebcamBtn) {
            this.medicalCloseWebcamBtn.addEventListener('click', () => this.closeMedicalWebcam());
        }
        
        // Evidence webcam event listeners
        if (this.evidenceWebcamToggleBtn) {
            this.evidenceWebcamToggleBtn.addEventListener('click', () => this.toggleEvidenceWebcam());
        }
        
        if (this.evidenceCaptureBtn) {
            this.evidenceCaptureBtn.addEventListener('click', () => this.captureEvidencePhoto());
        }
        
        if (this.evidenceCloseWebcamBtn) {
            this.evidenceCloseWebcamBtn.addEventListener('click', () => this.closeEvidenceWebcam());
        }
        
        // Fingerprint scanner event listeners
        if (this.fingerprintScanBtn) {
            this.fingerprintScanBtn.addEventListener('click', () => this.toggleFingerprintScanner());
        }
        
        if (this.startFingerprintScanBtn) {
            this.startFingerprintScanBtn.addEventListener('click', () => this.startFingerprintScan());
        }
        
        if (this.closeFingerprintScannerBtn) {
            this.closeFingerprintScannerBtn.addEventListener('click', () => this.closeFingerprintScanner());
        }
    },

	// Force uppercase behavior for all text inputs and textareas within a scope
	enforceUppercaseScope(scope) {
		const container = scope || document;
		const fields = container.querySelectorAll('input[type="text"], input[type="search"], input[type="tel"], input[type="email"], input[type="url"], textarea');
		fields.forEach((el) => {
			if (el.hasAttribute('data-no-uppercase')) return;
			const handler = function() { this.value = (this.value || '').toUpperCase(); };
			el.addEventListener('input', handler);
			el.addEventListener('keyup', handler);
			el.addEventListener('change', handler);
			// Normalize any prefilled value
			if (el.value) el.value = el.value.toUpperCase();
		});
	},

    async fetchData() {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?search=${this.searchInput?.value || ''}&gender=${this.genderFilter?.value || ''}&age=${this.ageFilter?.value || ''}&limit=1000`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            if (data.success) {
                this.bookings = data.data;
                this.renderTable();
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error fetching data: ' + error.message, 'error');
            console.error('Fetch error:', error);
        }
    },

    renderTable() {
        if (!this.tableBody) return;
        
        this.tableBody.innerHTML = '';
        
        if (this.bookings.length === 0) {
            this.tableBody.innerHTML = '<tr><td colspan="12">No bookings found.</td></tr>';
            return;
        }
        
        this.bookings.forEach((booking, index) => {
            const row = this.tableBody.insertRow();
            row.innerHTML = `
                <td>${index + 1}</td>
                <td>${booking.booking_id}</td>
                <td>${booking.full_name}</td>
                <td>${booking.age}</td>
                <td>${booking.gender}</td>
                <td>${booking.charge}</td>
                <td><span class="status ${booking.status.toLowerCase().replace(' ', '-')}">${booking.status}</span></td>
                <td>${this.formatDateTime(booking.booked_at)}</td>
                <td>${booking.arresting_officer || 'N/A'}</td>
                <td>${this.formatCurrencyPHP(booking.bail_amount)}</td>
                <td>${this.formatDateTime(booking.last_update)}</td>
                <td>
                    <button class="view-btn" data-id="${booking.booking_id}">View</button>
                    <button class="edit-btn" data-id="${booking.booking_id}">Edit</button>
                    <button class="delete-btn" data-id="${booking.booking_id}">Delete</button>
                </td>
            `;
        });
        
        this.attachTableEventListeners();
    },

    attachTableEventListeners() {
        if (!this.tableBody) return;

        this.tableBody.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.viewBooking(e.currentTarget.dataset.id));
        });

        this.tableBody.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.editBooking(e.currentTarget.dataset.id));
        });

        this.tableBody.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.deleteBooking(e.currentTarget.dataset.id));
        });

        // Inject Archive and Print buttons if not present
        this.tableBody.querySelectorAll('tr').forEach((row, idx) => {
            const actionCell = row.cells[row.cells.length - 1];
            if (!actionCell) return;

            // Create a non-wrapping inline container if not present
            let inline = actionCell.querySelector('.actions-inline');
            if (!inline) {
                inline = document.createElement('div');
                inline.className = 'actions-inline';
                inline.style.display = 'inline-flex';
                inline.style.flexWrap = 'nowrap';
                inline.style.alignItems = 'center';
                inline.style.gap = '8px';
                inline.style.whiteSpace = 'nowrap';

                // Move existing children (View/Edit) into the inline container
                const buttons = Array.from(actionCell.querySelectorAll('button'));
                buttons.forEach(btn => inline.appendChild(btn));
                actionCell.appendChild(inline);
            }

            const id = this.bookings[idx]?.booking_id;
            // Add Archive if missing
            if (!inline.querySelector('.archive-btn')) {
                const archiveBtn = document.createElement('button');
                archiveBtn.className = 'archive-btn';
                archiveBtn.textContent = 'Archive';
                archiveBtn.dataset.id = id;
                archiveBtn.addEventListener('click', () => this.archiveBooking(id));
                inline.appendChild(archiveBtn);
            }
            // Add Print if missing
            if (!inline.querySelector('.print-btn')) {
                const printBtn = document.createElement('button');
                printBtn.className = 'print-btn';
                printBtn.textContent = 'Print PDF';
                printBtn.dataset.id = id;
                printBtn.addEventListener('click', () => this.printBooking(id));
                inline.appendChild(printBtn);
            }
        });
    },

    async viewBooking(bookingId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_single&id=${bookingId}`);
            const data = await response.json();
            
            if (data.success) {
                this.populateModal(data.data, 'view');
                this.crudModal.style.display = 'flex';
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error loading booking: ' + error.message, 'error');
        }
    },

    async editBooking(bookingId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_single&id=${bookingId}`);
            const data = await response.json();
            
            if (data.success) {
                this.populateModal(data.data, 'edit');
                this.crudModal.style.display = 'flex';
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error loading booking: ' + error.message, 'error');
        }
    },

    async deleteBooking(bookingId) {
        if (confirm('Are you sure you want to delete this booking?')) {
        try {
            const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('booking_id', bookingId);

                const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                    body: formData
                });

                const data = await response.json();
                
                if (data.success) {
                    this.showToast(data.message, 'success');
                    this.fetchData();
            } else {
                    this.showToast(data.message, 'error');
            }
        } catch (error) {
                this.showToast('Error deleting booking: ' + error.message, 'error');
            }
        }
    },

    async archiveBooking(bookingId) {
        if (!bookingId) return;
        if (!confirm('Archive this booking?')) return;
        try {
            const formData = new FormData();
            formData.append('action', 'archive');
            formData.append('booking_id', bookingId);

            const response = await fetch(this.API_ENDPOINT, { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                this.showToast(data.message, 'success');
                this.fetchData();
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error archiving booking: ' + error.message, 'error');
        }
    },

    async printBooking(bookingId) {
        try {
            const response = await fetch(`${this.API_ENDPOINT}?action=get_single&id=${bookingId}`);
            const { success, data, message } = await response.json();
            if (!success) {
                this.showToast(message || 'Failed to load booking for print', 'error');
                return;
            }
            const printable = this.buildPrintableHtml(data);
            const win = window.open('', '_blank');
            if (!win) return;
            win.document.write(printable);
            win.document.close();
            win.focus();
            win.print();
        } catch (e) {
            this.showToast('Print failed: ' + e.message, 'error');
        }
    },

    buildPrintableHtml(booking) {
        const style = `
            <style>
                body{font-family: Arial, sans-serif; padding:20px}
                h2{margin:0 0 10px}
                .row{display:flex; gap:20px; margin-bottom:8px}
                .label{width:180px; color:#555}
                .value{flex:1; font-weight:bold}
                hr{margin:16px 0}
            </style>`;
        const row = (label, value) => `<div class="row"><div class="label">${label}</div><div class="value">${value ?? 'N/A'}</div></div>`;
        const html = `
            <html><head><title>Booking #${booking.booking_id}</title>${style}</head><body>
                <h2>Booking Details</h2><hr>
                ${row('Booking ID', booking.booking_id)}
                ${row('Full Name', booking.full_name)}
                ${row('Age', booking.age)}
                ${row('Gender', booking.gender)}
                ${row('Charge', booking.charge)}
                ${row('Status', booking.status)}
                ${row('Booked At', booking.booked_at)}
                ${row('Arresting Officer', booking.arresting_officer)}
                ${row('Bail Amount', (window && window.BookingUI && window.BookingUI.formatCurrencyPHP ? window.BookingUI.formatCurrencyPHP(booking.bail_amount) : '₱' + (Number(booking.bail_amount||0).toLocaleString('en-PH',{minimumFractionDigits:2, maximumFractionDigits:2}))))}
                ${row('Last Update', booking.last_update)}
                <hr>
                <h3>Emergency Contact Information</h3>
                ${row('Emergency Contact Name', `${booking.emergency_first_name || ''} ${booking.emergency_middle_name || ''} ${booking.emergency_last_name || ''}`.trim())}
                ${row('Emergency Contact Email', booking.emergency_email)}
                ${row('Emergency Contact Phone', booking.emergency_phone)}
                ${row('Relationship', booking.emergency_relationship)}
            </body></html>`;
        return html;
    },

    formatCurrencyPHP(amount) {
        const num = Number(amount || 0);
        if (!isFinite(num)) return '₱0.00';
        return '₱' + num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },

    openAddModal() {
        this.modalTitle.textContent = 'Add New Booking';
        this.bookingForm.reset();
        this.currentBookingId = null;
        this.currentAction = 'add';
        this.crudModal.style.display = 'flex';
        document.body.classList.add('modal-open');
        
        // Initialize age validation state
        setTimeout(() => this.validateAgeField(), 100);

		// Apply uppercase behavior to modal fields
		setTimeout(() => this.enforceUppercaseScope(this.crudModal), 0);
    },

    closeModal() {
        this.crudModal.style.display = 'none';
        document.body.classList.remove('modal-open');
    },

    populateModal(booking, action) {
        this.currentAction = action;
        this.currentBookingId = booking.booking_id;
        
        if (action === 'view') {
            this.modalTitle.textContent = 'View Booking Details';
            this.bookingForm.querySelectorAll('input, select, textarea').forEach(field => {
                field.disabled = true;
            });
            this.saveBtn.style.display = 'none';
        } else {
            this.modalTitle.textContent = 'Edit Booking';
            this.bookingForm.querySelectorAll('input, select, textarea').forEach(field => {
                field.disabled = false;
            });
            this.saveBtn.style.display = 'block';
        }

    // Populate form fields (use correct IDs with underscores)
    document.getElementById('booking_id').value = booking.booking_id || '';
    document.getElementById('inmate_id').value = booking.inmate_id || '';
    // Support legacy bookings where only full_name existed
    if (booking.first_name || booking.last_name) {
        document.getElementById('first_name').value = booking.first_name || '';
        const midEl = document.getElementById('middle_name');
        if (midEl) midEl.value = booking.middle_name || '';
        document.getElementById('last_name').value = booking.last_name || '';
    } else if (document.getElementById('first_name')) {
        const parts = (booking.full_name || '').trim().split(/\s+/);
        const first = parts.shift() || '';
        const last = parts.pop() || '';
        const middle = parts.length ? parts.join(' ') : '';
        document.getElementById('first_name').value = first;
        const midEl = document.getElementById('middle_name');
        if (midEl) midEl.value = middle;
        document.getElementById('last_name').value = last;
    }
    document.getElementById('age').value = booking.age || '';
    document.getElementById('gender').value = booking.gender || '';
    document.getElementById('charge').value = booking.charge || '';
    document.getElementById('status').value = booking.status || '';
    document.getElementById('booked_at').value = booking.booked_at ? booking.booked_at.substring(0, 16) : '';
    document.getElementById('arresting_officer').value = booking.arresting_officer || '';
    document.getElementById('bail_amount').value = booking.bail_amount || '';
    
    // Populate emergency contact fields
    document.getElementById('emergency_last_name').value = booking.emergency_last_name || '';
    document.getElementById('emergency_first_name').value = booking.emergency_first_name || '';
    document.getElementById('emergency_middle_name').value = booking.emergency_middle_name || '';
    document.getElementById('emergency_email').value = booking.emergency_email || '';
    document.getElementById('emergency_phone').value = booking.emergency_phone || '';
    document.getElementById('emergency_relationship').value = booking.emergency_relationship || '';
    
    // Validate age field after populating
    setTimeout(() => this.validateAgeField(), 100);

		// Apply uppercase behavior to populated fields in modal
		setTimeout(() => this.enforceUppercaseScope(this.crudModal), 0);
    },

    async handleFormSubmit(e) {
        e.preventDefault();
        
        // Validate age field
        const ageField = document.getElementById('age');
        const age = parseInt(ageField.value);
        
        if (isNaN(age) || age < 18) {
            this.showToast('Age not accepted — minors are not allowed. Please enter an age of 18 or above.', 'error');
            ageField.focus();
            ageField.classList.add('error');
            return;
        } else {
            ageField.classList.remove('error');
        }
        
        // Ensure all text-like values are uppercase before collecting form data
        this.enforceUppercaseScope(this.bookingForm);
        const formData = new FormData(this.bookingForm);
        formData.append('action', this.currentAction === 'add' ? 'create' : 'update');
        
        if (this.currentBookingId) {
            formData.append('booking_id', this.currentBookingId);
        }

        try {
            const response = await fetch(this.API_ENDPOINT, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // If this was a create action and we have evidence descriptions, save them
                if (this.currentAction === 'add' && data.booking_id && this.evidenceCapturedImages.length > 0) {
                    const evidenceResult = await this.saveEvidenceDescriptions(data.booking_id);
                    if (evidenceResult.success) {
                        this.showToast(data.message + ' Evidence descriptions saved.', 'success');
                    } else {
                        this.showToast(data.message + ' Warning: ' + evidenceResult.message, 'warning');
                    }
                } else {
                    this.showToast(data.message, 'success');
                }
                this.closeModal();
                this.fetchData();
            } else {
                this.showToast(data.message, 'error');
            }
        } catch (error) {
            this.showToast('Error saving booking: ' + error.message, 'error');
        }
    },

    validateAgeField() {
        const ageField = document.getElementById('age');
        const saveBtn = document.getElementById('save-btn');
        if (!ageField) return;
        
        const age = parseInt(ageField.value);
        const hasValue = ageField.value.trim() !== '';
        
        // Clear any existing styling classes
        ageField.classList.remove('error', 'valid');
        
        // Remove any existing error message
        const existingError = ageField.parentNode.querySelector('.age-error-message');
        if (existingError) {
            existingError.remove();
        }
        
        // Determine if age is valid
        const isValidAge = hasValue && !isNaN(age) && age >= 18;
        const isInvalidAge = hasValue && (isNaN(age) || age < 18);
        
        // Update Save button state
        if (saveBtn) {
            if (isInvalidAge) {
                saveBtn.disabled = true;
            } else {
                saveBtn.disabled = false;
            }
        }
        
        // Show warning for invalid age
        if (isInvalidAge) {
            // Add error styling
            ageField.classList.add('error');
            
            // Add error message
            const errorMessage = document.createElement('div');
            errorMessage.className = 'age-error-message';
            errorMessage.textContent = 'Cannot add — age must be 18 or above';
            ageField.parentNode.appendChild(errorMessage);
        } else if (hasValue && isValidAge) {
            // Show success styling for valid age
            ageField.classList.add('valid');
        }
    },



    formatDateTime(dateString) {
        if (!dateString) return 'N/A';
        return new Date(dateString).toLocaleString();
    },

    showToast(message, type) {
        // Simple alert for now - can be enhanced with toast notifications
        alert(message);
    },

    // Webcam functionality
    async toggleWebcam() {
        if (this.stream) {
            this.closeWebcam();
        } else {
            await this.openWebcam();
        }
    },

    async openWebcam() {
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user' // Front camera
                } 
            });
            
            this.webcamVideo.srcObject = this.stream;
            this.webcamInterface.style.display = 'block';
            this.webcamToggleBtn.textContent = '📷 Close Webcam';
            this.webcamToggleBtn.style.backgroundColor = '#dc3545';
            
            // Enable capture button
            this.captureBtn.disabled = false;
            
        } catch (error) {
            console.error('Error accessing webcam:', error);
            this.showToast('Unable to access webcam. Please check permissions.', 'error');
        }
    },

    closeWebcam() {
        if (this.stream) {
            this.stream.getTracks().forEach(track => track.stop());
            this.stream = null;
        }
        
        this.webcamVideo.srcObject = null;
        this.webcamInterface.style.display = 'none';
        this.webcamToggleBtn.textContent = '📷 Open Webcam';
        this.webcamToggleBtn.style.backgroundColor = '#007bff';
        
        // Disable capture button
        this.captureBtn.disabled = true;
    },

    capturePhoto() {
        if (!this.stream) {
            this.showToast('Please open webcam first', 'error');
            return;
        }

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        
        // Set canvas dimensions to match video
        canvas.width = this.webcamVideo.videoWidth;
        canvas.height = this.webcamVideo.videoHeight;
        
        // Draw current video frame to canvas
        context.drawImage(this.webcamVideo, 0, 0, canvas.width, canvas.height);
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                const filename = `mugshot_${timestamp}.jpg`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/jpeg' });
                
                // Add to captured images array
                this.capturedImages.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename
                });
                
                // Update preview
                this.updateCapturedImagesPreview();
                
                // Add to mugshots input
                this.addToMugshotsInput(file);
                
                this.showToast(`Photo captured: ${filename}`, 'success');
            }
        }, 'image/jpeg', 0.8);
    },

    updateCapturedImagesPreview() {
        if (this.capturedImages.length === 0) {
            this.noCapturedImages.style.display = 'block';
            this.capturedImagesContainer.style.display = 'none';
            return;
        }
        
        this.noCapturedImages.style.display = 'none';
        this.capturedImagesContainer.style.display = 'grid';
        
        // Clear existing previews
        this.capturedImagesContainer.innerHTML = '';
        
        // Add each captured image
        this.capturedImages.forEach((imageData, index) => {
            const imageDiv = document.createElement('div');
            imageDiv.style.position = 'relative';
            imageDiv.style.border = '2px solid #ddd';
            imageDiv.style.borderRadius = '8px';
            imageDiv.style.overflow = 'hidden';
            imageDiv.style.backgroundColor = '#fff';
            imageDiv.style.transition = 'transform 0.2s, box-shadow 0.2s';
            
            const img = document.createElement('img');
            img.src = imageData.url;
            img.style.width = '100%';
            img.style.height = '100px';
            img.style.objectFit = 'cover';
            img.style.display = 'block';
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '✖';
            removeBtn.type = 'button';
            removeBtn.style.position = 'absolute';
            removeBtn.style.top = '5px';
            removeBtn.style.right = '5px';
            removeBtn.style.background = '#dc3545';
            removeBtn.style.color = 'white';
            removeBtn.style.border = 'none';
            removeBtn.style.borderRadius = '50%';
            removeBtn.style.width = '26px';
            removeBtn.style.height = '26px';
            removeBtn.style.cursor = 'pointer';
            removeBtn.style.fontSize = '14px';
            removeBtn.style.display = 'flex';
            removeBtn.style.alignItems = 'center';
            removeBtn.style.justifyContent = 'center';
            removeBtn.addEventListener('click', () => this.removeCapturedImage(index));
            
            const filenameDiv = document.createElement('div');
            filenameDiv.textContent = imageData.filename;
            filenameDiv.style.fontSize = '10px';
            filenameDiv.style.padding = '2px 5px';
            filenameDiv.style.backgroundColor = 'rgba(0,0,0,0.7)';
            filenameDiv.style.color = 'white';
            filenameDiv.style.position = 'absolute';
            filenameDiv.style.bottom = '0';
            filenameDiv.style.left = '0';
            filenameDiv.style.right = '0';
            filenameDiv.style.textAlign = 'center';
            filenameDiv.style.whiteSpace = 'nowrap';
            filenameDiv.style.overflow = 'hidden';
            filenameDiv.style.textOverflow = 'ellipsis';
            
            imageDiv.appendChild(img);
            imageDiv.appendChild(removeBtn);
            imageDiv.appendChild(filenameDiv);
            this.capturedImagesContainer.appendChild(imageDiv);
        });
    },

    removeCapturedImage(index) {
        // Revoke object URL to free memory
        URL.revokeObjectURL(this.capturedImages[index].url);
        
        // Remove from array
        this.capturedImages.splice(index, 1);
        
        // Update preview
        this.updateCapturedImagesPreview();
        
        // Update mugshots input
        this.updateMugshotsInput();
        
        this.showToast('Image removed', 'success');
    },

    addToMugshotsInput(file) {
        // Create a new FileList-like object
        const dt = new DataTransfer();
        
        // Add existing files from input
        if (this.mugshotsInput.files) {
            for (let i = 0; i < this.mugshotsInput.files.length; i++) {
                dt.items.add(this.mugshotsInput.files[i]);
            }
        }
        
        // Add new captured image
        dt.items.add(file);
        
        // Update the input
        this.mugshotsInput.files = dt.files;
    },

    updateMugshotsInput() {
        const dt = new DataTransfer();
        
        // Add all captured images as files
        this.capturedImages.forEach(imageData => {
            dt.items.add(imageData.file);
        });
        
        // Update the input
        this.mugshotsInput.files = dt.files;
    },

    // Fingerprint scanner functionality
    toggleFingerprintScanner() {
        if (this.fingerprintScannerActive) {
            this.closeFingerprintScanner();
        } else {
            this.openFingerprintScanner();
        }
    },

    openFingerprintScanner() {
        this.fingerprintScannerInterface.style.display = 'block';
        this.fingerprintScanBtn.textContent = '👆 Close Scanner';
        this.fingerprintScanBtn.style.backgroundColor = '#dc3545';
        
        // Enable start scan button
        this.startFingerprintScanBtn.disabled = false;
        
        // Show scanner ready state
        this.fingerprintScanner.innerHTML = '<div style="color: #28a745; font-size: 18px;">🔍 Fingerprint Scanner Ready<br><small>Place finger on scanner</small></div>';
    },

    closeFingerprintScanner() {
        this.fingerprintScannerInterface.style.display = 'none';
        this.fingerprintScanBtn.textContent = '👆 Scan Fingerprint';
        this.fingerprintScanBtn.style.backgroundColor = '#28a745';
        
        // Disable start scan button
        this.startFingerprintScanBtn.disabled = true;
        
        // Reset scanner display
        this.fingerprintScanner.innerHTML = 'Fingerprint Scanner Ready';
        this.fingerprintScannerActive = false;
    },

    startFingerprintScan() {
        if (this.fingerprintScannerActive) {
            this.showToast('Scanner is already active', 'error');
            return;
        }

        this.fingerprintScannerActive = true;
        
        // Show scanning animation
        this.fingerprintScanner.innerHTML = '<div style="color: #ffc107; font-size: 18px;">🔍 Scanning...<br><small>Please keep finger steady</small></div>';
        
        // Simulate fingerprint scanning process
        setTimeout(() => {
            this.simulateFingerprintScan();
        }, 2000);
    },

    simulateFingerprintScan() {
        // Create a simulated fingerprint image
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        canvas.width = 200;
        canvas.height = 200;
        
        // Create a fingerprint-like pattern
        context.fillStyle = '#f0f0f0';
        context.fillRect(0, 0, canvas.width, canvas.height);
        
        // Draw fingerprint ridges
        context.strokeStyle = '#333';
        context.lineWidth = 2;
        context.beginPath();
        
        // Create curved lines to simulate fingerprint ridges
        for (let i = 0; i < 20; i++) {
            const y = 20 + (i * 8);
            const amplitude = 10 + Math.random() * 10;
            const frequency = 0.02 + Math.random() * 0.01;
            
            context.beginPath();
            context.moveTo(0, y);
            
            for (let x = 0; x < canvas.width; x += 2) {
                const wave = Math.sin(x * frequency) * amplitude;
                context.lineTo(x, y + wave);
            }
            context.stroke();
        }
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
                const filename = `fingerprint_${timestamp}.png`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/png' });
                
                // Add to scanned fingerprints array
                this.scannedFingerprints.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename
                });
                
                // Update preview
                this.updateScannedFingerprintsPreview();
                
                // Add to fingerprints input
                this.addToFingerprintsInput(file);
                
                // Reset scanner
                this.fingerprintScanner.innerHTML = '<div style="color: #28a745; font-size: 18px;">✅ Scan Complete<br><small>Ready for next scan</small></div>';
                this.fingerprintScannerActive = false;
                
                this.showToast(`Fingerprint scanned: ${filename}`, 'success');
            }
        }, 'image/png', 0.9);
    },

    updateScannedFingerprintsPreview() {
        if (this.scannedFingerprints.length === 0) {
            this.noScannedFingerprints.style.display = 'block';
            this.scannedFingerprintsContainer.style.display = 'none';
            return;
        }
        
        this.noScannedFingerprints.style.display = 'none';
        this.scannedFingerprintsContainer.style.display = 'grid';
        
        // Clear existing previews
        this.scannedFingerprintsContainer.innerHTML = '';
        
        // Add each scanned fingerprint
        this.scannedFingerprints.forEach((fingerprintData, index) => {
            const fingerprintDiv = document.createElement('div');
            fingerprintDiv.style.position = 'relative';
            fingerprintDiv.style.border = '2px solid #ddd';
            fingerprintDiv.style.borderRadius = '8px';
            fingerprintDiv.style.overflow = 'hidden';
            fingerprintDiv.style.backgroundColor = '#fff';
            fingerprintDiv.style.transition = 'transform 0.2s, box-shadow 0.2s';
            
            const img = document.createElement('img');
            img.src = fingerprintData.url;
            img.style.width = '100%';
            img.style.height = '100px';
            img.style.objectFit = 'cover';
            img.style.display = 'block';
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '❌';
            removeBtn.style.position = 'absolute';
            removeBtn.style.top = '5px';
            removeBtn.style.right = '5px';
            removeBtn.style.background = 'rgba(220, 53, 69, 0.8)';
            removeBtn.style.color = 'white';
            removeBtn.style.border = 'none';
            removeBtn.style.borderRadius = '50%';
            removeBtn.style.width = '25px';
            removeBtn.style.height = '25px';
            removeBtn.style.cursor = 'pointer';
            removeBtn.style.fontSize = '12px';
            removeBtn.addEventListener('click', () => this.removeScannedFingerprint(index));
            
            const filenameDiv = document.createElement('div');
            filenameDiv.textContent = fingerprintData.filename;
            filenameDiv.style.fontSize = '10px';
            filenameDiv.style.padding = '2px 5px';
            filenameDiv.style.backgroundColor = 'rgba(0,0,0,0.7)';
            filenameDiv.style.color = 'white';
            filenameDiv.style.position = 'absolute';
            filenameDiv.style.bottom = '0';
            filenameDiv.style.left = '0';
            filenameDiv.style.right = '0';
            filenameDiv.style.textAlign = 'center';
            filenameDiv.style.whiteSpace = 'nowrap';
            filenameDiv.style.overflow = 'hidden';
            filenameDiv.style.textOverflow = 'ellipsis';
            
            fingerprintDiv.appendChild(img);
            fingerprintDiv.appendChild(removeBtn);
            fingerprintDiv.appendChild(filenameDiv);
            this.scannedFingerprintsContainer.appendChild(fingerprintDiv);
        });
    },

    removeScannedFingerprint(index) {
        // Revoke object URL to free memory
        URL.revokeObjectURL(this.scannedFingerprints[index].url);
        
        // Remove from array
        this.scannedFingerprints.splice(index, 1);
        
        // Update preview
        this.updateScannedFingerprintsPreview();
        
        // Update fingerprints input
        this.updateFingerprintsInput();
        
        this.showToast('Fingerprint removed', 'success');
    },

    addToFingerprintsInput(file) {
        // Create a new FileList-like object
        const dt = new DataTransfer();
        
        // Add existing files from input
        if (this.fingerprintsInput.files) {
            for (let i = 0; i < this.fingerprintsInput.files.length; i++) {
                dt.items.add(this.fingerprintsInput.files[i]);
            }
        }
        
        // Add new scanned fingerprint
        dt.items.add(file);
        
        // Update the input
        this.fingerprintsInput.files = dt.files;
    },

    updateFingerprintsInput() {
        const dt = new DataTransfer();
        
        // Add all scanned fingerprints as files
        this.scannedFingerprints.forEach(fingerprintData => {
            dt.items.add(fingerprintData.file);
        });
        
        // Update the input
        this.fingerprintsInput.files = dt.files;
    },

    // Medical Record Webcam Functions
    async toggleMedicalWebcam() {
        if (this.medicalStream) {
            this.closeMedicalWebcam();
        } else {
            await this.openMedicalWebcam();
        }
    },

    async openMedicalWebcam() {
        try {
            this.medicalStream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user' // Front camera
                } 
            });
            
            this.medicalWebcamVideo.srcObject = this.medicalStream;
            this.medicalWebcamInterface.style.display = 'block';
            this.medicalWebcamToggleBtn.textContent = '📷 Close Medical Webcam';
            this.medicalWebcamToggleBtn.style.backgroundColor = '#dc3545';
            
            // Enable capture button
            this.medicalCaptureBtn.disabled = false;
            
        } catch (error) {
            console.error('Error accessing medical webcam:', error);
            this.showToast('Unable to access webcam. Please check permissions.', 'error');
        }
    },

    closeMedicalWebcam() {
        if (this.medicalStream) {
            this.medicalStream.getTracks().forEach(track => track.stop());
            this.medicalStream = null;
        }
        
        this.medicalWebcamVideo.srcObject = null;
        this.medicalWebcamInterface.style.display = 'none';
        this.medicalWebcamToggleBtn.textContent = '📷 Open Webcam for Medical Record';
        this.medicalWebcamToggleBtn.style.backgroundColor = '#007bff';
        
        // Disable capture button
        this.medicalCaptureBtn.disabled = true;
    },

    captureMedicalRecord() {
        if (!this.medicalStream) {
            this.showToast('Please open medical webcam first', 'error');
            return;
        }

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        
        // Set canvas dimensions to match video
        canvas.width = this.medicalWebcamVideo.videoWidth;
        canvas.height = this.medicalWebcamVideo.videoHeight;
        
        // Draw current video frame to canvas
        context.drawImage(this.medicalWebcamVideo, 0, 0, canvas.width, canvas.height);
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename with the specified format
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
                const filename = `medicalRecord_${timestamp}.jpg`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/jpeg' });
                
                // Add to captured medical images array
                this.medicalCapturedImages.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename
                });
                
                // Update preview
                this.updateMedicalCapturedImagesPreview();
                
                // Add to medical records input
                this.addToMedicalRecordsInput(file);
                
                this.showToast(`Medical record captured: ${filename}`, 'success');
            }
        }, 'image/jpeg', 0.8);
    },

    updateMedicalCapturedImagesPreview() {
        if (!this.medicalCapturedImagesContainer || !this.noMedicalCapturedImages) return;
        
        if (this.medicalCapturedImages.length === 0) {
            this.medicalCapturedImagesContainer.style.display = 'none';
            this.noMedicalCapturedImages.style.display = 'block';
            return;
        }
        
        this.medicalCapturedImagesContainer.style.display = 'grid';
        this.noMedicalCapturedImages.style.display = 'none';
        
        this.medicalCapturedImagesContainer.innerHTML = '';
        
        this.medicalCapturedImages.forEach((imageData, index) => {
            const imageDiv = document.createElement('div');
            imageDiv.style.cssText = `
                position: relative;
                border: 2px solid #ddd;
                border-radius: 8px;
                overflow: hidden;
                background-color: #fff;
            `;
            
            const img = document.createElement('img');
            img.src = imageData.url;
            img.style.cssText = `
                width: 100%;
                height: 100px;
                object-fit: cover;
                display: block;
            `;
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '❌';
            removeBtn.type = 'button';
            removeBtn.style.cssText = `
                position: absolute;
                top: 5px;
                right: 5px;
                background: rgba(220, 53, 69, 0.8);
                color: white;
                border: none;
                border-radius: 50%;
                width: 25px;
                height: 25px;
                cursor: pointer;
                font-size: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
            `;
            removeBtn.addEventListener('click', () => this.removeMedicalCapturedImage(index));
            
            imageDiv.appendChild(img);
            imageDiv.appendChild(removeBtn);
            this.medicalCapturedImagesContainer.appendChild(imageDiv);
        });
    },

    removeMedicalCapturedImage(index) {
        const imageData = this.medicalCapturedImages[index];
        URL.revokeObjectURL(imageData.url);
        this.medicalCapturedImages.splice(index, 1);
        this.updateMedicalCapturedImagesPreview();
        this.updateMedicalRecordsInput();
        this.showToast('Medical record removed', 'info');
    },

    addToMedicalRecordsInput(file) {
        if (!this.medicalRecordsInput) return;
        
        const dt = new DataTransfer();
        
        // Add existing files
        for (let i = 0; i < this.medicalRecordsInput.files.length; i++) {
            dt.items.add(this.medicalRecordsInput.files[i]);
        }
        
        // Add new file
        dt.items.add(file);
        
        // Update the input
        this.medicalRecordsInput.files = dt.files;
    },

    updateMedicalRecordsInput() {
        if (!this.medicalRecordsInput) return;
        
        const dt = new DataTransfer();
        
        // Add all captured medical images
        this.medicalCapturedImages.forEach(imageData => {
            dt.items.add(imageData.file);
        });
        
        // Update the input
        this.medicalRecordsInput.files = dt.files;
    },

    // Evidence Webcam Functions
    async toggleEvidenceWebcam() {
        if (this.evidenceStream) {
            this.closeEvidenceWebcam();
        } else {
            await this.openEvidenceWebcam();
        }
    },

    async openEvidenceWebcam() {
        try {
            this.evidenceStream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user' // Front camera
                } 
            });
            
            this.evidenceWebcamVideo.srcObject = this.evidenceStream;
            this.evidenceWebcamInterface.style.display = 'block';
            this.evidenceWebcamToggleBtn.textContent = '📷 Close Evidence Webcam';
            this.evidenceWebcamToggleBtn.style.backgroundColor = '#dc3545';
            
            // Enable capture button
            this.evidenceCaptureBtn.disabled = false;
            
        } catch (error) {
            console.error('Error accessing evidence webcam:', error);
            this.showToast('Unable to access webcam. Please check permissions.', 'error');
        }
    },

    closeEvidenceWebcam() {
        if (this.evidenceStream) {
            this.evidenceStream.getTracks().forEach(track => track.stop());
            this.evidenceStream = null;
        }
        
        this.evidenceWebcamVideo.srcObject = null;
        this.evidenceWebcamInterface.style.display = 'none';
        this.evidenceWebcamToggleBtn.textContent = '📷 Open Webcam for Evidence';
        this.evidenceWebcamToggleBtn.style.backgroundColor = '#007bff';
        
        // Disable capture button
        this.evidenceCaptureBtn.disabled = true;
    },

    captureEvidencePhoto() {
        if (!this.evidenceStream) {
            this.showToast('Please open evidence webcam first', 'error');
            return;
        }

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        
        // Set canvas dimensions to match video
        canvas.width = this.evidenceWebcamVideo.videoWidth;
        canvas.height = this.evidenceWebcamVideo.videoHeight;
        
        // Draw current video frame to canvas
        context.drawImage(this.evidenceWebcamVideo, 0, 0, canvas.width, canvas.height);
        
        // Convert canvas to blob
        canvas.toBlob((blob) => {
            if (blob) {
                // Create a unique filename with the specified format
                const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
                const filename = `evidence_${timestamp}.jpg`;
                
                // Create a File object from the blob
                const file = new File([blob], filename, { type: 'image/jpeg' });
                
                // Create unique evidence ID for this photo
                const evidenceId = 'evidence_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                
                // Add to captured evidence images array
                this.evidenceCapturedImages.push({
                    file: file,
                    url: URL.createObjectURL(blob),
                    filename: filename,
                    evidenceId: evidenceId,
                    descriptions: ''
                });
                
                // Update preview
                this.updateEvidenceCapturedImagesPreview();
                
                // Add to evidence files input
                this.addToEvidenceFilesInput(file);
                
                // Add description input for this photo
                this.addEvidenceDescriptionInput(evidenceId, filename);
                
                this.showToast(`Evidence photo captured: ${filename}`, 'success');
            }
        }, 'image/jpeg', 0.8);
    },

    updateEvidenceCapturedImagesPreview() {
        if (!this.evidenceCapturedImagesContainer || !this.noEvidenceCapturedImages) return;
        
        if (this.evidenceCapturedImages.length === 0) {
            this.evidenceCapturedImagesContainer.style.display = 'none';
            this.noEvidenceCapturedImages.style.display = 'block';
            return;
        }
        
        this.evidenceCapturedImagesContainer.style.display = 'grid';
        this.noEvidenceCapturedImages.style.display = 'none';
        
        this.evidenceCapturedImagesContainer.innerHTML = '';
        
        this.evidenceCapturedImages.forEach((imageData, index) => {
            const imageDiv = document.createElement('div');
            imageDiv.style.cssText = `
                position: relative;
                border: 2px solid #ddd;
                border-radius: 8px;
                overflow: hidden;
                background-color: #fff;
            `;
            
            const img = document.createElement('img');
            img.src = imageData.url;
            img.style.cssText = `
                width: 100%;
                height: 100px;
                object-fit: cover;
                display: block;
            `;
            
            const removeBtn = document.createElement('button');
            removeBtn.innerHTML = '❌';
            removeBtn.type = 'button';
            removeBtn.style.cssText = `
                position: absolute;
                top: 5px;
                right: 5px;
                background: rgba(220, 53, 69, 0.8);
                color: white;
                border: none;
                border-radius: 50%;
                width: 25px;
                height: 25px;
                cursor: pointer;
                font-size: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
            `;
            removeBtn.addEventListener('click', () => this.removeEvidenceCapturedImage(index));
            
            imageDiv.appendChild(img);
            imageDiv.appendChild(removeBtn);
            this.evidenceCapturedImagesContainer.appendChild(imageDiv);
        });
    },

    removeEvidenceCapturedImage(index) {
        const imageData = this.evidenceCapturedImages[index];
        URL.revokeObjectURL(imageData.url);
        
        // Remove corresponding description input
        this.removeEvidenceDescriptionInput(imageData.evidenceId);
        
        this.evidenceCapturedImages.splice(index, 1);
        this.updateEvidenceCapturedImagesPreview();
        this.updateEvidenceFilesInput();
        this.showToast('Evidence photo removed', 'info');
    },

    addToEvidenceFilesInput(file) {
        if (!this.evidenceFilesInput) return;
        
        const dt = new DataTransfer();
        
        // Add existing files
        for (let i = 0; i < this.evidenceFilesInput.files.length; i++) {
            dt.items.add(this.evidenceFilesInput.files[i]);
        }
        
        // Add new file
        dt.items.add(file);
        
        // Update the input
        this.evidenceFilesInput.files = dt.files;
    },

    updateEvidenceFilesInput() {
        if (!this.evidenceFilesInput) return;
        
        const dt = new DataTransfer();
        
        // Add all captured evidence images
        this.evidenceCapturedImages.forEach(imageData => {
            dt.items.add(imageData.file);
        });
        
        // Update the input
        this.evidenceFilesInput.files = dt.files;
    },

    addEvidenceDescriptionInput(evidenceId, filename) {
        // Hide the "no descriptions" message
        this.noEvidenceDescriptions.style.display = 'none';
        
        // Create description input container
        const descriptionDiv = document.createElement('div');
        descriptionDiv.className = 'evidence-description-item';
        descriptionDiv.setAttribute('data-evidence-id', evidenceId);
        descriptionDiv.style.cssText = `
            margin-bottom: 15px;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f8f9fa;
        `;
        
        // Create header with photo info
        const headerDiv = document.createElement('div');
        headerDiv.style.cssText = `
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        `;
        
        const titleDiv = document.createElement('div');
        titleDiv.innerHTML = `<strong>Photo: ${filename}</strong>`;
        titleDiv.style.color = '#333';
        
        const removeBtn = document.createElement('button');
        removeBtn.innerHTML = '❌';
        removeBtn.type = 'button';
        removeBtn.style.cssText = `
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        `;
        removeBtn.addEventListener('click', () => this.removeEvidenceDescriptionInput(evidenceId));
        
        headerDiv.appendChild(titleDiv);
        headerDiv.appendChild(removeBtn);
        
        // Create textarea for descriptions
        const textarea = document.createElement('textarea');
        textarea.name = `evidence_descriptions[${evidenceId}]`;
        textarea.placeholder = `Describe the confiscated items shown in this photo:\nExample:\n- 1x Mobile phone (Samsung Galaxy)\n- 2x Small plastic bags containing white powder\n- 1x Wallet with ID cards\n- 1x Knife (blade length: 8 inches)`;
        textarea.style.cssText = `
            width: 100%;
            height: 100px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            resize: vertical;
            box-sizing: border-box;
        `;
        textarea.addEventListener('input', (e) => {
            // Update the descriptions in the captured images array
            const imageData = this.evidenceCapturedImages.find(img => img.evidenceId === evidenceId);
            if (imageData) {
                imageData.descriptions = e.target.value;
            }
        });
        
        // Create help text
        const helpDiv = document.createElement('div');
        helpDiv.style.cssText = `
            margin-top: 8px;
            font-size: 12px;
            color: #666;
        `;
        helpDiv.innerHTML = '<strong>Tip:</strong> Be specific and detailed. Include quantities, descriptions, and any identifying marks or serial numbers.';
        
        // Assemble the description input
        descriptionDiv.appendChild(headerDiv);
        descriptionDiv.appendChild(textarea);
        descriptionDiv.appendChild(helpDiv);
        
        // Add to container
        this.evidenceDescriptionsContainer.appendChild(descriptionDiv);
    },

    removeEvidenceDescriptionInput(evidenceId) {
        // Remove the description input
        const descriptionDiv = this.evidenceDescriptionsContainer.querySelector(`[data-evidence-id="${evidenceId}"]`);
        if (descriptionDiv) {
            descriptionDiv.remove();
        }
        
        // Remove the corresponding image from captured images
        const imageIndex = this.evidenceCapturedImages.findIndex(img => img.evidenceId === evidenceId);
        if (imageIndex !== -1) {
            this.removeEvidenceCapturedImage(imageIndex);
        }
        
        // Show "no descriptions" message if no descriptions left
        if (this.evidenceDescriptionsContainer.children.length === 0) {
            this.noEvidenceDescriptions.style.display = 'block';
        }
    },

    async saveEvidenceDescriptions(bookingId) {
        if (this.evidenceCapturedImages.length === 0) {
            return { success: true, message: 'No evidence descriptions to save' };
        }

        try {
            const formData = new FormData();
            formData.append('action', 'save_evidence_descriptions');
            formData.append('booking_id', bookingId);
            
            // Collect evidence descriptions
            let descriptionsFound = false;
            this.evidenceCapturedImages.forEach(imageData => {
                if (imageData.descriptions && imageData.descriptions.trim()) {
                    const key = `evidence_descriptions[${imageData.evidenceId}]`;
                    formData.append(key, imageData.descriptions);
                    descriptionsFound = true;
                }
            });
            
            // Fallback - collect from DOM directly
            if (!descriptionsFound) {
                const descriptionInputs = this.evidenceDescriptionsContainer.querySelectorAll('textarea[name^="evidence_descriptions"]');
                descriptionInputs.forEach(textarea => {
                    if (textarea.value && textarea.value.trim()) {
                        formData.append(textarea.name, textarea.value);
                        descriptionsFound = true;
                    }
                });
            }
            
            if (!descriptionsFound) {
                return { success: true, message: 'No evidence descriptions to save' };
            }

            const response = await fetch('../Booking/api.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error saving evidence descriptions:', error);
            return { success: false, message: 'Error saving evidence descriptions: ' + error.message };
        }
    },

    destroy() {
        // Clean up webcam resources
        this.closeWebcam();
        
        // Clean up medical webcam resources
        this.closeMedicalWebcam();
        
        // Clean up evidence webcam resources
        this.closeEvidenceWebcam();
        
        // Clean up fingerprint scanner resources
        this.closeFingerprintScanner();
        
        // Revoke all object URLs
        this.capturedImages.forEach(imageData => {
            URL.revokeObjectURL(imageData.url);
        });
        
        this.medicalCapturedImages.forEach(imageData => {
            URL.revokeObjectURL(imageData.url);
        });
        
        this.evidenceCapturedImages.forEach(imageData => {
            URL.revokeObjectURL(imageData.url);
        });
        
        this.scannedFingerprints.forEach(fingerprintData => {
            URL.revokeObjectURL(fingerprintData.url);
        });
        
        console.log("BookingUI destroyed");
    }
};

// Backwards-compatible global wrapper used by dynamic loader
if (typeof window.initializeBookingUI === 'undefined') {
    window.initializeBookingUI = function(container) {
        if (window.BookingUI && typeof window.BookingUI.init === 'function') {
            return window.BookingUI.init(container);
        }
        console.warn('initializeBookingUI: BookingUI.init not available');
    };
}