/* Семисегментная индикация как на старых электронных часах: каждая цифра
   собрана из семи сегментов, погасшие остаются едва заметными. */
const ElectricMeterSevenSeg = {
    props: {
        value: { default: null },
        digits: { type: Number, default: 2 },
        height: { type: Number, default: 56 }
    },
    computed: {
        chars() {
            let text;
            if (this.value === undefined || this.value === null || this.value === '') {
                text = '-';
            } else {
                const n = Number(this.value);
                text = Number.isFinite(n) ? n.toFixed(this.digits) : '-';
            }
            const map = {
                '0': 'abcdef', '1': 'bc', '2': 'abged', '3': 'abgcd', '4': 'fgbc',
                '5': 'afgcd', '6': 'afgecd', '7': 'abc', '8': 'abcdefg', '9': 'abcdfg',
                '-': 'g', ' ': ''
            };
            return text.split('').map(ch => {
                if (ch === '.' || ch === ',') return { dot: true };
                return { dot: false, segs: map[ch] !== undefined ? map[ch] : '' };
            });
        }
    },
    methods: {
        has(ch, seg) { return ch.segs.indexOf(seg) >= 0; }
    },
    template: `
        <span class="dp-seg" :style="{ '--seg-h': height + 'px' }">
            <template v-for="(ch, i) in chars" :key="i">
                <i v-if="ch.dot" class="dp-seg__dot"></i>
                <svg v-else class="dp-seg__char" viewBox="0 0 64 100" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                    <line x1="12" y1="10" x2="48" y2="10" class="dp-seg__seg" :class="{ 'is-on': has(ch, 'a') }"></line>
                    <line x1="50" y1="14" x2="50" y2="48" class="dp-seg__seg" :class="{ 'is-on': has(ch, 'b') }"></line>
                    <line x1="50" y1="52" x2="50" y2="86" class="dp-seg__seg" :class="{ 'is-on': has(ch, 'c') }"></line>
                    <line x1="12" y1="90" x2="48" y2="90" class="dp-seg__seg" :class="{ 'is-on': has(ch, 'd') }"></line>
                    <line x1="10" y1="52" x2="10" y2="86" class="dp-seg__seg" :class="{ 'is-on': has(ch, 'e') }"></line>
                    <line x1="10" y1="14" x2="10" y2="48" class="dp-seg__seg" :class="{ 'is-on': has(ch, 'f') }"></line>
                    <line x1="12" y1="50" x2="48" y2="50" class="dp-seg__seg" :class="{ 'is-on': has(ch, 'g') }"></line>
                </svg>
            </template>
        </span>`
};

const ElectricMeterWidget = {
    props: ['widget'],
    components: { 'em-seven-seg': ElectricMeterSevenSeg },
    tabs: [
        { key: 'main', label: 'tab_main', fields: 'params' },
        { key: 'advanced', label: 'tab_advanced', fields: 'advanced' },
    ],
    fields: {
        params: [
            { key: 'title', label: 'field_title', type: 'text' },
            { key: 'icon_type', label: 'field_icon_type', type: 'select', row: 'em_icon_row', options: [{value:'icon',label:'opt_icon'},{value:'url',label:'opt_url'}] },
            { key: 'icon', label: 'field_icon', type: 'icon_picker', row: 'em_icon_row', showIf: { icon_type: 'icon' } },
            { key: 'icon_url', label: 'field_icon_url', type: 'text', row: 'em_icon_row', showIf: { icon_type: 'url' } },

            { key: 'phases', label: 'field_em_phases', type: 'select', row: 'em_mode_row', options: [{value:'1',label:'opt_em_1phase'},{value:'3',label:'opt_em_3phase'}] },
            { key: 'tariffs', label: 'field_em_tariffs', type: 'select', row: 'em_mode_row', options: [{value:'1',label:'opt_em_tariff1'},{value:'2',label:'opt_em_tariff2'},{value:'3',label:'opt_em_tariff3'}] },
            { key: 'auto_cycle', label: 'field_em_auto_cycle', type: 'number', row: 'em_cycle_row', min: 0, step: 1, default: 0 },

            { key: 'em_main', type: 'info', text: 'help_em_main' },
            { key: 'object', label: 'field_em_total_object', type: 'object', row: 'em_total_row' },
            { key: 'property', label: 'field_em_total', type: 'property', row: 'em_total_row' },

            { key: 'object_t1', label: 'field_em_t1_object', type: 'object', row: 'em_t1_row', showIf: { tariffs: ['2','3'] } },
            { key: 'property_t1', label: 'field_em_t1', type: 'property', row: 'em_t1_row', showIf: { tariffs: ['2','3'] } },
            { key: 'object_t2', label: 'field_em_t2_object', type: 'object', row: 'em_t2_row', showIf: { tariffs: ['2','3'] } },
            { key: 'property_t2', label: 'field_em_t2', type: 'property', row: 'em_t2_row', showIf: { tariffs: ['2','3'] } },
            { key: 'object_t3', label: 'field_em_t3_object', type: 'object', row: 'em_t3_row', showIf: { tariffs: '3' } },
            { key: 'property_t3', label: 'field_em_t3', type: 'property', row: 'em_t3_row', showIf: { tariffs: '3' } },

            { key: 'em_elec', type: 'info', text: 'help_em_elec' },
            { key: 'object_voltage', label: 'field_em_voltage_object', type: 'object', row: 'em_v1_row', showIf: { phases: '1' } },
            { key: 'property_voltage', label: 'field_em_voltage', type: 'property', row: 'em_v1_row', showIf: { phases: '1' } },
            { key: 'object_current', label: 'field_em_current_object', type: 'object', row: 'em_c1_row', showIf: { phases: '1' } },
            { key: 'property_current', label: 'field_em_current', type: 'property', row: 'em_c1_row', showIf: { phases: '1' } },

            { key: 'object_voltage_l1', label: 'field_em_voltage_l1_object', type: 'object', row: 'em_vl1_row', showIf: { phases: '3' } },
            { key: 'property_voltage_l1', label: 'field_em_voltage_l1', type: 'property', row: 'em_vl1_row', showIf: { phases: '3' } },
            { key: 'object_voltage_l2', label: 'field_em_voltage_l2_object', type: 'object', row: 'em_vl2_row', showIf: { phases: '3' } },
            { key: 'property_voltage_l2', label: 'field_em_voltage_l2', type: 'property', row: 'em_vl2_row', showIf: { phases: '3' } },
            { key: 'object_voltage_l3', label: 'field_em_voltage_l3_object', type: 'object', row: 'em_vl3_row', showIf: { phases: '3' } },
            { key: 'property_voltage_l3', label: 'field_em_voltage_l3', type: 'property', row: 'em_vl3_row', showIf: { phases: '3' } },

            { key: 'object_current_l1', label: 'field_em_current_l1_object', type: 'object', row: 'em_cl1_row', showIf: { phases: '3' } },
            { key: 'property_current_l1', label: 'field_em_current_l1', type: 'property', row: 'em_cl1_row', showIf: { phases: '3' } },
            { key: 'object_current_l2', label: 'field_em_current_l2_object', type: 'object', row: 'em_cl2_row', showIf: { phases: '3' } },
            { key: 'property_current_l2', label: 'field_em_current_l2', type: 'property', row: 'em_cl2_row', showIf: { phases: '3' } },
            { key: 'object_current_l3', label: 'field_em_current_l3_object', type: 'object', row: 'em_cl3_row', showIf: { phases: '3' } },
            { key: 'property_current_l3', label: 'field_em_current_l3', type: 'property', row: 'em_cl3_row', showIf: { phases: '3' } },

            { key: 'object_power', label: 'field_em_power_object', type: 'object', row: 'em_p_row' },
            { key: 'property_power', label: 'field_em_power', type: 'property', row: 'em_p_row' },
            { key: 'object_power_l1', label: 'field_em_power_l1_object', type: 'object', row: 'em_pl1_row', showIf: { phases: '3' } },
            { key: 'property_power_l1', label: 'field_em_power_l1', type: 'property', row: 'em_pl1_row', showIf: { phases: '3' } },
            { key: 'object_power_l2', label: 'field_em_power_l2_object', type: 'object', row: 'em_pl2_row', showIf: { phases: '3' } },
            { key: 'property_power_l2', label: 'field_em_power_l2', type: 'property', row: 'em_pl2_row', showIf: { phases: '3' } },
            { key: 'object_power_l3', label: 'field_em_power_l3_object', type: 'object', row: 'em_pl3_row', showIf: { phases: '3' } },
            { key: 'property_power_l3', label: 'field_em_power_l3', type: 'property', row: 'em_pl3_row', showIf: { phases: '3' } },

            { key: 'object_freq', label: 'field_em_freq_object', type: 'object', row: 'em_f_row' },
            { key: 'property_freq', label: 'field_em_freq', type: 'property', row: 'em_f_row' },
            { key: 'object_pf', label: 'field_em_pf_object', type: 'object', row: 'em_pf_row' },
            { key: 'property_pf', label: 'field_em_pf', type: 'property', row: 'em_pf_row' },
            { key: 'object_reactive', label: 'field_em_reactive_object', type: 'object', row: 'em_q_row' },
            { key: 'property_reactive', label: 'field_em_reactive', type: 'property', row: 'em_q_row' },
        ],
        advanced: [
            { key: 'refresh_interval', label: 'field_refresh_interval', type: 'number', row: 'refresh_row', step: 1 },
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'show_updated', label: 'em_show_updated', type: 'checkbox', default: true },
        ],
    },
    defaults: {
        icon: 'fas fa-bolt',
        icon_type: 'icon',
        phases: '1',
        tariffs: '1',
        auto_cycle: 0,
        show_updated: true,
        width: 320, height: 240, minWidth: 280, minHeight: 210
    },
    template: `
        <div class="widget-v-card widget-v-card--electricmeter" :style="cardStyle" style="display:flex;flex-direction:column">
            <div class="widget-v-card__header">
                <img v-if="iconType === 'url' && widget.icon_url" class="widget-v-card__icon widget-v-card__icon--img" :src="widget.icon_url" alt="">
                <i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon dp-em__header-icon"></i>
                <div class="widget-v-card__title">{{ widget.title || t('widget_electricmeter') }}</div>
                <div class="dp-em__badges">
                    <span class="dp-em__badge">{{ phases }}P</span>
                    <span v-if="tariffs > 1" class="dp-em__badge">{{ tariffs }}T</span>
                </div>
            </div>
            <div class="widget-v-card__body dp-em__body">
                <div class="dp-em__display">
                    <div class="dp-em__screen-top">
                        <span class="dp-em__screen-label">{{ currentScreen.label }}</span>
                        <span v-if="currentScreen.sub" class="dp-em__screen-sub">{{ currentScreen.sub }}</span>
                    </div>
                    <div v-if="currentScreen.type === 'single'" class="dp-em__reading">
                        <em-seven-seg :value="currentScreen.value" :digits="currentScreen.digits" :height="readingHeight"></em-seven-seg>
                        <span v-if="currentScreen.unit" class="dp-em__unit" :style="{ fontSize: Math.max(10, Math.round(readingHeight * 0.28)) + 'px' }">{{ currentScreen.unit }}</span>
                    </div>
                    <div v-else-if="currentScreen.type === 'power'" class="dp-em__power">
                        <div class="dp-em__reading">
                            <em-seven-seg :value="currentScreen.value" :digits="currentScreen.digits" :height="readingHeight"></em-seven-seg>
                            <span v-if="currentScreen.unit" class="dp-em__unit" :style="{ fontSize: Math.max(10, Math.round(readingHeight * 0.28)) + 'px' }">{{ currentScreen.unit }}</span>
                        </div>
                        <div v-if="currentScreen.rows && currentScreen.rows.length" class="dp-em__phases">
                            <span v-for="(row, i) in currentScreen.rows" :key="i" class="dp-em__phase">
                                <span class="dp-em__phase-label" :style="{ fontSize: Math.max(7, Math.round(phaseSegHeight * 0.5)) + 'px' }">{{ row.label }}</span>
                                <em-seven-seg :value="row.value" :digits="row.digits" :height="phaseSegHeight"></em-seven-seg>
                            </span>
                        </div>
                    </div>
                    <div v-else class="dp-em__grid" :class="'dp-em__grid--' + currentScreen.rows.length">
                        <div v-for="(row, i) in currentScreen.rows" :key="i" class="dp-em__row">
                            <span class="dp-em__row-label" :style="{ fontSize: Math.min(16, Math.max(7, Math.round(rowSegHeight * 0.55))) + 'px' }">{{ row.label }}</span>
                            <span class="dp-em__row-value">
                                <em-seven-seg :value="row.value" :digits="row.digits" :height="rowSegHeight"></em-seven-seg>
                                <small v-if="row.unit" :style="{ fontSize: Math.max(8, Math.round(rowSegHeight * 0.42)) + 'px' }">{{ row.unit }}</small>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="dp-em__footer">
                    <div class="dp-em__dots">
                        <span v-for="(s, i) in screens" :key="s.key" class="dp-em__dot" :class="{ 'is-active': i === screenIndex }" :title="s.label"></span>
                    </div>
                    <span v-if="autoCycleSec > 0" class="dp-em__auto" :title="t('em_auto_hint')"><i class="fas fa-clock"></i>{{ autoCycleSec }}s</span>
                    <button type="button" class="dp-em__btn" :title="t('em_next')" @click.stop="nextScreen(true)">
                        <i class="fas fa-sync-alt"></i><span>{{ t('em_next') }}</span>
                    </button>
                </div>
                <div v-if="updatedAt && showUpdated" class="dp-em__updated">{{ t('em_updated') }} {{ updatedText }}</div>
            </div>
        </div>`,
    data() {
        const st = (this.widget && window.__dpWidgetState[this.widget.id]) || {};
        return {
            values: { ...(st.values || {}) },
            updatedAt: st.updatedAt || null,
            screenIndex: st.screenIndex || 0,
            pollTimer: null,
            cycleTimer: null,
            boxW: Number(this.widget && this.widget.width) || 320,
            boxH: Number(this.widget && this.widget.height) || 240
        };
    },
    computed: {
        phases() { return String(this.widget.phases) === '3' ? 3 : 1; },
        tariffs() {
            const t = parseInt(this.widget.tariffs, 10);
            return t === 3 ? 3 : t === 2 ? 2 : 1;
        },
        iconType() { return this.widget.icon_type || 'icon'; },
        cardStyle() {
            const s = {};
            if (this.widget.color) s.backgroundColor = this.widget.color;
            if (this.widget.bg_image) s.backgroundImage = 'url("' + this.widget.bg_image + '")';
            return s;
        },
        showUpdated() {
            const v = this.widget.show_updated;
            return v === undefined || v === null || v === '' || v === true || v === 'true' || v === '1' || v === 1;
        },
        autoCycleSec() {
            const sec = parseInt(this.widget.auto_cycle, 10);
            return Number.isFinite(sec) && sec > 0 ? sec : 0;
        },
        readingHeight() {
            const sc = this.currentScreen;
            const w = this.boxW || 320;
            const h = this.boxH || 240;
            const factor = this.segFactor(sc && sc.value, sc && sc.digits);
            const byW = Math.max(48, w - 112) / factor;
            /* на составном экране мощности под крупным числом ещё идёт строка
               фаз — оставляем под неё место, чтобы число не вылезало */
            const reserve = (sc && sc.type === 'power' && sc.rows && sc.rows.length) ? 30 : 0;
            const byH = Math.max(28, h - 150 - reserve);
            return Math.round(Math.max(16, Math.min(byW, byH, 120)));
        },
        phaseSegHeight() {
            return Math.max(9, Math.min(22, Math.round(this.readingHeight * 0.34)));
        },
        rowSegHeight() {
            const rows = (this.currentScreen && this.currentScreen.rows) || [];
            const n = rows.length || 1;
            const w = this.boxW || 320;
            const h = this.boxH || 240;
            const byH = (Math.max(24, h - 157) - (n - 1) * 4) / n;
            const maxFactor = rows.reduce((m, r) => Math.max(m, this.segFactor(r.value, r.digits)), 1);
            const byW = Math.max(48, w - 145) / maxFactor;
            return Math.round(Math.max(10, Math.min(byH, byW, 52)));
        },
        screens() {
            const list = [];
            const total = this.readValue(this.widget.object, this.widget.property);
            list.push({ key: 'total', label: this.t('em_total'), type: 'single', value: total, unit: 'kWh', digits: 2 });

            if (this.tariffs > 1) {
                const rows = [
                    { label: 'T1', value: this.readValue(this.widget.object_t1, this.widget.property_t1), unit: 'kWh', digits: 2 },
                    { label: 'T2', value: this.readValue(this.widget.object_t2, this.widget.property_t2), unit: 'kWh', digits: 2 }
                ];
                if (this.tariffs > 2) rows.push({ label: 'T3', value: this.readValue(this.widget.object_t3, this.widget.property_t3), unit: 'kWh', digits: 2 });
                list.push({ key: 'tariffs', label: this.t('em_tariffs'), type: 'multi', rows });
            }

            if (this.hasVoltage) {
                if (this.phases === 3) {
                    list.push({ key: 'voltage', label: this.t('em_voltage'), type: 'multi', rows: [
                        { label: 'L1', value: this.readValue(this.widget.object_voltage_l1, this.widget.property_voltage_l1), unit: 'V', digits: 1 },
                        { label: 'L2', value: this.readValue(this.widget.object_voltage_l2, this.widget.property_voltage_l2), unit: 'V', digits: 1 },
                        { label: 'L3', value: this.readValue(this.widget.object_voltage_l3, this.widget.property_voltage_l3), unit: 'V', digits: 1 }
                    ]});
                } else {
                    list.push({ key: 'voltage', label: this.t('em_voltage'), type: 'single', value: this.readValue(this.widget.object_voltage, this.widget.property_voltage), unit: 'V', digits: 1 });
                }
            }

            if (this.hasCurrent) {
                if (this.phases === 3) {
                    list.push({ key: 'current', label: this.t('em_current'), type: 'multi', rows: [
                        { label: 'L1', value: this.readValue(this.widget.object_current_l1, this.widget.property_current_l1), unit: 'A', digits: 2 },
                        { label: 'L2', value: this.readValue(this.widget.object_current_l2, this.widget.property_current_l2), unit: 'A', digits: 2 },
                        { label: 'L3', value: this.readValue(this.widget.object_current_l3, this.widget.property_current_l3), unit: 'A', digits: 2 }
                    ]});
                } else {
                    list.push({ key: 'current', label: this.t('em_current'), type: 'single', value: this.readValue(this.widget.object_current, this.widget.property_current), unit: 'A', digits: 2 });
                }
            }

            if (this.hasFreq) {
                list.push({ key: 'freq', label: this.t('em_freq'), type: 'single', value: this.readValue(this.widget.object_freq, this.widget.property_freq), unit: 'Hz', digits: 2 });
            }

            if (this.hasPower) {
                const phaseRows = [];
                if (this.phases === 3) {
                    if (this.cfgPair('object_power_l1', 'property_power_l1')) phaseRows.push({ label: 'L1', value: this.readValue(this.widget.object_power_l1, this.widget.property_power_l1), unit: 'kW', digits: 3 });
                    if (this.cfgPair('object_power_l2', 'property_power_l2')) phaseRows.push({ label: 'L2', value: this.readValue(this.widget.object_power_l2, this.widget.property_power_l2), unit: 'kW', digits: 3 });
                    if (this.cfgPair('object_power_l3', 'property_power_l3')) phaseRows.push({ label: 'L3', value: this.readValue(this.widget.object_power_l3, this.widget.property_power_l3), unit: 'kW', digits: 3 });
                }
                const totalCfg = this.cfgPair('object_power', 'property_power');
                const totalValue = totalCfg ? this.readValue(this.widget.object_power, this.widget.property_power) : undefined;
                /* Если общая мощность не отдаётся (пусто или 0), а фазы есть —
                   считаем текущую как сумму L1+L2+L3, чтобы экран не показывал 0. */
                const phaseSum = phaseRows.reduce((sum, r) => {
                    const n = Number(r.value);
                    return sum + (Number.isFinite(n) ? n : 0);
                }, 0);
                const phaseHasPower = phaseRows.some(r => {
                    const n = Number(r.value);
                    return Number.isFinite(n) && Math.abs(n) > 0.000001;
                });
                const totalNum = Number(totalValue);
                const totalEmpty = !Number.isFinite(totalNum) || Math.abs(totalNum) < 0.000001;
                const currentValue = (totalEmpty && phaseHasPower) ? phaseSum : totalValue;
                if (phaseRows.length) {
                    /* Текущая мощность — крупным числом, как остальные показания;
                       мощности фаз — компактной строкой под ним. */
                    list.push({
                        key: 'power', label: this.t('em_power'), type: 'power',
                        value: currentValue,
                        unit: 'kW', digits: 3, rows: phaseRows
                    });
                } else if (totalCfg) {
                    list.push({ key: 'power', label: this.t('em_power'), type: 'single', value: totalValue, unit: 'kW', digits: 3 });
                }
            }

            if (this.cfgPair('object_reactive', 'property_reactive')) {
                list.push({ key: 'reactive', label: this.t('em_reactive'), type: 'single', value: this.readValue(this.widget.object_reactive, this.widget.property_reactive), unit: 'kvar', digits: 3 });
            }
            if (this.cfgPair('object_pf', 'property_pf')) {
                list.push({ key: 'pf', label: 'cos φ', type: 'single', value: this.readValue(this.widget.object_pf, this.widget.property_pf), unit: '', digits: 2 });
            }

            return list;
        },
        currentScreen() {
            const screens = this.screens;
            if (!screens.length) return { key: 'empty', label: this.t('em_total'), type: 'single', value: null, unit: 'kWh', digits: 2 };
            const idx = Math.max(0, Math.min(this.screenIndex, screens.length - 1));
            return screens[idx];
        },
        hasVoltage() {
            if (this.phases === 3) return this.cfgPair('object_voltage_l1', 'property_voltage_l1') || this.cfgPair('object_voltage_l2', 'property_voltage_l2') || this.cfgPair('object_voltage_l3', 'property_voltage_l3');
            return this.cfgPair('object_voltage', 'property_voltage');
        },
        hasCurrent() {
            if (this.phases === 3) return this.cfgPair('object_current_l1', 'property_current_l1') || this.cfgPair('object_current_l2', 'property_current_l2') || this.cfgPair('object_current_l3', 'property_current_l3');
            return this.cfgPair('object_current', 'property_current');
        },
        hasPower() {
            return this.cfgPair('object_power', 'property_power') || (this.phases === 3 && (this.cfgPair('object_power_l1', 'property_power_l1') || this.cfgPair('object_power_l2', 'property_power_l2') || this.cfgPair('object_power_l3', 'property_power_l3')));
        },
        hasFreq() {
            return this.cfgPair('object_freq', 'property_freq');
        },
        updatedText() {
            if (!this.updatedAt) return '';
            const d = new Date(this.updatedAt);
            return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0');
        }
    },
    watch: {
        'widget.id'() { this.restoreState(); this.loadAll(); this.restartCycle(); },
        'widget.auto_cycle'() { this.restartCycle(); },
        'widget.width'(v) { const n = Number(v); if (n > 0) this.boxW = n; },
        'widget.height'(v) { const n = Number(v); if (n > 0) this.boxH = n; },
        screens() {
            if (this.screenIndex >= this.screens.length) this.screenIndex = 0;
        }
    },
    mounted() {
        this.loadAll();
        this.pollTimer = setInterval(() => this.loadAll(), window.__dpPollInterval(this.widget, 10));
        this.restartCycle();
        this.observeSize();
    },
    beforeUnmount() {
        if (this.pollTimer) clearInterval(this.pollTimer);
        if (this.cycleTimer) clearInterval(this.cycleTimer);
        if (this.sizeObserver) { this.sizeObserver.disconnect(); this.sizeObserver = null; }
    },
    methods: {
        /* Размер цифр считается по фактическому размеру карточки: при
           растягивании виджета показания растут вместе с ним. */
        observeSize() {
            if (typeof ResizeObserver === 'undefined' || !this.$el) return;
            this.sizeObserver = new ResizeObserver(entries => {
                const r = entries[0] && entries[0].contentRect;
                if (!r) return;
                if (r.width > 0) this.boxW = r.width;
                if (r.height > 0) this.boxH = r.height;
            });
            this.sizeObserver.observe(this.$el);
        },
        segText(value, digits) {
            if (value === undefined || value === null || value === '') return '-';
            const n = Number(value);
            if (!Number.isFinite(n)) return '-';
            return n.toFixed(typeof digits === 'number' ? digits : 2);
        },
        segFactor(value, digits) {
            let count = 0, dots = 0;
            for (const ch of this.segText(value, digits)) {
                if (ch === '.' || ch === ',') dots++;
                else count++;
            }
            return Math.max(1, count * 0.69 + dots * 0.22);
        },
        uiState() {
            const id = this.widget && this.widget.id;
            if (!id) return null;
            return window.__dpWidgetState[id] || (window.__dpWidgetState[id] = {});
        },
        restoreState() {
            const st = (this.widget && window.__dpWidgetState[this.widget.id]) || {};
            this.values = { ...(st.values || {}) };
            this.updatedAt = st.updatedAt || null;
            this.screenIndex = st.screenIndex || 0;
        },
        cfg(k) {
            const v = this.widget[k];
            return v !== undefined && v !== null && String(v).trim() !== '';
        },
        cfgPair(objKey, propKey) { return this.cfg(objKey) && this.cfg(propKey); },
        readValue(object, property) {
            if (!object || !property) return undefined;
            return this.values[object + '.' + property];
        },
        nextScreen(manual) {
            if (!this.screens.length) return;
            this.screenIndex = (this.screenIndex + 1) % this.screens.length;
            const st = this.uiState();
            if (st) st.screenIndex = this.screenIndex;
            if (manual) this.restartCycle();
        },
        restartCycle() {
            if (this.cycleTimer) { clearInterval(this.cycleTimer); this.cycleTimer = null; }
            const sec = parseInt(this.widget.auto_cycle, 10);
            if (!Number.isFinite(sec) || sec <= 0) return;
            this.cycleTimer = setInterval(() => this.nextScreen(false), sec * 1000);
        },
        async loadValue(object, property) {
            if (!object || !property) return;
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({ object, property }));
                if (d && !d.error && d.value !== undefined) {
                    this.values[object + '.' + property] = d.value;
                }
            } catch (e) { /* silent */ }
        },
        async loadAll() {
            const pairs = [];
            const add = (o, p) => { if (o && p) pairs.push([o, p]); };
            add(this.widget.object, this.widget.property);
            add(this.widget.object_t1, this.widget.property_t1);
            add(this.widget.object_t2, this.widget.property_t2);
            add(this.widget.object_t3, this.widget.property_t3);
            add(this.widget.object_voltage, this.widget.property_voltage);
            add(this.widget.object_current, this.widget.property_current);
            add(this.widget.object_voltage_l1, this.widget.property_voltage_l1);
            add(this.widget.object_voltage_l2, this.widget.property_voltage_l2);
            add(this.widget.object_voltage_l3, this.widget.property_voltage_l3);
            add(this.widget.object_current_l1, this.widget.property_current_l1);
            add(this.widget.object_current_l2, this.widget.property_current_l2);
            add(this.widget.object_current_l3, this.widget.property_current_l3);
            add(this.widget.object_power, this.widget.property_power);
            add(this.widget.object_power_l1, this.widget.property_power_l1);
            add(this.widget.object_power_l2, this.widget.property_power_l2);
            add(this.widget.object_power_l3, this.widget.property_power_l3);
            add(this.widget.object_freq, this.widget.property_freq);
            add(this.widget.object_pf, this.widget.property_pf);
            add(this.widget.object_reactive, this.widget.property_reactive);
            await Promise.all(pairs.map(p => this.loadValue(p[0], p[1])));
            this.updatedAt = Date.now();
            const st = this.uiState();
            if (st) { st.values = { ...this.values }; st.updatedAt = this.updatedAt; st.screenIndex = this.screenIndex; }
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.electricmeter = ElectricMeterWidget;
