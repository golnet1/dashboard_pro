const SliderWidget = {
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
            { key: 'min', label: 'field_min', type: 'number', row: 'range' },
            { key: 'max', label: 'field_max', type: 'number', row: 'range' },
            { key: 'step', label: 'field_step', type: 'number', step: 'any', row: 'range' },
            { key: 'unit', label: 'field_unit', type: 'text', placeholder: 'ph_percent' },
            { key: 'prepend_icon', label: 'field_prepend_icon', type: 'icon_picker', placeholder: 'ph_fa_icon', row: 'icons' },
            { key: 'append_icon', label: 'field_append_icon', type: 'icon_picker', placeholder: 'ph_fa_icon', row: 'icons' },
        ],
        advanced: [
            { key: 'refresh_interval', label: 'field_refresh_interval', type: 'number', row: 'refresh_row', step: 1 },
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'object_alive', label: 'field_alive_flag', type: 'object', row: 'alive_row' },
            { key: 'property_alive', label: 'field_alive_property', type: 'property', row: 'alive_row' },
            { key: 'alive_timeout', label: 'field_alive_timeout', type: 'number', step: 1 },
            { key: 'view_history', label: 'field_view_history', type: 'switch', row: 'hist_row', default: false },
            { key: 'history_color', label: 'field_history_color', type: 'color', row: 'hist_row', showIf: { view_history: true } },
        ],
    },
    defaults: { icon: 'fas fa-sliders-h', icon_type: 'icon', property: 'level', min: 0, max: 100, step: 1, unit: '', prepend_icon: '', append_icon: '', height: 100, view_history: false, history_color: '#1976d2' },
    template: `
        <div class="widget-v-card" :class="{ 'widget-v-card--disabled': aliveDisabled, 'widget-v-card--clickable': widget.view_history }" :style="cardStyle" @click="onHistClick">
            <div class="widget-v-card__header">
                <img v-if="iconSrc" class="widget-v-card__icon widget-v-card__icon--img" :src="iconSrc" alt=""><i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon"></i>
                <div class="widget-v-card__title">{{ widget.title || t('widget_slider') }}: <span style="font-size:1rem;font-weight:600;color:var(--on-theme-high)">{{ currentValue }}<span v-if="widget.unit" style="margin-left:4px">{{ widget.unit }}</span></span></div>
            </div>
            <div class="widget-v-card__body" style="padding:0 12px 12px">
                <div class="v-slider theme--dark" style="width:100%;margin-top:8px" @click.stop>
                    <i v-if="widget.prepend_icon" :class="widget.prepend_icon" style="font-size:.85rem;color:rgba(255,255,255,.5);margin-right:4px;cursor:pointer" @click="down"></i>
                    <input type="range" class="v-slider__input" :min="min" :max="max" :step="step" v-model.number="currentValue" @change="onChange" :disabled="loading">
                    <div class="v-slider__track"><div class="v-slider__track-fill" :style="{width: fillPercent + '%'}"></div></div>
                    <div class="v-slider__thumb-container" :style="{left: fillPercent + '%'}"><div class="v-slider__thumb"></div></div>
                    <i v-if="widget.append_icon" :class="widget.append_icon" style="font-size:.85rem;color:rgba(255,255,255,.5);margin-left:4px;cursor:pointer" @click="up"></i>
                </div>
            </div>
        </div>`,
    data() {
        return { currentValue: 0, loading: false, timer: null, min: 0, max: 100, step: 1, isAlive: true, availTimer: null };
    },
    mounted() {
        this.min = this.widget.min != null ? Number(this.widget.min) : 0;
        this.max = this.widget.max != null ? Number(this.widget.max) : 100;
        this.step = this.widget.step != null ? Number(this.widget.step) : 1;
        this.loadValue();
        let obj = this.widget.object_value || this.widget.object;
        let prop = this.widget.property;
        if (obj && prop) this.timer = setInterval(() => this.loadValue(), window.__dpPollInterval(this.widget, 5));
        if (this.widget.object_alive && this.widget.property_alive) {
            this.checkAlive();
            this.availTimer = setInterval(() => this.checkAlive(), (this.widget.alive_timeout || 3) * 1000);
        }
    },
    beforeUnmount() {
        if (this.timer) clearInterval(this.timer);
        if (this.availTimer) clearInterval(this.availTimer);
    },
    computed: {
        aliveDisabled() {
            return !!(this.widget.object_alive && this.widget.property_alive && this.isAlive === false);
        },
        fillPercent() {
            const range = this.max - this.min;
            if (range === 0) return 0;
            return ((this.currentValue - this.min) / range) * 100;
        },
        cardStyle() {
            const s = {};
            if (this.widget.color) s.backgroundColor = this.widget.color;
            return s;
        }
    },
    methods: {
        async checkAlive() {
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({ object: this.widget.object_alive, property: this.widget.property_alive }));
                this.isAlive = !d.error && String(d.value) !== '0';
            } catch (e) { /* keep current state on transient error */ }
        },
        async loadValue() {
            let obj = this.widget.object_value || this.widget.object;
            let prop = this.widget.property;
            if (!obj || !prop) return;
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({ object: obj, property: prop }));
                if (!d.error && d.value !== undefined && d.value !== null) {
                    this.currentValue = Number(d.value);
                }
            } catch (e) { /* silent */ }
        },
        async onChange() {
            if (this.loading) return;
            this.loading = true;
            let obj = this.widget.object_value || this.widget.object;
            let prop = this.widget.property;
            try {
                await dpAPI('setProperty?' + new URLSearchParams({
                    object: obj, property: prop || 'level', value: String(this.currentValue)
                }));
            } catch (e) { /* silent */ }
            this.loading = false;
        },
        up() {
            this.currentValue = Math.min(this.max, this.currentValue + this.step);
            this.onChange();
        },
        down() {
            this.currentValue = Math.max(this.min, this.currentValue - this.step);
            this.onChange();
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.slider = SliderWidget;
