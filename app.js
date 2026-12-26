// KK34703 Web Engineering - Group Project 2: MyIntern (Industrial Training Portal)
// Semester 1 - 2026/2027
//
// Fail ni untuk semua bahagian frontend (Vue 3). Setiap modul ada bahagian sendiri:
//   Modul 1 - 4 (Profile, Eligibility, Company, Placement) : Rayzell Ryven Chau
//   Modul 5 (Document Management)                          : Rachel Iva Mojilli
//   Modul 6 (Weekly Logbook)                               : Emmanuel Andreas William
//   Modul 7 (Supervisor Review & Feedback)                 : Grace Ho Li Jing
//   Modul 8 (Student Dashboard)                            : Nur Aaina Ruhana Binti Razame

// Ambil function yang kita perlukan dari Vue (Vue dimuat dari vendor/vue.global.prod.js)
const { createApp, ref, reactive, computed, onMounted, watch } = Vue;

/*
 * Module 8: Student Dashboard & Progress Monitoring
 * Dibuat oleh: Nur Aaina Ruhana Binti Razame (BI24110328)
 *
 * Component ni ambil data dari GET api/dashboard, lepas tu papar progress,
 * status, benda yang student masih kena buat (pending actions) dan deadline.
 */
const Module8Dashboard = {
  name: 'Module8Dashboard',
  props: {
    endpoint: { type: String, default: 'api/dashboard' }
  },
  setup(props, { emit }) {
    // State component: tengah loading ke tak, ada error ke tak, dan data dari API
    const loading = ref(true);
    const error = ref('');
    const data = ref(null);

    // Computed ni ambil bahagian-bahagian data supaya template senang guna.
    // Kalau data belum sampai, guna nilai kosong supaya page tak crash
    const student = computed(() => data.value?.student ?? null);
    const metrics = computed(() => data.value?.metrics ?? null);
    const placement = computed(() => data.value?.placement ?? null);
    const assignment = computed(() => data.value?.assignment ?? null);
    const documents = computed(() => data.value?.documents ?? []);
    const feedback = computed(() => data.value?.feedback ?? []);
    const deadlines = computed(() => data.value?.deadlines ?? []);
    const pendingActions = computed(() => data.value?.pending_actions ?? []);
    // Peratus logbook yang dah submit (maksimum 100%)
    const logbookPct = computed(() => {
      const m = data.value?.metrics;
      if (!m || !m.logbook_total_weeks) return 0;
      return Math.min(100, Math.round((m.logbook_submitted / m.logbook_total_weeks) * 100));
    });

    // Panggil API dashboard. Kalau gagal, papar mesej error dalam dashboard
    const loadDashboard = async () => {
      loading.value = true;
      error.value = '';
      try {
        const res = await fetch(props.endpoint, { credentials: 'same-origin' });
        const rawText = await res.text();
        const body = rawText ? JSON.parse(rawText) : null;
        if (!res.ok || !body || !body.success) throw new Error((body && body.message) || `HTTP ${res.status}`);
        data.value = body.data;
      } catch (err) {
        data.value = null;
        error.value = err?.message || 'Failed to load dashboard';
      } finally {
        loading.value = false;
      }
    };

    // Bila student klik butang Open, beritahu parent (index.html) page mana nak dibuka
    const navigateTo = (route) => emit('navigate', route);
    onMounted(loadDashboard);

    return {
      loading,
      error,
      student,
      metrics,
      placement,
      assignment,
      documents,
      feedback,
      deadlines,
      pendingActions,
      logbookPct,
      loadDashboard,
      navigateTo
    };
  },
  // Template HTML dashboard: progress bar, kad status, pending actions, deadline, dokumen dan feedback
  template: `
    <section class="m8-dashboard" aria-label="Student Dashboard">
      <header class="m8-header">
        <div>
          <h2>Student Dashboard</h2>
          <p v-if="student" class="m8-subtitle">
            {{ student.full_name }} · {{ student.matric_no }} · {{ student.programme || 'Programme not set' }} (Sem {{ student.semester ?? '-' }})
          </p>
        </div>
        <button type="button" class="m8-btn" @click="loadDashboard" :disabled="loading">
          {{ loading ? 'Loading...' : 'Refresh' }}
        </button>
      </header>
      <div v-if="loading && !metrics" class="m8-muted" role="status">Loading student dashboard...</div>
      <div v-else-if="error" class="m8-error" role="alert">Could not load student dashboard: {{ error }}</div>
      <template v-else-if="metrics">
        <div class="m8-progress-card">
          <div class="m8-row"><strong>Readiness Progress</strong><span>{{ metrics.completion_pct }}%</span></div>
          <div class="m8-progress-track">
            <div class="m8-progress-fill" :style="{ width: metrics.completion_pct + '%' }"></div>
          </div>
        </div>
        <div class="m8-progress-card">
          <div class="m8-row">
            <strong>Logbook Progress</strong>
            <span>{{ metrics.logbook_submitted }}<template v-if="metrics.logbook_total_weeks"> / {{ metrics.logbook_total_weeks }}</template> weeks</span>
          </div>
          <div class="m8-progress-track">
            <div class="m8-progress-fill" :style="{ width: logbookPct + '%' }"></div>
          </div>
        </div>
        <div class="m8-kpis">
          <article class="m8-card">
            <span class="m8-label">Eligibility</span>
            <strong class="m8-value">{{ metrics.eligibility_status }}</strong>
            <small class="m8-muted">{{ metrics.credit_hours_passed }} credits passed</small>
          </article>
          <article class="m8-card">
            <span class="m8-label">Courses Completed</span>
            <strong class="m8-value">{{ metrics.completed_courses }} / {{ metrics.total_courses }}</strong>
          </article>
          <article class="m8-card">
            <span class="m8-label">Placement Status</span>
            <strong class="m8-value">{{ metrics.placement_status }}</strong>
            <small class="m8-muted">{{ placement ? placement.company_name : 'No placement yet' }}</small>
          </article>
          <article class="m8-card">
            <span class="m8-label">Documents</span>
            <strong class="m8-value">{{ metrics.documents_count }}</strong>
            <small class="m8-muted">
              Transcript: {{ metrics.has_transcript ? 'Uploaded' : 'Missing' }} · Offer: {{ metrics.has_offer_letter ? 'Uploaded' : 'Missing' }}
            </small>
          </article>
        </div>
        <div class="m8-grid">
          <article class="m8-panel" :class="{ 'm8-alert': pendingActions.length }">
            <h3>Pending Actions<span v-if="pendingActions.length" class="m8-count">{{ pendingActions.length }}</span></h3>
            <ul v-if="pendingActions.length" class="m8-list">
              <li v-for="item in pendingActions" :key="item.id" class="m8-row">
                <span>{{ item.label }}</span>
                <button type="button" class="m8-link-btn" @click="navigateTo(item.route)">Open</button>
              </li>
            </ul>
            <p v-else class="m8-muted">All required items are complete.</p>
          </article>
          <article class="m8-panel">
            <h3>Placement &amp; Deadlines</h3>
            <template v-if="placement">
              <p><strong>{{ placement.company_name }}</strong> — {{ placement.position || 'Intern' }}</p>
              <p class="m8-muted">{{ placement.location || '' }} · {{ placement.start_date || '?' }} to {{ placement.end_date || '?' }}</p>
            </template>
            <p v-else class="m8-muted">No placement record found.</p>
            <ul v-if="deadlines.length" class="m8-list">
              <li v-for="dl in deadlines" :key="dl.id" class="m8-row">
                <span>{{ dl.title }}</span><strong class="m8-date">{{ dl.due_date }}</strong>
              </li>
            </ul>
          </article>
        </div>
        <div class="m8-grid">
          <article class="m8-panel">
            <h3>Uploaded Documents</h3>
            <ul v-if="documents.length" class="m8-list">
              <li v-for="doc in documents" :key="doc.id" class="m8-row">
                <span><strong>{{ doc.doc_type }}</strong> — {{ doc.original_name || doc.stored_name }}</span>
                <small class="m8-muted">{{ doc.uploaded_at }}</small>
              </li>
            </ul>
            <p v-else class="m8-muted">No documents uploaded.</p>
          </article>
          <article class="m8-panel">
            <h3>Supervisor &amp; Feedback ({{ metrics.feedback_count }})</h3>
            <p v-if="assignment" class="m8-muted">
              Assigned: {{ assignment.supervisor_name || 'Supervisor' }}<span v-if="assignment.supervisor_role"> · {{ assignment.supervisor_role }}</span>
            </p>
            <ul v-if="feedback.length" class="m8-list">
              <li v-for="fb in feedback" :key="fb.id" class="m8-feedback-item">
                <p>{{ fb.comments }}</p>
                <small class="m8-muted"><span v-if="fb.category">{{ fb.category }} · </span>{{ fb.created_at }}</small>
              </li>
            </ul>
            <p v-else class="m8-muted">No feedback entries available.</p>
          </article>
        </div>
      </template>
    </section>
  `
};

// Satu function untuk semua panggilan API. Semua fetch lalu sini, dan sentiasa return { status, success, message, data }
async function api(path, options = {}) {
  try {
    // Kalau hantar fail (FormData), jangan set Content-Type sebab browser set sendiri
    const isForm = options.body instanceof FormData;
    const res = await fetch(`api/${path}`, {
      ...options,
      headers: isForm ? {} : { 'Content-Type': 'application/json' },
      body: options.body ? (isForm ? options.body : JSON.stringify(options.body)) : undefined
    });
    const json = await res.json();
    return { status: res.status, ...json };
  } catch (err) {
    // Server tak boleh dicapai (contoh Apache belum start)
    return { status: 0, success: false, message: 'Cannot reach the server. Is Apache running?', data: null };
  }
}

// Aplikasi Vue utama. Semua page ada dalam satu fail HTML (index.html), dan kita tukar page guna variable "view"
createApp({
  components: { Module8Dashboard },
  setup() {
    // State utama: page sekarang, user yang login, tengah loading, error dan notice
    const view = ref('login');
    const user = ref(null);
    const checking = ref(true);
    const busy = ref(false);
    const errors = ref([]);
    const notice = ref('');

    // Menu untuk student (key mesti sama dengan nama page dalam index.html)
    const studentNav = [
      { key: 'dashboard', icon: 'home', label: 'Dashboard' },
      { key: 'profile', icon: 'user', label: 'Profile' },
      { key: 'companies', icon: 'building', label: 'Companies' },
      { key: 'eligibility', icon: 'check', label: 'Eligibility' },
      { key: 'placement', icon: 'pin', label: 'Placement' },
      // Module 5: Document Management (Rachel)
      { key: 'documents', icon: 'folder', label: 'Documents' },
      { key: 'feedback', icon: 'chat', label: 'Feedback' },
      { key: 'logbook', icon: 'book', label: 'Logbook' }
    ];

    // Menu untuk academic supervisor, industrial supervisor dan coordinator
    // (Module 7: page supervisor oleh Grace. Menu Placements untuk coordinator)
    const staffNav = [
      { key: 'staff_home', icon: 'home', label: 'Home' },
      { key: 'review_students', icon: 'students', label: 'My Students', role: 'academic_supervisor' },
      { key: 'placements', icon: 'pin', label: 'Placements', role: 'coordinator' }
    ];

    // Senarai page yang kena login dulu. Kalau tambah page baru, letak key dia dalam salah satu senarai ni
    const studentViews = [
      'dashboard',
      'profile',
      'companies',
      'eligibility',
      'placement',
      'documents',
      'logbook',
      'feedback'
    ];
    const staffViews = ['staff_home', 'review_students', 'review_detail', 'placements'];

    const roleNames = {
      student: 'Student',
      academic_supervisor: 'Academic Supervisor',
      industrial_supervisor: 'Industrial Supervisor',
      coordinator: 'Coordinator'
    };

    // Semua role selain student kita anggap staff
    const isStaff = computed(() => !!user.value && user.value.role !== 'student');
    const menuItems = computed(() =>
      isStaff.value ? staffNav.filter((n) => !n.role || n.role === user.value.role) : studentNav
    );
    const roleLabel = computed(() => (user.value ? roleNames[user.value.role] || user.value.role : ''));

    // Dark mode: pilihan user disimpan dalam localStorage supaya kekal lepas refresh
    const isDark = ref(false);
    try {
      isDark.value = localStorage.getItem('myintern_theme') === 'dark';
    } catch (e) {}
    document.body.classList.toggle('dark-mode', isDark.value);

    function toggleTheme() {
      isDark.value = !isDark.value;
      document.body.classList.toggle('dark-mode', isDark.value);
      try {
        localStorage.setItem('myintern_theme', isDark.value ? 'dark' : 'light');
      } catch (e) {}
    }

    // Senarai programme untuk pilihan dalam form register dan profile
    const programmes = [
      'Software Engineering (HC00)',
      'Network Engineering (HC05)',
      'Multimedia Technology (HC12)',
      'Business Computing (HC13)',
      'Data Science (HC14)'
    ];

    // Data form (disambung ke index.html guna v-model)
    const loginForm = reactive({ login: '', password: '' });
    const regForm = reactive({
      matric_no: '',
      full_name: '',
      email: '',
      phone: '',
      programme: '',
      semester: null,
      password: '',
      confirm: ''
    });
    const profileForm = reactive({ full_name: '', phone: '', programme: '', semester: null });

    // Module 3: Company (Rayzell)
    const companies = ref([]);
    const search = ref('');
    const loadingCompanies = ref(false);
    const companiesError = ref('');

    // Module 2: Eligibility (Rayzell)
    const elig = reactive({
      courses: [],
      total: 0,
      done: 0,
      credit_hours: null,
      min_credit_hours: 110,
      eligible: false,
      transcript: null
    });
    const loadingElig = ref(false);
    const file = ref(null);

    // Peratus course yang dah siap
    const eligPct = computed(() => (elig.total ? Math.round((elig.done / elig.total) * 100) : 0));

    const openYears = reactive({ 1: false, 2: false, 3: false, 4: false });

    // Kumpul course ikut tahun: digit selepas KT/KK dalam kod course (KT14303 = Tahun 1)
    const years = computed(() =>
      [1, 2, 3, 4].map((y) => {
        const list = elig.courses.filter((c) => Number(c.code.charAt(2)) === y);
        const done = list.filter((c) => c.completed).length;
        return {
          year: y,
          courses: list,
          total: list.length,
          done,
          pct: list.length ? Math.round((done / list.length) * 100) : 0
        };
      })
    );

    function toggleYear(y) {
      openYears[y] = !openYears[y];
    }

    // Module 4: Placement (Rayzell)
    const plc = reactive({ placement: null, eligible: false, offer_letter: null });
    const loadingPlc = ref(false);
    const plcForm = reactive({ company_id: '', position: '', start_date: '', end_date: '' });
    const companyOptions = ref([]);
    const offerFile = ref(null);

    // Module 5: Document Management (Rachel) - data untuk page dokumen
    const documents = ref([]);
    const documentForm = reactive({ doc_type: 'training_form' });
    const documentFile = ref(null);
    const loadingDocuments = ref(false);
    const documentFilter = ref('all');
    const documentTypes = [
      { value: 'transcript', label: 'Academic Transcript' },
      { value: 'offer_letter', label: 'Offer Letter' },
      { value: 'training_form', label: 'Training Form' },
      { value: 'report', label: 'Training Report' },
      { value: 'other', label: 'Other PDF Document' }
    ];
    const filteredDocuments = computed(() =>
      documentFilter.value === 'all'
        ? documents.value
        : documents.value.filter((d) => d.doc_type === documentFilter.value)
    );

    // Ambil senarai error dari response API (kalau bukan array, guna message ja)
    function errorsFrom(res) {
      return Array.isArray(res.data) ? res.data : [res.message];
    }

    // Page pertama lepas login: student ke dashboard, staff ke home masing-masing
    function homeView() {
      return isStaff.value ? 'staff_home' : 'dashboard';
    }

    // Tukar page. Function ni juga jaga supaya setiap role cuma boleh masuk page dia sendiri,
    // dan load data untuk page tu
    function go(target) {
      errors.value = [];
      notice.value = '';
      if (!user.value && [...studentViews, ...staffViews].includes(target)) target = 'login';
      // Student tak boleh masuk page staff, staff tak boleh masuk page student
      if (user.value) {
        if (isStaff.value && studentViews.includes(target)) target = 'staff_home';
        if (!isStaff.value && staffViews.includes(target)) target = 'dashboard';
      }
      view.value = target;
      if (target === 'dashboard') {
        loadEligibility();
        loadPlacement();
      }
      if (target === 'profile') fillProfile();
      if (target === 'companies') loadCompanies();
      if (target === 'eligibility') loadEligibility();
      if (target === 'placement') loadPlacement();
      // Module 5: load senarai dokumen student
      if (target === 'documents') loadDocuments();
      if (target === 'logbook') {
        resetLogForm();
        loadLogbook();
      }
      // Module 7: page supervisor (Grace) dan coordinator
      if (target === 'review_students') loadReviewStudents();
      if (target === 'staff_home' && user.value && user.value.role === 'academic_supervisor') loadReviewStudents();
      if (target === 'staff_home' && user.value && user.value.role === 'coordinator') loadAllPlacements();
      menuOpen.value = false;
      if (target === 'review_detail') loadReviewDetail();
      if (target === 'review_detail') {
        resetComments();
        loadComments();
      }
      if (target === 'feedback') loadFeedback();
      if (target === 'placements') loadAllPlacements();
    }

    // Module 8: dashboard hantar route macam '#eligibility', '#documents', '#placement' bila student klik Open
    function handleNav(route) {
      if (!route) return;
      const target = String(route).replace(/^#/, '');
      if (studentViews.includes(target)) go(target);
    }

    // Isi form profile dengan data user sekarang
    function fillProfile() {
      Object.assign(profileForm, {
        full_name: user.value.full_name,
        phone: user.value.phone,
        programme: user.value.programme,
        semester: user.value.semester
      });
    }

    // Bila page dibuka, check user masih login ke tak (session dalam PHP)
    async function checkSession() {
      const res = await api('auth/me');
      if (res.success) {
        user.value = res.data;
        go(homeView());
      }
      checking.value = false;
    }

    // Nombor telefon mesti 10 atau 11 digit
    const phoneOk = computed(() => /^\d{10,11}$/.test(regForm.phone));
    // Data form forgot password
    const resetForm = reactive({ matric_no: '', email: '', phone: '', password: '', confirm: '' });

    // Bila ada error atau notice, scroll ke atas supaya user nampak (form mungkin panjang)
    watch(errors, (list) => {
      if (list.length) window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    watch(notice, (text) => {
      if (text) window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Daftar akaun baru: check dalam browser dulu, lepas tu hantar ke API
    async function doRegister() {
      errors.value = [];
      const problems = [];
      if (!phoneOk.value) problems.push('Mobile number must be 10 to 11 digits');
      if (regForm.password.length < 8) problems.push('Password must be at least 8 characters');
      if (regForm.password !== regForm.confirm) problems.push('Passwords do not match');
      if (problems.length) {
        errors.value = problems;
        return;
      }
      busy.value = true;
      const { confirm, ...payload } = regForm;
      const res = await api('auth/register', { method: 'POST', body: payload });
      busy.value = false;
      if (res.success) {
        Object.assign(regForm, {
          matric_no: '',
          full_name: '',
          email: '',
          phone: '',
          programme: '',
          semester: null,
          password: '',
          confirm: ''
        });
        go('login');
        notice.value = 'Registration successful. Please log in.';
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Bahagian ini untuk user reset password melalui forgot password, tapi user tidak akan kena email
    // untuk reset password. Cuma isi credentials ja (matric no. atau staff ID, email dan nombor telefon)
    async function doReset() {
      errors.value = [];
      const problems = [];
      if (!/^\d{10,11}$/.test(resetForm.phone)) problems.push('Mobile number must be 10 to 11 digits');
      if (resetForm.password.length < 8) problems.push('Password must be at least 8 characters');
      if (resetForm.password !== resetForm.confirm) problems.push('Passwords do not match');
      if (problems.length) {
        errors.value = problems;
        return;
      }
      busy.value = true;
      const { confirm, ...payload } = resetForm;
      const res = await api('auth/reset', { method: 'POST', body: payload });
      busy.value = false;
      if (res.success) {
        Object.assign(resetForm, { matric_no: '', email: '', phone: '', password: '', confirm: '' });
        go('login');
        notice.value = 'Password changed. Please log in with your new password.';
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Login guna email atau matric no
    async function doLogin() {
      errors.value = [];
      busy.value = true;
      const res = await api('auth/login', { method: 'POST', body: loginForm });
      busy.value = false;
      if (res.success) {
        user.value = res.data;
        loginForm.password = '';
        go(homeView());
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Simpan perubahan profile
    async function saveProfile() {
      errors.value = [];
      notice.value = '';
      busy.value = true;
      const res = await api('profile', { method: 'PUT', body: profileForm });
      busy.value = false;
      if (res.success) {
        Object.assign(user.value, profileForm);
        notice.value = 'Profile updated.';
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Module 3: ambil senarai syarikat (boleh search ikut nama, bidang atau lokasi)
    async function loadCompanies() {
      loadingCompanies.value = true;
      companiesError.value = '';
      const res = await api('companies?search=' + encodeURIComponent(search.value));
      loadingCompanies.value = false;
      if (res.success) {
        companies.value = res.data.items;
      } else if (res.status === 401) {
        user.value = null;
        go('login');
      } else {
        companiesError.value = res.message;
      }
    }

    // Module 2: ambil checklist course dan status eligibility
    async function loadEligibility() {
      loadingElig.value = true;
      const res = await api('eligibility');
      loadingElig.value = false;
      if (res.success) {
        Object.assign(elig, res.data);
      } else if (res.status === 401) {
        user.value = null;
        go('login');
      } else {
        errors.value = [res.message];
      }
    }

    // Module 2: Bahagian ini untuk student isi eligibility dorang (tick course dan credit hour).
    // Perlu sampai minimum baru boleh proceed ke placement
    async function saveCourses() {
      errors.value = [];
      notice.value = '';
      busy.value = true;
      const ids = elig.courses.filter((c) => c.completed).map((c) => c.id);
      const res = await api('eligibility', {
        method: 'PUT',
        body: { completed: ids, credit_hours: elig.credit_hours }
      });
      busy.value = false;
      if (res.success) {
        notice.value = 'Checklist saved.';
        loadEligibility();
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Simpan fail transcript yang student pilih
    function onFile(e) {
      file.value = e.target.files[0] || null;
    }

    // Upload transcript (PDF). Transcript wajib untuk layak
    async function uploadTranscript() {
      errors.value = [];
      notice.value = '';
      if (!file.value) return;
      if (file.value.type !== 'application/pdf') {
        errors.value = ['Please choose a PDF file'];
        return;
      }
      if (file.value.size > 2 * 1024 * 1024) {
        errors.value = ['File is too large (max 2 MB)'];
        return;
      }

      busy.value = true;
      const fd = new FormData();
      fd.append('file', file.value);
      const res = await api('documents/transcript', { method: 'POST', body: fd });
      busy.value = false;
      if (res.success) {
        notice.value = 'Transcript uploaded.';
        file.value = null;
        document.getElementById('transcript-file').value = '';
        const latest = await api('eligibility');
        if (latest.success) {
          elig.transcript = latest.data.transcript;
          elig.eligible = latest.data.eligible;
        }
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Module 4: ambil placement student, status layak dan offer letter
    async function loadPlacement() {
      loadingPlc.value = true;
      const [res, comp] = await Promise.all([api('placement'), api('companies')]);
      loadingPlc.value = false;
      if (res.status === 401) {
        user.value = null;
        go('login');
        return;
      }
      if (!res.success) {
        errors.value = [res.message];
        return;
      }
      Object.assign(plc, res.data);
      if (comp.success) companyOptions.value = comp.data.items;
      if (plc.placement) {
        Object.assign(plcForm, {
          company_id: plc.placement.company_id,
          position: plc.placement.position,
          start_date: plc.placement.start_date,
          end_date: plc.placement.end_date
        });
      }
    }

    // Module 4: submit placement baru atau kemaskini yang lama
    async function savePlacement() {
      errors.value = [];
      notice.value = '';
      busy.value = true;
      const method = plc.placement ? 'PUT' : 'POST';
      const res = await api('placement', { method, body: { ...plcForm, company_id: Number(plcForm.company_id) } });
      busy.value = false;
      if (res.success) {
        notice.value = 'Placement saved. Status: Submitted.';
        loadPlacement();
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Simpan fail offer letter yang student pilih
    function onOfferFile(e) {
      offerFile.value = e.target.files[0] || null;
    }

    // Upload offer letter (PDF). Wajib ada sebelum submit placement
    async function uploadOffer() {
      errors.value = [];
      notice.value = '';
      if (!offerFile.value) return;
      if (offerFile.value.type !== 'application/pdf') {
        errors.value = ['Please choose a PDF file'];
        return;
      }
      if (offerFile.value.size > 2 * 1024 * 1024) {
        errors.value = ['File is too large (max 2 MB)'];
        return;
      }

      busy.value = true;
      const fd = new FormData();
      fd.append('file', offerFile.value);
      const res = await api('documents/offer_letter', { method: 'POST', body: fd });
      busy.value = false;
      if (res.success) {
        notice.value = 'Offer letter uploaded.';
        offerFile.value = null;
        document.getElementById('offer-file').value = '';
        loadPlacement();
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Module 5: Document Management (Rachel) - fungsi untuk upload, tengok senarai dan padam dokumen
    function onDocumentFile(e) {
      documentFile.value = e.target.files[0] || null;
    }

    async function loadDocuments() {
      loadingDocuments.value = true;
      const res = await api('documents');
      loadingDocuments.value = false;
      if (res.success) {
        documents.value = res.data;
      } else if (res.status === 401) {
        user.value = null;
        go('login');
      } else {
        errors.value = errorsFrom(res);
      }
    }

    async function uploadDocument() {
      errors.value = [];
      notice.value = '';
      if (!documentFile.value) return;
      if (documentFile.value.type !== 'application/pdf') {
        errors.value = ['Please choose a PDF file'];
        return;
      }
      if (documentFile.value.size > 2 * 1024 * 1024) {
        errors.value = ['File is too large (max 2 MB)'];
        return;
      }

      busy.value = true;
      const fd = new FormData();
      fd.append('file', documentFile.value);
      const res = await api('documents/' + documentForm.doc_type, { method: 'POST', body: fd });
      busy.value = false;
      if (res.success) {
        notice.value = 'Document uploaded.';
        documentFile.value = null;
        const input = document.getElementById('document-file');
        if (input) input.value = '';
        loadDocuments();
      } else {
        errors.value = errorsFrom(res);
      }
    }

    async function deleteDocument(id) {
      if (!window.confirm('Delete this document?')) return;
      errors.value = [];
      notice.value = '';
      const res = await api('documents/' + id, { method: 'DELETE' });
      if (res.success) {
        notice.value = 'Document deleted.';
        loadDocuments();
      } else {
        errors.value = errorsFrom(res);
      }
    }

    // Tukar kod jenis dokumen jadi nama yang user faham (contoh offer_letter jadi Offer Letter)
    function documentTypeLabel(type) {
      const found = documentTypes.find((item) => item.value === type);
      return found ? found.label : type;
    }

    // Format tarikh upload supaya senang dibaca
    function formatDocumentDate(value) {
      if (!value) return '-';
      return new Date(value).toLocaleDateString();
    }

    // Logout: padam session di server, kosongkan data form, lepas tu balik ke page login
    async function logout() {
      await api('auth/logout', { method: 'POST' });
      user.value = null;
      Object.assign(plcForm, { company_id: '', position: '', start_date: '', end_date: '' });
      file.value = null;
      offerFile.value = null;
      documentFile.value = null;
      search.value = '';
      go('login');
    }

    // Tick atau untick semua course sekali gus (page eligibility)
    function tickAll(value) {
      elig.courses.forEach((c) => {
        c.completed = value;
      });
    }

    // ===== Module 6: Weekly Logbook (Emmanuel Andreas William) =====
    // Student tulis logbook setiap minggu. Mula sebagai Draft, lepas submit supervisor boleh semak
    const logs = ref([]);
    const loadingLog = ref(false);
    const editingId = ref(null);
    const logForm = reactive({
      week_no: '',
      start_date: '',
      end_date: '',
      activities: '',
      learning_outcomes: '',
      challenges: ''
    });
    // Satu senarai warna untuk semua badge status (dokumen, logbook, placement dan page supervisor)
    const logBadge = {
      Draft: 'st-draft',
      Submitted: 'st-submitted',
      Reviewed: 'st-reviewed',
      Approved: 'st-approved',
      Rejected: 'st-rejected',
      Recommended: 'st-reviewed',
      'Not Recommended': 'st-rejected'
    };

    // Icon (SVG) untuk menu sebelah kiri. Warna ikut warna teks (currentColor)
    const navIconPaths = {
      home: '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
      user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-7 8-7s8 3 8 7"/>',
      building:
        '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/>',
      check: '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
      pin: '<path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
      folder: '<path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>',
      chat: '<path d="M21 12a8 8 0 01-11.5 7.2L4 20l1-4.5A8 8 0 1121 12z"/>',
      book: '<path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2V5z"/><path d="M4 19a2 2 0 012-2h13"/>',
      students: '<path d="M2 9l10-5 10 5-10 5L2 9z"/><path d="M6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/>'
    };
    const navIcon = (name) =>
      '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
      (navIconPaths[name] || '') +
      '</svg>';

    // Kosongkan form logbook (untuk entry baru)
    function resetLogForm() {
      editingId.value = null;
      Object.keys(logForm).forEach((k) => {
        logForm[k] = '';
      });
    }

    // Ambil semua entry logbook student
    async function loadLogbook() {
      logs.value = [];
      loadingLog.value = true;
      const res = await api('logbook');
      loadingLog.value = false;
      if (res.status === 401) {
        user.value = null;
        go('login');
        return;
      }
      if (res.success) logs.value = res.data;
      else errors.value = [res.message];
    }

    // Bila tekan Edit: isi form dengan data entry tu, lepas tu scroll ke atas
    function editLog(entry) {
      errors.value = [];
      notice.value = '';
      editingId.value = entry.id;
      Object.keys(logForm).forEach((k) => {
        logForm[k] = entry[k] ?? '';
      });
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Dikongsi oleh simpan draft dan submit (hantar request, papar mesej, load semula logbook)
    async function sendLog(path, options, message) {
      errors.value = [];
      notice.value = '';
      busy.value = true;
      const res = await api(path, options);
      busy.value = false;
      if (res.success) {
        notice.value = message;
        resetLogForm();
        loadLogbook();
      } else {
        errors.value = errorsFrom(res);
      }
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Simpan draft: POST untuk entry baru, PUT kalau tengah edit
    function saveLog() {
      const id = editingId.value;
      sendLog(id ? 'logbook/' + id : 'logbook', { method: id ? 'PUT' : 'POST', body: logForm }, 'Draft saved.');
    }

    // Submit entry untuk semakan supervisor (lepas submit tak boleh edit)
    function submitLog(entry) {
      if (!confirm('Submit week ' + entry.week_no + '? You cannot edit it after this.')) return;
      sendLog('logbook/' + entry.id + '/submit', { method: 'POST' }, 'Week ' + entry.week_no + ' submitted.');
    }
    // ===== habis Module 6 =====

    // ===== Module 7: Supervisor Review & Feedback (Grace Ho Li Jing) =====
    // Academic supervisor tengok student yang assigned, semak logbook dan bagi komen
    const reviewStudents = ref([]);
    const loadingReview = ref(false);
    const reviewId = ref(null);
    const reviewDetail = ref(null);
    const loadingDetail = ref(false);

    // Ambil senarai student yang assigned kepada supervisor
    async function loadReviewStudents() {
      loadingReview.value = true;
      const res = await api('review/students');
      loadingReview.value = false;
      if (res.status === 401) {
        user.value = null;
        go('login');
        return;
      }
      if (res.success) reviewStudents.value = res.data;
      else errors.value = [res.message];
    }

    // Bila klik View Details: ingat student mana, lepas tu pergi page detail
    function openStudent(id) {
      reviewId.value = id;
      go('review_detail');
    }

    // Ambil maklumat penuh seorang student (eligibility, placement, logbook)
    async function loadReviewDetail() {
      reviewDetail.value = null;
      loadingDetail.value = true;
      const id = reviewId.value;
      const res = await api('review/students/' + id);
      if (id !== reviewId.value) return; // another student was opened meanwhile
      loadingDetail.value = false;
      if (res.status === 401) {
        user.value = null;
        go('login');
        return;
      }
      if (res.success) reviewDetail.value = res.data;
      else errors.value = [res.message];
    }

    // Komen dan feedback
    const reviewComments = ref([]);
    const commentForm = reactive({ category: 'general', logbook_id: '', comment: '' });
    const myFeedback = ref([]);
    const loadingFeedback = ref(false);
    const categoryNames = {
      general: 'General',
      eligibility: 'Eligibility',
      company: 'Company',
      placement: 'Placement',
      logbook: 'Logbook'
    };

    // Kosongkan form komen
    function resetComments() {
      reviewComments.value = [];
      Object.assign(commentForm, { category: 'general', logbook_id: '', comment: '' });
    }

    // Ambil komen yang supervisor dah bagi untuk student ni
    async function loadComments() {
      const id = reviewId.value;
      const res = await api('review/students/' + id + '/comments');
      if (id !== reviewId.value) return;
      if (res.success) reviewComments.value = res.data;
      else errors.value = [res.message];
    }

    // Supervisor tambah komen baru
    async function addComment() {
      errors.value = [];
      notice.value = '';
      busy.value = true;
      const res = await api('review/students/' + reviewId.value + '/comments', { method: 'POST', body: commentForm });
      busy.value = false;
      if (res.success) {
        notice.value = 'Comment added.';
        commentForm.comment = '';
        loadComments();
      } else {
        errors.value = errorsFrom(res);
      }
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Supervisor tukar status logbook jadi Reviewed atau Approved
    async function setLogStatus(entry, status) {
      if (!confirm('Mark week ' + entry.week_no + ' as ' + status + '?')) return;
      errors.value = [];
      notice.value = '';
      busy.value = true;
      const res = await api('review/logbooks/' + entry.id + '/status', { method: 'PUT', body: { status } });
      busy.value = false;
      if (res.success) {
        entry.status = status;
        notice.value = 'Week ' + entry.week_no + ' marked as ' + status + '.';
      } else {
        errors.value = errorsFrom(res);
      }
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Student baca komen daripada supervisor (page Feedback)
    async function loadFeedback() {
      myFeedback.value = [];
      loadingFeedback.value = true;
      const res = await api('review/my-feedback');
      loadingFeedback.value = false;
      if (res.status === 401) {
        user.value = null;
        go('login');
        return;
      }
      if (res.success) myFeedback.value = res.data;
      else errors.value = [res.message];
    }
    // ===== habis Module 7 =====

    // Placement approval: academic supervisor recommend, lepas tu coordinator approve
    const allPlacements = ref([]);
    const loadingAll = ref(false);

    // Placement yang tunggu coordinator approve (dah Recommended) dan jumlah yang dah Approved
    const waitingPlacements = computed(() => allPlacements.value.filter((p) => p.status === 'Recommended'));
    const approvedCount = computed(() => allPlacements.value.filter((p) => p.status === 'Approved').length);

    // Ambil placement semua student (supervisor nampak student dia ja, coordinator nampak semua)
    async function loadAllPlacements() {
      loadingAll.value = true;
      const res = await api('approval/placements');
      loadingAll.value = false;
      if (res.status === 401) {
        user.value = null;
        go('login');
        return;
      }
      if (res.success) allPlacements.value = res.data;
      else errors.value = [res.message];
    }

    // Tukar status placement (Recommended / Not Recommended / Approved / Rejected)
    async function setPlacementStatus(placement, status) {
      if (!confirm('Mark this placement as ' + status + '?')) return;
      errors.value = [];
      notice.value = '';
      busy.value = true;
      const res = await api('approval/placements/' + placement.id + '/status', { method: 'PUT', body: { status } });
      busy.value = false;
      if (res.success) {
        placement.status = status;
        notice.value = 'Placement marked as ' + status + '.';
      } else {
        errors.value = errorsFrom(res);
      }
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Bila app mula, terus check user dah login ke belum
    onMounted(checkSession);

    // Butang back to top: keluar bila dah scroll ke bawah sikit
    const showTop = ref(false);
    const menuOpen = ref(false);
    const backToTop = () => window.scrollTo({ top: 0, behavior: 'smooth' });
    onMounted(() => {
      window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') menuOpen.value = false;
      });
      window.addEventListener(
        'scroll',
        () => {
          showTop.value = window.scrollY > 300;
        },
        { passive: true }
      );
    });

    // Semua yang index.html guna kena return di sini
    return {
      view,
      user,
      checking,
      busy,
      errors,
      notice,
      programmes,
      loginForm,
      regForm,
      resetForm,
      phoneOk,
      profileForm,
      companies,
      search,
      loadingCompanies,
      companiesError,
      go,
      handleNav,
      doRegister,
      doReset,
      doLogin,
      saveProfile,
      loadCompanies,
      logout,
      elig,
      loadingElig,
      file,
      onFile,
      saveCourses,
      uploadTranscript,
      plc,
      loadingPlc,
      plcForm,
      companyOptions,
      offerFile,
      onOfferFile,
      uploadOffer,
      savePlacement,
      // Module 5: Document Management (Rachel)
      documents,
      documentForm,
      documentFile,
      loadingDocuments,
      documentFilter,
      documentTypes,
      filteredDocuments,
      onDocumentFile,
      loadDocuments,
      uploadDocument,
      deleteDocument,
      documentTypeLabel,
      formatDocumentDate,
      menuItems,
      isStaff,
      roleLabel,
      isDark,
      toggleTheme,
      eligPct,
      tickAll,
      openYears,
      years,
      toggleYear,
      logs,
      loadingLog,
      editingId,
      logForm,
      logBadge,
      navIcon,
      showTop,
      backToTop,
      menuOpen,
      waitingPlacements,
      approvedCount,
      resetLogForm,
      editLog,
      saveLog,
      submitLog,
      reviewStudents,
      loadingReview,
      reviewDetail,
      loadingDetail,
      openStudent,
      reviewComments,
      commentForm,
      addComment,
      setLogStatus,
      myFeedback,
      loadingFeedback,
      categoryNames,
      allPlacements,
      loadingAll,
      setPlacementStatus
    };
  }
}).mount('#app');
