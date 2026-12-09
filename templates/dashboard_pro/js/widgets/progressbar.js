const ProgressBarWidget = {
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
            { key: 'level_min', label: 'field_min', type: 'number', row: 'range' },
            { key: 'level_max', label: 'field_max', type: 'number', row: 'range' },
            { key: 'striped', label: 'field_striped', type: 'checkbox' },
            { key: 'rounded', label: 'field_rounded', type: 'checkbox' },
            { key: 'vertical', label: 'field_vertical', type: 'checkbox' },
            { key: 'color_progress', label: 'field_progress_color', type: 'color', default: 'primary', placeholder: 'ph_color_value' },
        ],
        advanced: [
            { key: 'refresh_interval', label: 'field_refresh_interval', type: 'number', row: 'refresh_row', step: 1 },
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'pre_info', label: 'field_info_prefix', type: 'text', row: 'info_affix' },
            { key: 'pos_info', label: 'field_info_postfix', type: 'text', row: 'info_affix' },
            { key: 'view_history', label: 'field_view_history', type: 'switch', row: 'hist_row', default: false },
            { key: 'history_color', label: 'field_history_color', type: 'color', row: 'hist_row', showIf: { view_history: true } },
        ],
    },
    defaults: { icon: 'fas fa-chart-bar', icon_type: 'icon', level_min: 0, level_max: 100, striped: false, rounded: false, vertical: false, color_progress: 'primary', height: 100, view_history: false, history_color: '#1976d2' },
    template: `
        <div class="widget-v-card" :class="{ 'widget-v-card--clickable': widget.view_history }" :style="cardStyle" @click="onHistClick">
            <div class="widget-v-card__header" :style="headerStyle" v-if="widget.title || iconSrc || (iconType === 'icon' && widget.icon)">
                <img v-if="iconSrc" class="widget-v-card__icon widget-v-card__icon--img" :src="iconSrc" alt="" :style="headerIconStyle"><i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon" :style="headerIconStyle"></i>
                <div class="widget-v-card__title" :style="headerTitleStyle">{{ widget.title || t('widget_progressbar') }}</div>
            </div>
            <div class="widget-v-card__body" :style="bodyStyle">
                <div :style="innerStyle">
                    <div :style="labelsStyle" v-if="value !== null">
                        <span>{{ widget.pre_info || '' }}</span>
                        <span>{{ value }}{{ widget.unit || '' }}</span>
                        <span>{{ widget.pos_info || '' }}</span>
                    </div>
                    <div class="v-progress-linear" :class="{ 'v-progress-linear--striped': widget.striped, 'v-progress-linear--rounded': widget.rounded }" :style="barStyle">
                        <div class="v-progress-linear__determinate" :style="fillStyle"></div>
                    </div>
                </div>
            </div>
        </div>`,
    data() {
        return { value: null, timer: null, min: 0, max: 100 };
    },
    mounted() {
        this.min = this.widget.level_min != null ? Number(this.widget.level_min) : 0;
        this.max = this.widget.level_max != null ? Number(this.widget.level_max) : 100;
        this.loadValue();
        let obj = this.widget.object_value || this.widget.object;
        if (obj) this.timer = setInterval(() => this.loadValue(), window.__dpPollInterval(this.widget, 5));
    },
    beforeUnmount() {
        if (this.timer) clearInterval(this.timer);
    },
    computed: {
        percent() {
            if (this.value === null) return 0;
            const range = this.max - this.min;
            if (range === 0) return 0;
            return Math.min(100, Math.max(0, ((this.value - this.min) / range) * 100));
        },
        progressColor() {
            if (this.widget.color_progress) return this.widget.color_progress;
            return 'var(--primary)';
        },
        cardStyle() {
            const s = {};
            if (this.widget.color) s.backgroundColor = this.widget.color;
            return s;
        },
        headerStyle() {
            if (!this.widget.vertical) return {};
            /* Шапка не занимает места и не поворачивается: иконка и текст
               заголовка позиционируются отдельно. */
            return { display: 'block', height: 0, minHeight: 0, padding: 0, margin: 0, overflow: 'visible' };
        },
        headerIconStyle() {
            if (!this.widget.vertical) return {};
            /* Иконка остаётся на прежнем месте — в левом верхнем углу
               карточки, без поворота. */
            return { position: 'absolute', top: '10px', left: '12px', zIndex: 3 };
        },
        headerTitleStyle() {
            if (!this.widget.vertical) return {};
            /* Только текст заголовка разворачивается на 90° и идёт вдоль
               левого края карточки снизу вверх, как и подписи у шкалы. */
            return {
                position: 'absolute',
                left: '6px',
                top: '50%',
                transform: 'translateY(-50%) rotate(180deg)',
                transformOrigin: 'center',
                display: 'block',
                padding: 0,
                margin: 0,
                writingMode: 'vertical-rl',
                whiteSpace: 'nowrap',
                maxHeight: '100%',
                overflow: 'hidden',
                zIndex: 2,
            };
        },
        bodyStyle() {
            return { display: 'flex', alignItems: this.widget.vertical ? 'stretch' : 'center', padding: '8px 12px', flex: 1 };
        },
        innerStyle() {
            if (!this.widget.vertical) return { width: '100%' };
            /* Вертикальная шкала занимает всю высоту карточки. Подписи лежат
               поверх этой области сбоку от полосы, поэтому на центровку полосы
               они не влияют. */
            return { position: 'relative', width: '100%', height: '100%', display: 'flex', alignItems: 'stretch', justifyContent: 'center' };
        },
        labelsStyle() {
            const base = { fontSize: '.8rem', color: 'rgba(255,255,255,.6)' };
            if (!this.widget.vertical) {
                return { ...base, display: 'flex', justifyContent: 'space-between', marginBottom: '4px', width: '100%' };
            }
            /* Вертикально подписи повёрнуты на 90° и читаются снизу вверх
               вдоль полосы. */
            return {
                ...base,
                position: 'absolute',
                top: '50%',
                left: 'calc(50% + 20px)',
                transform: 'translateY(-50%) rotate(180deg)',
                transformOrigin: 'center',
                writingMode: 'vertical-rl',
                whiteSpace: 'nowrap',
                maxHeight: '100%',
                overflow: 'hidden',
            };
        },
        barStyle() {
            const radius = this.widget.rounded ? '12px' : '4px';
            if (this.widget.vertical) {
                return { position: 'relative', width: '24px', alignSelf: 'stretch', minHeight: '40px', background: 'rgba(255,255,255,.12)', borderRadius: radius, overflow: 'hidden' };
            }
            return { width: '100%', height: '24px', background: 'rgba(255,255,255,.12)', borderRadius: radius, overflow: 'hidden' };
        },
        fillStyle() {
            const radius = this.widget.rounded ? '12px' : '4px';
            if (this.widget.vertical) {
                return { position: 'absolute', left: 0, bottom: 0, width: '100%', height: this.percent + '%', background: this.progressColor, transition: 'height .3s', borderRadius: radius };
            }
            return { width: this.percent + '%', height: '100%', background: this.progressColor, transition: 'width .3s', borderRadius: radius };
        }
    },
    methods: {
        async loadValue() {
            let obj = this.widget.object_value || this.widget.object;
            let prop = this.widget.property;
            if (!obj) return;
            try {
                const params = prop ? { object: obj, property: prop } : { object: obj };
                const d = await dpAPI('getProperty?' + new URLSearchParams(params));
                if (!d.error && d.value !== undefined && d.value !== null) {
                    this.value = Number(d.value);
                }
            } catch (e) { /* silent */ }
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.progressbar = ProgressBarWidget;
