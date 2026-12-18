<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>HealthMotion AI — Monitoring Postur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{background:#f4f7fb;color:#172033}.app-shell{max-width:1180px;margin:auto}
        .panel{border:0;border-radius:18px;box-shadow:0 8px 28px rgba(24,39,75,.07)}
        #video{width:100%;transform:scaleX(-1);border-radius:14px;background:#101827;max-height:480px;object-fit:cover}
        #overlay{position:absolute;inset:0;width:100%;height:100%;transform:scaleX(-1);pointer-events:none}
        .video-wrap{position:relative}.metric{font-size:1.35rem;font-weight:700}
        .pill{border-radius:999px;padding:.4rem .8rem;background:#eef2ff;color:#3544a5}
        .small-muted{color:#68758a;font-size:.9rem}
    </style>
</head>
<body>
<div class="app-shell container py-4">
    <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div><div class="small text-primary fw-semibold">PROTOTIPE COMPUTER VISION & MACHINE LEARNING</div>
            <h1 class="h3 mb-1">HealthMotion AI</h1><div class="small-muted">Monitoring dan klasifikasi postur duduk</div></div>
        <span class="pill">Mode edukasi ergonomi · bukan diagnosis medis</span>
    </header>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card panel p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Kamera langsung</h2><span id="cameraStatus" class="badge text-bg-secondary">Kamera belum aktif</span>
                </div>
                <div class="video-wrap">
                    <video id="video" autoplay playsinline muted></video>
                    <canvas id="overlay"></canvas>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button id="startBtn" class="btn btn-primary">Mulai Monitoring</button>
                    <button id="stopBtn" class="btn btn-outline-secondary" disabled>Hentikan</button>
                    <button id="saveBtn" class="btn btn-success" disabled>Simpan Sesi</button>
                </div>
                <p class="small-muted mt-3 mb-0">Posisikan kepala, bahu, dan pinggul di dalam bingkai. Pastikan pencahayaan cukup dan kamera stabil.</p>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card panel p-3 mb-4">
                <h2 class="h5">Hasil analisis</h2>
                <div class="small-muted mb-1">Kategori postur saat ini</div>
                <div id="postureLabel" class="metric">Menunggu kamera</div>
                <div class="small-muted mt-2">Metode: <span id="method">-</span> · Keyakinan: <span id="confidence">-</span></div>
                <hr>
                <div class="row g-3">
                    <div class="col-6"><div class="small-muted">Kemiringan batang tubuh</div><div class="metric" id="trunk">-</div></div>
                    <div class="col-6"><div class="small-muted">Kemiringan bahu</div><div class="metric" id="shoulder">-</div></div>
                    <div class="col-6"><div class="small-muted">Rasio kepala maju</div><div class="metric" id="head">-</div></div>
                    <div class="col-6"><div class="small-muted">Durasi sesi</div><div class="metric" id="duration">00:00</div></div>
                </div>
                <div id="feedback" class="alert alert-light mt-3 mb-0">Mulai monitoring untuk melihat umpan balik.</div>
            </section>

            <section class="card panel p-3">
                <h2 class="h5">Kumpulkan sampel dataset</h2>
                <p class="small-muted">Simpan fitur dari pose yang terlihat dan pilih label sesuai rubrik/pelabelan yang telah disepakati.</p>
                <label class="form-label" for="sampleLabel">Label sampel</label>
                <select id="sampleLabel" class="form-select mb-2">
                    <option value="netral">Postur relatif netral</option>
                    <option value="kepala_maju">Kepala maju</option>
                    <option value="badan_membungkuk">Badan membungkuk</option>
                    <option value="miring_lateral">Miring lateral</option>
                </select>
                <button id="sampleBtn" class="btn btn-outline-primary" disabled>Simpan Sampel Dataset</button>
                <div id="sampleStatus" class="small-muted mt-2">Belum ada sampel tersimpan.</div>
            </section>
        </div>
    </div>

    <section class="card panel p-3 mt-4">
        <h2 class="h5">Riwayat sesi tersimpan</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Waktu</th><th>Kategori</th><th>Metode</th><th>Durasi</th><th>Keyakinan</th></tr></thead>
                <tbody>
                @forelse($sessions as $session)
                    <tr><td>{{ $session->created_at->format('d/m/Y H:i') }}</td><td>{{ str_replace('_',' ', $session->posture_label) }}</td><td>{{ $session->method ?? '-' }}</td><td>{{ gmdate('i:s', $session->duration_seconds) }}</td><td>{{ $session->confidence !== null ? number_format($session->confidence * 100, 1).'%' : '-' }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada riwayat sesi.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <footer class="text-center small-muted py-4">HealthMotion AI · Prototipe akademik · Video tidak disimpan oleh aplikasi ini.</footer>
</div>

<script type="module">
import { PoseLandmarker, FilesetResolver, DrawingUtils } from "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14";

const video = document.getElementById('video');
const canvas = document.getElementById('overlay');
const ctx = canvas.getContext('2d');
const $ = (id) => document.getElementById(id);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
let landmarker = null, stream = null, running = false, lastSent = 0;
let latestResult = null, latestFeatures = null, latestPrediction = null;
let startedAt = 0, elapsed = 0, timerHandle = null;

const names = {
  netral: 'Postur relatif netral',
  kepala_maju: 'Kepala maju',
  badan_membungkuk: 'Badan membungkuk',
  miring_lateral: 'Miring lateral',
  pose_tidak_valid: 'Pose tidak valid'
};

async function initPose() {
  const vision = await FilesetResolver.forVisionTasks(
    "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm"
  );
  landmarker = await PoseLandmarker.createFromOptions(vision, {
    baseOptions: {
      modelAssetPath: "https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task",
      delegate: "CPU"
    },
    runningMode: "VIDEO",
    numPoses: 1,
    minPoseDetectionConfidence: 0.5,
    minPosePresenceConfidence: 0.5,
    minTrackingConfidence: 0.5
  });
}

async function postJson(url, body) {
  const res = await fetch(url, {
    method: 'POST',
    headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
    body: JSON.stringify(body)
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.message || 'Permintaan gagal');
  return data;
}

async function analyzeLandmarks(landmarks) {
  const now = performance.now();
  if (now - lastSent < 500) return; // sekitar 2 permintaan analisis per detik
  lastSent = now;
  try {
    const points = landmarks.map(p => ({x:p.x,y:p.y,z:p.z ?? 0,visibility:p.visibility ?? 1}));
    latestPrediction = await postJson("{{ route('monitoring.analyze') }}", {landmarks:points});
    latestFeatures = latestPrediction.features;
    $('postureLabel').textContent = names[latestPrediction.label] || latestPrediction.label;
    $('method').textContent = latestPrediction.method;
    $('confidence').textContent = (latestPrediction.confidence * 100).toFixed(1) + '%';
    $('trunk').textContent = latestFeatures.trunk_lean_deg.toFixed(1) + '°';
    $('shoulder').textContent = latestFeatures.shoulder_tilt_deg.toFixed(1) + '°';
    $('head').textContent = latestFeatures.head_forward_ratio.toFixed(2);
    $('feedback').textContent = latestPrediction.message;
    $('saveBtn').disabled = false;
    $('sampleBtn').disabled = false;
  } catch (e) {
    $('feedback').textContent = e.message;
  }
}

function drawPose(landmarks) {
  const w = video.videoWidth, h = video.videoHeight;
  if (!w || !h) return;
  if (canvas.width !== w || canvas.height !== h) {canvas.width=w;canvas.height=h;}
  ctx.clearRect(0,0,w,h);
  const links = [
    [11,12],[11,13],[13,15],[12,14],[14,16],[11,23],[12,24],[23,24],
    [0,11],[0,12],[23,25],[25,27],[24,26],[26,28]
  ];
  ctx.lineWidth = 3; ctx.strokeStyle = '#39e6a5'; ctx.fillStyle = '#ffdf70';
  for (const [a,b] of links) {
    if (!landmarks[a] || !landmarks[b]) continue;
    ctx.beginPath(); ctx.moveTo(landmarks[a].x*w,landmarks[a].y*h);
    ctx.lineTo(landmarks[b].x*w,landmarks[b].y*h); ctx.stroke();
  }
  for (const p of landmarks) {
    if ((p.visibility ?? 1) < .35) continue;
    ctx.beginPath(); ctx.arc(p.x*w,p.y*h,4,0,Math.PI*2); ctx.fill();
  }
}

function loop() {
  if (!running) return;
  if (video.readyState >= 2 && landmarker) {
    const result = landmarker.detectForVideo(video, performance.now());
    if (result.landmarks?.length) {
      latestResult = result.landmarks[0];
      drawPose(latestResult);
      analyzeLandmarks(latestResult);
    } else {
      ctx.clearRect(0,0,canvas.width,canvas.height);
      $('postureLabel').textContent = 'Pose tidak terdeteksi';
      $('feedback').textContent = 'Sesuaikan posisi tubuh agar kepala, bahu, dan pinggul terlihat.';
    }
  }
  requestAnimationFrame(loop);
}

$('startBtn').addEventListener('click', async () => {
  try {
    $('startBtn').disabled = true;
    $('cameraStatus').textContent = 'Menyiapkan model...';
    if (!landmarker) await initPose();
    stream = await navigator.mediaDevices.getUserMedia({video:{width:640,height:480,facingMode:'user'},audio:false});
    video.srcObject = stream;
    await video.play();
    running = true; startedAt = Date.now() - elapsed * 1000;
    $('cameraStatus').textContent = 'Kamera aktif';
    $('cameraStatus').className = 'badge text-bg-success';
    $('stopBtn').disabled = false;
    timerHandle = setInterval(() => {
      elapsed = Math.floor((Date.now()-startedAt)/1000);
      $('duration').textContent = String(Math.floor(elapsed/60)).padStart(2,'0')+':'+String(elapsed%60).padStart(2,'0');
    }, 500);
    loop();
  } catch (e) {
    $('startBtn').disabled = false;
    $('cameraStatus').textContent = 'Gagal mengaktifkan kamera';
    $('feedback').textContent = e.message + ' Pastikan izin kamera diberikan dan koneksi internet tersedia untuk memuat MediaPipe.';
  }
});

$('stopBtn').addEventListener('click', () => {
  running = false;
  if (stream) stream.getTracks().forEach(t=>t.stop());
  stream = null; video.srcObject = null;
  clearInterval(timerHandle);
  $('cameraStatus').textContent = 'Monitoring dihentikan';
  $('cameraStatus').className = 'badge text-bg-secondary';
  $('startBtn').disabled = false; $('stopBtn').disabled = true;
  ctx.clearRect(0,0,canvas.width,canvas.height);
});

$('sampleBtn').addEventListener('click', async () => {
  if (!latestFeatures) return;
  try {
    const result = await postJson("{{ route('monitoring.dataset') }}", {
      features: latestFeatures, label: $('sampleLabel').value
    });
    $('sampleStatus').textContent = 'Sampel tersimpan pada ' + result.file;
  } catch(e) { $('sampleStatus').textContent = e.message; }
});

$('saveBtn').addEventListener('click', async () => {
  if (!latestPrediction) return;
  try {
    const result = await postJson("{{ route('monitoring.save') }}", {
      posture_label: latestPrediction.label,
      confidence: latestPrediction.confidence,
      duration_seconds: elapsed,
      features: latestPrediction.features,
      method: latestPrediction.method
    });
    $('feedback').textContent = 'Sesi berhasil disimpan. Muat ulang halaman untuk melihat riwayat.';
    $('saveBtn').disabled = true;
  } catch(e) { $('feedback').textContent = e.message; }
});
</script>
</body>
</html>
