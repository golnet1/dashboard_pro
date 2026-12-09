const MusicRemoteWidget = {
    props: ['widget'],
    tabs: [
        { key: 'main', label: 'tab_main', fields: 'params' },
        { key: 'advanced', label: 'tab_advanced', fields: 'advanced' },
    ],
    fields: {
        params: [
            { key: 'title', label: 'field_title', type: 'text' },
            { key: 'icon_type', label: 'field_icon_type', type: 'select', row: 'icon_row', options: [{value:'icon',label:'opt_icon'},{value:'property',label:'opt_property'},{value:'url',label:'opt_url'}] },
            { key: 'icon', label: 'field_icon', type: 'icon_picker', row: 'icon_row', showIf: { icon_type: 'icon' } },
            { key: 'icon_object', label: 'field_icon_object', type: 'object', row: 'icon_row', showIf: { icon_type: 'property' } },
            { key: 'icon_property', label: 'field_icon_property', type: 'property', row: 'icon_row', showIf: { icon_type: 'property' } },
            { key: 'icon_url', label: 'field_icon_url', type: 'text', row: 'icon_row', showIf: { icon_type: 'url' } },
            { key: 'send_mode', label: 'field_send_mode', type: 'select', row: 'send_row', options: [{value:'property',label:'opt_set_property'},{value:'command',label:'opt_command'},{value:'script',label:'opt_script'}] },
            { key: 'object', label: 'field_send_object', type: 'object', row: 'obj_prop', showIf: { send_mode: 'property' } },
            { key: 'property', label: 'field_property', type: 'property', row: 'obj_prop', showIf: { send_mode: 'property' } },
            { key: 'command_prefix', label: 'field_command_prefix', type: 'text', row: 'obj_prop', showIf: { send_mode: 'command' }, placeholder: 'ph_command_prefix' },
            { key: 'script', label: 'field_script', type: 'script', row: 'obj_prop', showIf: { send_mode: 'script' } },
            { key: 'codes', label: 'field_codes', type: 'textarea', rows: 6, placeholder: 'ph_codes' },
        ],
        advanced: [
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'object_alive', label: 'field_alive_flag', type: 'object', row: 'alive_row' },
            { key: 'property_alive', label: 'field_alive_property', type: 'property', row: 'alive_row' },
            { key: 'alive_timeout', label: 'field_alive_timeout', type: 'number', step: 1 },
        ],
    },
    defaults: { icon: 'fas fa-music', icon_type: 'icon', property: 'value', send_mode: 'property', codes: '', width: 320, height: 350, minWidth: 240, minHeight: 330 },
    template: `
        <div class="widget-v-card" :class="{ 'widget-v-card--disabled': aliveDisabled }" :style="cardStyle" style="display:flex;flex-direction:column">
            <div class="widget-v-card__header">
                <img v-if="iconSrc" class="widget-v-card__icon widget-v-card__icon--img" :src="iconSrc" alt=""><i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon"></i>
                <div class="widget-v-card__title">{{ widget.title || t('widget_musicremote') }}</div>
            </div>
            <div class="widget-v-card__body dp-remote__body">
                <button class="dp-remote__power" @click="press('power')" :title="t('rc_power')"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 3.5v8"/><path d="M6.4 7.2a8 8 0 1 0 11.2 0"/></svg></button>
                <div class="dp-remote__transport">
                    <button class="dp-remote__key dp-remote__key--p" @click="press('prev')" :title="t('rc_prev')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 5h3v14H6V5zm13 0v14l-9.5-7L19 5z"/></svg></button>
                    <button class="dp-remote__key dp-remote__key--p dp-remote__key--main" :class="{ 'dp-remote__key--play': playing }" @click="togglePlay" :title="playing ? t('rc_pause') : t('rc_play')"><svg v-if="playing" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M7 5h4v14H7V5zm6 0h4v14h-4V5z"/></svg><svg v-else viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M8 5v14l11-7L8 5z"/></svg></button>
                    <button class="dp-remote__key dp-remote__key--p" @click="press('next')" :title="t('rc_next')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M15 5h3v14h-3V5zM5 5v14l9.5-7L5 5z"/></svg></button>
                </div>
                <div class="dp-remote__row">
                    <button class="dp-remote__key dp-remote__key--wide" @click="press('stop')" :title="t('rc_stop')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><rect x="6" y="6" width="12" height="12" rx="1.5"/></svg></button>
                    <button class="dp-remote__key dp-remote__key--wide" @click="press('pause')" :title="t('rc_pause')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><rect x="7" y="5" width="3.5" height="14" rx="1"/><rect x="13.5" y="5" width="3.5" height="14" rx="1"/></svg></button>
                    <button class="dp-remote__key dp-remote__key--wide" @click="press('eject')" :title="t('rc_eject')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 5l7 8H5l7-8z"/><rect x="5" y="15" width="14" height="3" rx="1"/></svg></button>
                </div>
                <div class="dp-remote__row">
                    <button class="dp-remote__key dp-remote__key--wide" @pointerdown="startHold($event,'vol-')" @pointerleave="stopHold" @click="onHoldClick($event,'vol-')" :title="t('rc_vol_down')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M4 9h3l4-4v14l-4-4H4V9z"/><rect x="13" y="11" width="7" height="2" rx="1"/></svg></button>
                    <button class="dp-remote__key dp-remote__key--wide" @click="press('mute')" :title="t('rc_mute')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M4 9h3l4-4v14l-4-4H4V9z"/><path d="M14 9.5l5.5 5.5M19.5 9.5L14 15" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg></button>
                    <button class="dp-remote__key dp-remote__key--wide" @pointerdown="startHold($event,'vol+')" @pointerleave="stopHold" @click="onHoldClick($event,'vol+')" :title="t('rc_vol_up')"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M4 9h3l4-4v14l-4-4H4V9z"/><rect x="13" y="11" width="7" height="2" rx="1"/><rect x="15.5" y="8.5" width="2" height="7" rx="1"/></svg></button>
                </div>
                <div class="dp-remote__row">
                    <button class="dp-remote__key dp-remote__key--wide" :class="{ 'dp-remote__key--active': src === 'cd' }" @click="selectSrc('cd')">{{ t('rc_cd') }}</button>
                    <button class="dp-remote__key dp-remote__key--wide" :class="{ 'dp-remote__key--active': src === 'usb' }" @click="selectSrc('usb')">{{ t('rc_usb') }}</button>
                    <button class="dp-remote__key dp-remote__key--wide" :class="{ 'dp-remote__key--active': src === 'bt' }" @click="selectSrc('bt')">{{ t('rc_bt') }}</button>
                </div>
                <div class="dp-remote__row">
                    <button class="dp-remote__key dp-remote__key--wide" :class="{ 'dp-remote__key--active': src === 'aux' }" @click="selectSrc('aux')">{{ t('rc_aux') }}</button>
                    <button class="dp-remote__key dp-remote__key--wide" @click="press('mode')">{{ t('rc_mode') }}</button>
                    <button class="dp-remote__key dp-remote__key--wide" @click="press('eq')">{{ t('rc_eq') }}</button>
                </div>
            </div>
        </div>`,
    data() { return { playing: false, src: '', isAlive: true, availTimer: null, holdTimer: null, holdInterval: null, holdRepeated: false }; },
    mounted() {
        if (this.widget.object_alive && this.widget.property_alive) {
            this.checkAlive();
            this.availTimer = setInterval(() => this.checkAlive(), (this.widget.alive_timeout || 3) * 1000);
        }
    },
    beforeUnmount() {
        if (this.availTimer) clearInterval(this.availTimer);
        this.stopHold();
    },
    computed: {
        aliveDisabled() {
            return !!(this.widget.object_alive && this.widget.property_alive && this.isAlive === false);
        },
        cardStyle() {
            const s = {};
            if (this.widget.color) s.backgroundColor = this.widget.color;
            return s;
        },
        codeMap() {
            try { return JSON.parse(this.widget.codes || '{}'); } catch (e) { return {}; }
        }
    },
    methods: {
        async checkAlive() {
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({ object: this.widget.object_alive, property: this.widget.property_alive }));
                this.isAlive = !d.error && String(d.value) !== '0';
            } catch (e) { /* keep current state on transient error */ }
        },
        codeFor(k) {
            const v = this.codeMap[k];
            if (v !== undefined && v !== null && v !== '') return String(v);
            const tv = { power: 'Power', prev: 'Previous', next: 'Next', 'vol+': 'VolumeUp', 'vol-': 'VolumeDown', mute: 'Mute', stop: 'Stop', pause: 'Pause', play: 'PlayPause' };
            return tv[k] || k;
        },
        /* Длительное нажатие: первый шаг отправляется сразу, затем повтор
           раз в секунду, пока кнопка удерживается. Обычный клик = один шаг. */
        startHold(e, k) {
            if (e && e.button) return;
            if (this.aliveDisabled) return;
            this.stopHold();
            this.holdRepeated = false;
            this.send(k);
            this.holdTimer = setTimeout(() => {
                this.holdTimer = null;
                this.holdRepeated = true;
                if (this.aliveDisabled) { this.stopHold(); return; }
                this.send(k);
                this.holdInterval = setInterval(() => {
                    if (this.aliveDisabled) { this.stopHold(); return; }
                    this.send(k);
                }, 500);
            }, 2000);
            window.addEventListener('pointerup', this.stopHold);
            window.addEventListener('pointercancel', this.stopHold);
        },
        stopHold() {
            if (this.holdTimer) { clearTimeout(this.holdTimer); this.holdTimer = null; }
            if (this.holdInterval) { clearInterval(this.holdInterval); this.holdInterval = null; }
            window.removeEventListener('pointerup', this.stopHold);
            window.removeEventListener('pointercancel', this.stopHold);
        },
        onHoldClick(e, k) {
            if (e && e.detail > 0) {
                this.holdRepeated = false;
                return;
            }
            this.send(k);
        },
        async send(k) {
            const code = this.codeFor(k);
            dpClientLog('musicremote', 'debug', 'press ' + k + ' -> ' + code + ' [' + (this.widget.send_mode || 'property') + ']');
            try {
                if (this.widget.send_mode === 'script') {
                    const url = '/api.php/script/' + encodeURIComponent(this.widget.script) + '?' + new URLSearchParams({ key: code });
                    const res = await fetch(url);
                    if (!res.ok) console.error('scriptRun failed:', res.status);
                } else if (this.widget.send_mode === 'command') {
                    await dpAPI('execCommand?' + new URLSearchParams({ command: (this.widget.command_prefix || '') + code }));
                } else if (this.widget.object) {
                    const params = { object: this.widget.object, value: code };
                    if (this.widget.property) params.property = this.widget.property;
                    await dpAPI('setProperty?' + new URLSearchParams(params));
                }
            } catch (e) { console.error(e); }
        },
        press(k) { this.send(k); },
        togglePlay() {
            this.playing = !this.playing;
            this.send(this.playing ? 'play' : 'pause');
        },
        selectSrc(s) {
            this.src = s;
            this.send(s);
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.musicremote = MusicRemoteWidget;