/**
 * UI del directo: escala 1920×1080 y chat en vivo.
 */
(function () {
    var W = 1920;
    var H = 1080;
    var stage = document.getElementById('stream-stage');
    var canvas = document.getElementById('visualizer');
    var chatBox = document.getElementById('chat-box');
    var almasEl = document.getElementById('stream-almas');

    function fitStage() {
        if (!stage) return;
        var s = Math.min(window.innerWidth / W, window.innerHeight / H);
        stage.style.transform = 'scale(' + s + ')';
    }

    function fitCanvas() {
        if (!canvas) return;
        var panel = canvas.closest('.viz-wrap');
        if (!panel) return;
        var w = Math.max(320, Math.floor(panel.clientWidth - 8));
        if (canvas.width !== w) canvas.width = w;
    }

    function refreshChat() {
        fetch('stream_chat.php', { cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (chatBox && typeof data.html === 'string') {
                    var next = data.html.trim()
                        ? data.html
                        : '<p class="chat-empty">La fogata aguarda la primera voz…</p>';
                    if (chatBox.innerHTML !== next) {
                        var atBottom = chatBox.scrollHeight - chatBox.scrollTop - chatBox.clientHeight < 48;
                        chatBox.innerHTML = next;
                        if (atBottom) chatBox.scrollTop = chatBox.scrollHeight;
                    }
                }
                if (almasEl && typeof data.almas === 'number') {
                    almasEl.textContent = data.almas;
                }
            })
            .catch(function () { /* silencioso en OBS */ });
    }

    window.addEventListener('resize', function () {
        fitStage();
        fitCanvas();
    });

    fitStage();
    fitCanvas();
    refreshChat();
    setInterval(refreshChat, 12000);
})();
