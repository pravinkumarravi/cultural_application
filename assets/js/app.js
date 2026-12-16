document.addEventListener('alpine:init', () => {
    const DRAFT_STORAGE_KEY = 'icf_cultural_2027_draft_v1';

    Alpine.data('icfApplicationForm', (config) => ({
        currentStep: 1,
        maxVisitedStep: 1,
        totalSteps: 7,
        stepLabels: [
            '1. Personal & Uploads',
            '2. Contact Details',
            '3. Qualifications',
            '4. PwBD Details',
            '5. Cultural & Docs',
            '6. Preview & Confirm',
            '7. OTP & Submit'
        ],

        stepError: '',
        errors: {},
        otpSent: false,
        otpSending: false,
        otpCooldown: 0,
        otpTimerId: null,
        otpMessage: '',
        otpError: '',
        devOtp: '',
        otpCode: '',
        isSubmitting: false,
        submitError: '',
        dragState: {},

        form: {
            post_applied_for: (config.selectedDiscipline && config.selectedDiscipline.code) || '',
            ename: '',
            einitial: '.',
            fname: '',
            nationality: '0',
            railway1: '0',
            gender: (config.selectedDiscipline && ['M', 'F'].includes(config.selectedDiscipline.gender_constraint))
                ? config.selectedDiscipline.gender_constraint
                : '0',
            community: '0',
            ph: 'NO',
            exservice: '0',
            dob: '',
            religion: '0',
            quasi: '0',
            ebc: '0',
            aadhaar_no: '',
            pan: '',
            idmark1: '',
            idmark2: '',

            pin_code: '',
            add1: '',
            add2: '',
            city: '',
            district: '',
            state1: '',
            mobile_no: '',
            email: '',

            std10: '0',
            cert10: '',
            year10: '0',
            marks10: '',
            marks10_max: '0',
            cgpa10: '',
            percent10: '',

            std12: '0',
            cert12: '',
            year12: '0',
            marks12: '',
            marks12_max: '0',
            cgpa12: '',
            percent12: '',

            iti: '0',
            certiti: '',
            yeariti: '0',

            degree: '0',
            certdeg: '',
            yeardeg: '0',

            phy_type: '0',
            phy_percent: '',
            phy_cert_no: '',
            phy_issued_by: '',

            cr_norms: '0',
            apref: false,
            bpref: false,
            sdeclare: false,

            declare1: false,
            agree_correct: false
        },

        fileObjects: {},
        draftStored: {},
        fileInfo: {
            photo: '',
            sign: '',
            fp: '',
            cmnt: '',
            sslc: '',
            hsc: '',
            iti: '',
            deg: '',
            doc1: '',
            doc2: '',
            doc3: '',
            doc4: '',
            doc5: '',
            doc6: '',
            doc7: '',
            doc8: ''
        },
        previews: {
            photo: '',
            sign: '',
            fp: ''
        },

        init() {
            try {
                const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
                if (raw) {
                    const saved = JSON.parse(raw);
                    if (saved && saved.form) {
                        Object.assign(this.form, saved.form);
                    }
                    if (saved && saved.currentStep >= 1 && saved.currentStep <= this.totalSteps) {
                        this.currentStep = saved.currentStep;
                    }
                    if (this.currentStep === 4 && this.form.ph !== 'YES') {
                        this.currentStep = 3;
                    }
                    if (saved && saved.maxVisitedStep >= 1 && saved.maxVisitedStep <= this.totalSteps) {
                        this.maxVisitedStep = saved.maxVisitedStep;
                    }
                }
            } catch (e) {
                // Ignore storage parse errors
            }

            const fieldToKey = {
                file: 'photo',
                file1: 'sign',
                file2: 'fp',
                file13: 'cmnt',
                file11: 'sslc',
                file12: 'hsc',
                file15: 'iti',
                file14: 'deg',
                file3: 'doc1',
                file4: 'doc2',
                file5: 'doc3',
                file6: 'doc4',
                file7: 'doc5',
                file8: 'doc6',
                file9: 'doc7',
                file10: 'doc8'
            };
            const serverDrafts = config.draftUploads || {};
            for (const [fieldName, info] of Object.entries(serverDrafts)) {
                const key = fieldToKey[fieldName];
                if (!key || !info || !info.stored_name) continue;
                this.draftStored[fieldName] = info.stored_name;
                this.fileInfo[key] = info.label || info.stored_name;
                if (info.is_image && ['photo', 'sign', 'fp'].includes(key)) {
                    this.previews[key] = 'view_upload.php?file=' + encodeURIComponent(info.stored_name);
                }
            }

            // Enforce selected discipline from DB & gender constraint (even if draft had old values)
            if (config.selectedDiscipline && config.selectedDiscipline.code) {
                if (this.form.post_applied_for !== config.selectedDiscipline.code) {
                    this.form.cr_norms = '0';
                }
                this.form.post_applied_for = config.selectedDiscipline.code;
                if (['M', 'F'].includes(config.selectedDiscipline.gender_constraint)) {
                    this.form.gender = config.selectedDiscipline.gender_constraint;
                }
            }

            // Clear per-field errors as user updates fields
            for (const key of Object.keys(this.form)) {
                this.$watch('form.' + key, () => {
                    if (this.errors[key]) {
                        delete this.errors[key];
                    }
                });
            }

            this.$watch('form', () => this.saveDraft(), { deep: true });
            this.$watch('currentStep', () => this.saveDraft());
            this.$watch('maxVisitedStep', () => this.saveDraft());

            this.$watch('form.std12', (val) => {
                if (val === '0') {
                    delete this.errors.cert12;
                    delete this.errors.year12;
                    delete this.errors.file12;
                }
            });
            this.$watch('form.iti', (val) => {
                if (val === '0') {
                    delete this.errors.certiti;
                    delete this.errors.yeariti;
                    delete this.errors.file15;
                }
            });
            this.$watch('form.degree', (val) => {
                if (val === '0') {
                    delete this.errors.certdeg;
                    delete this.errors.yeardeg;
                    delete this.errors.file14;
                }
            });
            this.$watch('form.ph', (val) => {
                if (val === 'NO') {
                    this.form.phy_type = '0';
                    this.form.phy_percent = '';
                    this.form.phy_cert_no = '';
                    this.form.phy_issued_by = '';
                    delete this.errors.phy_type;
                    delete this.errors.phy_percent;
                }
            });
            this.$watch('form.post_applied_for', (newVal, oldVal) => {
                if (oldVal && newVal !== oldVal) {
                    this.form.cr_norms = '0';
                }
            });
        },

        saveDraft() {
            try {
                localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify({
                    form: this.form,
                    currentStep: this.currentStep,
                    maxVisitedStep: this.maxVisitedStep
                }));
            } catch (e) {
                // Ignore quota errors
            }
        },

        clearDraft() {
            localStorage.removeItem(DRAFT_STORAGE_KEY);
            window.location.href = 'index.php?mode=apply&clear_draft=1';
        },

        get culturalDocs() {
            const list = [];
            for (let i = 1; i <= 8; i++) {
                const docKey = 'doc' + i;
                const slot = 'file' + (i + 2);
                if (this.fileInfo[docKey]) {
                    list.push({ docKey, slot, label: this.fileInfo[docKey] });
                }
            }
            return list;
        },

        async addCulturalFiles(fileList) {
            delete this.errors.cultural_docs;
            if (!fileList || fileList.length === 0) return;

            const allSlots = Array.from({ length: 8 }, (_, idx) => ({
                docKey: 'doc' + (idx + 1),
                slot: 'file' + (idx + 3)
            }));

            for (const file of Array.from(fileList)) {
                const free = allSlots.find((s) => !this.hasUploaded(s.slot));
                if (!free) {
                    this.errors.cultural_docs = 'Maximum 8 Supporting Cultural Documents are allowed.';
                    break;
                }
                await this.processFile(file, free.docKey, free.slot, 'pdf', 20, 4096);
                if (this.errors[free.slot]) {
                    this.errors.cultural_docs = this.errors[free.slot];
                    delete this.errors[free.slot];
                }
            }
        },

        onMultiCulturalChange(event) {
            this.addCulturalFiles(event.target.files);
            event.target.value = '';
        },

        onMultiCulturalDrop(event) {
            this.dragState.cultural = false;
            this.addCulturalFiles(event.dataTransfer && event.dataTransfer.files);
        },

        get visibleTotalSteps() {
            return this.form.ph === 'YES' ? 7 : 6;
        },

        displayStepNumber(step) {
            if (this.form.ph !== 'YES' && step > 4) {
                return step - 1;
            }
            return step;
        },

        stepPillLabel(step) {
            const names = {
                1: 'Personal & Uploads',
                2: 'Contact Details',
                3: 'Qualifications',
                4: 'PwBD Details',
                5: 'Cultural & Docs',
                6: 'Preview & Confirm',
                7: 'OTP & Submit'
            };
            return `${this.displayStepNumber(step)}. ${names[step]}`;
        },

        get isGenderLocked() {
            const gc = config.selectedDiscipline && config.selectedDiscipline.gender_constraint;
            return gc === 'M' || gc === 'F';
        },

        get normsOptions() {
            return (config.selectedDiscipline && config.selectedDiscipline.norms) || [];
        },

        formatAadhaar(event) {
            const digits = (event.target.value || '').replace(/\D/g, '').slice(0, 12);
            const formatted = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
            this.form.aadhaar_no = formatted;
            event.target.value = formatted;
        },

        calcPercent(level) {
            const obtained = parseFloat(this.form['marks' + level]);
            const max = parseFloat(this.form['marks' + level + '_max']);
            if (!isNaN(obtained) && !isNaN(max) && max > 0 && obtained <= max) {
                this.form['percent' + level] = ((obtained / max) * 100).toFixed(2);
            }
        },

        hasUploaded(fieldName) {
            return Boolean(this.fileObjects[fieldName] || this.draftStored[fieldName]);
        },

        async processFile(file, key, fieldName, type, minKb, maxKb, previewKey = null) {
            delete this.errors[fieldName];
            this.stepError = '';
            if (!file) return;

            const sizeKb = file.size / 1024;
            if (sizeKb < minKb || sizeKb > maxKb) {
                this.errors[fieldName] = `File size (${sizeKb.toFixed(1)} KB) must be between ${minKb} KB and ${maxKb} KB.`;
                return;
            }

            if (type === 'jpg' && !['image/jpeg', 'image/pjpeg'].includes(file.type)) {
                this.errors[fieldName] = 'Only JPG/JPEG images are allowed.';
                return;
            }

            if (type === 'pdf' && file.type !== 'application/pdf') {
                this.errors[fieldName] = 'Only PDF documents are allowed.';
                return;
            }

            this.fileObjects[fieldName] = file;
            this.fileInfo[key] = `${file.name} (${sizeKb.toFixed(1)} KB)`;

            if (previewKey) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.previews[previewKey] = e.target.result;
                };
                reader.readAsDataURL(file);
            }

            try {
                const fd = new FormData();
                fd.append('csrf_token', config.csrfToken);
                fd.append('field', fieldName);
                fd.append('upload', file);
                const res = await fetch('draft_upload.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.draftStored[fieldName] = data.stored_name;
                    this.fileInfo[key] = data.label;
                } else if (data && data.message) {
                    this.errors[fieldName] = data.message;
                }
            } catch (e) {
                // Keep local fileObject fallback
            }
        },

        onFileChange(event, key, fieldName, type, minKb, maxKb, previewKey = null) {
            const file = event.target.files && event.target.files[0];
            this.processFile(file, key, fieldName, type, minKb, maxKb, previewKey);
            if (this.errors[fieldName]) {
                event.target.value = '';
            }
        },

        onFileDrop(event, key, fieldName, type, minKb, maxKb, previewKey = null) {
            this.dragState[key] = false;
            const file = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0];
            this.processFile(file, key, fieldName, type, minKb, maxKb, previewKey);
        },

        async clearFile(key, fieldName, inputEl = null, previewKey = null) {
            delete this.fileObjects[fieldName];
            delete this.draftStored[fieldName];
            delete this.errors[fieldName];
            this.fileInfo[key] = '';
            if (previewKey) {
                this.previews[previewKey] = '';
            }
            if (inputEl) {
                inputEl.value = '';
            }
            try {
                const body = new URLSearchParams({
                    csrf_token: config.csrfToken,
                    action: 'clear',
                    field: fieldName
                });
                await fetch('draft_upload.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
            } catch (e) {
                // Ignore network errors on draft clear
            }
        },

        validateStep(step) {
            this.stepError = '';
            const errs = {};

            if (step === 1) {
                if (!this.form.post_applied_for) errs.post_applied_for = 'Please select a discipline.';
                if (!this.form.ename.trim()) errs.ename = 'Full Name is required.';
                if (!this.form.fname.trim()) errs.fname = 'Father Name is required.';
                if (!this.form.dob) {
                    errs.dob = 'Date of Birth is required.';
                } else if (config.selectedDiscipline) {
                    const minAge = parseInt(config.selectedDiscipline.min_age || 18, 10);
                    const maxAge = parseInt(config.selectedDiscipline.max_age || 0, 10);
                    const cutoffStr = config.selectedDiscipline.age_cutoff_date || config.todayDate;
                    const dobDate = new Date(this.form.dob + 'T00:00:00');
                    const cutoffDate = new Date(cutoffStr + 'T00:00:00');
                    if (isNaN(dobDate.getTime()) || dobDate > cutoffDate) {
                        errs.dob = `Date of Birth cannot be after ${cutoffStr}.`;
                    } else {
                        let age = cutoffDate.getFullYear() - dobDate.getFullYear();
                        const m = cutoffDate.getMonth() - dobDate.getMonth();
                        if (m < 0 || (m === 0 && cutoffDate.getDate() < dobDate.getDate())) {
                            age--;
                        }
                        if (age < minAge) {
                            errs.dob = `Minimum age required is ${minAge} years as on ${cutoffStr}.`;
                        } else if (maxAge > 0 && age > maxAge) {
                            errs.dob = `Maximum age allowed is ${maxAge} years as on ${cutoffStr}.`;
                        }
                    }
                }

                const selectLabels = {
                    nationality: 'Select Nationality.',
                    railway1: 'Select Railway Employee status.',
                    gender: 'Select Gender.',
                    community: 'Select Community.',
                    ph: 'Select PwBD status.',
                    exservice: 'Select Ex-Serviceman status.',
                    religion: 'Select Religion.',
                    quasi: 'Select Quasi-Admin status.',
                    ebc: 'Select EBC status.'
                };
                for (const [field, msg] of Object.entries(selectLabels)) {
                    if (!this.form[field] || this.form[field] === '0') {
                        errs[field] = msg;
                    }
                }

                if (!/^\d{12}$/.test(this.form.aadhaar_no.replace(/\s+/g, ''))) {
                    errs.aadhaar_no = 'Aadhaar Number must be exactly 12 digits.';
                }
                if (this.form.pan.trim() && !/^[A-Za-z]{5}\d{4}[A-Za-z]$/.test(this.form.pan.trim())) {
                    errs.pan = 'Invalid PAN format (e.g. ABCDE1234F).';
                }
                if (!this.form.idmark1.trim()) errs.idmark1 = 'Identification Mark 1 is required.';
                if (!this.form.idmark2.trim()) errs.idmark2 = 'Identification Mark 2 is required.';

                if (!this.hasUploaded('file')) errs.file = 'Photograph (JPG, 2-400 KB) is required.';
                if (!this.hasUploaded('file1')) errs.file1 = 'Signature (JPG, 2-400 KB) is required.';
                if (!this.hasUploaded('file2')) errs.file2 = 'Thumb Impression (JPG, 2-400 KB) is required.';
                if (['OBC', 'SC', 'ST', 'EWS'].includes(this.form.community) && !this.hasUploaded('file13')) {
                    errs.file13 = `Community Certificate (PDF) is required for ${this.form.community}.`;
                }
            }

            if (step === 2) {
                if (!/^\d{6}$/.test(this.form.pin_code.trim())) errs.pin_code = 'PIN Code must be 6 digits.';
                if (!this.form.add1.trim()) errs.add1 = 'Address Line 1 is required.';
                if (!this.form.city.trim()) errs.city = 'City / Town is required.';
                if (!this.form.district.trim()) errs.district = 'District is required.';
                if (!this.form.state1.trim()) errs.state1 = 'State is required.';
                if (!/^[6-9]\d{9}$/.test(this.form.mobile_no.trim())) {
                    errs.mobile_no = 'Enter a valid 10-digit Indian mobile number.';
                }
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.email.trim())) {
                    errs.email = 'Enter a valid email address.';
                }
            }

            if (step === 3) {
                if (this.form.std10 === '0') errs.std10 = 'Select 10th Board.';
                if (!this.form.cert10.trim()) errs.cert10 = '10th Certificate No is required.';
                if (this.form.year10 === '0') errs.year10 = 'Select passing year.';
                if (!this.hasUploaded('file11')) errs.file11 = '10th Standard Certificate (PDF) is required.';

                if (this.form.std12 !== '0' && this.form.std12 !== 'NA') {
                    if (!this.form.cert12.trim()) errs.cert12 = '12th Certificate No is required.';
                    if (this.form.year12 === '0') errs.year12 = 'Select 12th passing year.';
                    if (!this.hasUploaded('file12')) errs.file12 = '12th Certificate (PDF) is required.';
                }

                if (this.form.iti !== '0') {
                    if (!this.form.certiti.trim()) errs.certiti = 'ITI / NAC Certificate No is required.';
                    if (this.form.yeariti === '0') errs.yeariti = 'Select ITI / NAC passing year.';
                    if (!this.hasUploaded('file15')) errs.file15 = 'ITI / NAC Certificate (PDF) is required.';
                }

                if (this.form.degree !== '0' && this.form.degree !== 'NA') {
                    if (!this.form.certdeg.trim()) errs.certdeg = 'Degree Certificate No is required.';
                    if (this.form.yeardeg === '0') errs.yeardeg = 'Select Degree passing year.';
                    if (!this.hasUploaded('file14')) errs.file14 = 'Degree Certificate (PDF) is required.';
                }
            }

            if (step === 4 && this.form.ph === 'YES') {
                if (this.form.phy_type === '0' || this.form.phy_type === 'NA') {
                    errs.phy_type = 'Select Disability Type.';
                }
                if (!this.form.phy_percent.trim()) {
                    errs.phy_percent = 'Disability Percentage is required.';
                }
            }

            if (step === 5) {
                if (this.form.cr_norms === '0') errs.cr_norms = 'Please select Cultural Qualification Norms.';
                if (!this.form.sdeclare) errs.sdeclare = 'Please accept the Cultural Norms declaration.';
                if (this.culturalDocs.length === 0) {
                    errs.cultural_docs = 'Please upload at least 1 Supporting Cultural Document (PDF).';
                }
            }

            if (step === 6) {
                if (!this.form.declare1) errs.declare1 = 'Please accept the declaration.';
                if (!this.form.agree_correct) errs.agree_correct = 'Please confirm that all information is correct.';
            }

            this.errors = errs;
            if (Object.keys(errs).length > 0) {
                this.$nextTick(() => {
                    const firstInvalid = document.querySelector('.is-invalid, .icf-dropzone.has-error');
                    if (firstInvalid) {
                        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
                return false;
            }

            return true;
        },

        nextStep() {
            if (this.validateStep(this.currentStep) && this.currentStep < this.totalSteps) {
                this.currentStep++;
                if (this.currentStep === 4 && this.form.ph !== 'YES') {
                    this.currentStep = 5;
                }
                if (this.currentStep > this.maxVisitedStep) {
                    this.maxVisitedStep = this.currentStep;
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        prevStep() {
            this.stepError = '';
            this.errors = {};
            if (this.currentStep > 1) {
                this.currentStep--;
                if (this.currentStep === 4 && this.form.ph !== 'YES') {
                    this.currentStep = 3;
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        goToStep(target) {
            if (target <= this.maxVisitedStep) {
                this.stepError = '';
                this.errors = {};
                this.currentStep = target;
            }
        },

        async sendOtp() {
            this.otpError = '';
            this.otpMessage = '';
            if (!/^[6-9]\d{9}$/.test(this.form.mobile_no.trim())) {
                this.otpError = 'Please enter a valid 10-digit Mobile Number in Step 2.';
                return;
            }

            this.otpSending = true;
            try {
                const body = new URLSearchParams({
                    csrf_token: config.csrfToken,
                    mobile_no: this.form.mobile_no.trim()
                });
                const res = await fetch('otp_handler.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    this.otpError = data.message || 'Unable to send OTP.';
                } else {
                    this.otpSent = true;
                    this.otpMessage = data.message;
                    this.devOtp = data.dev_otp || '';
                    this.startCooldown(30);
                }
            } catch (err) {
                this.otpError = 'Network error while sending OTP.';
            } finally {
                this.otpSending = false;
            }
        },

        startCooldown(seconds) {
            if (this.otpTimerId) clearInterval(this.otpTimerId);
            this.otpCooldown = seconds;
            this.otpTimerId = setInterval(() => {
                if (this.otpCooldown <= 1) {
                    clearInterval(this.otpTimerId);
                    this.otpCooldown = 0;
                } else {
                    this.otpCooldown--;
                }
            }, 1000);
        },

        async submitFinalApplication() {
            this.submitError = '';
            delete this.errors.otp;
            if (!this.otpSent || !/^\d{6}$/.test(this.otpCode.trim())) {
                this.errors.otp = 'Please generate and enter the 6-digit OTP.';
                this.submitError = 'Please generate and enter the 6-digit OTP.';
                return;
            }

            this.isSubmitting = true;
            try {
                const fd = new FormData();
                fd.append('csrf_token', config.csrfToken);
                fd.append('entrydt', config.todayDate);
                fd.append('action1', 'cultapp');
                fd.append('otp', this.otpCode.trim());

                for (const [k, v] of Object.entries(this.form)) {
                    if (typeof v === 'boolean') {
                        if (v) fd.append(k, k === 'declare1' || k === 'agree_correct' ? 'Y' : '1');
                    } else if (k === 'aadhaar_no') {
                        fd.append(k, String(v).replace(/\s+/g, ''));
                    } else {
                        fd.append(k, v);
                    }
                }

                for (const [fieldName, file] of Object.entries(this.fileObjects)) {
                    if (file) fd.append(fieldName, file);
                }

                const res = await fetch('submit.php', {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    this.submitError = data.message || 'Submission failed. Please check all fields.';
                } else {
                    localStorage.removeItem(DRAFT_STORAGE_KEY);
                    window.location.href = data.redirect || 'success.php';
                }
            } catch (err) {
                this.submitError = 'Network error during submission.';
            } finally {
                this.isSubmitting = false;
            }
        }
    }));
});
