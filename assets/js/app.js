window.WowApp = {
    formatPeso(value) {
        const num = Number(value || 0);
        return '₱' + num.toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    },

    escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    },

  async request(url, options = {}) {
    const response = await fetch(url, options);
    const text = await response.text();
    let data;
    try {
        data = JSON.parse(text);
    } catch {
        throw new Error(`Server error (${response.status}). Error Apache Please chek it.`);
    }
    if (!response.ok || !data.ok) {
        throw new Error(data.error || 'Request failed');
    }
    return data;
},
    

    playKitchenBell() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) {
                return;
            }
            const ctx = new AudioCtx();
            const now = ctx.currentTime;

            const strike = (startOffset, freq) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + startOffset);
                gain.gain.setValueAtTime(0.001, now + startOffset);
                gain.gain.exponentialRampToValueAtTime(0.35, now + startOffset + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, now + startOffset + 0.95);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + startOffset);
                osc.stop(now + startOffset + 1.0);
            };

            strike(0, 1046.5);
            strike(0.18, 1318.5);
        } catch (err) {
        }
    }
};
