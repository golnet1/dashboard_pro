const SensorWidget = {
    props: ['widget'],
    /* Показания по сокету обновляются на месте: пересоздание карточки на
       каждое новое значение дёргало бы всю панель. */
    wsInPlace: true,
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

            { key: 'sensor_motion', type: 'info', text: 'help_sensor_motion' },
            { key: 'object_motion', label: 'field_object_motion', type: 'object', row: 'motion_row' },
            { key: 'property_motion', label: 'field_property_motion', type: 'property', row: 'motion_row' },

            { key: 'sensor_light', type: 'info', text: 'help_sensor_light' },
            { key: 'object_light', label: 'field_object_light', type: 'object', row: 'light_row' },
            { key: 'property_light', label: 'field_property_light', type: 'property', row: 'light_row' },

            { key: 'sensor_temperature', type: 'info', text: 'help_sensor_temperature' },
            { key: 'object_temperature', label: 'field_object_temperature', type: 'object', row: 'temp_row' },
            { key: 'property_temperature', label: 'field_property_temperature', type: 'property', row: 'temp_row' },

            { key: 'sensor_humidity', type: 'info', text: 'help_sensor_humidity' },
            { key: 'object_humidity', label: 'field_object_humidity', type: 'object', row: 'hum_row' },
            { key: 'property_humidity', label: 'field_property_humidity', type: 'property', row: 'hum_row' },

            { key: 'sensor_gas', type: 'info', text: 'help_sensor_gas' },
            { key: 'object_gas', label: 'field_object_gas', type: 'object', row: 'gas_row' },
            { key: 'property_gas', label: 'field_property_gas', type: 'property', row: 'gas_row' },

            { key: 'sensor_smoke', type: 'info', text: 'help_sensor_smoke' },
            { key: 'object_smoke', label: 'field_object_smoke', type: 'object', row: 'smoke_row' },
            { key: 'property_smoke', label: 'field_property_smoke', type: 'property', row: 'smoke_row' },

            { key: 'sensor_leak', type: 'info', text: 'help_sensor_leak' },
            { key: 'object_leak', label: 'field_object_leak', type: 'object', row: 'leak_row' },
            { key: 'property_leak', label: 'field_property_leak', type: 'property', row: 'leak_row' },

            { key: 'sensor_door', type: 'info', text: 'help_sensor_door' },
            { key: 'object_door', label: 'field_object_door', type: 'object', row: 'door_row' },
            { key: 'property_door', label: 'field_property_door', type: 'property', row: 'door_row' },

            { key: 'sensor_co2', type: 'info', text: 'help_sensor_co2' },
            { key: 'object_co2', label: 'field_object_co2', type: 'object', row: 'co2_row' },
            { key: 'property_co2', label: 'field_property_co2', type: 'property', row: 'co2_row' },

            { key: 'sensor_pressure', type: 'info', text: 'help_sensor_pressure' },
            { key: 'object_pressure', label: 'field_object_pressure', type: 'object', row: 'pressure_row' },
            { key: 'property_pressure', label: 'field_property_pressure', type: 'property', row: 'pressure_row' },
            { key: 'pressure_unit', label: 'field_pressure_unit', type: 'text', row: 'pressure_row', placeholder: 'mmHg' },

            { key: 'sensor_battery', type: 'info', text: 'help_sensor_battery' },
            { key: 'object_battery', label: 'field_object_battery', type: 'object', row: 'battery_row' },
            { key: 'property_battery', label: 'field_property_battery', type: 'property', row: 'battery_row' },

            { key: 'sensor_voltage', type: 'info', text: 'help_sensor_voltage' },
            { key: 'object_voltage', label: 'field_object_voltage', type: 'object', row: 'voltage_row' },
            { key: 'property_voltage', label: 'field_property_voltage', type: 'property', row: 'voltage_row' },

            { key: 'sensor_signal', type: 'info', text: 'help_sensor_signal' },
            { key: 'object_signal', label: 'field_object_signal', type: 'object', row: 'signal_row' },
            { key: 'property_signal', label: 'field_property_signal', type: 'property', row: 'signal_row' },
            { key: 'signal_type', label: 'field_signal_type', type: 'select', row: 'signal_row', options: [{value:'auto',label:'opt_signal_auto'},{value:'percent',label:'opt_signal_percent'},{value:'rssi',label:'opt_signal_rssi'},{value:'lqi',label:'opt_signal_lqi'}] },
        ],
        advanced: [
            { key: 'refresh_interval', label: 'field_refresh_interval', type: 'number', row: 'refresh_row', step: 1 },
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
        ],
    },
    defaults: { icon: 'fas fa-microchip', icon_type: 'icon', height: 300, signal_type: 'auto' },
    template: `
        <div class="widget-v-card" :style="cardStyle">
            <div class="widget-v-card__header">
                <img v-if="iconSrc" class="widget-v-card__icon widget-v-card__icon--img" :src="iconSrc" alt=""><i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon"></i>
                <div class="widget-v-card__title">{{ widget.title || t('widget_sensor') }}</div>
                <div class="widget-v-card__spacer"></div>
                <span v-for="badge in headerBadges" :key="badge.key" :title="badge.title" style="display:inline-flex;align-items:center;gap:4px;flex-shrink:0">
                    <i :class="badge.icon" style="font-size:.9rem" :style="{ color: badge.iconColor }"></i>
                    <span style="font-size:.82rem;font-weight:500;color:var(--on-theme-high);font-variant-numeric:tabular-nums">{{ badge.display }}</span>
                </span>
            </div>
            <div v-show="rows.length || !headerBadges.length" class="widget-v-card__body" style="padding:4px 10px 8px;display:grid;grid-auto-rows:minmax(19px,1fr);gap:1px 10px;flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin">
                <div v-if="rows.length === 0" style="color:var(--on-theme-dim);font-size:.82rem;padding:8px 0">{{ t('sensor_no_data') }}</div>
                <div v-for="row in rows" :key="row.key" :title="row.title || ''" style="display:flex;align-items:center;gap:10px;min-width:0">
                    <i :class="row.icon" style="width:18px;text-align:center;font-size:.92rem;flex-shrink:0" :style="{ color: row.iconColor || 'var(--on-theme-dim)' }"></i>
                    <span style="font-size:.82rem;color:var(--on-theme-mid);flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ row.label }}</span>
                    <span v-if="row.kind === 'boolean'" style="display:flex;align-items:center;gap:6px;flex-shrink:0">
                        <span style="width:9px;height:9px;border-radius:50%;display:inline-block" :style="{ background: row.boolOn ? '#4caf50' : 'var(--on-theme-dim)', boxShadow: row.boolOn ? '0 0 0 3px rgba(76,175,80,.15)' : 'none' }"></span>
                        <span style="font-size:.82rem;font-weight:500" :style="{ color: row.boolOn ? 'var(--on-theme-high)' : 'var(--on-theme-dim)' }">{{ row.display }}</span>
                    </span>
                    <span v-else style="font-size:.9rem;font-weight:500;color:var(--on-theme-high);flex-shrink:0;font-variant-numeric:tabular-nums">{{ row.display }}</span>
                </div>
            </div>
        </div>`,
    data() {
        return { values: {}, timer: null, wsListener: null };
    },
    computed: {
        cardStyle() {
            const s = {};
            if (this.widget.color) s.backgroundColor = this.widget.color;
            return s;
        },
        metricDefs() {
            return [
                { key: 'motion',      label: this.t('sensor_motion'),      icon: 'fas fa-person-walking',   kind: 'boolean',  onText: this.t('sensor_detected'), offText: this.t('sensor_clear') },
                { key: 'light',       label: this.t('sensor_light'),       icon: 'fas fa-sun',              kind: 'number',   unit: ' lx' },
                { key: 'temperature', label: this.t('sensor_temperature'), icon: 'fas fa-temperature-half', kind: 'number',   unit: ' °C' },
                { key: 'humidity',    label: this.t('sensor_humidity'),    icon: 'fas fa-droplet',          kind: 'number',   unit: ' %' },
                { key: 'gas',         label: this.t('sensor_gas'),         icon: 'fas fa-wind',             kind: 'boolean',  onText: this.t('sensor_detected'), offText: this.t('sensor_clear'), danger: true },
                { key: 'smoke',       label: this.t('sensor_smoke'),       icon: 'fas fa-smog',             kind: 'boolean',  onText: this.t('sensor_detected'), offText: this.t('sensor_clear'), danger: true },
                { key: 'leak',        label: this.t('sensor_leak'),        icon: 'fas fa-water',            kind: 'boolean',  onText: this.t('sensor_detected'), offText: this.t('sensor_clear'), danger: true },
                { key: 'door',        label: this.t('sensor_door'),        icon: 'fas fa-door-open',        kind: 'boolean',  onText: this.t('sensor_open'), offText: this.t('sensor_closed') },
                { key: 'co2',         label: this.t('sensor_co2'),         icon: 'fas fa-cloud',            kind: 'number',   unit: ' ppm' },
                { key: 'pressure',    label: this.t('sensor_pressure'),    icon: 'fas fa-gauge',            kind: 'number',   unit: (this.widget.pressure_unit ? ' ' + this.widget.pressure_unit : '') },
                { key: 'battery',     label: this.t('sensor_battery'),     icon: 'fas fa-battery-half',     kind: 'battery',  unit: '%' },
                { key: 'voltage',     label: this.t('sensor_voltage'),     icon: 'fas fa-bolt',             kind: 'number',   unit: ' V' },
                { key: 'signal',      label: this.t('sensor_signal'),      icon: 'fas fa-signal',           kind: 'signal',   unit: '%' },
            ];
        },
        headerKeys() {
            return ['battery', 'signal'];
        },
        headerBadges() {
            const out = [];
            for (const def of this.metricDefs) {
                if (!this.headerKeys.includes(def.key)) continue;
                const obj = this.widget['object_' + def.key];
                const prop = this.widget['property_' + def.key];
                if (!obj || !prop) continue;
                const row = this.buildRow(def);
                row.display = String(row.display).replace(/^--$/, '—');
                out.push(row);
            }
            return out;
        },
        rows() {
            const out = [];
            for (const def of this.metricDefs) {
                if (this.headerKeys.includes(def.key)) continue;
                const obj = this.widget['object_' + def.key];
                const prop = this.widget['property_' + def.key];
                if (!obj || !prop) continue;
                out.push(this.buildRow(def));
            }
            return out;
        }
    },
    mounted() {
        this.loadAll();
        this.timer = setInterval(() => this.loadAll(), window.__dpPollInterval(this.widget, 10));
        this.wsListener = (ev) => {
            const d = ev && ev.detail;
            if (!d || !d.key) return;
            const key = String(d.key).toLowerCase();
            for (const def of this.metricDefs) {
                const obj = this.widget['object_' + def.key];
                const prop = this.widget['property_' + def.key];
                if (obj && prop && key === (obj + '.' + prop).toLowerCase()) {
                    this.load(def);
                    break;
                }
            }
        };
        window.addEventListener('dp-ws-property', this.wsListener);
    },
    beforeUnmount() {
        if (this.timer) clearInterval(this.timer);
        if (this.wsListener) {
            window.removeEventListener('dp-ws-property', this.wsListener);
            this.wsListener = null;
        }
    },
    methods: {
        buildRow(def) {
            const raw = this.values[def.key];
            const row = { ...def, display: '--', boolOn: false, value: raw, title: '', iconColor: '' };
            if (raw === undefined || raw === null || raw === '') {
                if (def.kind === 'battery') row.icon = this.batteryIcon(null);
                if (def.kind === 'signal') row.icon = 'fas fa-signal';
                return row;
            }
            if (def.kind === 'boolean') {
                row.boolOn = this.isOn(raw);
                row.display = row.boolOn ? def.onText : def.offText;
                row.iconColor = row.boolOn ? (def.danger ? '#f44336' : '#4caf50') : 'var(--on-theme-dim)';
            } else if (def.kind === 'battery') {
                const n = this.toNum(raw);
                row.display = n === null ? String(raw) + (String(raw).includes('%') ? '' : '%') : (Math.round(n) + '%');
                row.value = n !== null ? n : raw;
                row.icon = this.batteryIcon(n);
                row.iconColor = this.batteryColor(n);
                row.title = this.t('sensor_battery') + ': ' + row.display;
            } else if (def.kind === 'signal') {
                const info = this.signalInfo(raw);
                row.display = info.quality === null ? (info.source || '--') : (info.quality + '%');
                row.icon = info.icon;
                row.iconColor = info.color;
                row.title = info.title;
            } else {
                const n = this.toNum(raw);
                row.display = (n === null ? String(raw) : this.formatNum(n)) + (def.unit || '');
            }
            return row;
        },
        toNum(v) {
            if (v === null || v === undefined || v === '') return null;
            const n = Number(String(v).replace(',', '.'));
            return Number.isFinite(n) ? n : null;
        },
        formatNum(n) {
            if (Number.isInteger(n)) return String(n);
            return n.toFixed(1).replace(/\.0$/, '');
        },
        isOn(v) {
            if (typeof v === 'boolean') return v;
            if (typeof v === 'number') return v !== 0;
            const s = String(v).trim().toLowerCase();
            return ['1', 'on', 'true', 'yes', 'open', 'opened', 'detected', 'alarm'].includes(s);
        },
        batteryIcon(n) {
            if (n === null) return 'fas fa-battery-half';
            if (n <= 10) return 'fas fa-battery-empty';
            if (n <= 35) return 'fas fa-battery-quarter';
            if (n <= 60) return 'fas fa-battery-half';
            if (n <= 85) return 'fas fa-battery-three-quarters';
            return 'fas fa-battery-full';
        },
        batteryColor(n) {
            if (n === null) return 'var(--on-theme-dim)';
            if (n <= 15) return '#f44336';
            if (n <= 35) return '#ff9800';
            return '#4caf50';
        },
        signalInfo(raw) {
            const txt = String(raw).trim();
            const n = this.toNum(raw);
            let mode = String(this.widget.signal_type || 'auto');
            if (mode === 'auto' && n !== null) {
                if (n < 0) mode = 'rssi';
                else if (n <= 100) mode = 'percent';
                else mode = 'lqi';
            }
            let quality = null;
            let source = txt;
            if (n !== null) {
                if (mode === 'rssi') {
                    /* RSSI в dBm: -50 ≈ отлично, -100 ≈ связи нет. */
                    quality = Math.round(2 * (n + 100));
                    source = n + ' dBm';
                } else if (mode === 'lqi') {
                    /* Zigbee LQI обычно 0–255; некоторые шлюзы уже отдают 0–100. */
                    quality = n > 100 ? Math.round(n * 100 / 255) : Math.round(n);
                    source = 'LQI ' + n;
                } else {
                    quality = Math.round(n);
                    source = n + '%';
                }
                quality = Math.max(0, Math.min(100, quality));
            } else if (txt) {
                const levels = {
                    excellent: 100, good: 80, normal: 70, fair: 55, average: 55,
                    weak: 35, poor: 25, bad: 10, none: 0, no_signal: 0,
                };
                const key = txt.toLowerCase().replace(/\s+/g, '_');
                if (levels[key] !== undefined) quality = levels[key];
            }
            const isRssi = mode === 'rssi';
            let color = 'var(--on-theme-dim)';
            if (quality !== null) {
                if (quality >= 70) color = '#4caf50';
                else if (quality >= 40) color = '#ff9800';
                else color = '#f44336';
            }
            return {
                quality,
                icon: isRssi ? 'fas fa-wifi' : 'fas fa-signal',
                color,
                source,
                title: txt
                    ? this.t('sensor_signal') + ': ' + source + (quality !== null ? ' (' + quality + '%)' : '')
                    : '',
            };
        },
        async load(def) {
            const obj = this.widget['object_' + def.key];
            const prop = this.widget['property_' + def.key];
            if (!obj || !prop) return;
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({ object: obj, property: prop }));
                if (!d.error && d.value !== undefined) this.values[def.key] = d.value;
            } catch (e) { /* silent */ }
        },
        async loadAll() {
            const tasks = [];
            for (const def of this.metricDefs) {
                const obj = this.widget['object_' + def.key];
                const prop = this.widget['property_' + def.key];
                if (obj && prop) tasks.push(this.load(def));
            }
            if (tasks.length) await Promise.all(tasks);
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.sensor = SensorWidget;
