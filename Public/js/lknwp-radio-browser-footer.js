/**
 * Barra fixa de player no rodapé: play/pause e proxy same-origin para
 * streams http em páginas https (mesma política do player principal).
 */
(function () {
    'use strict';

    function init() {
        var root = document.getElementById('lknwp-radio-footer');
        var audio = document.getElementById('lknwp-radio-footer-audio');
        var toggle = document.getElementById('lknwp-radio-footer-toggle');
        if (!root || !audio || !toggle) {
            return;
        }

        var cfg = window.lknwpRadioFooter || {};
        var streamUrl = audio.getAttribute('data-stream-url') || audio.getAttribute('src') || '';
        if (!streamUrl) {
            return;
        }

        var token = 't' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12) + Math.random().toString(36).slice(2, 12);
        var isProxied = !!(window.location.protocol === 'https:' && streamUrl.indexOf('http://') === 0);
        var proxyUrl = '';
        if (cfg.ajaxUrl && cfg.streamProxyNonce) {
            proxyUrl = cfg.ajaxUrl
                + '?action=lknwp_radio_stream'
                + '&nonce=' + encodeURIComponent(cfg.streamProxyNonce)
                + '&token=' + encodeURIComponent(token)
                + '&stream=' + encodeURIComponent(streamUrl);
        }

        function notify(state) {
            if (!cfg.ajaxUrl || !cfg.streamProxyNonce) {
                return;
            }
            var url = cfg.ajaxUrl
                + '?action=lknwp_radio_stream_state'
                + '&nonce=' + encodeURIComponent(cfg.streamProxyNonce)
                + '&token=' + encodeURIComponent(token)
                + '&state=' + encodeURIComponent(state);
            try {
                if (state === 'stop' && navigator.sendBeacon) {
                    navigator.sendBeacon(url);
                } else {
                    fetch(url, { keepalive: true }).catch(function () {});
                }
            } catch (e) {}
        }

        function setState(playing) {
            root.classList.toggle('is-playing', playing);
            toggle.setAttribute('aria-pressed', playing ? 'true' : 'false');
            var label = playing ? toggle.getAttribute('data-label-pause') : toggle.getAttribute('data-label-play');
            if (label) {
                toggle.setAttribute('aria-label', label);
                toggle.setAttribute('title', label);
            }
        }

        function stop() {
            audio.pause();
            if (isProxied) {
                audio.removeAttribute('src');
                audio.load();
                notify('stop');
            }
            setState(false);
        }

        toggle.addEventListener('click', function () {
            if (!audio.paused && !audio.ended) {
                stop();
                return;
            }
            if (isProxied && proxyUrl && audio.getAttribute('src') !== proxyUrl) {
                audio.src = proxyUrl;
            }
            notify('start');
            var p = audio.play();
            if (p && p.catch) {
                p.catch(function () {
                    setState(false);
                });
            }
        });

        audio.addEventListener('playing', function () {
            setState(true);
        });
        audio.addEventListener('pause', function () {
            setState(false);
        });
        audio.addEventListener('error', function () {
            setState(false);
        });

        window.addEventListener('pagehide', function () {
            if (!audio.paused) {
                notify('stop');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
