const TextWidget = {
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
            { key: 'help', type: 'info', text: 'help_text_object_or_static' },
            { key: 'text', label: 'field_static_text', type: 'textarea', rows: 3 },
            { key: 'font', label: 'field_font', type: 'select', options: [{value:'sans-serif',label:'opt_font_sans'},{value:'serif',label:'opt_font_serif'},{value:'monospace',label:'opt_font_mono'}], default: 'sans-serif' },
            { key: 'fontSize', label: 'field_font_size', type: 'number', default: 14 },
            { key: 'fbold', label: 'field_font_bold', type: 'checkbox', default: false },
            { key: 'fitalic', label: 'field_font_italic', type: 'checkbox', default: false },
            { key: 'funderline', label: 'field_font_underline', type: 'checkbox', default: false },
            { key: 'fstrike', label: 'field_font_strike', type: 'checkbox', default: false },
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
    defaults: { icon: 'fas fa-font', icon_type: 'icon', text: '', height: 100, font: 'sans-serif', fontSize: 14, fbold: false, fitalic: false, funderline: false, fstrike: false },
    template: `
        <div class="widget-v-card" :style="cardStyle">
            <div class="widget-v-card__header" v-if="widget.title || iconSrc || (iconType === 'icon' && widget.icon)">
                <img v-if="iconSrc" class="widget-v-card__icon widget-v-card__icon--img" :src="iconSrc" alt=""><i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon"></i>
                <div class="widget-v-card__title">{{ widget.title }}</div>
            </div>
            <div class="widget-v-card__body" style="padding:8px 12px;flex:1;display:flex;align-items:center">
                <div :style="textStyle">{{ displayText }}</div>
            </div>
        </div>`,
    data() {
        return { value: null, timer: null };
    },
    mounted() {
        this.loadValue();
        let obj = this.widget.object_value || this.widget.object;
        let prop = this.widget.property;
        if (obj && prop) this.timer = setInterval(() => this.loadValue(), window.__dpPollInterval(this.widget, 5));
    },
    beforeUnmount() {
        if (this.timer) clearInterval(this.timer);
    },
    computed: {
        displayText() {
            if (this.value === null) return this.widget.text || this.widget.subtitle || '—';
            return this.value;
        },
        textStyle() {
            return {
                fontSize: (this.widget.fontSize || 14) + 'px',
                lineHeight: 1.5,
                fontFamily: this.widget.font || 'sans-serif',
                color: 'rgba(255,255,255,.87)',
                fontWeight: this.widget.fbold ? 700 : 400,
                fontStyle: this.widget.fitalic ? 'italic' : 'normal',
                textDecoration: [this.widget.funderline ? 'underline' : '', this.widget.fstrike ? 'line-through' : ''].filter(Boolean).join(' ') || 'none'
            };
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
                    this.value = d.value;
                }
            } catch (e) { /* silent */ }
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.text = TextWidget;
