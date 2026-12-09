const ThermostatWidget = {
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
            { key: 'object', label: 'field_object', type: 'object', row: 'obj_prop' },
            { key: 'property', label: 'field_property', type: 'property', row: 'obj_prop' },
            { key: 'object_switch_obj', label: 'field_switch_object', type: 'method_object', parent: 'object_switch', row: 'm_switch' },
            { key: 'object_switch', label: 'field_switch_method', type: 'method', parent: 'object_switch', row: 'm_switch' },
            { key: 'object_on_obj', label: 'field_on_object', type: 'method_object', parent: 'object_on', row: 'm_on' },
            { key: 'object_on', label: 'field_on_method', type: 'method', parent: 'object_on', row: 'm_on' },
            { key: 'object_off_obj', label: 'field_off_object', type: 'method_object', parent: 'object_off', row: 'm_off' },
            { key: 'object_off', label: 'field_off_method', type: 'method', parent: 'object_off', row: 'm_off' },
            { key: 'object_current', label: 'field_object_current', type: 'object', row: 'temp_current' },
            { key: 'property_current', label: 'field_property_current', type: 'property', row: 'temp_current' },
            { key: 'object_target', label: 'field_object_target', type: 'object', row: 'temp_target' },
            { key: 'property_target', label: 'field_property_target', type: 'property', row: 'temp_target' },
            { key: 'min', label: 'field_min', type: 'number', default: 5, row: 'range' },
            { key: 'max', label: 'field_max', type: 'number', default: 35, row: 'range' },
            { key: 'decimals', label: 'field_rounding', type: 'number', default: 0, min: 0, max: 3, step: 1, row: 'range' },
        ],
        advanced: [
            { key: 'refresh_interval', label: 'field_refresh_interval', type: 'number', row: 'refresh_row', step: 1 },
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'active_color', label: 'field_active_color', type: 'color', row: 'active_row', default: '#1976d2' },
            { key: 'object_alive', label: 'field_alive_flag', type: 'object', row: 'alive_row' },
            { key: 'property_alive', label: 'field_alive_property', type: 'property', row: 'alive_row' },
            { key: 'alive_timeout', label: 'field_alive_timeout', type: 'number', step: 1 },
            { key: 'background', label: 'field_icon_bg', type: 'checkbox', row: 'icon_hl' },
            { key: 'round', label: 'field_icon_round', type: 'checkbox', row: 'icon_hl' },
            { key: 'view_history', label: 'field_view_history', type: 'switch', row: 'hist_row', default: false },
            { key: 'history_color', label: 'field_history_color', type: 'color', row: 'hist_row', showIf: { view_history: true } },
        ],
    },
    defaults: { icon: 'fas fa-thermometer-half', icon_type: 'icon', min: 5, max: 35, decimals: 0, background: false, round: false, height: 140, active_color: '#1976d2', view_history: false, history_color: '#1976d2' },
    template: `
        <div class="widget-v-card" :class="{ 'widget-v-card--disabled': aliveDisabled, 'widget-v-card--clickable': widget.view_history }" :style="cardStyle" style="display:flex;flex-direction:column" @click="onHistClick">
            <div class="widget-v-card__header">
                <img v-if="iconSrc" class="widget-v-card__icon widget-v-card__icon--img" :src="iconSrc" alt="" :style="iconActiveStyle" style="width:35px;height:35px;padding:0;object-fit:contain"><i v-else-if="iconType === 'icon' && widget.icon" class="widget-v-card__icon" :class="[widget.icon, iconHlClass]" :style="iconActiveStyle" style="display:inline-flex;align-items:center;justify-content:center;width:35px;height:35px;padding:0"></i>
                <div class="widget-v-card__title">{{ widget.title || t('widget_thermostat') }}</div>
                <div class="widget-v-card__spacer"></div>
                <div class="v-input--switch" :class="{ 'input--is-checked': isOn }" :style="aliveDisabled ? 'opacity:.4;pointer-events:none' : ''" @click.stop="toggle">
                    <div class="v-input--switch__track" :style="switchTrackStyle"><div class="v-input--switch__thumb" :style="switchThumbStyle"></div></div>
                </div>
            </div>
            <div class="widget-v-card__body" style="padding:8px 12px 12px;display:flex;flex-direction:column;align-items:center;gap:8px">
                <div style="display:flex;align-items:center;gap:16px">
                    <button @click.stop="adjustTarget(-1)" :disabled="loading || aliveDisabled" style="width:36px;height:36px;border-radius:50%;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.05);color:rgba(255,255,255,.8);font-size:1.2rem;cursor:pointer;display:flex;align-items:center;justify-content:center">−</button>
                    <div style="text-align:center">
                        <div style="font-size:2.2rem;font-weight:300;color:rgba(255,255,255,.87)">{{ targetText }}</div>
                        <div style="font-size:.7rem;color:rgba(255,255,255,.4)">°C</div>
                    </div>
                    <button @click.stop="adjustTarget(1)" :disabled="loading || aliveDisabled" style="width:36px;height:36px;border-radius:50%;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.05);color:rgba(255,255,255,.8);font-size:1.2rem;cursor:pointer;display:flex;align-items:center;justify-content:center">+</button>
                </div>
                <div v-if="currentTemp !== null" style="font-size:.8rem;color:rgba(255,255,255,.5)">{{ t('current_label') }} {{ currentText }}°C</div>
            </div>
            <div v-if="loading" class="widget-v-card__loading"><div class="v-progress-linear v-progress-linear--active"><div class="v-progress-linear__determinate" style="width:100%"></div></div></div>
        </div>`,
    data() {
        const st = (this.widget && window.__dpWidgetState[this.widget.id]) || {};
        return { target: st.target || 22, currentTemp: null, isOn: !!st.isOn, loading: false, timer: null, isAlive: true, availTimer: null, _toggleUntil: 0 };
    },
    computed: {
        aliveDisabled() {
            /* Строго boolean: пустые поля доступности давали '' вместо false,
               а :disabled="loading || aliveDisabled" превращал это в disabled=""
               и навсегда блокировал кнопки настройки температуры. */
            return !!(this.widget.object_alive && this.widget.property_alive && this.isAlive === false);
        },
        iconHlClass() {
            if (!this.widget.background || !this.isOn) return '';
            return this.widget.round ? 'widget-v-card__icon--hl widget-v-card__icon--hl--round' : 'widget-v-card__icon--hl';
        },
        activeColor() {
            return (this.widget.active_color || '').trim();
        },
        iconActiveStyle() {
            if (!this.widget.background || !this.isOn || !this.activeColor) return {};
            return { backgroundColor: this.colorWithAlpha(this.activeColor, 0.5) };
        },
        switchTrackStyle() {
            if (!this.isOn || !this.activeColor) return {};
            return { backgroundColor: this.colorWithAlpha(this.activeColor, 0.5) };
        },
        switchThumbStyle() {
            if (!this.isOn || !this.activeColor) return {};
            return { backgroundColor: this.activeColor };
        },
        cardStyle() {
            const s = {};
            if (this.widget.color) s.backgroundColor = this.widget.color;
            return s;
        },
        /* Сколько знаков показывать после запятой. 0 — целое число.
           Старые виджеты без этого поля ведут себя как раньше. */
        decimalsCount() {
            const n = Number(this.widget.decimals);
            if (!Number.isFinite(n)) return 0;
            return Math.max(0, Math.min(3, Math.round(n)));
        },
        targetText() {
            const n = Number(this.target);
            const d = this.decimalsCount;
            return (Number.isFinite(n) ? this.roundTo(n, d) : 0).toFixed(d);
        },
        currentText() {
            const n = Number(this.currentTemp);
            const d = this.decimalsCount;
            return Number.isFinite(n) ? this.roundTo(n, d).toFixed(d) : '';
        }
    },
    mounted() {
        this.poll();
        this.timer = setInterval(() => this.poll(), window.__dpPollInterval(this.widget, 3));
        if (this.widget.object_alive && this.widget.property_alive) {
            this.checkAlive();
            this.availTimer = setInterval(() => this.checkAlive(), (this.widget.alive_timeout || 3) * 1000);
        }
    },
    beforeUnmount() {
        if (this.timer) clearInterval(this.timer);
        if (this.availTimer) clearInterval(this.availTimer);
    },
    methods: {
        colorWithAlpha(color, alpha) {
            const c = String(color || '').trim();
            if (!c) return '';
            let hex = c;
            if (/^#[0-9a-f]{3}$/i.test(hex)) {
                hex = '#' + hex[1] + hex[1] + hex[2] + hex[2] + hex[3] + hex[3];
            }
            if (/^#[0-9a-f]{6}$/i.test(hex)) {
                const r = parseInt(hex.slice(1, 3), 16);
                const g = parseInt(hex.slice(3, 5), 16);
                const b = parseInt(hex.slice(5, 7), 16);
                return 'rgba(' + r + ',' + g + ',' + b + ',' + alpha + ')';
            }
            const m = c.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
            if (m) return 'rgba(' + m[1] + ',' + m[2] + ',' + m[3] + ',' + alpha + ')';
            return c;
        },
        /* история — по текущей температуре; если её нет, по заданной */
        histSource() {
            if (this.widget.object_current) return { object: this.widget.object_current, property: this.widget.property_current || '' };
            if (this.widget.object_target) return { object: this.widget.object_target, property: this.widget.property_target || '' };
            return { object: this.widget.object_value || this.widget.object || '', property: this.widget.property || '' };
        },
        uiState() {
            const id = this.widget && this.widget.id;
            if (!id) return null;
            return window.__dpWidgetState[id] || (window.__dpWidgetState[id] = {});
        },
        async poll() {
            this.loadState();
            this.loadTemp();
            if (this.widget.object_alive && this.widget.property_alive) this.checkAlive();
        },
        statusSource() {
            return {
                object: this.widget.object_value || this.widget.object || this.widget.object_status || '',
                property: this.widget.property || this.widget.property_status || 'status'
            };
        },
        async loadState() {
            const src = this.statusSource();
            if (!src.object) return;
            if (Date.now() < this._toggleUntil) return;
            try {
                const params = src.property ? { object: src.object, property: src.property } : { object: src.object };
                const d = await dpAPI('getProperty?' + new URLSearchParams(params));
                if (!d.error && d.value !== undefined) {
                    const val = typeof d.value === 'string' ? d.value : String(d.value);
                    this.isOn = val === '1' || val === 'ON' || val === 'true';
                    const st = this.uiState();
                    if (st) st.isOn = this.isOn;
                }
            } catch(e) {}
        },
        async loadTemp() {
            if (this.widget.object_current) {
                try {
                    const params = this.widget.property_current ? { object: this.widget.object_current, property: this.widget.property_current } : { object: this.widget.object_current };
                    const d = await dpAPI('getProperty?' + new URLSearchParams(params));
                    if (!d.error && d.value !== undefined) {
                        const v = parseFloat(d.value);
                        if (!isNaN(v)) this.currentTemp = v;
                    }
                } catch(e) {}
            }
            if (this.widget.object_target) {
                try {
                    const params = this.widget.property_target ? { object: this.widget.object_target, property: this.widget.property_target } : { object: this.widget.object_target };
                    const d = await dpAPI('getProperty?' + new URLSearchParams(params));
                    if (!d.error && d.value !== undefined) {
                        this.target = parseFloat(d.value) || 22;
                        const st = this.uiState();
                        if (st) st.target = this.target;
                    }
                } catch(e) {}
            }
        },
        async toggle() {
            if (this.loading || this.aliveDisabled) return;
            this.loading = true;
            const next = !this.isOn;
            this._toggleUntil = window.__dpWsLive ? 0 : Date.now() + 4000;
            const src = this.statusSource();
            if (this.widget.object_switch) {
                const p = this.widget.object_switch.split('/');
                await dpAPI('method/' + p[0] + (p[1] ? '/' + p[1] : ''));
            } else if (this.widget.object_on && this.widget.object_off) {
                const pon = this.widget.object_on.split('/');
                const poff = this.widget.object_off.split('/');
                const p = next ? pon : poff;
                await dpAPI('method/' + p[0] + (p[1] ? '/' + p[1] : ''));
            } else {
                await dpAPI('setProperty?' + new URLSearchParams({
                    object: src.object, property: src.property || 'status', value: next ? '1' : '0'
                }));
            }
            this.isOn = next;
            const st = this.uiState();
            if (st) st.isOn = next;
            this.loading = false;
        },
        roundTo(value, digits) {
            const factor = Math.pow(10, digits);
            return Math.round(value * factor) / factor;
        },
        async adjustTarget(delta) {
            if (this.loading || this.aliveDisabled) return;
            this.loading = true;
            const obj = this.widget.object_target;
            const prop = this.widget.property_target;
            if (obj) {
                const decimals = this.decimalsCount;
                /* Точность — это и шаг кнопок: при одном знаке после запятой
                   кнопки меняют температуру на 0.1, при двух — на 0.01.
                   Без знаков шаг остаётся 1. */
                const step = 1 / Math.pow(10, decimals);
                /* Считаем от того же округлённого значения, которое видно на
                   экране: иначе на пограничных числах кнопка перескакивала бы
                   не на один шаг, а на два. */
                const base = this.roundTo(this.target, decimals);
                this.target = this.roundTo(Math.min(Math.max(base + delta * step, this.widget.min || 5), this.widget.max || 35), decimals);
                /* Сохраняем сразу: WebSocket может перемонтировать виджет, пока
                   идёт запись, и новый экземпляр должен взять уже новое значение. */
                const st = this.uiState();
                if (st) st.target = this.target;
                try {
                    const params = prop ? { object: obj, property: prop, value: String(this.target) } : { object: obj, value: String(this.target) };
                    await dpAPI('setProperty?' + new URLSearchParams(params));
                } catch(e) {}
            }
            this.loading = false;
        },
        async checkAlive() {
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({ object: this.widget.object_alive, property: this.widget.property_alive }));
                this.isAlive = !d.error && String(d.value) !== '0';
            } catch (e) { /* keep current state on transient error */ }
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.thermostat = ThermostatWidget;