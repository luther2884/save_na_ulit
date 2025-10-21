window.SentenceTracking = {
    init(container) {
        console.log("SentenceTracking initialized");
        
        const modal = document.getElementById("sentenceModal");
        const openModalBtn = document.getElementById("openModalBtn");
        const closeModalBtn = document.getElementById("closeModalBtn");
        const form = document.getElementById("sentenceForm");
        const tableBody = document.getElementById("sentenceTableBody");
        const loadingIcon = document.getElementById("loadingIcon");
        const modalTitle = document.getElementById("modalTitle");

        let editMode = false;
        let currentSentenceId = null;
        
        // API endpoint
        const API_ENDPOINT = "../SentenceTracking/api.php";

        // Load sentences on initialization
        loadSentences();
    // Load available inmates for the select if not already loaded
    loadAvailableInmates();
        
        // Handle inmate selection
        const inmateSelect = document.getElementById('inmate_id');
        const inmateNameField = document.getElementById('inmate_name');
        
        if (inmateSelect && inmateNameField) {
            inmateSelect.onchange = () => {
                const selectedOption = inmateSelect.options[inmateSelect.selectedIndex];
                if (selectedOption.value) {
                    inmateNameField.value = selectedOption.dataset.name || '';
                } else {
                    inmateNameField.value = '';
                }
            };
        }

        // Open modal
        if (openModalBtn) {
            openModalBtn.onclick = () => {
                modal.style.display = "flex";
                form.reset();
                modalTitle.textContent = "Add Sentence Record";
                editMode = false;
                currentSentenceId = null;
                
                // Reset inmate selection
                const inmateSelect = document.getElementById('inmate_id');
                const inmateNameField = document.getElementById('inmate_name');
                if (inmateSelect) inmateSelect.value = '';
                if (inmateNameField) inmateNameField.value = '';
            };
        }

        // Close modal
        if (closeModalBtn) {
            closeModalBtn.onclick = () => (modal.style.display = "none");
        }
        
        // Disable outside-click-to-close for this modal; only explicit close button should close it

        // Handle form submit
        if (form) {
            form.onsubmit = async (e) => {
                e.preventDefault();
                if (loadingIcon) loadingIcon.style.display = "inline-block";

                try {
                    const formData = new FormData(form);
                    formData.append('action', 'save_sentence');
                    
                    if (editMode && currentSentenceId) {
                        formData.append('sentence_id', currentSentenceId);
                    }

                    const response = await fetch(API_ENDPOINT, {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();
                    
                    if (result.success) {
                        alert(result.message);
                        form.reset();
                        modal.style.display = "none";
                        loadSentences(); // Reload the table
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (error) {
                    alert('Error: ' + error.message);
                } finally {
                    if (loadingIcon) loadingIcon.style.display = "none";
                }
            };
        }

        // Load sentences from API
        async function loadSentences() {
            try {
                const response = await fetch(`${API_ENDPOINT}?action=sentences`);
                const result = await response.json();
                
                if (result.success) {
                    renderSentences(result.data);
                } else {
                    console.error('Error loading sentences:', result.message);
                }
            } catch (error) {
                console.error('Error loading sentences:', error);
            }
        }

        // Render sentences in table
        function renderSentences(sentences) {
            if (!tableBody) return;
            tableBody.innerHTML = '';
            
            sentences.forEach((s) => {
                const row = tableBody.insertRow();
                const release = formatDate(s.expected_release_date);
                row.innerHTML = `
                    <td colspan="10" style="padding:0; border:none;">
                        <div class="sentence-card" style="display:flex; gap:16px; align-items:flex-start; padding:12px; border:1px solid #e5e5e5; border-radius:10px; margin:6px 0; background:#fff;">
                            <div style="min-width:56px; height:56px; border-radius:8px; background:#f0f4ff; display:flex; align-items:center; justify-content:center; font-weight:bold; color:#2c3e50;">${s.inmate_id}</div>
                            <div style="flex:1;">
                                <div style="display:flex; justify-content:space-between; gap:12px;">
                                    <div style="font-weight:600; font-size:15px;">${s.first_name} ${s.last_name}</div>
                                    <div><span class="status ${s.status.toLowerCase()}">${s.status}</span></div>
                                </div>
                                <div style="display:grid; grid-template-columns: repeat(4, minmax(140px, 1fr)); gap:8px; margin-top:6px; font-size:12px; color:#555;">
                                    <div><strong>Arrested:</strong> ${formatDate(s.date_arrested)}</div>
                                    <div><strong>Convicted:</strong> ${formatDate(s.date_convicted)}</div>
                                    <div><strong>Sentence:</strong> ${s.sentence_length_years} yrs</div>
                                    <div><strong>Credits:</strong> ${s.credits_months} mos</div>
                                    <div><strong>Expected Release:</strong> ${release}</div>
                                </div>
                                <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
                                    <button class="edit-btn" data-id="${s.sentence_id}">Edit</button>
                                    <button class="archive-btn" data-id="${s.sentence_id}">Archive</button>
                                    <button class="print-btn" data-id="${s.sentence_id}">Print PDF</button>
                                    <button class="reduce-btn" data-id="${s.sentence_id}">Compute Reductions</button>
                                </div>
                            </div>
                        </div>
                    </td>`;
            });

            attachRowEvents();
        }

        // Attach event listeners to table rows
        function attachRowEvents() {
            // Edit buttons
            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    await loadSentenceForEdit(sentenceId);
                };
            });

            // Archive
            document.querySelectorAll('.archive-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    if (confirm('Archive this sentence record?')) {
                        const fd = new FormData();
                        fd.append('action', 'archive_sentence');
                        fd.append('sentence_id', sentenceId);
                        const res = await fetch(API_ENDPOINT, { method: 'POST', body: fd });
                        const r = await res.json();
                        alert(r.message || (r.success ? 'Archived' : 'Failed'));
                        if (r.success) loadSentences();
                    }
                };
            });

            // Print
            document.querySelectorAll('.print-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    await printSentence(sentenceId);
                };
            });

            // Reductions
            document.querySelectorAll('.reduce-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    await computeReductions(sentenceId);
                };
            });
            // Delete
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.onclick = async () => {
                    const sentenceId = btn.dataset.id;
                    if (!confirm('Delete this sentence record? This action cannot be undone.')) return;
                    const fd = new FormData();
                    fd.append('action', 'delete_sentence');
                    fd.append('sentence_id', sentenceId);
                    const res = await fetch(API_ENDPOINT, { method: 'POST', body: fd });
                    const r = await res.json();
                    alert(r.message || (r.success ? 'Deleted' : 'Failed'));
                    if (r.success) loadSentences();
                };
            });
        }

        // Load sentence for editing
        async function loadSentenceForEdit(sentenceId) {
            try {
                const response = await fetch(`${API_ENDPOINT}?action=get_sentence&sentence_id=${sentenceId}`);
                const result = await response.json();
                
                if (result.success) {
                    const sentence = result.data;
                    
                    // Fill form with sentence data
                    document.getElementById('sentence_id').value = sentence.sentence_id;
                    document.getElementById('inmate_id').value = sentence.inmate_id;
                    document.getElementById('inmate_name').value = `${sentence.first_name} ${sentence.last_name}`;
                    document.getElementById('date_arrested').value = sentence.date_arrested;
                    document.getElementById('date_convicted').value = sentence.date_convicted;
                    document.getElementById('sentence_length').value = sentence.sentence_length_years;
                    document.getElementById('credits').value = sentence.credits_months;
                    document.getElementById('status').value = sentence.status;
                    
                    // Show modal in edit mode
                    modalTitle.textContent = "Edit Sentence Record";
                    editMode = true;
                    currentSentenceId = sentenceId;
                    modal.style.display = "flex";
                } else {
                    alert('Error loading sentence: ' + result.message);
                }
            } catch (error) {
                alert('Error loading sentence: ' + error.message);
            }
        }

        // Load available inmates for select dynamically
        async function loadAvailableInmates() {
            try {
                const res = await fetch(`${API_ENDPOINT}?action=available_inmates`);
                const j = await res.json();
                if (!j.success) return;
                const select = document.getElementById('inmate_id');
                if (!select) return;
                // Clear existing options except placeholder
                const placeholder = select.querySelector('option[value=""]');
                select.innerHTML = '';
                if (placeholder) select.appendChild(placeholder);
                j.data.forEach(inmate => {
                    const opt = document.createElement('option');
                    opt.value = inmate.inmate_id;
                    opt.dataset.name = inmate.full_name || `${inmate.first_name} ${inmate.last_name}`;
                    opt.textContent = (inmate.full_name || `${inmate.last_name}, ${inmate.first_name}`) + ` (ID: ${inmate.inmate_id})`;
                    select.appendChild(opt);
                });
            } catch (e) {
                console.error('Failed to load available inmates:', e);
            }
        }

        // Delete sentence
        async function printSentence(sentenceId) {
            try {
                const res = await fetch(`${API_ENDPOINT}?action=get_sentence&sentence_id=${sentenceId}`);
                const j = await res.json();
                if (!j.success) return alert('Failed to load sentence');
                const s = j.data;
                const style = `<style>body{font-family:Arial;padding:20px}h2{margin:0 0 10px}.row{display:flex;gap:16px;margin:6px 0}.label{width:200px;color:#555}.value{font-weight:bold}</style>`;
                const row = (l,v)=>`<div class="row"><div class="label">${l}</div><div class="value">${v??'N/A'}</div></div>`;
                const html = `<html><head><title>Sentence #${s.sentence_id}</title>${style}</head><body>
                    <h2>Sentence Record</h2>
                    ${row('Sentence ID', s.sentence_id)}
                    ${row('Inmate ID', s.inmate_id)}
                    ${row('Inmate Name', `${s.first_name} ${s.last_name}`)}
                    ${row('Date Arrested', s.date_arrested)}
                    ${row('Date Convicted', s.date_convicted)}
                    ${row('Sentence Length (Years)', s.sentence_length_years)}
                    ${row('Credits (Months)', s.credits_months)}
                    ${row('Expected Release', s.expected_release_date)}
                    ${row('Status', s.status)}
                </body></html>`;
                const win = window.open('', '_blank');
                if (!win) return;
                win.document.write(html);
                win.document.close();
                win.focus();
                win.print();
            } catch (e) {
                alert('Print failed: ' + e.message);
            }
        }

        async function computeReductions(sentenceId) {
            try {
                const res = await fetch(`${API_ENDPOINT}?action=get_sentence&sentence_id=${sentenceId}`);
                const j = await res.json();
                if (!j.success) return alert('Failed to load sentence');
                const s = j.data;
                // Simple calculator: convert years to months, subtract credits, plus behavior reduction (10% of remaining months capped at 12 months)
                const totalMonths = Math.round((parseFloat(s.sentence_length_years)||0) * 12);
                const credits = parseInt(s.credits_months||0,10);
                const remaining = Math.max(0, totalMonths - credits);
                const behavior = Math.min(12, Math.round(remaining * 0.10));
                const reducedMonths = Math.max(0, remaining - behavior);
                alert(`Computed Reductions:\nTotal: ${totalMonths} mos\nCredits: -${credits} mos\nGood Behavior: -${behavior} mos\n= Remaining: ${reducedMonths} mos`);
            } catch (e) {
                alert('Reduction calc failed: ' + e.message);
            }
        }

        // Format date for display
        function formatDate(dateString) {
            if (!dateString) return '-';
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }
    },

    destroy() {
        console.log("SentenceTracking destroyed");
    }
};