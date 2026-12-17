/**
 * Alarm deadline di website (bunyi + pop-up), bervariasi sesuai tingkat urgensi:
 *
 *   santai  (H-3 / H-2)        -> bunyi 1x, pop-up hijau, hilang sendiri
 *   waspada (H-1 / hari ini)   -> bunyi 2x, pop-up oranye
 *   darurat (<= 3 jam lagi)    -> bunyi berulang sampai "Matikan Alarm" ditekan, pop-up merah
 *
 * Bunyi dibuat langsung dengan Web Audio API (tanpa file audio).
 * Tiap tugas hanya berbunyi SEKALI per level (dicatat di localStorage),
 * jadi tidak berbunyi lagi setiap pindah halaman.
 *
 * Catatan: alarm hanya berbunyi selama website terbuka (aturan browser).
 * Untuk alarm saat website tertutup, gunakan tombol "Pasang Alarm di HP".
 */

const LEVELS = {
    santai:  { rank: 1, title: 'Pengingat Santai',  icon: 'bi-bell',              note: 'Masih ada waktu, tapi jangan ditunda ya.' },
    waspada: { rank: 2, title: 'Waspada Deadline',  icon: 'bi-alarm',             note: 'Deadline sudah dekat. Yuk selesaikan hari ini!' },
    darurat: { rank: 3, title: 'ALARM DARURAT',     icon: 'bi-alarm-fill',        note: 'Kurang dari 3 jam lagi! Segera kumpulkan.' },
};
const URGENT_MS = 3 * 60 * 60 * 1000;   // 3 jam
const STORE_KEY = 'tm-alarm';

// ---------------------------------------------------------------
// Bunyi (Web Audio API)
// ---------------------------------------------------------------
let ctx = null;
function audio() {
    if (!ctx) {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;
        ctx = new Ctx();
    }
    return ctx;
}

/** Satu nada dengan volume yang meluruh (seperti dipukul). */
function tone(freq, at, dur, type = 'sine', volume = 0.25) {
    const ac = audio();
    const osc = ac.createOscillator();
    const gain = ac.createGain();
    osc.type = type;
    osc.frequency.value = freq;
    gain.gain.setValueAtTime(0.0001, ac.currentTime + at);
    gain.gain.exponentialRampToValueAtTime(volume, ac.currentTime + at + 0.01);
    gain.gain.exponentialRampToValueAtTime(0.0001, ac.currentTime + at + dur);
    osc.connect(gain).connect(ac.destination);
    osc.start(ac.currentTime + at);
    osc.stop(ac.currentTime + at + dur + 0.05);
}

/** Pola bunyi per jenis suara. "count" = berapa kali pola diulang (makin urgent makin banyak). */
const SOUNDS = {
    lonceng(count) {
        for (let i = 0; i < count; i++) {
            const t = i * 0.7;
            tone(880, t, 1.4, 'sine', 0.3);
            tone(880 * 2.76, t, 0.6, 'sine', 0.08);   // dengung khas lonceng
        }
    },
    digital(count) {
        for (let i = 0; i < count; i++) {
            const t = i * 0.5;
            tone(1046, t, 0.12, 'square', 0.12);
            tone(1046, t + 0.18, 0.12, 'square', 0.12);
        }
    },
    lembut(count) {
        for (let i = 0; i < count; i++) {
            const t = i * 0.9;
            [523, 659, 784].forEach((f, n) => tone(f, t + n * 0.14, 0.9, 'triangle', 0.18));
        }
    },
};

const PATTERN_COUNT = { santai: 1, waspada: 2, darurat: 3 };
let waitingUnlock = false;

function ring(sound, level) {
    if (sound === 'mati' || !SOUNDS[sound]) return;
    const ac = audio();
    if (!ac) return;
    const play = () => SOUNDS[sound](PATTERN_COUNT[level]);
    if (ac.state === 'suspended') {
        // Browser memblokir suara sebelum ada interaksi: bunyikan saat pengguna pertama kali klik/ketik.
        ac.resume().then(() => { if (ac.state === 'running') play(); });
        if (!waitingUnlock) {
            waitingUnlock = true;
            const unlock = () => {
                window.removeEventListener('pointerdown', unlock);
                window.removeEventListener('keydown', unlock);
                waitingUnlock = false;
                ac.resume().then(play);
            };
            window.addEventListener('pointerdown', unlock);
            window.addEventListener('keydown', unlock);
        }
        return;
    }
    play();
}

// ---------------------------------------------------------------
// Penentuan level & penyimpanan "sudah berbunyi"
// ---------------------------------------------------------------
function levelOf(task, now = Date.now()) {
    const left = task.deadline - now;
    if (left <= 0) return null;
    if (left <= URGENT_MS) return 'darurat';
    if (task.days_left <= 1) return 'waspada';
    if (task.days_left <= 3) return 'santai';
    return null;
}

function heard() {
    try { return JSON.parse(localStorage.getItem(STORE_KEY)) || {}; } catch { return {}; }
}
function markHeard(items) {
    const data = heard();
    const weekAgo = Date.now() - 7 * 864e5;
    for (const key of Object.keys(data)) if (data[key] < weekAgo) delete data[key]; // bersihkan catatan lama
    items.forEach(({ task, level }) => { data[`${task.id}:${level}`] = Date.now(); });
    try { localStorage.setItem(STORE_KEY, JSON.stringify(data)); } catch { /* mode privat */ }
}

function timeLeft(ms, daysLeft) {
    const min = Math.max(1, Math.round(ms / 60000));
    if (min < 60) return `${min} menit lagi`;
    const h = Math.floor(min / 60), m = min % 60;
    if (h < 24) return m ? `${h} jam ${m} menit lagi` : `${h} jam lagi`;
    const d = daysLeft ?? Math.round(h / 24);   // hari kalender, sama dengan badge status
    if (d <= 0) return `${h} jam lagi`;
    return d === 1 ? 'besok' : `${d} hari lagi`;
}

// ---------------------------------------------------------------
// Pop-up alarm
// ---------------------------------------------------------------
let repeatTimer = null;

function showPopup(level, items, sound) {
    document.getElementById('alarm-pop')?.remove();
    const info = LEVELS[level];

    const box = document.createElement('div');
    box.id = 'alarm-pop';
    box.className = `alarm-pop alarm-${level}`;
    box.setAttribute('role', 'alertdialog');
    box.setAttribute('aria-live', 'assertive');
    box.innerHTML = `
        <div class="alarm-head">
            <span class="alarm-icon"><i class="bi ${info.icon}"></i></span>
            <div class="flex-grow-1">
                <div class="alarm-title"></div>
                <div class="alarm-note"></div>
            </div>
        </div>
        <ul class="alarm-list"></ul>
        <div class="alarm-actions">
            <a class="btn btn-sm alarm-open"><i class="bi bi-box-arrow-up-right"></i> Lihat Tugas</a>
            <button type="button" class="btn btn-sm alarm-stop"><i class="bi bi-bell-slash"></i> Matikan Alarm</button>
        </div>`;
    // Teks diisi lewat textContent agar judul tugas tidak dibaca sebagai HTML.
    box.querySelector('.alarm-title').textContent = info.title;
    box.querySelector('.alarm-note').textContent = info.note;
    const list = box.querySelector('.alarm-list');
    items.filter((i) => i.level === level).forEach(({ task }) => {
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = task.url;
        a.textContent = task.title;
        const meta = document.createElement('span');
        meta.textContent = `${task.course} · ${timeLeft(task.deadline - Date.now(), task.days_left)}`;
        li.append(a, meta);
        list.append(li);
    });
    const first = items.find((i) => i.level === level).task;
    box.querySelector('.alarm-open').href = first.url;

    const close = () => {
        clearInterval(repeatTimer);
        repeatTimer = null;
        markHeard(items);
        box.classList.add('is-leaving');
        setTimeout(() => box.remove(), 250);
    };
    box.querySelector('.alarm-stop').addEventListener('click', close);
    box.querySelector('.alarm-open').addEventListener('click', () => markHeard(items));

    document.body.append(box);

    ring(sound, level);
    if (level === 'darurat') {
        // Berulang tiap 5 detik, berhenti sendiri setelah 1 menit agar tidak mengganggu.
        let times = 0;
        repeatTimer = setInterval(() => {
            if (++times > 12) { clearInterval(repeatTimer); return; }
            ring(sound, level);
        }, 5000);
    } else {
        markHeard(items); // santai/waspada cukup berbunyi sekali
        if (level === 'santai') setTimeout(() => box.isConnected && close(), 15000);
    }
}

function check(data) {
    if (document.getElementById('alarm-pop')) return;
    const done = heard();
    const now = Date.now();
    const pending = data.tasks
        .map((task) => ({ task, level: levelOf(task, now) }))
        .filter(({ task, level }) => level && !done[`${task.id}:${level}`]);
    if (!pending.length) return;

    // Tampilkan level paling urgent; level lain ikut dicatat agar tidak berbunyi beruntun.
    const top = pending.reduce((a, b) => (LEVELS[b.level].rank > LEVELS[a.level].rank ? b : a)).level;
    showPopup(top, pending, data.sound);
}

// ---------------------------------------------------------------
// Mulai
// ---------------------------------------------------------------
const el = document.getElementById('alarm-data');
if (el) {
    const data = JSON.parse(el.textContent);
    const start = () => {
        check(data);
        setInterval(() => check(data), 60 * 1000); // cek ulang tiap menit (mis. saat masuk 3 jam terakhir)
    };
    // Jika pop-up pengingat setelah login sedang tampil, tunggu sampai ditutup dulu.
    const loginToast = document.getElementById('reminderToast');
    if (loginToast) {
        let started = false;
        const go = () => { if (!started) { started = true; start(); } };
        loginToast.addEventListener('hidden.bs.toast', go, { once: true });
        setTimeout(go, 11000);
    } else {
        start();
    }
}

// Tombol "Coba" di Pengaturan: putar bunyi yang sedang dipilih.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-alarm-preview]');
    if (!button) return;
    const select = document.getElementById(button.dataset.alarmPreview);
    const ac = audio();
    if (ac?.state === 'suspended') ac.resume();
    ring(select?.value ?? 'lonceng', 'waspada');
});
