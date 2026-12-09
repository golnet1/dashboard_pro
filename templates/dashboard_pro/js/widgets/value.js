const ValueWidget = {
    props: ['widget'],
    /* Значение по сокету обновляется на месте (см. wsListener): пересоздание
       карточки на каждое показание давало заметное дёрганье всей панели. */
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
            { key: 'object', label: 'field_object', type: 'object', row: 'obj_prop' },
            { key: 'property', label: 'field_property', type: 'property', row: 'obj_prop' },
            { key: 'unit', label: 'field_unit', type: 'text' },
            { key: 'aliasLabels', label: 'field_alias_labels', type: 'text', placeholder: '{"1":"on","0":"off"}' },
        ],
        advanced: [
            { key: 'refresh_interval', label: 'field_refresh_interval', type: 'number', row: 'refresh_row', step: 1 },
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'object_info', label: 'field_object_info', type: 'object', row: 'info_row' },
            { key: 'property_info', label: 'field_info_property', type: 'property', row: 'info_row' },
            { key: 'pre_info', label: 'field_info_prefix', type: 'text', row: 'info_affix' },
            { key: 'pos_info', label: 'field_info_postfix', type: 'text', row: 'info_affix' },
            { key: 'view_history', label: 'field_view_history', type: 'switch', row: 'hist_row', default: false },
            { key: 'history_color', label: 'field_history_color', type: 'color', row: 'hist_row', showIf: { view_history: true } },
        ],
    },
    defaults: { icon: 'fas fa-hashtag', icon_type: 'icon', aliasLabels: null, height: 90, unit: '', view_history: false, history_color: '#1976d2' },
    template: `
        <div class="widget-v-card" :class="{ 'widget-v-card--clickable': widget.view_history }" :style="cardStyle" @click="onHistClick">
            <div class="widget-v-card__header">
                <img v-if="iconSrc" class="widget-v-card__icon widget-v-card__icon--img" :src="iconSrc" alt=""><i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon"></i>
                <div class="widget-v-card__title">{{ widget.title || t('widget_value') }}</div>
                <div class="widget-v-card__spacer"></div>
                <div v-if="widget.object_info" class="widget-v-card__info" style="padding:0;font-size:.75rem">
                    <span v-if="widget.pre_info">{{ widget.pre_info }}</span><span v-if="infoValue">{{ infoDisplay }}</span><span v-if="widget.pos_info">{{ widget.pos_info }}</span>
                </div>
            </div>
            <div class="widget-v-card__value">
                <span class="widget-v-card__value-text">{{ displayValue }}</span>
                <span class="widget-v-card__unit" v-if="widget.unit">{{ widget.unit }}</span>
            </div>
        </div>`,
    data() {
        return { value: null, timer: null, infoValue: (this.widget && window.__dpInfoCache[this.widget.id]) || '', infoTimer: null, infoTick: 0, secTimer: null, _infoRetry: [] };
    },
    mounted() {
        this.loadValue();
        let obj = this.widget.object_value || this.widget.object;
        let prop = this.widget.property;
        if (obj && prop) this.timer = setInterval(() => this.loadValue(), window.__dpPollInterval(this.widget, 5));
        if (this.widget.object_info) this.loadInfo();
        this.secTimer = setInterval(() => { if (this.infoValue) this.infoTick++; }, 1000);
        this.wsListener = (ev) => {
            const d = ev && ev.detail;
            if (!d || !d.key) return;
            const o = this.widget.object_value || this.widget.object;
            const p = this.widget.property;
            if (o && p && String(d.key).toLowerCase() === (o + '.' + p).toLowerCase()) this.loadValue();
        };
        window.addEventListener('dp-ws-property', this.wsListener);
    },
    beforeUnmount() {
        if (this.timer) clearInterval(this.timer);
        if (this.infoTimer) clearInterval(this.infoTimer);
        if (this.secTimer) clearInterval(this.secTimer);
        if (this.wsListener) { window.removeEventListener('dp-ws-property', this.wsListener); this.wsListener = null; }
        (this._infoRetry || []).forEach(t => clearTimeout(t));
        this._infoRetry = [];
    },
    computed: {
        infoDisplay() {
            if (!this.infoValue) return '';
            void this.infoTick;
            return dpInfoDisplay(this.infoValue);
        },
        displayValue() {
            if (this.value === null) return '—';
            return this.value;
        },
        cardStyle() {
            const s = {};
            if (this.widget.color) s.backgroundColor = this.widget.color;
            return s;
        }
    },
    methods: {
        async loadValue() {
            let obj = this.widget.object_value || this.widget.object;
            let prop = this.widget.property;
            if (!obj || !prop) return;
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({ object: obj, property: prop }));
                if (!d.error && d.value !== undefined && d.value !== null) {
                    let val = d.value;
                    if (typeof val === 'number' && !Number.isInteger(val))
                        val = val.toFixed(1);
                    if (this.widget.aliasLabels) {
                        try {
                            const labels = typeof this.widget.aliasLabels === 'string' ? JSON.parse(this.widget.aliasLabels) : this.widget.aliasLabels;
                            if (labels && labels[val] !== undefined) val = labels[val];
                        } catch(e) {}
                    }
                    this.value = val;
                }
            } catch (e) { /* silent */ }
        },
        setInfo(v) {
            if (v === undefined || v === null || v === '') return;
            this.infoValue = v;
            if (this.widget && this.widget.id) window.__dpInfoCache[this.widget.id] = v;
        },
        async refreshInfo() {
            if (!this.widget.object_info) return;
            try {
                const params = this.widget.property_info ? { object: this.widget.object_info, property: this.widget.property_info } : { object: this.widget.object_info };
                const d = await dpAPI('getProperty?' + new URLSearchParams(params));
                if (d && !d.error) this.setInfo(d.value);
            } catch (e) { /* silent */ }
        },
        async loadInfo() {
            if (!this.widget.object_info) return;
            await this.refreshInfo();
            this.infoTimer = setInterval(() => this.refreshInfo(), 5000);
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.value = ValueWidget;
