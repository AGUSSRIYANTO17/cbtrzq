(() => {
  'use strict';
  const cfg = window.CBT_CONFIG;
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const cards = [...document.querySelectorAll('.question-card')];
  const navButtons = [...document.querySelectorAll('.nav-number')];
  const modal = new bootstrap.Modal(document.getElementById('submitModal'));
  let current = 0;
  // Semua timer menggunakan waktu server, bukan waktu HP peserta.
  // Mencegah HP maju/mundur membuat ujian dianggap belum dikerjakan atau terlambat.
  let serverOffsetMs = 0;
  const clientNow = () => Date.now() + serverOffsetMs;
  let remaining = Math.max(Math.floor((new Date(cfg.deadline).getTime() - clientNow()) / 1000), 0);

  fetch('/exam-api/server-time', {credentials: 'same-origin'})
    .then(r => r.json())
    .then(data => {
      if (data.timestamp) {
        serverOffsetMs = Number(data.timestamp) - Date.now();
        remaining = Math.max(Math.floor((new Date(cfg.deadline).getTime() - clientNow()) / 1000), 0);
      }
    })
    .catch(() => {});
  let submitted = false;
  let finalizing = false;
  let lastTeacherWarning = null;
  let cameraStream = null;
  let mediaRecorder = null;
  let segmentTimer = null;
  let segmentIndex = 0;
  let segmentStartedAt = null;
  let stoppingCamera = false;
  let currentSegmentDone = Promise.resolve();
  let recordingFailureLogged = false;
  let retryingRecordings = false;
  let sessionConflictHandled = false;
  const activeRecordingUploads = new Set();
  const failedRecordingSegments = [];
  let photoTimer = null;
  let photoCanvas = null;
  const activePhotoUploads = new Set();
  const dirty = new Set();
  const pendingSyncKey = `cbt-pending-sync-${cfg.sessionId}`;
  const lastViolationAt = new Map();

  const savePending = (payload) => {
    try {
      const current = JSON.parse(localStorage.getItem(pendingSyncKey) || '[]');
      const idx = current.findIndex(x => x.question_id === payload.question_id);
      if (idx >= 0) current[idx] = payload;
      else current.push(payload);
      localStorage.setItem(pendingSyncKey, JSON.stringify(current));
    } catch (_) {}
  };

  const removePending = (questionId) => {
    try {
      const current = JSON.parse(localStorage.getItem(pendingSyncKey) || '[]')
        .filter(x => x.question_id !== questionId);
      localStorage.setItem(pendingSyncKey, JSON.stringify(current));
    } catch (_) {}
  };

  const syncPendingAnswers = async () => {
    if (!navigator.onLine || submitted) return;
    let queue = [];
    try { queue = JSON.parse(localStorage.getItem(pendingSyncKey) || '[]'); } catch (_) {}
    for (const payload of queue) {
      try {
        await fetchJSON(cfg.saveUrl, {
          method: 'POST',
          body: JSON.stringify(payload)
        });
        removePending(payload.question_id);
        localStorage.removeItem(draftKey(payload.question_id));
        dirty.delete(payload.question_id);
      } catch (_) {
        break;
      }
    }
  };
  const draftKey = questionId => `cbt-draft-${cfg.sessionId}-${questionId}`;
  const enabledViolationGroups = new Set(
    Array.isArray(cfg.enabledViolationGroups) ? cfg.enabledViolationGroups : []
  );
  const violationGroupByType = {
    tab_hidden: 'tab_switch',
    window_blur: 'window_blur',
    exit_fullscreen: 'fullscreen',
    fullscreen_denied: 'fullscreen',
    right_click: 'right_click',
    blocked_copy: 'clipboard',
    blocked_paste: 'clipboard',
    blocked_cut: 'clipboard',
    blocked_selectstart: 'clipboard',
    blocked_shortcut: 'shortcut',
    browser_back: 'browser_back',
    frequent_refresh: 'frequent_refresh',
    multiple_tab: 'multiple_tab',
    camera_denied: 'camera_denied',
    camera_recording_failed: 'camera_denied',
    camera_upload_failed: 'camera_denied'
  };
  const violationEnabled = type => enabledViolationGroups.has(violationGroupByType[type] || '');

  const handleSessionConflict = () => {
    if (sessionConflictHandled) return;
    sessionConflictHandled = true;
    submitted = true;
    finalizing = true;
    clearTimeout(segmentTimer);
    clearInterval(photoTimer);
    try {
      if (mediaRecorder && mediaRecorder.state !== 'inactive') mediaRecorder.stop();
    } catch (_) {}
    cameraStream?.getTracks().forEach(track => track.stop());
    alert('Sesi ujian telah dipindahkan ke browser lain. Halaman ini akan ditutup dari sesi aktif.');
    location.href = cfg.conflictUrl;
  };

  // Timeout 15 dtk: permintaan yang menggantung (sinyal jelek) tidak lagi menahan
  // tombol soal / menumpuk; jawaban otomatis masuk antrian lokal lalu disinkronkan ulang.
  const fetchJSON = async (url, options = {}) => {
    const {timeoutMs = 15000, ...fetchOptions} = options;
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    let response;
    let data = {};
    try {
      response = await fetch(url, {
        credentials: 'same-origin',
        ...fetchOptions,
        signal: controller.signal,
        headers: {'Content-Type': 'application/json', 'X-CSRFToken': csrf, ...(fetchOptions.headers || {})}
      });
      try { data = await response.json(); } catch (_) {}
    } finally {
      clearTimeout(timer);
    }
    if (!response.ok) {
      const error = Object.assign(new Error(data.message || 'Permintaan gagal'), {
        data,
        status: response.status
      });
      if (response.status === 403) handleSessionConflict();
      throw error;
    }
    return data;
  };

  const loggedAudioQuestions = new Set();
  document.querySelectorAll('.question-audio-player').forEach(player => {
    player.addEventListener('play', () => {
      document.querySelectorAll('.question-audio-player').forEach(other => {
        if (other !== player && !other.paused) other.pause();
      });
      const questionId = Number(player.dataset.questionId || 0);
      if (!questionId || loggedAudioQuestions.has(questionId) || !cfg.audioActivityUrl) return;
      loggedAudioQuestions.add(questionId);
      fetchJSON(cfg.audioActivityUrl, {
        method: 'POST',
        body: JSON.stringify({question_id: questionId})
      }).catch(() => loggedAudioQuestions.delete(questionId));
    });
  });

  const getAnswer = card => {
    // Soal kategori (model TKA): satu radio per kategori di tiap baris; jawaban berupa objek {label baris: kategori}.
    const catRadios = [...card.querySelectorAll('.category-radio')];
    if (catRadios.length) return Object.fromEntries(catRadios.filter(x => x.checked).map(x => [x.dataset.matchLabel, x.value]));
    const radios = [...card.querySelectorAll('input[type="radio"]')];
    if (radios.length) return (radios.find(x => x.checked) || {}).value || '';
    const checks = [...card.querySelectorAll('input[type="checkbox"].multi-answer')];
    if (checks.length) return checks.filter(x => x.checked).map(x => x.value);
    const matches = [...card.querySelectorAll('.matching-select')];
    if (matches.length) return Object.fromEntries(matches.filter(x => x.value).map(x => [x.dataset.matchLabel, x.value]));
    const textarea = card.querySelector('textarea.answer-input');
    return textarea ? textarea.value : '';
  };

  const setAnswer = (card, value) => {
    const catRadios = [...card.querySelectorAll('.category-radio')];
    if (catRadios.length) { catRadios.forEach(x => { x.checked = !!value && typeof value === 'object' && value[x.dataset.matchLabel] === x.value; }); return; }
    const radios = [...card.querySelectorAll('input[type="radio"]')];
    if (radios.length) { radios.forEach(x => { x.checked = x.value === value; }); return; }
    const checks = [...card.querySelectorAll('input[type="checkbox"].multi-answer')];
    if (checks.length) { checks.forEach(x => { x.checked = Array.isArray(value) && value.includes(x.value); }); return; }
    const matches = [...card.querySelectorAll('.matching-select')];
    if (matches.length) { matches.forEach(x => { x.value = value && typeof value === 'object' ? (value[x.dataset.matchLabel] || '') : ''; }); return; }
    const textarea = card.querySelector('textarea.answer-input');
    if (textarea) textarea.value = typeof value === 'string' ? value : '';
  };

  const isAnswered = card => {
    const answer = getAnswer(card);
    if (Array.isArray(answer)) return answer.length > 0;
    // Menjodohkan mengembalikan objek {label: pasangan}; String(objek) selalu "[object Object]",
    // sehingga sebelumnya soal kosong ikut dihitung terjawab.
    if (answer && typeof answer === 'object') return Object.keys(answer).length > 0;
    return String(answer || '').trim().length > 0;
  };

  const updateNavigation = () => {
    cards.forEach((card, index) => {
      const button = navButtons[index];
      button.classList.toggle('answered', isAnswered(card));
      button.classList.toggle('doubtful', card.dataset.doubtful === '1');
      button.classList.toggle('current', index === current);
    });
    // Tombol "Sebelumnya" nonaktif di soal pertama atau bila guru melarang kembali.
    document.querySelectorAll('.prev-btn').forEach(btn => {
      btn.disabled = !cfg.allowPrevious || current === 0;
    });
  };

  // Pindah soal LANGSUNG (sinkron). Penyimpanan jawaban soal yang ditinggalkan berjalan
  // di latar belakang, sehingga koneksi lambat/putus tidak membuat tombol terasa macet.
  // Jawaban tetap aman: draft di localStorage + antrian offline + polling 5 detik.
  const showCard = index => {
    index = Number(index);
    if (!Number.isInteger(index) || index < 0 || index >= cards.length) return;
    if (index === current) return;
    if (!cfg.allowPrevious && index < current) return;
    const leaving = cards[current];
    current = index;
    cards.forEach((card, i) => card.classList.toggle('active', i === current));
    document.querySelectorAll('.question-audio-player').forEach(player => player.pause());
    updateNavigation();
    window.scrollTo({top: 0, behavior: 'smooth'});
    saveCard(leaving, true).catch(() => {});
  };

  // Simpan per soal diantrikan berurutan agar dua permintaan untuk soal yang sama
  // tidak saling menyalip (jawaban lama tiba di server setelah jawaban baru).
  const saveChains = new Map();
  const saveCard = (card, quiet = false, force = false) => {
    if (!card || submitted) return Promise.resolve();
    const questionId = Number(card.dataset.questionId);
    const previous = saveChains.get(questionId) || Promise.resolve();
    const task = previous.catch(() => {}).then(() => performSave(card, questionId, quiet, force));
    saveChains.set(questionId, task);
    task.catch(() => {}).finally(() => { if (saveChains.get(questionId) === task) saveChains.delete(questionId); });
    return task;
  };

  const performSave = async (card, questionId, quiet, force) => {
    if (submitted) return;
    if (!force && !dirty.has(questionId) && quiet) return;
    const payload = {
      question_id: questionId,
      answer: getAnswer(card),
      doubtful: card.dataset.doubtful === '1'
    };
    const sent = JSON.stringify(payload);
    try {
      await fetchJSON(cfg.saveUrl, {
        method: 'POST',
        body: JSON.stringify(payload)
      });
      removePending(questionId);
      // Hanya tandai bersih bila peserta tidak mengubah jawaban selama permintaan berjalan.
      const nowState = JSON.stringify({
        question_id: questionId,
        answer: getAnswer(card),
        doubtful: card.dataset.doubtful === '1'
      });
      if (nowState === sent) {
        dirty.delete(questionId);
        localStorage.removeItem(draftKey(questionId));
      }
    } catch (error) {
      savePending(payload);
      if (error.data && error.data.expired) return forceSubmit();
      if (!quiet) alert('Jawaban disimpan lokal dan akan disinkronkan otomatis saat koneksi kembali.');
    }
  };

  const saveAll = async (force = true) => {
    // force=true dipakai HANYA saat submit/auto-submit/reconnect agar semua
    // jawaban dipastikan tersimpan sebelum ujian ditutup. Untuk polling
    // berkala biasa, force HARUS false (lihat catatan di bawah).
    for (const card of cards) await saveCard(card, true, force);
  };

  // Debounce khusus event 'input' (mengetik huruf demi huruf pada soal esai):
  // tanpa ini, setiap karakter yang diketik langsung mengirim satu request
  // simpan-jawaban. Untuk 2000 peserta yang sedang mengetik jawaban esai
  // bersamaan, ini bisa menjadi ribuan request/detik yang tidak perlu -
  // jawaban tetap aman karena tersimpan ke draft localStorage SEKETIKA
  // (baris di bawah), permintaan ke server cukup menyusul 600ms setelah
  // peserta berhenti mengetik. Event 'change' (radio/checkbox/select) tetap
  // langsung tersimpan tanpa jeda karena hanya terjadi sekali per klik.
  const saveDebounceTimers = new Map();
  cards.forEach(card => {
    card.querySelectorAll('.answer-input').forEach(input => {
      const questionId = Number(card.dataset.questionId);
      const markDirtyAndDraft = () => {
        dirty.add(questionId);
        localStorage.setItem(draftKey(questionId), JSON.stringify({answer: getAnswer(card), doubtful: card.dataset.doubtful === '1'}));
        updateNavigation();
      };
      input.addEventListener('input', () => {
        markDirtyAndDraft();
        clearTimeout(saveDebounceTimers.get(questionId));
        saveDebounceTimers.set(questionId, setTimeout(() => saveCard(card, true), 600));
      });
      input.addEventListener('change', () => {
        markDirtyAndDraft();
        clearTimeout(saveDebounceTimers.get(questionId));
        saveCard(card, true);
      });
    });
  });

  document.querySelectorAll('.next-btn').forEach(btn => btn.addEventListener('click', () => showCard(current + 1)));
  document.querySelectorAll('.prev-btn').forEach(btn => btn.addEventListener('click', () => showCard(current - 1)));
  document.querySelectorAll('.doubt-btn').forEach(btn => btn.addEventListener('click', () => {
    const card = btn.closest('.question-card');
    card.dataset.doubtful = card.dataset.doubtful === '1' ? '0' : '1';
    const questionId = Number(card.dataset.questionId);
    dirty.add(questionId);
    localStorage.setItem(draftKey(questionId), JSON.stringify({answer: getAnswer(card), doubtful: card.dataset.doubtful === '1'}));
    btn.classList.toggle('btn-warning', card.dataset.doubtful === '1');
    btn.classList.toggle('btn-outline-warning', card.dataset.doubtful !== '1');
    updateNavigation();
    saveCard(card, true);
  }));
  navButtons.forEach(btn => btn.addEventListener('click', () => showCard(btn.dataset.index)));

  const setCameraStatus = (label, style = 'secondary', detail = '') => {
    const badge = document.getElementById('cameraStatus');
    const detailEl = document.getElementById('cameraDetail');
    if (badge) {
      badge.textContent = label;
      badge.className = `badge text-bg-${style}`;
    }
    if (detailEl && detail) detailEl.textContent = detail;
  };

  const preferredRecordingMime = () => {
    if (!window.MediaRecorder) return '';
    const candidates = [
      'video/webm;codecs=vp9,opus',
      'video/webm;codecs=vp8,opus',
      'video/webm;codecs=vp8',
      'video/webm',
      'video/mp4;codecs=h264,aac',
      'video/mp4;codecs=h264',
      'video/mp4'
    ];
    return candidates.find(type => MediaRecorder.isTypeSupported(type)) || '';
  };

  const uploadRecordingSegment = async ({blob, index, clientId, startedAt, endedAt, hasAudio}) => {
    const formData = new FormData();
    const extension = blob.type.includes('mp4') ? 'mp4' : (blob.type.includes('ogg') ? 'ogv' : 'webm');
    formData.append('video', blob, `segment-${String(index).padStart(5, '0')}.${extension}`);
    formData.append('segment_index', String(index));
    formData.append('client_segment_id', clientId);
    formData.append('mime_type', blob.type || 'video/webm');
    formData.append('has_audio', hasAudio ? '1' : '0');
    formData.append('started_at', startedAt);
    formData.append('ended_at', endedAt);

    let lastError = null;
    for (let attempt = 1; attempt <= 3; attempt += 1) {
      try {
        const response = await fetch(cfg.recordingUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {'X-CSRFToken': csrf},
          body: formData
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.ok) throw new Error(data.message || `HTTP ${response.status}`);
        setCameraStatus('Merekam', 'danger', `Segmen ${index} tersimpan di server.`);
        return data;
      } catch (error) {
        lastError = error;
        if (attempt < 3) await new Promise(resolve => setTimeout(resolve, attempt * 1500));
      }
    }
    setCameraStatus('Upload gagal', 'warning', `Segmen ${index} belum tersimpan. Periksa koneksi.`);
    if (!recordingFailureLogged) {
      recordingFailureLogged = true;
      recordViolation('camera_upload_failed', `Segmen ${index}: ${lastError?.message || 'gagal diunggah'}`);
    }
    throw lastError || new Error('Upload rekaman gagal.');
  };

  const trackRecordingUpload = promise => {
    activeRecordingUploads.add(promise);
    promise.then(
      () => activeRecordingUploads.delete(promise),
      () => activeRecordingUploads.delete(promise)
    );
    return promise;
  };

  const retryFailedRecordings = async () => {
    if (retryingRecordings || !failedRecordingSegments.length || !navigator.onLine) return;
    retryingRecordings = true;
    const queued = failedRecordingSegments.splice(0);
    for (const payload of queued) {
      try {
        await trackRecordingUpload(uploadRecordingSegment(payload));
      } catch (_) {
        failedRecordingSegments.push(payload);
      }
    }
    retryingRecordings = false;
  };

  const startRecordingSegment = () => {
    if (!cfg.camera || stoppingCamera || finalizing || !cameraStream || !window.MediaRecorder) return;
    if (mediaRecorder && mediaRecorder.state === 'recording') return;
    if (!cameraStream.getVideoTracks().some(track => track.readyState === 'live')) return;

    const chunks = [];
    const mimeType = preferredRecordingMime();
    const options = {videoBitsPerSecond: 350000, audioBitsPerSecond: 64000};
    if (mimeType) options.mimeType = mimeType;
    try {
      mediaRecorder = new MediaRecorder(cameraStream, options);
    } catch (_) {
      try {
        mediaRecorder = new MediaRecorder(cameraStream);
      } catch (error) {
        setCameraStatus('Gagal merekam', 'danger', 'Browser tidak dapat memulai perekaman video.');
        recordViolation('camera_recording_failed', error.message || 'MediaRecorder gagal dibuat.');
        return;
      }
    }

    segmentIndex += 1;
    segmentStartedAt = new Date().toISOString();
    const thisIndex = segmentIndex;
    const clientId = crypto.randomUUID ? crypto.randomUUID() : `${cfg.sessionId}-${Date.now()}-${Math.random()}`;

    currentSegmentDone = new Promise(resolve => {
      mediaRecorder.addEventListener('dataavailable', event => {
        if (event.data && event.data.size > 0) chunks.push(event.data);
      });
      mediaRecorder.addEventListener('error', event => {
        setCameraStatus('Gagal merekam', 'danger', 'Terjadi kesalahan saat merekam kamera.');
        recordViolation('camera_recording_failed', event.error?.message || 'Kesalahan MediaRecorder.');
      });
      mediaRecorder.addEventListener('stop', () => {
        clearTimeout(segmentTimer);
        segmentTimer = null;
        const endedAt = new Date().toISOString();
        const blobType = mediaRecorder?.mimeType || mimeType || 'video/webm';
        const blob = new Blob(chunks, {type: blobType});
        const payload = {
          blob, index: thisIndex, clientId,
          startedAt: segmentStartedAt, endedAt,
          hasAudio: cameraStream.getAudioTracks().some(track => track.readyState === 'live')
        };
        const upload = blob.size > 0
          ? trackRecordingUpload(uploadRecordingSegment(payload).catch(error => {
              failedRecordingSegments.push(payload);
              throw error;
            }))
          : Promise.resolve();
        if (!stoppingCamera && !finalizing) setTimeout(startRecordingSegment, 150);
        upload.catch(() => {}).finally(resolve);
      }, {once: true});
    });

    mediaRecorder.start(1000);
    const audioActive = cameraStream.getAudioTracks().some(track => track.readyState === 'live');
    setCameraStatus('Merekam', 'danger', `Segmen ${thisIndex} sedang direkam ${audioActive ? 'dengan audio' : 'tanpa audio'}.`);
    const segmentMs = Math.max(Number(cfg.recordingSegmentSeconds || 60), 15) * 1000;
    segmentTimer = setTimeout(() => {
      if (mediaRecorder && mediaRecorder.state === 'recording') mediaRecorder.stop();
    }, segmentMs);
  };

  const uploadPhotoSnapshot = async ({blob, clientId, kind = 'snapshot', faceScore = null}) => {
    const formData = new FormData();
    formData.append('photo', blob, `${kind === 'face' ? 'wajah' : 'foto'}-${clientId}.jpg`);
    formData.append('client_photo_id', clientId);
    formData.append('kind', kind);
    if (faceScore !== null && faceScore !== undefined) formData.append('face_score', String(faceScore));
    try {
      const response = await fetch(cfg.photoUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'X-CSRFToken': csrf},
        body: formData
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok || !data.ok) throw new Error(data.message || `HTTP ${response.status}`);
      return data;
    } catch (error) {
      recordViolation('camera_upload_failed', `Foto peserta gagal diunggah: ${error.message || error}`);
      throw error;
    }
  };

  // ===== Deteksi, crop, dan rekam wajah peserta =====
  // Urutan detektor: FaceDetector bawaan browser (Chrome/Edge/Android) lalu face-api (TinyFaceDetector)
  // yang dimuat dari server sendiri, jadi tetap jalan di jaringan sekolah tanpa internet.
  // Bila keduanya tidak tersedia, foto snapshot tetap diunggah tanpa crop wajah.
  let faceDetectorPromise = null;
  const loadScriptOnce = src => new Promise((resolve, reject) => {
    const el = document.createElement('script');
    el.src = src;
    el.async = true;
    el.onload = resolve;
    el.onerror = () => reject(new Error('Gagal memuat ' + src));
    document.head.appendChild(el);
  });
  const pickLargestFace = faces => faces.reduce((a, b) => (a.width * a.height >= b.width * b.height ? a : b));
  const getFaceDetector = () => {
    if (faceDetectorPromise) return faceDetectorPromise;
    faceDetectorPromise = (async () => {
      if (cfg.faceDetect === false) return null;
      const detectors = [];
      if ('FaceDetector' in window) {
        try {
          const native = new window.FaceDetector({fastMode: true, maxDetectedFaces: 3});
          detectors.push(async source => {
            const found = await native.detect(source);
            if (!found.length) return null;
            const best = pickLargestFace(found.map(f => ({x: f.boundingBox.x, y: f.boundingBox.y, width: f.boundingBox.width, height: f.boundingBox.height, score: 1})));
            return {...best, count: found.length};
          });
        } catch (_) {}
      }
      // face-api (±1,3 MB) hanya dimuat bila browser tidak punya detektor bawaan
      if (!detectors.length && cfg.faceApiUrl && cfg.faceModelUrl) {
        try {
          if (!window.faceapi) await loadScriptOnce(cfg.faceApiUrl);
          await window.faceapi.tf.ready();
          await window.faceapi.nets.tinyFaceDetector.loadFromUri(cfg.faceModelUrl);
          const options = new window.faceapi.TinyFaceDetectorOptions({inputSize: 320, scoreThreshold: 0.45});
          detectors.push(async source => {
            const found = await window.faceapi.detectAllFaces(source, options);
            if (!found.length) return null;
            const best = found.reduce((a, b) => (a.box.width * a.box.height >= b.box.width * b.box.height ? a : b));
            return {x: best.box.x, y: best.box.y, width: best.box.width, height: best.box.height, score: Number(best.score.toFixed(3)), count: found.length};
          });
        } catch (error) {
          console.warn('Detektor wajah face-api tidak dapat dimuat:', error);
        }
      }
      if (!detectors.length) return null;
      return async source => {
        for (const detect of detectors) {
          try {
            const face = await detect(source);
            if (face) return face;
          } catch (_) {}
        }
        return null;
      };
    })();
    return faceDetectorPromise;
  };

  const canvasToBlob = (canvas, quality) => new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
  const newClientId = () => (crypto.randomUUID ? crypto.randomUUID() : `${cfg.sessionId}-${Date.now()}-${Math.random()}`);

  // Potong area wajah (persegi, dengan ruang di sekeliling kepala) lalu perkecil ke 256x256.
  const cropFaceCanvas = (source, face) => {
    const cx = face.x + face.width / 2;
    const cy = face.y + face.height / 2;
    const side = Math.min(Math.max(face.width, face.height) * 1.7, source.width, source.height);
    const sx = Math.max(0, Math.min(cx - side / 2, source.width - side));
    const sy = Math.max(0, Math.min(cy - side / 2, source.height - side));
    const out = document.createElement('canvas');
    out.width = 256;
    out.height = 256;
    out.getContext('2d').drawImage(source, sx, sy, side, side, 0, 0, 256, 256);
    return out;
  };

  const trackPhotoUpload = promise => {
    activePhotoUploads.add(promise);
    promise.finally(() => activePhotoUploads.delete(promise));
  };

  // Mengembalikan true bila wajah terdeteksi dan crop-nya diunggah.
  let captureBusy = false;
  const capturePhotoSnapshot = async () => {
    if (!cfg.camera || stoppingCamera || finalizing || !cameraStream || captureBusy) return false;
    const video = document.getElementById('cameraPreview');
    if (!video || !video.videoWidth || !video.videoHeight) return false;
    captureBusy = true;
    try {
      return await captureFrame(video);
    } finally {
      captureBusy = false;
    }
  };

  const captureFrame = async video => {
    // Kanvas lokal per pengambilan agar dua pengambilan berurutan tidak saling menimpa frame
    const photoCanvas = document.createElement('canvas');
    photoCanvas.width = video.videoWidth;
    photoCanvas.height = video.videoHeight;
    photoCanvas.getContext('2d').drawImage(video, 0, 0, photoCanvas.width, photoCanvas.height);

    let face = null;
    let detectorAvailable = false;
    try {
      const detect = await getFaceDetector();
      if (detect) {
        detectorAvailable = true;
        face = await detect(photoCanvas);
      }
    } catch (_) {}

    // face_score: null = detektor tidak tersedia, 0 = tidak ada wajah di frame, >0 = wajah terdeteksi
    const faceScore = detectorAvailable ? (face ? face.score : 0) : null;
    const snapshotBlob = await canvasToBlob(photoCanvas, 0.7);
    if (snapshotBlob && snapshotBlob.size) {
      trackPhotoUpload(uploadPhotoSnapshot({blob: snapshotBlob, clientId: newClientId(), kind: 'snapshot', faceScore}).catch(() => {}));
    }
    if (!face) return false;
    const faceBlob = await canvasToBlob(cropFaceCanvas(photoCanvas, face), 0.85);
    if (!faceBlob || !faceBlob.size) return false;
    trackPhotoUpload(uploadPhotoSnapshot({blob: faceBlob, clientId: newClientId(), kind: 'face', faceScore: face.score}).catch(() => {}));
    return true;
  };

  const startPhotoCapture = () => {
    if (!cfg.camera) return;
    // Video butuh beberapa saat sebelum siap dan detektor wajah perlu dimuat; ulangi cepat sampai
    // wajah pertama berhasil di-crop (maksimal 6 kali), setelah itu ikut interval normal.
    const firstFace = async attempt => {
      if (stoppingCamera || finalizing) return;
      const ok = await capturePhotoSnapshot().catch(() => false);
      if (!ok && attempt < 6) setTimeout(() => firstFace(attempt + 1), 3000 + attempt * 2000);
    };
    getFaceDetector().catch(() => null);
    setTimeout(() => firstFace(0), 1500);
    const intervalMs = Math.max(Number(cfg.photoSnapshotSeconds || 45), 10) * 1000;
    photoTimer = setInterval(() => capturePhotoSnapshot().catch(() => {}), intervalMs);
  };

  const stopPhotoCapture = async () => {
    clearInterval(photoTimer);
    photoTimer = null;
    if (activePhotoUploads.size) {
      await Promise.race([
        Promise.allSettled([...activePhotoUploads]),
        new Promise(resolve => setTimeout(resolve, 8000))
      ]);
    }
  };

  const stopCameraRecording = async () => {
    if (!cfg.camera) return;
    stoppingCamera = true;
    clearTimeout(segmentTimer);
    segmentTimer = null;
    await stopPhotoCapture();
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
      try { mediaRecorder.stop(); } catch (_) {}
    }
    await Promise.race([
      currentSegmentDone,
      new Promise(resolve => setTimeout(resolve, 12000))
    ]);
    await retryFailedRecordings();
    if (activeRecordingUploads.size) {
      await Promise.race([
        Promise.allSettled([...activeRecordingUploads]),
        new Promise(resolve => setTimeout(resolve, 15000))
      ]);
    }
    cameraStream?.getTracks().forEach(track => track.stop());
    setCameraStatus('Selesai', 'success', 'Perekaman kamera telah dihentikan.');
  };

  const summary = () => {
    const answered = cards.filter(isAnswered).length;
    const doubtful = cards.filter(c => c.dataset.doubtful === '1').length;
    document.getElementById('sumTotal').textContent = cards.length;
    document.getElementById('sumAnswered').textContent = answered;
    document.getElementById('sumBlank').textContent = cards.length - answered;
    document.getElementById('sumDoubt').textContent = doubtful;
  };
  document.getElementById('finishBtn').addEventListener('click', () => { summary(); modal.show(); });
  document.getElementById('confirmSubmit').addEventListener('click', async event => {
    event.preventDefault();
    if (finalizing) return;
    // Perlindungan tambahan: jika belum ada satupun soal yang dijawab, jangan
    // langsung mengumpulkan ujian kosong. Ini mencegah kasus siswa tidak
    // sengaja menekan tombol kumpulkan sebelum sempat menjawab (mis. karena
    // modal konfirmasi tertekan otomatis/klik ganda), yang sebelumnya bisa
    // membuat sesi tersimpan sebagai "sudah mengerjakan" padahal 0 jawaban.
    const answeredNow = cards.filter(isAnswered).length;
    if (answeredNow === 0) {
      const reallyEmpty = confirm(
        'Anda BELUM menjawab satu soal pun. Jika dikumpulkan sekarang, ' +
        'nilai akhir akan 0 dan TIDAK BISA diubah lagi.\n\n' +
        'Tekan OK hanya jika Anda yakin ingin mengumpulkan ujian kosong.'
      );
      if (!reallyEmpty) return;
    }
    finalizing = true;
    event.currentTarget.disabled = true;
    event.currentTarget.textContent = 'Menyimpan dan menghentikan rekaman...';
    await saveAll();
    await stopCameraRecording();
    submitted = true;
    document.getElementById('examForm').submit();
  });

  const formatTime = seconds => {
    const h = String(Math.floor(seconds / 3600)).padStart(2, '0');
    const m = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
    const s = String(seconds % 60).padStart(2, '0');
    return `${h}:${m}:${s}`;
  };
  const renderTimer = () => {
    const el = document.getElementById('timer');
    el.textContent = formatTime(Math.max(remaining, 0));
    el.classList.toggle('timer-danger', remaining <= 300);
    if (remaining <= 0 && !submitted) forceSubmit();
  };
  setInterval(() => { remaining -= 1; renderTimer(); }, 1000);
  renderTimer();

  const forceSubmit = async () => {
    if (submitted || finalizing) return;
    finalizing = true;
    try { await saveAll(); } catch (_) {}
    try { await stopCameraRecording(); } catch (_) {}
    submitted = true;
    location.href = cfg.submitUrl;
  };

  const recordViolation = async (type, detail = '') => {
    if (submitted || !violationEnabled(type)) return;
    const now = Date.now();
    if (now - (lastViolationAt.get(type) || 0) < 2500) return;
    lastViolationAt.set(type, now);
    try {
      const data = await fetchJSON(cfg.violationUrl, {method: 'POST', body: JSON.stringify({type, detail})});
      if (data.forced) {
        alert('Batas pelanggaran tercapai. Ujian dikirim otomatis.');
        forceSubmit();
      } else if (data.count <= 2) {
        alert(data.warning + ' Tetap berada di halaman ujian dan layar penuh.');
      }
    } catch (_) {}
  };

  // ===== Lokasi GPS peserta =====
  // Lokasi hanya diambil jika peserta mengizinkan akses lokasi di browser.
  // Jika ditolak/tidak didukung, ujian tetap berjalan normal tanpa lokasi.
  let lastGps = null;
  let gpsDenied = false;
  const requestGpsUpdate = () => {
    if (!cfg.gps || !('geolocation' in navigator)) return;
    navigator.geolocation.getCurrentPosition(
      pos => {
        const firstFix = !lastGps;
        lastGps = {
          lat: pos.coords.latitude,
          lng: pos.coords.longitude,
          accuracy: pos.coords.accuracy
        };
        gpsDenied = false;
        // Kirim segera saat lokasi pertama didapat (heartbeat pertama berjalan sebelum GPS siap)
        if (firstFix && typeof heartbeat === 'function') heartbeat();
      },
      err => {
        // Timeout/posisi tidak tersedia: pertahankan lokasi terakhir yang valid, hanya "ditolak" yang direset
        if (err && err.code === err.PERMISSION_DENIED) { gpsDenied = true; lastGps = null; }
      },
      {enableHighAccuracy: true, timeout: 8000, maximumAge: 15000}
    );
  };
  if (cfg.gps) {
    requestGpsUpdate();
    setInterval(requestGpsUpdate, 30000);
  }

  const heartbeat = async () => {
    try {
      const body = {};
      if (lastGps) body.gps = lastGps;
      else if (gpsDenied) body.gps = {denied: true};
      const data = await fetchJSON(cfg.heartbeatUrl, {method: 'POST', body: JSON.stringify(body)});
      remaining = data.remaining;
      setConnection(true);
      retryFailedRecordings();
      if (data.status !== 'in_progress') forceSubmit();
      if (data.warning && data.warning !== lastTeacherWarning) {
        lastTeacherWarning = data.warning;
        alert(data.warning);
      }
    } catch (_) { setConnection(false); }
  };
  setInterval(heartbeat, 10000);
  heartbeat();

  const setConnection = online => {
    const badge = document.getElementById('connectionBadge');
    badge.textContent = online ? 'Online' : 'Offline';
    badge.className = `badge text-bg-${online ? 'success' : 'danger'}`;
  };
  window.addEventListener('online', () => { setConnection(true); syncPendingAnswers(); saveAll(); retryFailedRecordings(); });
  window.addEventListener('offline', () => setConnection(false));

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) recordViolation('tab_hidden', 'Peserta berpindah tab atau aplikasi.');
  });
  window.addEventListener('blur', () => recordViolation('window_blur', 'Jendela browser kehilangan fokus.'));
  document.addEventListener('fullscreenchange', () => {
    if (cfg.fullscreen && !document.fullscreenElement) {
      recordViolation('exit_fullscreen', 'Keluar dari mode layar penuh.');
    }
  });
  document.addEventListener('contextmenu', e => {
    if (!violationEnabled('right_click')) return;
    e.preventDefault();
    recordViolation('right_click');
  });
  ['copy', 'paste', 'cut', 'selectstart'].forEach(name => document.addEventListener(name, e => {
    const type = `blocked_${name}`;
    if (!violationEnabled(type)) return;
    e.preventDefault();
    recordViolation(type);
  }));
  document.addEventListener('keydown', e => {
    const key = e.key.toLowerCase();
    const blocked = e.key === 'F12' || (e.ctrlKey && ['c','v','x','a','p','s','u'].includes(key)) || (e.ctrlKey && e.shiftKey && key === 'i');
    if (blocked && violationEnabled('blocked_shortcut')) {
      e.preventDefault();
      recordViolation('blocked_shortcut', `${e.ctrlKey?'Ctrl+':''}${e.shiftKey?'Shift+':''}${e.key}`);
    }
  });

  if (violationEnabled('browser_back')) {
    history.pushState(null, '', location.href);
    window.addEventListener('popstate', () => {
      history.pushState(null, '', location.href);
      recordViolation('browser_back');
    });
  }

  // Refresh detection: record after more than two reloads in five minutes.
  if (violationEnabled('frequent_refresh')) {
    const refreshKey = `cbt-refresh-${cfg.sessionId}`;
    const refreshData = JSON.parse(localStorage.getItem(refreshKey) || '{"count":0,"first":0}');
    if (!refreshData.first || Date.now() - refreshData.first > 300000) {
      refreshData.count = 1;
      refreshData.first = Date.now();
    } else {
      refreshData.count += 1;
    }
    localStorage.setItem(refreshKey, JSON.stringify(refreshData));
    if (refreshData.count > 2) {
      recordViolation('frequent_refresh', `${refreshData.count} muat ulang dalam 5 menit`);
    }
  }

  // One-tab guard on the same browser profile.
  if (violationEnabled('multiple_tab')) {
    const tabId = crypto.randomUUID ? crypto.randomUUID() : Math.random().toString(36).slice(2);
    const tabKey = `cbt-active-tab-${cfg.sessionId}`;
    const prior = JSON.parse(localStorage.getItem(tabKey) || 'null');
    if (prior && prior.id !== tabId && Date.now() - prior.at < 15000) {
      recordViolation('multiple_tab', 'Ujian dibuka pada tab lain.');
    }
    const tabPulse = () => localStorage.setItem(tabKey, JSON.stringify({id: tabId, at: Date.now()}));
    setInterval(tabPulse, 5000);
    tabPulse();
    window.addEventListener('storage', e => {
      if (e.key === tabKey && e.newValue) {
        const other = JSON.parse(e.newValue);
        if (other.id !== tabId) recordViolation('multiple_tab', 'Tab ujian lain terdeteksi.');
      }
    });
    window.addEventListener('beforeunload', () => {
      const currentLock = JSON.parse(localStorage.getItem(tabKey) || 'null');
      if (currentLock && currentLock.id === tabId) localStorage.removeItem(tabKey);
    });
  }

  // ===== Kamera pengawasan: buka stream, pulihkan otomatis, wajib aktif =====
  let lastCameraError = '';
  const cameraFailMessage = error => {
    const n = error && error.name;
    if (!window.isSecureContext) return 'Kamera hanya dapat dipakai lewat alamat HTTPS. Hubungi pengawas/admin sekolah.';
    if (n === 'NotAllowedError' || n === 'SecurityError') return 'Izin kamera ditolak. Klik ikon gembok/kamera di bilah alamat browser, pilih "Izinkan" untuk kamera dan mikrofon, lalu tekan Coba Lagi.';
    if (n === 'NotFoundError' || n === 'OverconstrainedError') return 'Kamera tidak ditemukan pada perangkat ini. Pasang/aktifkan kamera lalu tekan Coba Lagi.';
    if (n === 'NotReadableError' || n === 'AbortError') return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi tersebut lalu tekan Coba Lagi.';
    return 'Kamera tidak dapat diakses' + (error && error.message ? ' (' + error.message + ')' : '') + '.';
  };

  // Coba video+audio; bila mikrofon bermasalah, tetap rekam video saja (audio opsional, video wajib).
  const openCameraStream = async () => {
    const video = {width: {ideal: 640}, height: {ideal: 480}, frameRate: {ideal: 10, max: 15}, facingMode: 'user'};
    const audio = {echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: {ideal: 1}};
    try {
      return await navigator.mediaDevices.getUserMedia({video, audio});
    } catch (firstError) {
      try {
        const stream = await navigator.mediaDevices.getUserMedia({video});
        setCameraStatus('Tanpa audio', 'warning', 'Mikrofon tidak tersedia, video tetap direkam.');
        return stream;
      } catch (_) {
        throw firstError;
      }
    }
  };

  let recoveringCamera = false;
  const recoverCamera = async () => {
    if (recoveringCamera) return;
    recoveringCamera = true;
    try {
      for (let i = 0; i < 90 && !stoppingCamera && !finalizing; i += 1) {
        try {
          const stream = await openCameraStream();
          attachCameraStream(stream);
          startRecordingSegment();
          setCameraStatus('Merekam', 'danger', 'Kamera tersambung kembali, perekaman dilanjutkan.');
          break;
        } catch (_) {
          setCameraStatus('Kamera terputus', 'danger', 'Mencoba menyambung kembali kamera... Pastikan kamera tidak dipakai aplikasi lain.');
          await new Promise(resolve => setTimeout(resolve, 4000));
        }
      }
    } finally {
      recoveringCamera = false;
    }
  };

  const attachCameraStream = stream => {
    cameraStream = stream;
    const preview = document.getElementById('cameraPreview');
    if (preview) { preview.srcObject = stream; preview.play?.().catch(() => {}); }
    const videoTrack = stream.getVideoTracks()[0];
    const audioTrack = stream.getAudioTracks()[0];
    audioTrack?.addEventListener('ended', () => {
      if (stream !== cameraStream || stoppingCamera || finalizing) return;
      setCameraStatus('Mikrofon terputus', 'warning', 'Video tetap berjalan, tetapi audio berhenti.');
      recordViolation('camera_recording_failed', 'Aliran mikrofon berhenti saat ujian berlangsung.');
    });
    videoTrack?.addEventListener('ended', () => {
      if (stream !== cameraStream || stoppingCamera || finalizing) return;
      setCameraStatus('Kamera terputus', 'danger', 'Aliran kamera berhenti saat ujian berlangsung.');
      recordViolation('camera_recording_failed', 'Aliran kamera berhenti saat ujian berlangsung.');
      recoverCamera();
    });
  };

  let cameraStarted = false;
  const startCamera = async () => {
    if (!cfg.camera || cameraStarted) return true;
    if (!navigator.mediaDevices?.getUserMedia) {
      lastCameraError = window.isSecureContext
        ? 'Browser ini tidak mendukung akses kamera. Gunakan Chrome/Edge/Firefox versi terbaru.'
        : 'Kamera hanya dapat dipakai lewat alamat HTTPS. Hubungi pengawas/admin sekolah.';
      setCameraStatus('Tidak didukung', 'danger', lastCameraError);
      if (!cfg.cameraRequired) recordViolation('camera_denied', 'Browser tidak mendukung getUserMedia.');
      return false;
    }
    try {
      attachCameraStream(await openCameraStream());
    } catch (error) {
      lastCameraError = cameraFailMessage(error);
      setCameraStatus('Izin ditolak', 'danger', lastCameraError);
      if (!cfg.cameraRequired) recordViolation('camera_denied', error.message || 'Izin kamera/mikrofon ditolak atau perangkat tidak tersedia.');
      return false;
    }
    cameraStarted = true;
    if (!window.MediaRecorder) {
      setCameraStatus('Tidak dapat merekam', 'danger', 'Browser tidak mendukung perekaman video; hanya foto berkala yang disimpan.');
      recordViolation('camera_recording_failed', 'MediaRecorder tidak tersedia.');
    } else {
      stoppingCamera = false;
      if (!segmentIndex) segmentIndex = Number(cfg.segmentStart || 0);
      startRecordingSegment();
    }
    startPhotoCapture();
    return true;
  };

  const startSecureMode = async () => {
    // Kamera diminta lebih dulu agar dialog izin tidak mengeluarkan peserta dari layar penuh.
    const cameraOk = await startCamera();
    if (!cameraOk && cfg.cameraRequired) return false;
    if (cfg.fullscreen && !document.fullscreenElement) {
      try { await document.documentElement.requestFullscreen(); } catch (_) { recordViolation('fullscreen_denied'); }
    }
    return true;
  };
  const overlay = document.createElement('div');
  overlay.className = 'position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 d-grid';
  overlay.style.cssText = 'z-index:2000;place-items:center';
  overlay.innerHTML = '<div class="card shadow-lg m-3" style="max-width:520px"><div class="card-body p-4 text-center"><h2>Mode Ujian Aman</h2>'
    + '<p id="secureText">Tekan tombol berikut untuk mengaktifkan layar penuh dan memulai pengerjaan.</p>'
    + (cfg.camera ? '<div class="alert alert-warning small text-start py-2"><i class="bi bi-camera-video-fill"></i> Ujian ini <strong>direkam</strong> (video, audio, dan foto berkala). Saat diminta browser, pilih <strong>Izinkan</strong> untuk kamera dan mikrofon.</div>' : '')
    + '<div id="secureError" class="alert alert-danger small text-start d-none"></div>'
    + '<button class="btn btn-primary btn-lg" id="secureStart">Aktifkan dan Mulai</button></div></div>';
  document.body.appendChild(overlay);
  overlay.querySelector('#secureStart').addEventListener('click', async event => {
    const btn = event.currentTarget;
    const errBox = overlay.querySelector('#secureError');
    btn.disabled = true;
    errBox.classList.add('d-none');
    btn.textContent = cfg.camera ? 'Memeriksa kamera...' : 'Memulai...';
    const ok = await startSecureMode();
    if (ok) { overlay.remove(); return; }
    errBox.textContent = lastCameraError || 'Kamera tidak dapat diakses.';
    errBox.classList.remove('d-none');
    btn.disabled = false;
    btn.textContent = 'Coba Lagi';
  });

  window.addEventListener('beforeunload', () => {
    clearTimeout(segmentTimer);
    clearInterval(photoTimer);
    cameraStream?.getTracks().forEach(track => track.stop());
  });

  // PERBAIKAN KRITIS - SKALA 2000 PESERTA SERENTAK:
  // Kode lama memanggil saveAll() (force=true) setiap 5 detik, yang MEMAKSA
  // mengirim ulang SEMUA soal di halaman - bukan cuma yang berubah - setiap
  // 5 detik. Untuk ujian 40 soal x 2000 peserta itu setara ±16.000 permintaan
  // simpan-jawaban setiap 5 detik (>3.000 request/detik) HANYA dari polling
  // ini, padahal sebagian besar soal itu sama sekali tidak berubah sejak
  // simpan terakhir. Ini penyebab utama server terasa lemot/timeout saat
  // peserta banyak, dan turut memicu jawaban yang sebenarnya sudah dikerjakan
  // tercatat sebagai "belum dikerjakan" karena permintaan simpan yang sah ikut
  // gagal/ditolak akibat beban tak perlu ini.
  // Perbaikan: polling berkala HANYA mengirim ulang kartu yang benar-benar
  // "dirty" (baru diubah & belum sukses tersimpan) atau ANTRIAN offline yang
  // tertunda - bukan seluruh soal. Simpan-paksa seluruh soal (force=true)
  // tetap dijalankan, tapi hanya pada momen penting: sebelum submit manual,
  // saat waktu habis (forceSubmit), dan saat koneksi baru pulih ('online').
  setInterval(() => { saveAll(false).catch(() => {}); syncPendingAnswers(); }, 5000);
  setInterval(() => { document.getElementById('wmTime').textContent = new Date().toLocaleString('id-ID'); }, 1000);
  syncPendingAnswers();

  cards.forEach(card => {
    const questionId = Number(card.dataset.questionId);
    try {
      const draft = JSON.parse(localStorage.getItem(draftKey(questionId)) || 'null');
      if (draft) {
        setAnswer(card, draft.answer);
        card.dataset.doubtful = draft.doubtful ? '1' : '0';
        dirty.add(questionId);
      }
    } catch (_) {}
  });
  cards[0]?.classList.add('active');
  updateNavigation();
})();
