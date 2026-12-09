/* Семисегментная индикация как у электросчётчика: каждая цифра собрана из
   семи сегментов, погасшие остаются едва заметными. Свой экземпляр, потому что
   имя верхнего уровня у каждого файла виджета должно быть уникальным. */
const BoilerSevenSeg = {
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

/* Параметры котла, которые показываются в отдельном окне «Настройки котла».
   Каждый параметр — необязательная пара «объект/свойство» в настройках
   виджета: заполненные пары попадают в окно, пустые не показываются.
   kind: number — число, select — список, time — время ЧЧ:ММ. */
const BoilerSettingDefs = [
    { key: 'flow_set', label: 'bl_set_flow_target', kind: 'number', min: 0, max: 85, step: 0.5,
      object: 'object_flow_set', property: 'property_flow_set' },
    { key: 'dep', label: 'bl_set_dep', kind: 'select',
      options: [{value:'0',label:'22'},{value:'1',label:'25'},{value:'2',label:'30'},{value:'3',label:'35'},
                {value:'4',label:'40'},{value:'5',label:'45'},{value:'6',label:'50'},{value:'7',label:'55'},{value:'8',label:'60'}],
      object: 'object_dep', property: 'property_dep' },
    { key: 'power_day', label: 'bl_set_power_day', kind: 'select',
      options: [{value:'1',label:'1.5 кВт'},{value:'2',label:'3.0 кВт'},{value:'3',label:'4.5 кВт'},
                {value:'4',label:'6.0 кВт'},{value:'5',label:'7.5 кВт'},{value:'6',label:'9.0 кВт'}],
      object: 'object_power_day', property: 'property_power_day' },
    { key: 'power_night', label: 'bl_set_power_night', kind: 'select',
      options: [{value:'1',label:'1.5 кВт'},{value:'2',label:'3.0 кВт'},{value:'3',label:'4.5 кВт'},
                {value:'4',label:'6.0 кВт'},{value:'5',label:'7.5 кВт'},{value:'6',label:'9.0 кВт'}],
      object: 'object_power_night', property: 'property_power_night' },
    { key: 'day_time', label: 'bl_set_day_time', kind: 'time', placeholder: '07:00',
      object: 'object_day_time', property: 'property_day_time' },
    { key: 'night_time', label: 'bl_set_night_time', kind: 'time', placeholder: '22:00',
      object: 'object_night_time', property: 'property_night_time' },
    { key: 'antil_on', label: 'bl_set_antil', kind: 'select',
      options: [{value:'0',label:'bl_off'},{value:'1',label:'bl_on'}],
      object: 'object_antil_on', property: 'property_antil_on' },
    { key: 'antil_temp', label: 'bl_set_antil_temp', kind: 'select',
      options: [{value:'0',label:'60 °C'},{value:'1',label:'70 °C'}],
      object: 'object_antil_temp', property: 'property_antil_temp' },
    { key: 'antil_day', label: 'bl_set_antil_day', kind: 'select',
      options: [{value:'0',label:'bl_day_mon_full'},{value:'1',label:'bl_day_tue_full'},{value:'2',label:'bl_day_wed_full'},
                {value:'3',label:'bl_day_thu_full'},{value:'4',label:'bl_day_fri_full'},{value:'5',label:'bl_day_sat_full'},
                {value:'6',label:'bl_day_sun_full'}],
      object: 'object_antil_day', property: 'property_antil_day' },
    { key: 'legionella_time', label: 'bl_set_legionella_time', kind: 'number', min: 0, max: 23, step: 1,
      object: 'object_legionella_time', property: 'property_legionella_time' },
    { key: 'max_flow', label: 'bl_set_max_flow', kind: 'number', min: 20, max: 85, step: 0.5,
      object: 'object_max_flow', property: 'property_max_flow' },
    { key: 'pump_lag', label: 'bl_set_pump_lag', kind: 'select',
      options: [{value:'0',label:'bl_pump_const'},{value:'1',label:'bl_pump_5'},
                {value:'2',label:'bl_pump_10'},{value:'3',label:'bl_pump_15'}],
      object: 'object_pump_lag', property: 'property_pump_lag' },
    { key: 'dhw_power', label: 'bl_set_dhw_power', kind: 'select',
      options: [{value:'1',label:'1.5 кВт'},{value:'2',label:'3.0 кВт'},{value:'3',label:'4.5 кВт'},
                {value:'4',label:'6.0 кВт'},{value:'5',label:'7.5 кВт'},{value:'6',label:'9.0 кВт'}],
      object: 'object_dhw_power', property: 'property_dhw_power' },
];

const BoilerWidget = {
    props: ['widget'],
    components: { 'bl-seven-seg': BoilerSevenSeg },
    /* Значения по сокету виджет раскладывает сам (см. applyWsProperty), поэтому
       app.js не пересоздаёт его на каждое обновление свойства: пересоздание
       снимало карточку и заново её ставило - это и выглядело как «дёрганье». */
    wsInPlace: true,
    tabs: [
        { key: 'main', label: 'tab_main', fields: 'params' },
        { key: 'modes', label: 'tab_modes' },
        { key: 'boiler', label: 'tab_boiler_settings', fields: 'boiler' },
        { key: 'advanced', label: 'tab_advanced', fields: 'advanced' },
    ],
    fields: {
        params: [
            { key: 'title', label: 'field_title', type: 'text' },
            { key: 'icon_type', label: 'field_icon_type', type: 'select', row: 'bl_icon_row', options: [{value:'icon',label:'opt_icon'},{value:'url',label:'opt_url'}] },
            { key: 'icon', label: 'field_icon', type: 'icon_picker', row: 'bl_icon_row', showIf: { icon_type: 'icon' } },
            { key: 'icon_url', label: 'field_icon_url', type: 'text', row: 'bl_icon_row', showIf: { icon_type: 'url' } },
            { key: 'auto_cycle', label: 'field_bl_auto_cycle', type: 'number', row: 'bl_cycle_row', min: 0, step: 1, default: 0 },

            { key: 'bl_main', type: 'info', text: 'help_bl_main' },
            { key: 'object', label: 'field_bl_room_object', type: 'object', row: 'bl_room_row' },
            { key: 'property', label: 'field_bl_room', type: 'property', row: 'bl_room_row' },
            { key: 'object_room_target', label: 'field_bl_room_target_object', type: 'object', row: 'bl_room_target_row' },
            { key: 'property_room_target', label: 'field_bl_room_target', type: 'property', row: 'bl_room_target_row' },
            { key: 'room_min', label: 'field_bl_room_min', type: 'number', step: 1, row: 'bl_room_range_row' },
            { key: 'room_max', label: 'field_bl_room_max', type: 'number', step: 1, row: 'bl_room_range_row' },
            { key: 'room_step', label: 'field_bl_room_step', type: 'number', step: 0.5, row: 'bl_room_range_row' },
            { key: 'object_flow', label: 'field_bl_flow_object', type: 'object', row: 'bl_flow_row' },
            { key: 'property_flow', label: 'field_bl_flow', type: 'property', row: 'bl_flow_row' },
            { key: 'object_dhw', label: 'field_bl_dhw_object', type: 'object', row: 'bl_dhw_row' },
            { key: 'property_dhw', label: 'field_bl_dhw', type: 'property', row: 'bl_dhw_row' },
            { key: 'object_dhw_target', label: 'field_bl_dhw_target_object', type: 'object', row: 'bl_dhw_target_row' },
            { key: 'property_dhw_target', label: 'field_bl_dhw_target', type: 'property', row: 'bl_dhw_target_row' },
            { key: 'dhw_min', label: 'field_bl_dhw_min', type: 'number', step: 1, row: 'bl_dhw_range_row' },
            { key: 'dhw_max', label: 'field_bl_dhw_max', type: 'number', step: 1, row: 'bl_dhw_range_row' },
            { key: 'dhw_step', label: 'field_bl_dhw_step', type: 'number', step: 1, row: 'bl_dhw_range_row' },
            { key: 'object_pressure', label: 'field_bl_pressure_object', type: 'object', row: 'bl_pressure_row' },
            { key: 'property_pressure', label: 'field_bl_pressure', type: 'property', row: 'bl_pressure_row' },
            { key: 'object_power', label: 'field_bl_power_object', type: 'object', row: 'bl_power_row' },
            { key: 'property_power', label: 'field_bl_power', type: 'property', row: 'bl_power_row' },
            { key: 'object_schedule', label: 'field_bl_schedule_object', type: 'object', row: 'bl_schedule_row' },
            { key: 'property_schedule', label: 'field_bl_schedule', type: 'property', row: 'bl_schedule_row' },
            { key: 'object_alive', label: 'field_alive_flag', type: 'object', row: 'bl_alive_row' },
            { key: 'property_alive', label: 'field_alive_property', type: 'property', row: 'bl_alive_row' },
            { key: 'alive_timeout', label: 'field_alive_timeout', type: 'number', step: 1, default: 10, row: 'bl_alive_row' },
            { key: 'object_ip', label: 'field_bl_ip_object', type: 'object', row: 'bl_ip_row' },
            { key: 'property_ip', label: 'field_bl_ip', type: 'property', row: 'bl_ip_row' },
            { key: 'object_message', label: 'field_bl_message_object', type: 'object', row: 'bl_message_row' },
            { key: 'property_message', label: 'field_bl_message', type: 'property', row: 'bl_message_row' },

            { key: 'bl_control', type: 'info', text: 'help_bl_control' },
            { key: 'object_status', label: 'field_bl_status_object', type: 'object', row: 'bl_status_row' },
            { key: 'property_status', label: 'field_bl_status', type: 'property', row: 'bl_status_row' },
            { key: 'on_value', label: 'field_bl_on_value', type: 'text', placeholder: '1', row: 'bl_power_value_row' },
            { key: 'off_value', label: 'field_bl_off_value', type: 'text', placeholder: '0', row: 'bl_power_value_row' },
            { key: 'object_switch_obj', label: 'field_switch_object', type: 'method_object', parent: 'object_switch', row: 'bl_switch_row' },
            { key: 'object_switch', label: 'field_switch_method', type: 'method', parent: 'object_switch', row: 'bl_switch_row' },
            { key: 'object_on_obj', label: 'field_on_object', type: 'method_object', parent: 'object_on', row: 'bl_on_row' },
            { key: 'object_on', label: 'field_on_method', type: 'method', parent: 'object_on', row: 'bl_on_row' },
            { key: 'object_off_obj', label: 'field_off_object', type: 'method_object', parent: 'object_off', row: 'bl_off_row' },
            { key: 'object_off', label: 'field_off_method', type: 'method', parent: 'object_off', row: 'bl_off_row' },
            { key: 'object_mode', label: 'field_bl_mode_object', type: 'object', row: 'bl_mode_row' },
            { key: 'property_mode', label: 'field_bl_mode', type: 'property', row: 'bl_mode_row' },
            { key: 'object_dhw_switch', label: 'field_bl_dhw_switch_object', type: 'object', row: 'bl_dhw_switch_row' },
            { key: 'property_dhw_switch', label: 'field_bl_dhw_switch', type: 'property', row: 'bl_dhw_switch_row' },
            { key: 'dhw_on_value', label: 'field_bl_dhw_on_value', type: 'text', placeholder: '1', row: 'bl_dhw_switch_row' },
            { key: 'dhw_off_value', label: 'field_bl_dhw_off_value', type: 'text', placeholder: '0', row: 'bl_dhw_switch_row' },
        ],
        boiler: [
            { key: 'bl_set_help', type: 'info', text: 'help_bl_boiler_settings' },

            { key: 'bl_set_flow_info', type: 'info', text: 'bl_set_flow_target' },
            { key: 'object_flow_set', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_flow_row' },
            { key: 'property_flow_set', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_flow_row' },

            { key: 'bl_set_dep_info', type: 'info', text: 'bl_set_dep' },
            { key: 'object_dep', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_dep_row' },
            { key: 'property_dep', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_dep_row' },

            { key: 'bl_set_power_day_info', type: 'info', text: 'bl_set_power_day' },
            { key: 'object_power_day', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_power_day_row' },
            { key: 'property_power_day', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_power_day_row' },

            { key: 'bl_set_power_night_info', type: 'info', text: 'bl_set_power_night' },
            { key: 'object_power_night', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_power_night_row' },
            { key: 'property_power_night', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_power_night_row' },

            { key: 'bl_set_day_time_info', type: 'info', text: 'bl_set_day_time' },
            { key: 'object_day_time', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_day_time_row' },
            { key: 'property_day_time', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_day_time_row' },

            { key: 'bl_set_night_time_info', type: 'info', text: 'bl_set_night_time' },
            { key: 'object_night_time', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_night_time_row' },
            { key: 'property_night_time', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_night_time_row' },

            { key: 'bl_set_antil_info', type: 'info', text: 'bl_set_antil' },
            { key: 'object_antil_on', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_antil_on_row' },
            { key: 'property_antil_on', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_antil_on_row' },

            { key: 'bl_set_antil_temp_info', type: 'info', text: 'bl_set_antil_temp' },
            { key: 'object_antil_temp', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_antil_temp_row' },
            { key: 'property_antil_temp', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_antil_temp_row' },

            { key: 'bl_set_antil_day_info', type: 'info', text: 'bl_set_antil_day' },
            { key: 'object_antil_day', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_antil_day_row' },
            { key: 'property_antil_day', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_antil_day_row' },

            { key: 'bl_set_legionella_time_info', type: 'info', text: 'bl_set_legionella_time' },
            { key: 'object_legionella_time', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_legionella_time_row' },
            { key: 'property_legionella_time', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_legionella_time_row' },

            { key: 'bl_set_max_flow_info', type: 'info', text: 'bl_set_max_flow' },
            { key: 'object_max_flow', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_max_flow_row' },
            { key: 'property_max_flow', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_max_flow_row' },

            { key: 'bl_set_pump_lag_info', type: 'info', text: 'bl_set_pump_lag' },
            { key: 'object_pump_lag', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_pump_lag_row' },
            { key: 'property_pump_lag', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_pump_lag_row' },

            { key: 'bl_set_dhw_power_info', type: 'info', text: 'bl_set_dhw_power' },
            { key: 'object_dhw_power', label: 'field_bl_pair_object', type: 'object', row: 'bl_set_dhw_power_row' },
            { key: 'property_dhw_power', label: 'field_bl_pair_property', type: 'property', row: 'bl_set_dhw_power_row' },
        ],
        advanced: [
            { key: 'refresh_interval', label: 'field_refresh_interval', type: 'number', row: 'refresh_row', step: 1 },
            { key: 'bg_mode', label: 'field_bg_mode', type: 'select', row: 'bg_row', options: [{value:'default',label:'opt_default'},{value:'image',label:'opt_image'},{value:'color',label:'opt_custom_color'},{value:'property',label:'opt_color_property'}] },
            { key: 'color', label: 'field_color', type: 'color', row: 'bg_row', showIf: { bg_mode: 'color' } },
            { key: 'bg_image', label: 'field_image_url', type: 'text', row: 'bg_row', showIf: { bg_mode: 'image' } },
            { key: 'bg_object', label: 'field_bg_object', type: 'object', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'bg_property', label: 'field_bg_property', type: 'property', row: 'bg_row', showIf: { bg_mode: 'property' } },
            { key: 'show_updated', label: 'bl_show_updated', type: 'checkbox', default: true },
        ],
    },
    defaults: {
        icon: 'fas fa-fire',
        icon_type: 'icon',
        auto_cycle: 0,
        on_value: '1',
        off_value: '0',
        modes: '0|bl_mode_heat,1|bl_mode_week,2|bl_mode_room,3|bl_mode_street,4|bl_mode_antifreeze',
        dhw_on_value: '1',
        dhw_off_value: '0',
        room_min: 5,
        room_max: 35,
        room_step: 0.5,
        dhw_min: 35,
        dhw_max: 65,
        dhw_step: 1,
        alive_timeout: 10,
        show_updated: true,
        width: 340, height: 400, minWidth: 300, minHeight: 300
    },
    template: `
        <div class="widget-v-card widget-v-card--boiler" :class="{ 'is-offline': aliveDisabled }" :style="cardStyle" style="display:flex;flex-direction:column">
            <div class="widget-v-card__header">
                <img v-if="iconType === 'url' && widget.icon_url" class="widget-v-card__icon widget-v-card__icon--img" :src="widget.icon_url" alt="">
                <i v-else-if="iconType === 'icon' && widget.icon" :class="widget.icon" class="widget-v-card__icon dp-bl__header-icon"></i>
                <div class="widget-v-card__title">{{ widget.title || t('widget_boiler') }}</div>
                <span v-if="aliveDisabled" class="dp-bl__state is-offline"><i class="fas fa-plug-circle-xmark"></i>{{ t('bl_offline') }}</span>
                <span v-else-if="hasPowerControl" class="dp-bl__state" :class="powerOn ? 'is-on' : 'is-off'">
                    <i :class="powerOn ? 'fas fa-fire' : 'fas fa-power-off'"></i>{{ powerOn ? t('bl_on') : t('bl_off') }}
                </span>
            </div>
            <div class="widget-v-card__body dp-bl__body">
                <div ref="display" class="dp-bl__display">
                    <div class="dp-bl__screen-top">
                        <span class="dp-bl__screen-label">{{ currentScreen.label }}</span>
                    </div>
                    <div ref="reading" class="dp-bl__reading">
                        <bl-seven-seg :value="currentScreen.value" :digits="currentScreen.digits" :height="readingHeight"></bl-seven-seg>
                        <span v-if="currentScreen.unit" class="dp-bl__unit" :style="{ fontSize: Math.max(10, Math.round(readingHeight * 0.26)) + 'px' }">{{ currentScreen.unit }}</span>
                    </div>
                    <div class="dp-bl__footer">
                        <div class="dp-bl__dots">
                            <span v-for="(s, i) in screens" :key="s.key" class="dp-bl__dot" :class="{ 'is-active': i === screenIndex }" :title="s.label"></span>
                        </div>
                        <span v-if="autoCycleSec > 0" class="dp-bl__auto" :title="t('bl_auto_hint')"><i class="fas fa-clock"></i>{{ autoCycleSec }}s</span>
                        <button type="button" class="dp-bl__next" :title="t('bl_next')" @click.stop="nextScreen(true)">
                            <i class="fas fa-sync-alt"></i><span>{{ t('bl_next') }}</span>
                        </button>
                    </div>
                </div>
                <div v-if="hasMessage" class="dp-bl__message" :title="messageText || t('bl_message')">
                    <i class="fas fa-comment-dots"></i><span>{{ messageText || '—' }}</span>
                </div>
                <div v-if="hasControls" class="dp-bl__controls">
                    <div v-if="hasMode" class="dp-bl__row dp-bl__row--modes">
                        <div class="dp-bl__modes">
                            <button v-for="m in modeOptions" :key="m.value" type="button" class="dp-bl__mode" :class="{ 'is-active': modeIsActive(m) }" :disabled="busy" @click.stop="setMode(m)">{{ modeText(m.label) }}</button>
                        </div>
                    </div>
                    <div v-if="hasRoomTarget || hasDhwTarget" class="dp-bl__row dp-bl__row--temps">
                        <div v-if="hasRoomTarget" class="dp-bl__stepper" :title="t('bl_room_set')">
                            <span class="dp-bl__stepper-icon"><i class="fas fa-house"></i></span>
                            <button type="button" class="dp-bl__step" :disabled="busy || roomTargetValue === null" @click.stop="adjustRoom(-roomStep)">−</button>
                            <span class="dp-bl__step-value">{{ roomTargetText }}</span>
                            <button type="button" class="dp-bl__step" :disabled="busy || roomTargetValue === null" @click.stop="adjustRoom(roomStep)">+</button>
                        </div>
                        <div v-if="hasDhwTarget" class="dp-bl__stepper" :title="t('bl_dhw_set')">
                            <span class="dp-bl__stepper-icon"><i class="fas fa-water"></i></span>
                            <button type="button" class="dp-bl__step" :disabled="busy || aliveDisabled" @click.stop="adjustDhw(-dhwStep)">−</button>
                            <span class="dp-bl__step-value">{{ dhwTargetText }}</span>
                            <button type="button" class="dp-bl__step" :disabled="busy || aliveDisabled" @click.stop="adjustDhw(dhwStep)">+</button>
                        </div>
                    </div>
                    <div v-if="hasPowerControl || hasDhwSwitch || hasSchedule || hasSettings" class="dp-bl__row dp-bl__row--actions">
                        <button v-if="hasPowerControl" type="button" class="dp-bl__power dp-bl__action" :class="{ 'is-on': powerOn }" :disabled="busy" :title="powerOn ? t('bl_turn_off') : t('bl_turn_on')" @click.stop="togglePower">
                            <i class="fas fa-power-off"></i><span>{{ powerOn ? t('bl_on') : t('bl_off') }}</span>
                        </button>
                        <button v-if="hasDhwSwitch" type="button" class="dp-bl__power dp-bl__action dp-bl__dhw" :class="{ 'is-on': dhwSwitchOn }" :disabled="busy" :title="t('bl_dhw_switch_hint')" @click.stop="toggleDhw">
                            <i class="fas fa-water"></i><span>{{ t('bl_dhw') }} {{ dhwSwitchOn ? t('bl_on') : t('bl_off') }}</span>
                        </button>
                        <button v-if="hasSchedule" type="button" class="dp-bl__power dp-bl__action dp-bl__schedule-btn" :disabled="busy" :title="t('bl_schedule_hint')" @click.stop="openSchedule">
                            <i class="fas fa-calendar-week"></i><span>{{ t('bl_schedule') }}</span>
                        </button>
                        <button v-if="hasSettings" type="button" class="dp-bl__power dp-bl__action dp-bl__settings-btn" :disabled="busy" :title="t('bl_settings_hint')" @click.stop="openSettings">
                            <i class="fas fa-sliders-h"></i><span>{{ t('bl_settings') }}</span>
                        </button>
                    </div>
                </div>
                <div v-if="(updatedAt && showUpdated) || ipValue" class="dp-bl__updated">
                    <span v-if="ipValue" class="dp-bl__ip" :title="t('bl_ip')"><i class="fas fa-network-wired"></i>{{ ipValue }}</span>
                    <span v-if="updatedAt && showUpdated">{{ t('bl_updated') }} {{ updatedText }}</span>
                </div>
            </div>
            <div v-if="schedule.open" class="modal-overlay bl-sched-modal" style="z-index:1300" @click.self="closeSchedule">
                <div class="bl-sched" @click.stop>
                    <div class="bl-sched__head">
                        <i class="fas fa-calendar-week"></i>
                        <div class="bl-sched__title">{{ t('bl_schedule') }}</div>
                        <button type="button" class="bl-sched__x" :title="t('close')" @click="closeSchedule">✕</button>
                    </div>
                    <div v-if="schedule.error" class="bl-sched__err">{{ schedule.error }}</div>
                    <div v-else-if="schedule.msg" class="bl-sched__ok">{{ schedule.msg }}</div>
                    <div class="bl-sched__wrap">
                        <table class="bl-sched__table">
                            <thead>
                                <tr>
                                    <th>№</th>
                                    <th v-for="d in weekDays" :key="'h' + d.key">{{ d.short }}</th>
                                    <th>{{ t('bl_sched_start') }}</th>
                                    <th>{{ t('bl_sched_end') }}</th>
                                    <th>{{ t('bl_sched_temp') }}</th>
                                    <th>{{ t('bl_sched_active') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(r, i) in schedule.rows" :key="r.uid">
                                    <td class="bl-sched__num">{{ i + 1 }}</td>
                                    <td v-for="(n, di) in 7" :key="'d' + di"><input type="checkbox" v-model="r.days[di]"></td>
                                    <td><input type="number" min="0" max="23" step="1" v-model.number="r.start"></td>
                                    <td><input type="number" min="1" max="24" step="1" v-model.number="r.end"></td>
                                    <td><input type="number" min="0" max="40" step="0.5" v-model.number="r.temp"></td>
                                    <td><input type="checkbox" v-model="r.active"></td>
                                    <td><button type="button" class="bl-sched__del" :title="t('bl_sched_remove')" @click="removeScheduleRow(i)"><i class="fas fa-trash"></i></button></td>
                                </tr>
                                <tr v-if="!schedule.rows.length"><td colspan="13" class="bl-sched__empty">{{ t('bl_sched_empty') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="bl-sched__foot">
                        <button type="button" class="bl-sched__add" @click="addScheduleRow"><i class="fas fa-plus"></i>{{ t('bl_sched_add') }}</button>
                        <div style="flex:1"></div>
                        <button type="button" class="bl-sched__btn" @click="closeSchedule">{{ t('cancel') }}</button>
                        <button type="button" class="bl-sched__btn is-primary" :disabled="schedule.busy" @click="saveSchedule">{{ schedule.busy ? t('bl_sched_saving') : t('bl_sched_apply') }}</button>
                    </div>
                </div>
            </div>
            <div v-if="settings.open" class="modal-overlay bl-set-modal" style="z-index:1300" @click.self="closeSettings">
                <div class="bl-set" @click.stop>
                    <div class="bl-set__head">
                        <i class="fas fa-sliders-h"></i>
                        <div class="bl-set__title">{{ t('bl_settings') }}</div>
                        <button type="button" class="bl-set__x" :title="t('close')" @click="closeSettings">✕</button>
                    </div>
                    <div v-if="settings.error" class="bl-set__err">{{ settings.error }}</div>
                    <div v-else-if="settings.msg" class="bl-set__ok">{{ settings.msg }}</div>
                    <div class="bl-set__wrap">
                        <div v-for="s in settingsDefs" :key="s.key" class="bl-set__row">
                            <label class="bl-set__label">{{ t(s.label) }}</label>
                            <select v-if="s.kind === 'select'" class="bl-set__select" v-model="settings.model[s.key]">
                                <option v-for="opt in s.options" :key="opt.value" :value="opt.value">{{ modeText(opt.label) }}</option>
                            </select>
                            <input v-else-if="s.kind === 'time'" class="bl-set__input" type="time" v-model="settings.model[s.key]">
                            <input v-else class="bl-set__input" type="number" :min="s.min" :max="s.max" :step="s.step" v-model="settings.model[s.key]">
                        </div>
                        <div v-if="!settingsDefs.length" class="bl-set__empty">{{ t('bl_set_none') }}</div>
                    </div>
                    <div class="bl-set__foot">
                        <div style="flex:1"></div>
                        <button type="button" class="bl-set__btn" @click="closeSettings">{{ t('cancel') }}</button>
                        <button type="button" class="bl-set__btn is-primary" :disabled="settings.busy || aliveDisabled" @click="saveSettings">{{ settings.busy ? t('bl_set_saving') : t('bl_set_apply') }}</button>
                    </div>
                </div>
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
            busy: false,
            boxW: Number(this.widget && this.widget.width) || 340,
            boxH: Number(this.widget && this.widget.height) || 360,
            displayH: 0,
            readingBoxH: 0,
            schedUid: 0,
            isAlive: true,
            aliveTimer: null,
            schedule: { open: false, rows: [], busy: false, error: '', msg: '' },
            settings: { open: false, model: {}, initial: {}, busy: false, error: '', msg: '' }
        };
    },
    computed: {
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
            const w = this.boxW || 340;
            const factor = this.segFactor(sc && sc.value, sc && sc.digits);
            const byW = Math.max(40, w - 100) / factor;
            /* Высота берётся у самого поля показаний: под ним стоят подпись и
               кнопки, и их высота зависит от того, какие функции настроены. */
            const room = this.readingBoxH > 0 ? Math.max(12, this.readingBoxH - 2) : Math.max(40, (this.boxH || 360) - 220);
            return Math.round(Math.max(16, Math.min(byW, room, 140)));
        },
        screens() {
            const list = [];
            if (this.cfgPair('object', 'property')) {
                list.push({ key: 'room', label: this.t('bl_room'), type: 'single', value: this.readValue(this.widget.object, this.widget.property), unit: '°C', digits: 1 });
            }
            if (this.cfgPair('object_room_target', 'property_room_target')) {
                list.push({ key: 'room_target', label: this.t('bl_room_target'), type: 'single', value: this.readValue(this.widget.object_room_target, this.widget.property_room_target), unit: '°C', digits: 1 });
            }
            if (this.cfgPair('object_flow', 'property_flow')) {
                list.push({ key: 'flow', label: this.t('bl_flow'), type: 'single', value: this.readValue(this.widget.object_flow, this.widget.property_flow), unit: '°C', digits: 1 });
            }
            if (this.cfgPair('object_dhw', 'property_dhw')) {
                list.push({ key: 'dhw', label: this.t('bl_dhw'), type: 'single', value: this.readValue(this.widget.object_dhw, this.widget.property_dhw), unit: '°C', digits: 1 });
            }
            if (this.cfgPair('object_dhw_target', 'property_dhw_target')) {
                list.push({ key: 'dhw_target', label: this.t('bl_dhw_target'), type: 'single', value: this.readValue(this.widget.object_dhw_target, this.widget.property_dhw_target), unit: '°C', digits: 1 });
            }
            if (this.cfgPair('object_pressure', 'property_pressure')) {
                list.push({ key: 'pressure', label: this.t('bl_pressure'), type: 'single', value: this.readValue(this.widget.object_pressure, this.widget.property_pressure), unit: 'bar', digits: 2 });
            }
            if (this.cfgPair('object_power', 'property_power')) {
                list.push({ key: 'power', label: this.t('bl_power'), type: 'single', value: this.readValue(this.widget.object_power, this.widget.property_power), unit: this.t('bl_unit_kw'), digits: 1 });
            }
            return list;
        },
        currentScreen() {
            const list = this.screens;
            if (!list.length) return { key: 'empty', label: this.t('bl_room'), type: 'single', value: null, unit: '°C', digits: 1 };
            const idx = Math.max(0, Math.min(this.screenIndex, list.length - 1));
            return list[idx];
        },
        hasPowerControl() {
            return this.cfgPair('object_status', 'property_status') || this.cfg('object_switch') || (this.cfg('object_on') && this.cfg('object_off'));
        },
        hasMode() {
            return this.cfgPair('object_mode', 'property_mode') && this.modeOptions.length > 0;
        },
        hasRoomTarget() {
            return this.cfgPair('object_room_target', 'property_room_target');
        },
        hasDhwTarget() {
            return this.cfgPair('object_dhw_target', 'property_dhw_target');
        },
        hasDhwSwitch() {
            return this.cfgPair('object_dhw_switch', 'property_dhw_switch');
        },
        hasSchedule() {
            return this.cfgPair('object_schedule', 'property_schedule');
        },
        settingsDefs() {
            return BoilerSettingDefs.filter(d => this.cfgPair(d.object, d.property));
        },
        hasSettings() {
            return this.settingsDefs.length > 0;
        },
        aliveConfigured() {
            return this.cfgPair('object_alive', 'property_alive');
        },
        aliveDisabled() {
            return this.aliveConfigured && this.isAlive === false;
        },
        ipValue() {
            if (!this.cfgPair('object_ip', 'property_ip')) return '';
            const raw = this.readValue(this.widget.object_ip, this.widget.property_ip);
            return raw === undefined || raw === null ? '' : String(raw).trim();
        },
        hasMessage() {
            return this.cfgPair('object_message', 'property_message');
        },
        messageText() {
            if (!this.hasMessage) return '';
            const raw = this.readValue(this.widget.object_message, this.widget.property_message);
            if (raw === undefined || raw === null) return '';
            return String(raw).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
        },
        dhwOnValue() {
            return this.widget.dhw_on_value === undefined || this.widget.dhw_on_value === null || String(this.widget.dhw_on_value).trim() === '' ? '1' : String(this.widget.dhw_on_value).trim();
        },
        dhwOffValue() {
            return this.widget.dhw_off_value === undefined || this.widget.dhw_off_value === null || String(this.widget.dhw_off_value).trim() === '' ? '0' : String(this.widget.dhw_off_value).trim();
        },
        dhwSwitchOn() {
            if (!this.hasDhwSwitch) return false;
            const raw = this.readValue(this.widget.object_dhw_switch, this.widget.property_dhw_switch);
            if (raw !== undefined && raw !== null && String(raw).trim() !== '') {
                return this.sameValue(raw, this.dhwOnValue);
            }
            const st = (this.widget && window.__dpWidgetState[this.widget.id]) || {};
            return !!st.isDhwOn;
        },
        weekDays() {
            return [
                { key: 'mon', short: this.t('bl_day_mon'), full: this.t('bl_day_mon_full') },
                { key: 'tue', short: this.t('bl_day_tue'), full: this.t('bl_day_tue_full') },
                { key: 'wed', short: this.t('bl_day_wed'), full: this.t('bl_day_wed_full') },
                { key: 'thu', short: this.t('bl_day_thu'), full: this.t('bl_day_thu_full') },
                { key: 'fri', short: this.t('bl_day_fri'), full: this.t('bl_day_fri_full') },
                { key: 'sat', short: this.t('bl_day_sat'), full: this.t('bl_day_sat_full') },
                { key: 'sun', short: this.t('bl_day_sun'), full: this.t('bl_day_sun_full') }
            ];
        },
        hasControls() {
            return this.hasPowerControl || this.hasMode || this.hasRoomTarget || this.hasDhwTarget || this.hasDhwSwitch || this.hasSchedule || this.hasSettings;
        },
        onValue() {
            return this.widget.on_value === undefined || this.widget.on_value === null || String(this.widget.on_value).trim() === '' ? '1' : String(this.widget.on_value).trim();
        },
        offValue() {
            return this.widget.off_value === undefined || this.widget.off_value === null || String(this.widget.off_value).trim() === '' ? '0' : String(this.widget.off_value).trim();
        },
        powerOn() {
            if (this.cfgPair('object_status', 'property_status')) {
                const raw = this.readValue(this.widget.object_status, this.widget.property_status);
                if (raw !== undefined && raw !== null && String(raw).trim() !== '') {
                    return this.sameValue(raw, this.onValue);
                }
            }
            const st = (this.widget && window.__dpWidgetState[this.widget.id]) || {};
            return !!st.isOn;
        },
        modeOptions() {
            return String(this.widget.modes || '').split(',').map(s => s.trim()).filter(Boolean).map(s => {
                const p = s.split('|').map(x => x.trim());
                return { value: p[0], label: p[1] || p[0] };
            }).filter(o => o.value !== '' && !this.sameValue(o.value, 'off'));
        },
        modeRaw() {
            if (!this.cfgPair('object_mode', 'property_mode')) return '';
            const raw = this.readValue(this.widget.object_mode, this.widget.property_mode);
            return raw === undefined || raw === null ? '' : String(raw).trim();
        },
        roomTargetValue() {
            const raw = this.readValue(this.widget.object_room_target, this.widget.property_room_target);
            if (raw === undefined || raw === null || String(raw).trim() === '') return null;
            const n = Number(raw);
            return Number.isFinite(n) ? n : null;
        },
        dhwTargetValue() {
            const raw = this.readValue(this.widget.object_dhw_target, this.widget.property_dhw_target);
            if (raw === undefined || raw === null || String(raw).trim() === '') return null;
            const n = Number(raw);
            return Number.isFinite(n) ? n : null;
        },
        roomStep() {
            const n = Number(this.widget.room_step);
            return Number.isFinite(n) && n > 0 ? n : 0.5;
        },
        dhwStep() {
            const n = Number(this.widget.dhw_step);
            return Number.isFinite(n) && n > 0 ? n : 1;
        },
        roomTargetText() {
            return this.roomTargetValue === null ? '--' : this.roomTargetValue.toFixed(1) + '°';
        },
        dhwTargetText() {
            return this.dhwTargetValue === null ? '--' : this.dhwTargetValue.toFixed(0) + '°';
        },
        updatedText() {
            if (!this.updatedAt) return '';
            const d = new Date(this.updatedAt);
            return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0');
        }
    },
    watch: {
        'widget.id'() { this.restoreState(); this.loadAll(); this.restartCycle(); this.observeSize(); this.initAlive(); },
        'widget.auto_cycle'() { this.restartCycle(); },
        'widget.object_alive'() { this.initAlive(); },
        'widget.property_alive'() { this.initAlive(); },
        'widget.alive_timeout'() { this.initAlive(); },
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
        this.initAlive();
        this.wsListener = (ev) => this.applyWsProperty(ev && ev.detail);
        window.addEventListener('dp-ws-property', this.wsListener);
    },
    beforeUnmount() {
        if (this.pollTimer) clearInterval(this.pollTimer);
        if (this.cycleTimer) clearInterval(this.cycleTimer);
        if (this.aliveTimer) { clearInterval(this.aliveTimer); this.aliveTimer = null; }
        if (this.sizeObserver) { this.sizeObserver.disconnect(); this.sizeObserver = null; }
        if (this.wsListener) { window.removeEventListener('dp-ws-property', this.wsListener); this.wsListener = null; }
    },
    methods: {
        observeSize() {
            if (typeof ResizeObserver === 'undefined') return;
            if (this.sizeObserver) { this.sizeObserver.disconnect(); this.sizeObserver = null; }
            const el = this.$refs && this.$refs.display;
            if (!el) return;
            const reading = this.$refs && this.$refs.reading;
            this.sizeObserver = new ResizeObserver(entries => {
                for (const entry of entries) {
                    const h = entry.contentRect && entry.contentRect.height;
                    if (!h) continue;
                    if (entry.target === reading) this.readingBoxH = h;
                    else this.displayH = h;
                }
            });
            this.sizeObserver.observe(el);
            if (reading) this.sizeObserver.observe(reading);
            this.displayH = el.clientHeight || this.displayH;
            if (reading) this.readingBoxH = reading.clientHeight || this.readingBoxH;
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
        persistValues() {
            const st = this.uiState();
            if (st) { st.values = { ...this.values }; st.updatedAt = this.updatedAt; st.screenIndex = this.screenIndex; }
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
        sameValue(a, b) {
            return String(a === undefined || a === null ? '' : a).trim().toLowerCase() === String(b === undefined || b === null ? '' : b).trim().toLowerCase();
        },
        readValue(object, property) {
            if (!object || !property) return undefined;
            return this.values[object + '.' + property];
        },
        modeText(label) {
            const key = String(label || '');
            if (!key) return '';
            const tr = this.t(key);
            return tr !== key ? tr : key;
        },
        modeIsActive(m) {
            return this.modeRaw !== '' && this.sameValue(this.modeRaw, m.value);
        },
        nextScreen(manual) {
            if (!this.screens.length) return;
            this.screenIndex = (this.screenIndex + 1) % this.screens.length;
            this.persistValues();
            if (manual) this.restartCycle();
        },
        restartCycle() {
            if (this.cycleTimer) { clearInterval(this.cycleTimer); this.cycleTimer = null; }
            const sec = parseInt(this.widget.auto_cycle, 10);
            if (!Number.isFinite(sec) || sec <= 0) return;
            this.cycleTimer = setInterval(() => this.nextScreen(false), sec * 1000);
        },
        lock() {
            this.busy = true;
            setTimeout(() => { this.busy = false; }, 350);
        },
        methodAddress(field) {
            const address = this.widget[field];
            if (!address) return '';
            const p = String(address).split('/');
            return 'method/' + p[0] + (p[1] ? '/' + p[1] : '');
        },
        async write(object, property, value) {
            if (!object || !property) return;
            if (this.aliveDisabled) return;
            this.values[object + '.' + property] = String(value);
            this.persistValues();
            try {
                await dpAPI('setProperty?' + new URLSearchParams({ object: object, property: property, value: String(value) }));
            } catch (e) { /* связь может пропасть — следующее обновление поправит */ }
            setTimeout(() => this.loadAll(), 600);
        },
        async togglePower() {
            if (this.busy || this.aliveDisabled || !this.hasPowerControl) return;
            const next = !this.powerOn;
            this.lock();
            const st = this.uiState();
            if (st) st.isOn = next;
            const statusPair = this.cfgPair('object_status', 'property_status');
            if (statusPair) {
                this.values[this.widget.object_status + '.' + this.widget.property_status] = next ? this.onValue : this.offValue;
                this.persistValues();
            }
            try {
                if (this.widget.object_switch) {
                    await dpAPI(this.methodAddress('object_switch'));
                } else if (this.widget.object_on && this.widget.object_off) {
                    await dpAPI(this.methodAddress(next ? 'object_on' : 'object_off'));
                } else if (statusPair) {
                    await dpAPI('setProperty?' + new URLSearchParams({
                        object: this.widget.object_status,
                        property: this.widget.property_status,
                        value: next ? this.onValue : this.offValue
                    }));
                }
            } catch (e) { /* ignore */ }
            setTimeout(() => this.loadAll(), 800);
        },
        async setMode(mode) {
            if (!mode || this.busy || this.aliveDisabled || !this.hasMode) return;
            this.lock();
            const st = this.uiState();
            if (st) st.lastModeValue = mode.value;
            await this.write(this.widget.object_mode, this.widget.property_mode, mode.value);
        },
        async toggleDhw() {
            if (this.busy || this.aliveDisabled || !this.hasDhwSwitch) return;
            const next = !this.dhwSwitchOn;
            this.lock();
            const st = this.uiState();
            if (st) st.isDhwOn = next;
            await this.write(this.widget.object_dhw_switch, this.widget.property_dhw_switch, next ? this.dhwOnValue : this.dhwOffValue);
        },
        newScheduleRow(row) {
            const clamp = (v, lo, hi, def) => {
                const n = Number(v);
                return Number.isFinite(n) ? Math.min(hi, Math.max(lo, n)) : def;
            };
            const src = Array.isArray(row) ? row : [];
            const days = [];
            for (let i = 0; i < 7; i++) days.push(!!Number(src[i] || 0));
            return {
                uid: ++this.schedUid,
                days: days,
                start: Math.round(clamp(src[7], 0, 23, 0)),
                end: Math.round(clamp(src[8], 1, 24, 24)),
                temp: Math.round(clamp(Number(src[9]) / 10, 0, 40, 22) * 10) / 10,
                active: src.length ? !!Number(src[10] || 0) : true
            };
        },
        parseSchedule(raw) {
            let arr = raw;
            if (typeof arr === 'string') {
                const s = arr.trim();
                if (!s) {
                    arr = [];
                } else {
                    try { arr = JSON.parse(s); } catch (e) { arr = null; }
                }
            }
            if (!Array.isArray(arr)) return null;
            return arr.filter(r => Array.isArray(r) && r.length >= 11).map(r => this.newScheduleRow(r));
        },
        async openSchedule() {
            if (!this.hasSchedule) return;
            this.schedule.open = true;
            this.schedule.error = '';
            this.schedule.msg = '';
            this.schedule.rows = [];
            this.schedule.busy = true;
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({
                    object: this.widget.object_schedule,
                    property: this.widget.property_schedule
                }));
                if (d && d.error) {
                    this.schedule.error = String(d.error);
                    return;
                }
                const rows = this.parseSchedule(d ? d.value : '');
                if (rows === null) {
                    this.schedule.error = this.t('bl_sched_bad');
                    return;
                }
                this.schedule.rows = rows;
            } catch (e) {
                this.schedule.error = this.t('bl_sched_load_fail');
            } finally {
                this.schedule.busy = false;
            }
        },
        closeSchedule() {
            if (this.schedule.busy) return;
            this.schedule.open = false;
            this.schedule.error = '';
            this.schedule.msg = '';
        },
        addScheduleRow() {
            this.schedule.rows.push(this.newScheduleRow(null));
        },
        removeScheduleRow(i) {
            this.schedule.rows.splice(i, 1);
        },
        scheduleRowPayload(r) {
            const days = [];
            for (let i = 0; i < 7; i++) days.push(r.days[i] ? 1 : 0);
            let start = Number(r.start);
            let end = Number(r.end);
            if (!Number.isFinite(start)) start = 0;
            if (!Number.isFinite(end)) end = 24;
            start = Math.min(23, Math.max(0, Math.round(start)));
            end = Math.min(24, Math.max(1, Math.round(end)));
            if (end <= start) end = Math.min(24, start + 1);
            let temp = Number(r.temp);
            if (!Number.isFinite(temp)) temp = 22;
            temp = Math.min(40, Math.max(0, temp));
            return days.concat([start, end, Math.round(temp * 10), r.active ? 1 : 0]);
        },
        async saveSchedule() {
            if (this.schedule.busy || this.aliveDisabled || !this.hasSchedule) return;
            this.schedule.error = '';
            this.schedule.msg = '';
            const payload = this.schedule.rows.map(r => this.scheduleRowPayload(r));
            this.schedule.busy = true;
            try {
                const d = await dpAPI('setProperty?' + new URLSearchParams({
                    object: this.widget.object_schedule,
                    property: this.widget.property_schedule,
                    value: JSON.stringify(payload)
                }));
                if (d && d.error) {
                    this.schedule.error = String(d.error);
                    return;
                }
                this.schedule.msg = this.t('bl_sched_saved');
                setTimeout(() => this.loadAll(), 1200);
            } catch (e) {
                this.schedule.error = this.t('bl_sched_save_fail');
            } finally {
                this.schedule.busy = false;
            }
        },
        settingRawValue(def) {
            const raw = this.readValue(this.widget[def.object], this.widget[def.property]);
            if (raw === undefined || raw === null) return '';
            let s = String(raw).trim();
            if (def.kind === 'number') {
                const n = Number(s.replace(',', '.'));
                if (Number.isFinite(n)) s = String(n);
            }
            return s;
        },
        settingString(def, v) {
            if (v === undefined || v === null) return '';
            let s = String(v).trim();
            if (def.kind === 'number') {
                const n = Number(s.replace(',', '.'));
                return Number.isFinite(n) ? String(n) : '';
            }
            if (def.kind === 'time') {
                const m = s.match(/^(\d{1,2}):(\d{2})$/);
                if (m) {
                    const h = Math.min(23, Math.max(0, parseInt(m[1], 10)));
                    const mi = Math.min(59, Math.max(0, parseInt(m[2], 10)));
                    s = String(h).padStart(2, '0') + ':' + String(mi).padStart(2, '0');
                }
            }
            return s;
        },
        settingValid(def, s) {
            if (s === '') return false;
            if (def.kind === 'select') return def.options.some(o => String(o.value) === s);
            if (def.kind === 'time') return /^([01]\d|2[0-3]):[0-5]\d$/.test(s);
            if (def.kind === 'number') {
                const n = Number(s.replace(',', '.'));
                if (!Number.isFinite(n)) return false;
                if (def.min !== undefined && n < def.min) return false;
                if (def.max !== undefined && n > def.max) return false;
                return true;
            }
            return true;
        },
        openSettings() {
            if (!this.hasSettings) return;
            const model = {};
            const initial = {};
            for (const def of this.settingsDefs) {
                const v = this.settingRawValue(def);
                model[def.key] = v;
                initial[def.key] = v;
            }
            this.settings.model = model;
            this.settings.initial = initial;
            this.settings.error = '';
            this.settings.msg = '';
            this.settings.busy = false;
            this.settings.open = true;
        },
        closeSettings() {
            if (this.settings.busy) return;
            this.settings.open = false;
            this.settings.error = '';
            this.settings.msg = '';
        },
        async saveSettings() {
            if (this.settings.busy || this.aliveDisabled || !this.hasSettings) return;
            this.settings.error = '';
            this.settings.msg = '';
            const changes = [];
            for (const def of this.settingsDefs) {
                const cur = this.settingString(def, this.settings.model[def.key]);
                if (cur === this.settings.initial[def.key]) continue;
                if (!this.settingValid(def, cur)) {
                    this.settings.error = this.t('bl_set_bad') + ': ' + this.t(def.label);
                    return;
                }
                changes.push({ def: def, value: cur });
            }
            if (!changes.length) {
                this.settings.msg = this.t('bl_set_nochange');
                return;
            }
            this.settings.busy = true;
            try {
                for (const ch of changes) {
                    const object = this.widget[ch.def.object];
                    const property = this.widget[ch.def.property];
                    const d = await dpAPI('setProperty?' + new URLSearchParams({
                        object: object,
                        property: property,
                        value: ch.value
                    }));
                    if (d && d.error) {
                        this.settings.error = String(d.error);
                        return;
                    }
                    this.values[object + '.' + property] = ch.value;
                    this.settings.initial[ch.def.key] = ch.value;
                }
                this.persistValues();
                this.settings.msg = this.t('bl_set_saved');
                setTimeout(() => this.loadAll(), 1200);
            } catch (e) {
                this.settings.error = this.t('bl_set_save_fail');
            } finally {
                this.settings.busy = false;
            }
        },
        adjustRoom(delta) {
            const cur = this.roomTargetValue;
            if (cur === null) return;
            const min = Number(this.widget.room_min);
            const max = Number(this.widget.room_max);
            let v = cur + delta;
            if (Number.isFinite(min)) v = Math.max(min, v);
            if (Number.isFinite(max)) v = Math.min(max, v);
            v = Math.round(v * 10) / 10;
            this.write(this.widget.object_room_target, this.widget.property_room_target, v);
        },
        adjustDhw(delta) {
            const min = Number(this.widget.dhw_min);
            const max = Number(this.widget.dhw_max);
            let cur = this.dhwTargetValue;
            if (cur === null) {
                /* Уставки ещё нет (котёл отдаёт пустую, пока ГВС ни разу не
                   включали): начинаем с привычных 55 °C, чтобы −/+ работали. */
                const fallback = 55;
                const inRange = Number.isFinite(min) && Number.isFinite(max) && fallback >= min && fallback <= max;
                cur = inRange || !Number.isFinite(min) ? fallback : min;
            }
            let v = cur + delta;
            if (Number.isFinite(min)) v = Math.max(min, v);
            if (Number.isFinite(max)) v = Math.min(max, v);
            v = Math.round(v * 10) / 10;
            this.write(this.widget.object_dhw_target, this.widget.property_dhw_target, v);
        },
        initAlive() {
            if (this.aliveTimer) { clearInterval(this.aliveTimer); this.aliveTimer = null; }
            if (!this.aliveConfigured) { this.isAlive = true; return; }
            this.checkAlive();
            const sec = Number(this.widget.alive_timeout);
            this.aliveTimer = setInterval(() => this.checkAlive(), (Number.isFinite(sec) && sec > 0 ? sec : 10) * 1000);
        },
        async checkAlive() {
            if (!this.aliveConfigured) { this.isAlive = true; return; }
            try {
                const d = await dpAPI('getProperty?' + new URLSearchParams({
                    object: this.widget.object_alive,
                    property: this.widget.property_alive
                }));
                const raw = d && !d.error && d.value !== undefined && d.value !== null ? String(d.value).trim() : '';
                this.isAlive = raw !== '' && raw !== '0';
            } catch (e) { /* при сбое связи оставляем прежнее состояние */ }
        },
        /* Пары «объект.свойство», которые виджет показывает и пишет. По этому
           списку событие сокета находит, в какое поле положить значение. */
        wsPairKeys() {
            const map = {};
            const add = (o, p) => { if (o && p) map[(o + '.' + p).toLowerCase()] = o + '.' + p; };
            add(this.widget.object, this.widget.property);
            add(this.widget.object_room_target, this.widget.property_room_target);
            add(this.widget.object_flow, this.widget.property_flow);
            add(this.widget.object_dhw, this.widget.property_dhw);
            add(this.widget.object_dhw_target, this.widget.property_dhw_target);
            add(this.widget.object_pressure, this.widget.property_pressure);
            add(this.widget.object_power, this.widget.property_power);
            add(this.widget.object_ip, this.widget.property_ip);
            add(this.widget.object_message, this.widget.property_message);
            add(this.widget.object_status, this.widget.property_status);
            add(this.widget.object_dhw_switch, this.widget.property_dhw_switch);
            add(this.widget.object_mode, this.widget.property_mode);
            add(this.widget.object_alive, this.widget.property_alive);
            for (const def of BoilerSettingDefs) add(this.widget[def.object], this.widget[def.property]);
            return map;
        },
        /* Значение пришло по сокету: кладём его в то же поле, из которого читают
           экраны, и обновляем признак связи. Компонент при этом не пересоздаётся. */
        applyWsProperty(detail) {
            if (!detail || !detail.key) return;
            const key = String(detail.key).toLowerCase();
            const store = this.wsPairKeys()[key];
            if (!store) return;
            this.values[store] = detail.value;
            if (this.widget.object_alive && this.widget.property_alive
                && key === (this.widget.object_alive + '.' + this.widget.property_alive).toLowerCase()) {
                const raw = detail.value !== undefined && detail.value !== null ? String(detail.value).trim() : '';
                this.isAlive = raw !== '' && raw !== '0';
            }
            this.updatedAt = Date.now();
            this.persistValues();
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
            add(this.widget.object_room_target, this.widget.property_room_target);
            add(this.widget.object_flow, this.widget.property_flow);
            add(this.widget.object_dhw, this.widget.property_dhw);
            add(this.widget.object_dhw_target, this.widget.property_dhw_target);
            add(this.widget.object_pressure, this.widget.property_pressure);
            add(this.widget.object_power, this.widget.property_power);
            add(this.widget.object_ip, this.widget.property_ip);
            add(this.widget.object_message, this.widget.property_message);
            add(this.widget.object_status, this.widget.property_status);
            add(this.widget.object_dhw_switch, this.widget.property_dhw_switch);
            add(this.widget.object_mode, this.widget.property_mode);
            for (const def of BoilerSettingDefs) {
                add(this.widget[def.object], this.widget[def.property]);
            }
            await Promise.all(pairs.map(p => this.loadValue(p[0], p[1])));
            this.updatedAt = Date.now();
            this.persistValues();
        }
    }
};

window.DpWidgets = window.DpWidgets || {};
window.DpWidgets.boiler = BoilerWidget;
