/**
 * Reproductor y visualizador de la portada.
 */
(function () {
    var listaEl = document.getElementById('sebaji-lista-json');
    var tokenEl = document.getElementById('sebaji-token-json');
    if (!listaEl || !tokenEl) return;

    var lista;
    var PLAY_TOKEN;
    try {
        lista = JSON.parse(listaEl.textContent);
        PLAY_TOKEN = JSON.parse(tokenEl.textContent);
    } catch (e) {
        return;
    }

    var player = document.getElementById('mplayer');
    var info = document.getElementById('now-playing');
    var canvas = document.getElementById('visualizer');
    if (!player || !info || !canvas) return;

    var ctx = canvas.getContext('2d');
    var audioCtx, analyser, source;
    var currentIdx = 0;
    var rafId = null;

    function initAudio() {
        if (audioCtx) return;
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        analyser = audioCtx.createAnalyser();
        source = audioCtx.createMediaElementSource(player);
        source.connect(analyser);
        analyser.connect(audioCtx.destination);
        analyser.fftSize = 64;
    }

    function draw() {
        rafId = requestAnimationFrame(draw);
        var bufferLength = analyser.frequencyBinCount;
        var dataArray = new Uint8Array(bufferLength);
        analyser.getByteFrequencyData(dataArray);
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        if (streamMode) {
            var grad = ctx.createLinearGradient(0, canvas.height, canvas.width, 0);
            grad.addColorStop(0, 'rgba(212, 122, 36, 0.15)');
            grad.addColorStop(0.5, 'rgba(196, 164, 132, 0.35)');
            grad.addColorStop(1, 'rgba(255, 200, 120, 0.55)');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, canvas.width, canvas.height);
        }

        var barWidth = (canvas.width / bufferLength) * 2.8;
        var x = 0;
        for (var i = 0; i < bufferLength; i++) {
            var barHeight = dataArray[i] / (streamMode ? 2.2 : 3);
            if (streamMode) {
                var t = Math.min(1, barHeight / 90);
                ctx.fillStyle = 'rgba(' + Math.round(212 + t * 40) + ',' + Math.round(122 + t * 30) + ',' + Math.round(36 + t * 20) + ',' + (0.35 + t * 0.55) + ')';
            } else {
                ctx.fillStyle = 'rgba(212, 122, 36, ' + (barHeight / 60 + 0.2) + ')';
            }
            var radius = streamMode ? 3 : 0;
            if (streamMode && barHeight > 2) {
                var bh = barHeight;
                var by = canvas.height - bh;
                var bw = Math.max(2, barWidth - 3);
                if (typeof ctx.roundRect === 'function') {
                    ctx.beginPath();
                    ctx.roundRect(x, by, bw, bh, radius);
                    ctx.fill();
                } else {
                    ctx.fillRect(x, by, bw, bh);
                }
            } else {
                ctx.fillRect(x, canvas.height - barHeight, barWidth - 2, barHeight);
            }
            x += barWidth;
        }
    }

    function startVisualizerLoop() {
        if (!analyser || rafId !== null) return;
        draw();
    }

    function stopVisualizerLoop() {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
    }

    player.addEventListener('play', startVisualizerLoop);
    player.addEventListener('pause', stopVisualizerLoop);
    player.addEventListener('ended', stopVisualizerLoop);

    var streamMode = document.documentElement.getAttribute('data-stream-mode') === '1';

    function notifyPlay(name) {
        if (streamMode || !PLAY_TOKEN) return;
        var fd = new URLSearchParams();
        fd.set('play_notif', '1');
        fd.set('track', name);
        fd.set('token', PLAY_TOKEN);
        fetch('index.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: fd.toString(),
            credentials: 'same-origin'
        });
    }

    window.playTrack = function (idx, name) {
        initAudio();
        if (audioCtx.state === 'suspended') audioCtx.resume();
        currentIdx = idx;
        player.src = lista[idx];
        player.play();
        var cleanName = name.replace(/_/g, ' ').replace(/\.[^/.]+$/, '');
        info.textContent = '\u25C8 ' + cleanName.toUpperCase() + ' \u25C8';
        notifyPlay(name);
        document.querySelectorAll('.track-list li').forEach(function (li) {
            li.classList.remove('active-track');
        });
        var el = document.getElementById('t-' + idx);
        if (el) el.classList.add('active-track');
    };

    window.playAll = function () {
        if (lista.length > 0) window.playTrack(0, lista[0].split('/').pop());
    };
    window.playOracle = function () {
        if (lista.length > 0) {
            var r = Math.floor(Math.random() * lista.length);
            window.playTrack(r, lista[r].split('/').pop());
        }
    };

    player.onended = function () {
        var n = currentIdx + 1;
        if (n < lista.length) window.playTrack(n, lista[n].split('/').pop());
    };

    var cb = document.getElementById('chat-box');
    if (cb) cb.scrollTop = cb.scrollHeight;

    var trackList = document.querySelector('.track-list');
    if (trackList) {
        trackList.addEventListener('click', function (e) {
            var li = e.target.closest('li');
            if (!li || !trackList.contains(li)) return;
            var m = /^t-(\d+)$/.exec(li.id || '');
            if (!m) return;
            var idx = parseInt(m[1], 10);
            var name = li.getAttribute('data-name');
            if (name !== null && !isNaN(idx)) window.playTrack(idx, name);
        });
    }

    var b1 = document.getElementById('btn-sintonia-continua');
    if (b1) b1.addEventListener('click', function () { window.playAll(); });
    var b2 = document.getElementById('btn-azar-sagrado');
    if (b2) b2.addEventListener('click', function () { window.playOracle(); });

    if (streamMode && lista.length > 0) {
        window.addEventListener('load', function () {
            setTimeout(function () { window.playAll(); }, 600);
        });
    }
})();
