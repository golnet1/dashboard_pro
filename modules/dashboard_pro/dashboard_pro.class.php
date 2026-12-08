<?php

class dashboard_pro extends module
{
    function __construct()
    {
        $this->name = "dashboard_pro";
        $this->loadLanguage();
        $this->title = LANG_DASHBOARD_PRO_TITLE;
        $this->module_category = "<#LANG_SECTION_APPLICATIONS#>";
        $this->checkInstalled();
    }

    function loadLanguage()
    {
        $lang = defined('SETTINGS_SITE_LANGUAGE') ? SETTINGS_SITE_LANGUAGE : '';
        $lang_dir = dirname(DIR_MODULES) . '/languages/';
        if ($lang && file_exists($lang_dir . $this->name . '_' . $lang . '.php'))
            include_once($lang_dir . $this->name . '_' . $lang . '.php');
        if (file_exists($lang_dir . $this->name . '_default.php'))
            include_once($lang_dir . $this->name . '_default.php');
    }

    function saveParams($data = 1)
    {
        $p = array();
        if (IsSet($this->id)) $p["id"] = $this->id;
        if (IsSet($this->view_mode)) $p["view_mode"] = $this->view_mode;
        if (IsSet($this->edit_mode)) $p["edit_mode"] = $this->edit_mode;
        if (IsSet($this->tab)) $p["tab"] = $this->tab;
        return parent::saveParams($p);
    }

    function getParams()
    {
        global $id, $mode, $view_mode, $edit_mode, $tab;
        if (isset($id)) $this->id = $id;
        if (isset($mode)) $this->mode = $mode;
        if (isset($view_mode)) $this->view_mode = $view_mode;
        if (isset($edit_mode)) $this->edit_mode = $edit_mode;
        if (isset($tab)) $this->tab = $tab;
    }

    function run()
    {
        $out = array();
        if ($this->action == 'admin') {
            $this->admin($out);
        } else {
            $this->usual($out);
        }
        if (IsSet($this->owner->action)) $out['PARENT_ACTION'] = $this->owner->action;
        if (IsSet($this->owner->name)) $out['PARENT_NAME'] = $this->owner->name;
        $out['VIEW_MODE'] = $this->view_mode;
        $out['EDIT_MODE'] = $this->edit_mode;
        $out['MODE'] = $this->mode;
        $out['ACTION'] = $this->action;
        $this->data = $out;
        $p = new parser(DIR_TEMPLATES . $this->name . "/" . $this->name . ".html", $this->data, $this);
        $this->result = $p->result;
    }

    function admin(&$out)
    {
        $this->getConfig();
        /* Админка модуля - ещё одна точка, где правило возвращается после
           обновления Majordomo: .htaccess мог быть только что перезаписан. */
        $this->syncMainPageRedirect();
        $out['DASHBOARDS'] = $this->loadDashboardSettings();
    }

    function usual(&$out)
    {
        $this->getConfig();
        $out['APP_TITLE'] = LANG_DASHBOARD_PRO_TITLE;
        $out['USER_NAME'] = gg('UserName');
        $out['SITE_TITLE'] = gg('site_title');
        $out['API_BASE'] = ROOTHTML . 'api.php/module/dashboard_pro/';
        $ws_host = gg('ThisComputer.websockets_server');
        if (!$ws_host) {
            $ws_host = ($_SERVER['HTTPS'] ? 'wss://' : 'ws://') . $_SERVER['HTTP_HOST'];
        }
        $out['WS_HOST'] = $ws_host;
        $out['DASHBOARD_SETTINGS'] = json_encode($this->settingsForUi());
        $out['PANELS'] = json_encode($this->loadPanels());
    }

    function api($params)
    {
        /* Каждая ошибка apiDispatch попадает в MajorDojo DebMes - всегда, независимо
           от тумблера отладки. Исключения логируются и пробрасываются наверх.
           Эндпоинт lang отдаёт словарь интерфейса, а не результат работы: в нём
           штатно есть ключ 'error' (надпись для UI), поэтому его авто-лог
           игнорируется. */
        try {
            $res = $this->apiDispatch($params);
            if (($params['request'][0] ?? '') !== 'lang' && is_array($res) && !empty($res['error'])) {
                $this->dErr('api/' . ($params['request'][0] ?? '?') . ': ' . $res['error']);
            }
            return $res;
        } catch (\Throwable $e) {
            $this->dErr('api/' . ($params['request'][0] ?? '?') . ' exception: ' . $e->getMessage());
            throw $e;
        }
    }

    function apiDispatch($params)
    {
        global $session;
        if (!$session) {
            $session = new session("prj");
        }
        if (empty($session->data['DP_PRO_USERNAME']) && empty($session->data['DP_PRO_LOGGED_OUT'])) {
            $rememberUser = $this->restoreRememberedUser();
            if ($rememberUser) {
                $session->data['DP_PRO_USERNAME'] = $rememberUser['USERNAME'];
                $session->data['DP_PRO_USER_ID'] = $rememberUser['ID'];
                $session->data['DP_PRO_USER_ACCESS'] = $rememberUser['IS_ADMIN'] ? 'admin' : 'user';
                $session->data['DP_PRO_LOGGED_OUT'] = false;
                $session->save();
            }
        }
        /* Общий шлагбаум: всё, что пишет или выполняет что-то на сервере,
           требует вошедшего пользователя. Эндпоинты, которые только читают
           (panels GET, settings GET, lang, test и подобные), пропускаются:
           без логина они отдают пусто или базовые значения, но ничего не
           меняют и ни к чьим данным не дают доступа. Список ведётся явно,
           чтобы новый пишущий эндпоинт нельзя было забыть закрыть - о нём
           напомнит эта же проверка. */
        $writeEndpoints = array(
            'chat', 'notifications', 'cleanupWidgets',
            'restorePanels', 'wizard', 'execCommand', 'tvKey', 'scriptRun',
            'say', 'exportToUser', 'setProperty', 'cmRun', 'objectSave',
            'objectDelete', 'widgetSetEnabled', 'widgetInstall', 'widgetCopy',
            'widgetDelete', 'widgetReorder', 'widgetBuild',
        );
        $endpoint = (string)($params['request'][0] ?? '');
        if (in_array($endpoint, $writeEndpoints, true) && $this->getUserLogin() === '') {
            return ['error' => 'not authorized'];
        }
        /* Панели и настройки читаются методом GET, а пишутся POST: без логина
           чтение отдаёт пусто, но запись отклоняется. */
        if (in_array($endpoint, array('panels', 'settings'), true)
            && strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST'
            && $this->getUserLogin() === '') {
            return ['error' => 'not authorized'];
        }
        /* Авторизованное обращение продлевает сессию панели: без этого она
           умирает через 24 минуты простоя и уносит с собой логин. */
        if ($this->getUserLogin() !== '') {
            $this->touchPanelSession();
        }
        if ($params['request'][0] == 'test') {
            $this->dLog('test ok');
            return ['status' => 'ok', 'time' => time(), 'session' => $session ? 'active' : 'none'];
        }
        if ($params['request'][0] == 'cmLog') {
            /* клиентский лог цветомузыки ([cm][имя-виджета] ...): забирается пакетом
               и уходит в DebMes, но только при включённой отладке у пользователя */
            if ($this->dashDebug()) {
                $input = $this->bodyInput();
                if (!is_array($input)) $input = array();
                $src = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($input['src'] ?? 'widget'));
                if ($src === '') $src = 'widget';
                $lvl = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($input['level'] ?? 'cm'));
                if ($lvl === '') $lvl = 'cm';
                $batch = array();
                if (isset($input['lines']) && is_array($input['lines'])) {
                    foreach ($input['lines'] as $line) {
                        if (is_string($line) && trim($line) !== '') $batch[] = substr($line, 0, 600);
                    }
                } elseif (isset($input['msg'])) {
                    $batch[] = substr((string)$input['msg'], 0, 600);
                }
                if (function_exists('DebMes')) {
                    foreach ($batch as $line) DebMes('[' . $lvl . '][' . $src . '] ' . $line, 'dashboard_pro');
                }
            }
            return ['ok' => 1];
        }
        if ($params['request'][0] == 'checkAuth') {
            if ($session && !empty($session->data['DP_PRO_USERNAME']) && empty($session->data['DP_PRO_LOGGED_OUT'])) {
                $is_admin = ($session->data['DP_PRO_USER_ACCESS'] ?? '') === 'admin';
                $user = SQLSelectOne("SELECT * FROM users WHERE USERNAME LIKE '" . DBSafe($session->data['DP_PRO_USERNAME']) . "'");
                return [
                    'authenticated' => true,
                    'username' => $session->data['DP_PRO_USERNAME'],
                    'name' => $user['NAME'] ?? $session->data['DP_PRO_USERNAME'],
                    'avatar' => $user['AVATAR'] ? '/cms/avatars/' . $user['AVATAR'] : '',
                    'is_admin' => $is_admin,
                    'sessionID' => session_id() ?: (defined('SESSION_ID') ? SESSION_ID : '')
                ];
            }
            if ($session && empty($session->data['DP_PRO_LOGGED_OUT'])) {
                $rememberUser = $this->restoreRememberedUser();
                if ($rememberUser) {
                    $session->data['DP_PRO_USERNAME'] = $rememberUser['USERNAME'];
                    $session->data['DP_PRO_USER_ID'] = $rememberUser['ID'];
                    $session->data['DP_PRO_USER_ACCESS'] = $rememberUser['IS_ADMIN'] ? 'admin' : 'user';
                    $session->data['DP_PRO_LOGGED_OUT'] = false;
                    $session->save();
                    return [
                        'authenticated' => true,
                        'username' => $rememberUser['USERNAME'],
                        'name' => $rememberUser['NAME'] ?? $rememberUser['USERNAME'],
                        'avatar' => $rememberUser['AVATAR'] ? '/cms/avatars/' . $rememberUser['AVATAR'] : '',
                        'is_admin' => (bool)$rememberUser['IS_ADMIN'],
                        'sessionID' => session_id() ?: (defined('SESSION_ID') ? SESSION_ID : '')
                    ];
                }
            }
            return ['authenticated' => false];
        }

        if ($params['request'][0] == 'login') {
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $username = $params['login'] ?? $input['login'] ?? '';
            $password = $params['password'] ?? $input['password'] ?? '';
            if (!$username || !$password) {
                return ['error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED];
            }
            $user = SQLSelectOne("SELECT * FROM users WHERE USERNAME LIKE '" . DBSafe($username) . "'");
            if ($user && ($user['PASSWORD'] == '' || hash('sha512', $password) == $user['PASSWORD'])) {
                if ($session) {
                    $session->data['DP_PRO_USERNAME'] = $user['USERNAME'];
                    $session->data['DP_PRO_USER_ID'] = $user['ID'];
                    $session->data['DP_PRO_USER_ACCESS'] = $user['IS_ADMIN'] ? 'admin' : 'user';
                    $session->data['DP_PRO_LOGGED_OUT'] = false;
                    $session->save();
                    $this->issueRememberToken($user['USERNAME']);
                }
                $this->dLog('login ok: ' . $user['USERNAME']);
                return [
                    'success' => true,
                    'username' => $user['USERNAME'],
                    'name' => $user['NAME'] ?? $user['USERNAME'],
                    'avatar' => $user['AVATAR'] ? '/cms/avatars/' . $user['AVATAR'] : '',
                    'is_admin' => (bool)$user['IS_ADMIN'],
                    'sessionID' => session_id() ?: (defined('SESSION_ID') ? SESSION_ID : '')
                ];
            }
            return ['error' => LANG_DASHBOARD_PRO_LOGIN_INVALID];
        }

        if ($params['request'][0] == 'logout') {
            if ($session) {
                $logoutUser = $session->data['DP_PRO_USERNAME'] ?? '';
                unset($session->data['DP_PRO_USERNAME']);
                unset($session->data['DP_PRO_USER_ID']);
                unset($session->data['DP_PRO_USER_ACCESS']);
                $session->data['DP_PRO_LOGGED_OUT'] = true;
                $session->save();
            } else {
                $logoutUser = '';
            }
            $this->dLog('logout: ' . $logoutUser);
            $this->clearRememberToken();
            return ['success' => true];
        }

        if ($params['request'][0] == 'panels') {
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method == 'POST') {
                $input = $this->bodyInput();
                $panels = $input['panels'] ?? $input['data'] ?? $input;
                $this->savePanels($panels);
                $this->dLog('panels saved');
                return ['success' => true];
            }
            return $this->loadPanels();
        }

        if ($params['request'][0] == 'settings') {
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method == 'POST') {
                $input = $this->bodyInput();
                $settings = $input['settings'] ?? $input['data'] ?? $input;
                /* Переадресация главной страницы - свойство всего сайта, а не
                   одного пользователя, поэтому в личные настройки она не пишется.
                   Состояние живёт в самом .htaccess, и каждый раз, когда настройки
                   сохраняются, блок сверяется с желаемым: если файл правили руками,
                   следующая правка настроек его вернёт к нужному виду. */
                $mainPage = null;
                if (is_array($settings) && array_key_exists('mainPageRedirect', $settings)) {
                    $mainPage = !empty($settings['mainPageRedirect']);
                    unset($settings['mainPageRedirect']);
                }
                if (is_array($settings)) {
                    /* Список модулей озвучки - производный от наличия файлов на
                       диске, в настройках ему делать нечего. А сам выбор чиним
                       под то, что реально установлено: сохранённое имя движка с
                       чужого сайта здесь может не иметь модуля. */
                    unset($settings['ttsModules']);
                    $engines = $this->ttsEngines();
                    if (!$engines) {
                        unset($settings['ttsEngine']);
                    } else {
                        $choice = isset($settings['ttsEngine']) ? (string)$settings['ttsEngine'] : '';
                        if (!isset($engines[$choice])) {
                            $choice = isset($engines['piper_tts']) ? 'piper_tts' : 'sanotts';
                        }
                        $settings['ttsEngine'] = $choice;
                    }
                }
                if (is_array($settings)) {
                    /* Уровень оповещения и раскраска уровней - настройки центра
                       уведомлений: порог отсекает малозначимое, список уровней
                       задаёт цвет и иконку строки. */
                    if (isset($settings['notifyLevel'])) {
                        $settings['notifyLevel'] = max(0, (int)$settings['notifyLevel']);
                    }
                    if (isset($settings['levels'])) {
                        $settings['levels'] = $this->normalizeNotifLevels($settings['levels']);
                    }
                    /* Адрес websocket задаёт сервер, а не клиент: страница лишь
                       получает его. Если сохранить присланное значение, панель
                       однажды запомнит чужой адрес и будет ходить не туда.
                       Поэтому со страницы идёт не адрес, а только намерение
                       "ходить на адрес сервера". Включено - в
                       ThisComputer.websockets_server пишется реальный локальный
                       IP этого сервера, выключено - свойство очищается. Пустое
                       свойство и означает "выключено": по нему же работает и
                       сама страница дашборда, которой ядро отдаёт WS_HOST. */
                    $useServerWs = !empty($settings['wsUseServer']);
                    unset($settings['wsHost'], $settings['wsPort'], $settings['wsUseServer']);
                    $this->applyWebsocketServerAddress($useServerWs);
                    if (isset($settings['refreshInterval'])) {
                        $iv = (int)$settings['refreshInterval'];
                        $settings['refreshInterval'] = ($iv > 0 && $iv <= 3600) ? $iv : 5;
                    }
                }
                $this->saveDashboardSettings($settings);
                $this->dLog('settings saved');
                $out = ['success' => true];
                if ($mainPage !== null) {
                    /* Намерение запоминаем всегда, а файл правим только когда
                       состояние действительно меняется. Ключ сидит в объекте
                       настроек, значит приходит с каждым сохранением, и без этой
                       проверки любое движение ползунка отвечало бы ещё и про
                       главную страницу. Намерение переживает обновление
                       Majordomo, которое заново распаковывает свой .htaccess
                       в корень сайта. */
                    $this->saveMainPageIntent($mainPage);
                    if ($this->mainPageRedirectState()['enabled'] !== $mainPage) {
                        $out['mainPage'] = $this->applyMainPageRedirect($mainPage);
                    }
                }
                return $out;
            }
            return $this->settingsForUi();
        }

        if ($params['request'][0] == 'voiceScripts') {
            $login = $this->getUserLogin();
            if (!$login) {
                return ['error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED];
            }
            $out = [];
            $voskModule = DIR_MODULES . 'vosk/';
            $voskPrepend = $voskModule . 'prepend.php';
            $voskJs = DIR_TEMPLATES . 'vosk/js/vosk.js';
            if (is_file($voskPrepend) && is_file($voskJs)) {
                $cfg = [];
                $cfgFile = $voskModule . 'prepend_config.json';
                if (is_file($cfgFile)) {
                    $decoded = json_decode((string)file_get_contents($cfgFile), true);
                    if (is_array($decoded)) $cfg = $decoded;
                }
                $out['vosk'] = [
                    'triggerPhrases' => !empty($cfg['phrases']) ? array_values($cfg['phrases']) : [],
                    'apiUrl' => !empty($cfg['apiUrl']) ? $cfg['apiUrl'] : '/api.php/module/vosk/',
                    'src' => '/templates/vosk/js/vosk.js?' . filemtime($voskPrepend),
                ];
            }
            /* Озвучку в браузере даёт один из модулей синтеза речи. Если стоят
               оба, выбор лежит в настройках дашборда (по умолчанию Piper); если
               только один, берётся он, что бы ни было записано в настройках. */
            $engines = $this->ttsEngines();
            if ($engines) {
                $engine = $this->ttsEngineChoice();
                $out['tts'] = [
                    'engine' => $engine,
                    'src' => $engines[$engine],
                    'wsPort' => $this->ttsWsPort(),
                ];
                if ($engine === 'sanotts') {
                    /* Плеер sanoTTS берёт порт сокета и терминал вкладки из
                       глобалов, которые его prepend.php пишет в обычную
                       страницу. Страницу дашборда строит он сам, поэтому
                       значения отдаём в ответе, а выставит их app.js. */
                    $out['tts']['terminal'] = $this->voiceTerminal();
                }
            }
            return $out;
        }

        if ($params['request'][0] == 'chat') {
            $login = $this->getUserLogin();
            if (!$login) {
                return ['error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED];
            }
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method == 'POST') {
                $input = $this->bodyInput();
                $text = trim($input['message'] ?? '');
                if ($text === '') return ['error' => 'Message is empty'];
                $u = SQLSelectOne("SELECT ID, NAME, AVATAR FROM users WHERE USERNAME LIKE '" . DBSafe($login) . "'");
                $member_id = $u ? (int)$u['ID'] : 0;
                if ($member_id <= 0) {
                    return ['error' => LANG_DASHBOARD_PRO_LOGIN_INVALID];
                }
                /* Ассистент вызывается синхронно и может «думать» десятки секунд.
                   Пока идёт ответ, PHP держит блокировку файла сессии, поэтому
                   все остальные запросы панели (getProperty и прочие) ждут её
                   освобождения — страница подвисает до ответа. Отпускаем сессию:
                   ниже данные сессии уже не меняются. */
                if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
                    @session_write_close();
                }
                say($text, 0, $member_id, 'dashboard_pro');
                return [
                    'success' => true,
                    'member_id' => $member_id,
                    'username' => $login,
                    'name' => $u['NAME'] ?? $login,
                    'avatar' => !empty($u['AVATAR']) ? '/cms/avatars/' . $u['AVATAR'] : ''
                ];
            }
            $items = SQLSelect("SELECT s.*, u.NAME as USER_NAME, u.AVATAR as USER_AVATAR FROM shouts s LEFT JOIN users u ON s.MEMBER_ID=u.ID WHERE s.ROOM_ID=0 ORDER BY s.ADDED DESC, s.ID DESC LIMIT 50");
            $system_name = gg('site_title');
            if (!$system_name) $system_name = LANG_DASHBOARD_PRO_ALICE;
            foreach ($items as &$item) {
                $item['AUTHOR_NAME'] = ((int)$item['MEMBER_ID'] > 0) ? ($item['USER_NAME'] ?? '') : $system_name;
            }
            unset($item);
            $me = SQLSelectOne("SELECT ID FROM users WHERE USERNAME LIKE '" . DBSafe($login) . "'");
            return [
                'items' => $items,
                'me' => [
                    'id' => $me ? (int)$me['ID'] : 0,
                    'username' => $login,
                    'name' => $me ? ($me['NAME'] ?? $login) : $login,
                    'avatar' => ($me && !empty($me['AVATAR'])) ? '/cms/avatars/' . $me['AVATAR'] : ''
                ]
            ];
        }

        if ($params['request'][0] == 'onvif_rtsp') {
            $login = $this->getUserLogin();
            if (!$login) {
                return ['error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED];
            }
            set_time_limit(30);
            $service = trim($params['service'] ?? '');
            $onvif_login = trim($params['login'] ?? '');
            $onvif_password = (string)($params['password'] ?? '');
            if (!preg_match('#^https?://#i', $service)) {
                return ['error' => 'Invalid ONVIF service URL'];
            }
            $profiles = array();
            $streams = array();
            try {
                $ponvif_file = ROOT . 'modules/onvif/class.ponvif.php';
                if (!is_file($ponvif_file)) {
                    return ['error' => 'ONVIF module not installed'];
                }
                include_once($ponvif_file);
                $o = new Ponvif();
                $o->setMediaUri($service);
                $o->setUsername($onvif_login);
                $o->setPassword($onvif_password);
                if ($o->initialize()) {
                    $sources = $o->getSources();
                    if (is_array($sources) && isset($sources[0]) && is_array($sources[0])) {
                        $seen = array();
                        $max_profiles = 6;
                        foreach ($sources[0] as $src) {
                            if ($max_profiles-- <= 0) break;
                            $token = $src['profiletoken'] ?? '';
                            if ($token == '') continue;
                            $profiles[] = $token;
                            try {
                                $uri = (string)$o->media_GetStreamUri($token);
                                if ($uri != '' && !isset($seen[$uri])) {
                                    $seen[$uri] = 1;
                                    $streams[] = $uri;
                                }
                            } catch (Exception $e) { /* skip profile */ }
                        }
                    }
                } else {
                    return ['error' => 'Could not initialize ONVIF device (check URL/login/password)'];
                }
            } catch (Exception $e) {
                return ['error' => 'ONVIF: ' . $e->getMessage()];
            }
            if (empty($streams)) {
                return ['error' => 'No RTSP streams found on device'];
            }
            return ['streams' => $streams, 'profiles' => $profiles];
        }

        if ($params['request'][0] == 'onvif_ptz') {
            $login = $this->getUserLogin();
            if (!$login) {
                return ['error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED];
            }
            set_time_limit(20);
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $p = array_merge($params, $input);
            $service = trim((string)($p['service'] ?? ''));
            $onvif_login = trim((string)($p['login'] ?? ''));
            $onvif_password = (string)($p['password'] ?? '');
            $profile = trim((string)($p['profile'] ?? ''));
            $cmd = trim((string)($p['cmd'] ?? ''));
            if (!preg_match('#^https?://#i', $service)) {
                return ['error' => 'Invalid ONVIF service URL'];
            }
            if ($profile == '') {
                return ['error' => 'ONVIF profile is required'];
            }
            $allowed = array('move', 'zoom', 'stop', 'presets', 'preset');
            if (!in_array($cmd, $allowed, true)) {
                return ['error' => 'Invalid PTZ command'];
            }
            try {
                $ponvif_file = ROOT . 'modules/onvif/class.ponvif.php';
                if (!is_file($ponvif_file)) {
                    return ['error' => 'ONVIF module not installed'];
                }
                include_once($ponvif_file);
                $o = new Ponvif();
                $o->setMediaUri($service);
                $o->setUsername($onvif_login);
                $o->setPassword($onvif_password);
                if (!$o->initialize()) {
                    return ['error' => 'Could not initialize ONVIF device (check URL/login/password)'];
                }
                if ($cmd == 'move') {
                    $x = (float)($p['x'] ?? 0);
                    $y = (float)($p['y'] ?? 0);
                    $x = max(-1.0, min(1.0, $x));
                    $y = max(-1.0, min(1.0, $y));
                    if ($x == 0 && $y == 0) {
                        $o->ptz_Stop($profile, 'true', 'true');
                    } else {
                        $o->ptz_ContinuousMove($profile, $x, $y);
                    }
                } elseif ($cmd == 'zoom') {
                    $z = (float)($p['zoom'] ?? 0);
                    $z = max(-1.0, min(1.0, $z));
                    if ($z == 0) {
                        $o->ptz_Stop($profile, 'true', 'true');
                    } else {
                        $o->ptz_ContinuousMoveZoom($profile, $z);
                    }
                } elseif ($cmd == 'stop') {
                    $o->ptz_Stop($profile, 'true', 'true');
                } elseif ($cmd == 'presets') {
                    $presets = $o->ptz_GetPresets($profile);
                    $out = array();
                    if (is_array($presets)) {
                        foreach ($presets as $pr) {
                            $out[] = array(
                                'token' => (string)($pr['Token'] ?? ''),
                                'name'  => (string)($pr['Name'] ?? '')
                            );
                        }
                    }
                    return ['success' => true, 'presets' => $out];
                } elseif ($cmd == 'preset') {
                    $token = trim((string)($p['preset'] ?? ''));
                    $speed = (float)($p['speed'] ?? 0.5);
                    $speed = max(0.1, min(1.0, $speed));
                    if ($token == '') {
                        return ['error' => 'Preset token is required'];
                    }
                    $o->ptz_GotoPreset($profile, $token, $speed, $speed, $speed);
                }
            } catch (Exception $e) {
                return ['error' => 'PTZ: ' . $e->getMessage()];
            }
            return ['success' => true];
        }

        if ($params['request'][0] == 'onvif_histcheck') {
            $login = $this->getUserLogin();
            if (!$login) {
                $this->httpJson(401, array('error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED));
            }
            set_time_limit(40);
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $p = array_merge($params, $input);
            $live = trim((string)($p['live'] ?? ''));
            $playback = trim((string)($p['playback'] ?? ''));
            if (!preg_match('#^(rtsp|rtsps|http|https)://#i', $live) || !preg_match('#^(rtsp|rtsps|http|https)://#i', $playback)) {
                return ['error' => 'Invalid RTSP URLs'];
            }
            $lp = $this->histProbeRtsp($live);
            $pp = $this->histProbeRtsp($playback);
            if ($lp === null || $pp === null) {
                $this->dLog('hls histcheck probe failed live=' . ($lp === null ? 'no' : 'ok') . ' pb=' . ($pp === null ? 'no' : 'ok'));
                return ['error' => 'ffprobe unavailable or probe failed'];
            }
            $same = $this->histProbeSame($lp, $pp);
            $this->dLog('hls histcheck same=' . ($same ? '1' : '0') . ' live=' . $lp['codec'] . '@' . $lp['width'] . 'x' . $lp['height'] . ' pb=' . $pp['codec'] . '@' . $pp['width'] . 'x' . $pp['height'] . ' afps=' . $lp['afps'] . '/' . $pp['afps'] . ' start=' . $lp['start'] . '/' . $pp['start'] . ' dur=' . $lp['dur'] . '/' . $pp['dur']);
            return ['same' => $same, 'live' => $lp, 'playback' => $pp];
        }

        if ($params['request'][0] == 'hls_dbg') {
            $login = $this->getUserLogin();
            if (!$login) {
                $this->httpJson(401, array('error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED));
            }
            $raw = (string)file_get_contents('php://input');
            $d = @json_decode($raw, true);
            $msg = is_array($d) ? trim((string)($d['msg'] ?? '')) : trim($raw);
            if ($msg == '') $msg = trim((string)($_POST['msg'] ?? ''));
            if ($msg != '') {
                $this->dLog('hls dbg: ' . substr($msg, 0, 700));
            }
            $this->httpJson(200, array('ok' => 1));
        }

        if ($params['request'][0] == 'hls_release') {
            $login = $this->getUserLogin();
            if (!$login) {
                $this->httpJson(401, array('error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED));
            }
            $src = trim($params['src'] ?? '');
            $view = $params['view'] ?? 'full';
            if (!in_array($view, array('full', 'cam1', 'cam2'), true)) {
                $view = 'full';
            }
            $res = $params['res'] ?? '';
            if (!in_array($res, array('', '720', '480', '360'), true)) {
                $res = '';
            }
            $fps = $params['fps'] ?? '';
            if (!in_array($fps, array('', '15', '10', '5'), true)) {
                $fps = '';
            }
            $kill = isset($params['kill']) && $params['kill'] == '1';
            $key = substr(preg_replace('/[^a-f0-9]/', '', sha1($src . '|' . $view . '|' . $res . '|' . $fps . '|v4')), 0, 16);
            $dir = ROOT . 'cms/cached/hls_bridge' . '/' . $key;
            $tok = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($params['tok'] ?? ''));
            if (is_dir($dir)) {
                if ($kill) {
                    $this->killHlsDir($dir);
                    @exec('rm -rf ' . escapeshellarg($dir) . ' 2>&1');
                } elseif ($tok != '') {
                    $f = $dir . '/.clients';
                    $map = array();
                    $raw = @file_get_contents($f);
                    if ($raw !== false && $raw != '') {
                        $dec = @json_decode($raw, true);
                        if (is_array($dec)) $map = $dec;
                    }
                    unset($map[$tok]);
                    foreach ($map as $k => $ts) {
                        if (time() - $ts > 90) unset($map[$k]);
                    }
                    if (count($map)) {
                        @file_put_contents($f, json_encode($map), LOCK_EX);
                    } elseif (is_file($f)) {
                        @unlink($f);
                    }
                }
            }
            $this->httpJson(200, array('ok' => 1));
        }

        if ($params['request'][0] == 'hls_bridge') {
            $login = $this->getUserLogin();
            if (!$login) {
                $this->httpJson(401, array('error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED));
            }
            $src = trim($params['src'] ?? '');
            $file = trim($params['file'] ?? '');
            if ($file != '') {
                $file = basename($file);
            }
            $view = $params['view'] ?? 'full';
            if (!in_array($view, array('full', 'cam1', 'cam2'), true)) {
                $view = 'full';
            }
            $res = $params['res'] ?? '';
            if (!in_array($res, array('', '720', '480', '360'), true)) {
                $res = '';
            }
            $fps = $params['fps'] ?? '';
            if (!in_array($fps, array('', '15', '10', '5'), true)) {
                $fps = '';
            }
            $tok = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($params['tok'] ?? ''));
            if (strlen($tok) > 40) $tok = substr($tok, 0, 40);
            $this->dLog('hls ' . ($file == '' ? 'm3u8' : $file) . ' v=' . $view . ' r=' . $res . ' f=' . $fps . ' tok=' . $tok . ' src=' . preg_replace('/[^a-zA-Z0-9_:?&=.\/\-]/', '', substr($src, 0, 200)));
            $key = substr(preg_replace('/[^a-f0-9]/', '', sha1($src . '|' . $view . '|' . $res . '|' . $fps . '|v4')), 0, 16);
            $root = ROOT . 'cms/cached/hls_bridge';
            $dir = $root . '/' . $key;
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            if ($file == '' || $file == 'index.m3u8') {
                if (!preg_match('#^(rtsp|rtsps|http|https)://#i', $src)) {
                    $this->httpJson(400, array('error' => 'Invalid source'));
                }
                $this->ensureHlsProcess($src, $dir, $view, $res, $fps);
                $this->hlsTouch($dir, $tok);
                $this->cleanupOldHls($root);
                $content = @file_get_contents($dir . '/index.m3u8');
                $nf = ($content === false) ? 0 : substr_count($content, '#EXTINF');
                if ($content === false || $nf < 4) {
                    for ($i = 0; $i < 60; $i++) {
                        usleep(150000);
                        $content = @file_get_contents($dir . '/index.m3u8');
                        if ($content !== false && substr_count($content, '#EXTINF') >= 4) break;
                    }
                }
                header('Content-Type: application/vnd.apple.mpegurl');
                if ($content === false || $content === '') {
                    echo "#EXTM3U\n";
                    $this->dLog('hls ->200 EMPTY m3u8');
                    exit;
                }
                $content = preg_replace_callback('/^(seg_[0-9]+\.ts)$/m', function ($m) use ($src, $view, $res, $fps, $tok) {
                    return '?src=' . rawurlencode($src) . '&file=' . $m[1] . '&view=' . $view . '&res=' . $res . '&fps=' . $fps . ($tok != '' ? '&tok=' . $tok : '');
                }, $content);
                echo $content;
                $this->dLog('hls ->200 m3u8 (' . strlen($content) . 'b)');
                exit;
            }
            $path = $dir . '/' . $file;
            if (!is_file($path)) {
                $this->dLog('hls ->404 ' . $file);
                http_response_code(404);
                exit;
            }
            $this->hlsTouch($dir, $tok);
            $this->dLog('hls ->200 ' . $file);
            header('Content-Type: video/mp2t');
            readfile($path);
            exit;
        }

        if ($params['request'][0] == 'notifications') {
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method == 'POST') {
                $input = $this->bodyInput();
                $ids = $input['ids'] ?? array();
                if (!empty($ids)) {
                    $int_ids = array();
                    $max_shout = 0;
                    foreach ($ids as $id) {
                        if (is_numeric($id) && strpos((string)$id, 'shout_') === false) {
                            $int_ids[] = (int)$id;
                        } elseif (strpos((string)$id, 'shout_') === 0) {
                            $sid = (int)substr($id, 6);
                            if ($sid > $max_shout) $max_shout = $sid;
                        }
                    }
                    if (!empty($int_ids)) {
                        $ids_str = implode(',', $int_ids);
                        SQLExec("UPDATE module_notifications SET IS_READ=1 WHERE ID IN ($ids_str)");
                    }
                    if ($max_shout > 0) {
                        $login = $this->getUserLogin();
                        if ($login) {
                            $this->ensureClassAndObject($login);
                            sg('DashBoard_' . $login . '.last_shout', (string)$max_shout);
                        } elseif ($session) {
                            $session->data['DASHBOARD_PRO_LAST_SHOUT'] = $max_shout;
                            $session->save();
                        }
                    }
                }
                return ['success' => true];
            }
            $notif_rows = SQLSelect("SELECT * FROM module_notifications WHERE IS_READ=0 ORDER BY ADDED DESC LIMIT 50");
            $login = $this->getUserLogin();
            $last_shout = 0;
            if ($login) {
                $last_shout = (int)gg('DashBoard_' . $login . '.last_shout');
            }
            if (!$last_shout && $session && !empty($session->data['DASHBOARD_PRO_LAST_SHOUT'])) {
                $last_shout = (int)$session->data['DASHBOARD_PRO_LAST_SHOUT'];
            }
            /* В «колокольчик» идёт читаемая информация: уведомления модулей и
               объявления системы (MEMBER_ID=0) - скажем, события узлов связи.
               Реплики чат-бота opencode уведомлениями не считаются: его ответы
               не должны сыпаться в колокольчик, им место в чате. Сообщения чата
               шлются с member_id пользователя, поэтому под MEMBER_ID=0 и так не
               попадают. */
            $shout_where = "MEMBER_ID=0 AND SOURCE<>'opencode' AND ID > $last_shout";
            $shouts = SQLSelect("SELECT ID, MESSAGE, ADDED, IMPORTANCE FROM shouts WHERE $shout_where ORDER BY ADDED DESC LIMIT 20");
            $computer_name = gg('site_title');
            if (!$computer_name) {
                $computer_name = LANG_DASHBOARD_PRO_ALICE;
            }
            /* Порог и раскраска берутся из личных настроек: чужой выбор уровня
               не должен менять то, что видит этот пользователь. Уровень строки -
               это PRIORITY обычных уведомлений и IMPORTANCE сообщений чата. */
            $nsettings = $this->loadDashboardSettings();
            $notify_level = isset($nsettings['notifyLevel']) ? max(0, (int)$nsettings['notifyLevel']) : 0;
            $levels = $this->normalizeNotifLevels($nsettings['levels'] ?? null);
            $items = array();
            foreach ($notif_rows as $n) {
                $lvl = (int)($n['PRIORITY'] ?? 0);
                if ($lvl < $notify_level) continue;
                $style = $this->notifLevelStyle($lvl, $levels, $n['TYPE'] ?? 'info');
                $n['LEVEL'] = $lvl;
                $n['COLOR'] = $style['color'];
                $n['ICON'] = $style['icon'];
                $items[] = $n;
            }
            foreach ($shouts as $s) {
                $lvl = (int)($s['IMPORTANCE'] ?? 0);
                if ($lvl < $notify_level) continue;
                $style = $this->notifLevelStyle($lvl, $levels, 'info');
                $items[] = array(
                    'ID' => 'shout_' . $s['ID'],
                    'MODULE_NAME' => $computer_name,
                    'MESSAGE' => $s['MESSAGE'],
                    'TYPE' => 'info',
                    'IS_READ' => 0,
                    'ADDED' => $s['ADDED'],
                    'LEVEL' => $lvl,
                    'COLOR' => $style['color'],
                    'ICON' => $style['icon']
                );
            }
            $unread_total = count($items);
            usort($items, function($a, $b) {
                return strcmp($b['ADDED'] ?? '', $a['ADDED'] ?? '');
            });
            return ['count' => $unread_total, 'items' => $items];
        }

        if ($params['request'][0] == 'auditWidgets') {
            return $this->auditWidgetsReport();
        }

        if ($params['request'][0] == 'cleanupWidgets') {
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            return $this->cleanupWidgetsData($input);
        }

        if ($params['request'][0] == 'restorePanels') {
            return $this->restorePanels();
        }

        if ($params['request'][0] == 'wizard') {
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            return $this->wizardBuild($input);
        }

        if ($params['request'][0] == 'execCommand') {
            $command = $params['command'] ?? '';
            if (!$command) return ['error' => 'command required'];
            $output = array();
            $return_var = 0;
            exec($command, $output, $return_var);
            $this->dLog('exec "'. $command . '" rc=' . $return_var);
            return ['success' => $return_var === 0, 'output' => implode("\n", $output)];
        }

        if ($params['request'][0] == 'tvKey') {
            $ip = trim($params['ip'] ?? '');
            $port = trim($params['port'] ?? '1925');
            $key = trim($params['key'] ?? '');
            if (!$ip || !$key) return ['error' => 'ip and key required'];
            $data = array('key' => $key);
            $res = postURL('http://' . $ip . ':' . $port . '/1/input/key', json_encode($data), 1);
            return ['success' => true, 'response' => $res];
        }

        if ($params['request'][0] == 'scriptRun') {
            $script = trim($params['script'] ?? '');
            if (!$script) return ['error' => 'script required'];
            /* Значение передаётся в 'value' (как в MBoard), а не в 'param':
               в api.php есть глобальная переменная $param, привязанная к
               последнему сегменту URL - любой ключ 'param' в адресе затирает
               его, и запрос вида /scriptRun?...&param=... перестаёт находиться
               ("Unknown API endpoint"), поэтому скрипт вообще не запускался.
               Скрипты ожидают JSON-строку события в $params["value"]. */
            $value = $params['value'] ?? '';
            $result = runScript($script, ['value' => $value]);
            $this->dLog('script ' . $script);
            return ['success' => true, 'result' => $result];
        }

        if ($params['request'][0] == 'say') {
            /* Объявление из виджета (музыкальный плеер сообщает, что источник
               недоступен). Текст приходит уже переведённым на язык клиента. */
            $login = $this->getUserLogin();
            if (!$login) return ['error' => LANG_DASHBOARD_PRO_LOGIN_REQUIRED];
            $text = trim((string)($params['text'] ?? ''));
            if ($text === '') return ['error' => 'text required'];
            $text = function_exists('mb_substr') ? mb_substr($text, 0, 500) : substr($text, 0, 500);
            $level = (int)($params['level'] ?? 0);
            say($text, $level, 0, 'dashboard_pro');
            return ['success' => true];
        }

        if ($params['request'][0] == 'users') {
            $login = $this->getUserLogin();
            $users = SQLSelect("SELECT ID, USERNAME, NAME FROM users WHERE USERNAME != '" . DBSafe($login) . "' ORDER BY USERNAME");
            return ['items' => $users];
        }

        if ($params['request'][0] == 'exportToUser') {
            $input = $this->bodyInput();
            $targetUser = $input['targetUser'] ?? '';
            $confirmed = $input['confirmed'] ?? false;

            if (!$targetUser) return ['error' => 'targetUser required'];

            $login = $this->getUserLogin();
            if ($login === $targetUser) return ['error' => LANG_DASHBOARD_PRO_COPY_SELF];

            // Get current user's data
            $currentPanels = $this->loadShardedProperty($login, 'panels');
            $currentSettings = $this->loadShardedProperty($login, 'settings');

            // Ensure target object exists
            $this->ensureClassAndObject($targetUser);

            // Check if target has non-empty panels
            $targetPanels = $this->loadShardedProperty($targetUser, 'panels');
            $targetSettings = $this->loadShardedProperty($targetUser, 'settings');
            $hasNonEmptyPanels = false;
            if ($targetPanels !== null) {
                $decoded = json_decode($targetPanels, true);
                $hasNonEmptyPanels = is_array($decoded) && !empty($decoded);
            }
            $hasNonEmptySettings = false;
            if ($targetSettings !== null) {
                $decoded = json_decode($targetSettings, true);
                $hasNonEmptySettings = is_array($decoded) && !empty($decoded);
            }

            if (($hasNonEmptyPanels || $hasNonEmptySettings) && !$confirmed) {
                $targetUserData = SQLSelectOne("SELECT * FROM users WHERE USERNAME LIKE '" . DBSafe($targetUser) . "'");
                $targetName = $targetUserData['NAME'] ?? $targetUser;
                return ['warn' => true, 'message' => sprintf(LANG_DASHBOARD_PRO_OVERWRITE_CONFIRM, $targetName)];
            }

            // Copy data
            if ($currentPanels !== null) $this->saveShardedProperty($targetUser, 'panels', $currentPanels);
            if ($currentSettings !== null) $this->saveShardedProperty($targetUser, 'settings', $currentSettings);

            return ['success' => true];
        }

        if ($params['request'][0] == 'lang') {
            $lang = defined('SETTINGS_SITE_LANGUAGE') ? SETTINGS_SITE_LANGUAGE : '';
            $frontend = array();
            $base = dirname(DIR_MODULES) . '/languages/';
            if ($lang && file_exists($base . $this->name . '_' . $lang . '.php'))
                include($base . $this->name . '_' . $lang . '.php');
            else if (file_exists($base . $this->name . '_default.php'))
                include($base . $this->name . '_default.php');
            return $frontend;
        }

        if ($params['request'][0] == 'getProperty') {
            $object = $params['object'] ?? '';
            $property = $params['property'] ?? '';
            if (!$object || !$property) return ['error' => 'object and property required'];
            $value = gg($object . '.' . $property);
            return ['value' => $value];
        }

        if ($params['request'][0] == 'setProperty') {
            $object = $params['object'] ?? '';
            $property = $params['property'] ?? '';
            $value = $params['value'] ?? '';
            if (!$object || !$property) return ['error' => 'object and property required'];
            sg($object . '.' . $property, $value);
            $this->dLog('set ' . $object . '.' . $property . ' = ' . substr((string)$value, 0, 120));
            postToWebSocket("DASHBOARD_PRO", array('COMMAND' => 'UpdateData'), "PostEvent");
            return ['success' => true];
        }

        if ($params['request'][0] == 'cmRun') {
            /* запуск/останов внешнего движка цветомузыки (cm_engine.php) по факту
               play/stop плеера. Один HTTP-запрос на событие; дальше движок сам
               пишет Object.Property из CLI-процесса, минуя Apache. Кадры же
               (action=frame) приходят от анализатора плеера каждый тик: это те же
               0/1, что раньше шли напрямую в Object.Property, теперь их пересылает
               движок. */
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $action = trim((string)($input['action'] ?? ($params['action'] ?? '')));
            if ($action !== 'start' && $action !== 'stop' && $action !== 'frame') return ['error' => 'action required (start|stop|frame)'];

            $targets = array();
            $rawTargets = $input['targets'] ?? ($params['targets'] ?? null);
            if (is_string($rawTargets)) $rawTargets = json_decode($rawTargets, true);
            if (is_array($rawTargets)) {
                foreach ($rawTargets as $t) {
                    if (!is_array($t)) continue;
                    $object = trim((string)($t['object'] ?? ''));
                    $property = trim((string)($t['property'] ?? ''));
                    if ($object === '' || !$this->isSafeObjectTitle($object)) continue;
                    if (!preg_match('/^[A-Za-z0-9_\-\.]{1,64}$/', $property)) continue;
                    $targets[] = array('object' => $object, 'property' => $property);
                }
            }
            if ($action === 'start' && !$targets) return ['error' => 'no valid targets'];

            if ($action === 'frame') {
                /* кадр анализатора (0/1 или уровни по каналам) кладём в файл кадра
                   работающего движка; движок каждым тиком пересылает значения
                   в Object.Property - оттуда обновление уходит на устройство */
                $values = array();
                if (isset($input['values']) && is_array($input['values'])) {
                    foreach ($input['values'] as $v) $values[] = trim((string)$v);
                }
                if (!$targets || !$values) return ['ok' => 1];
                $ids = array();
                foreach ($targets as $t) $ids[] = (string)$t['object'] . '.' . (string)$t['property'];
                sort($ids);
                $dir = ROOT . 'modules/dashboard_pro/.cm_run';
                if (!is_dir($dir)) @mkdir($dir, 0775, true);
                $hash = substr(md5(implode('|', $ids)), 0, 12);
                $engOn = is_file($dir . '/cm_' . $hash . '.json');
                if (!$engOn) return ['ok' => 1]; /* движка нет */
                $frame = json_encode(array('values' => $values));
                if ($frame !== false) {
                    $tmp = $dir . '/cm_' . $hash . '.frame.tmp';
                    @file_put_contents($tmp, $frame);
                    @rename($tmp, $dir . '/cm_' . $hash . '.frame');
                }
                return ['ok' => 1];
            }

            $mode = (string)($input['mode'] ?? ($params['mode'] ?? 'freq'));
            if ($mode !== 'wave') $mode = 'freq';
            $out = (string)($input['out'] ?? ($params['out'] ?? 'onoff'));
            if ($out !== 'level') $out = 'onoff';
            $onLevel = isset($input['on_level']) ? (int)$input['on_level'] : (isset($params['on_level']) ? (int)$params['on_level'] : 90);
            $onLevel = max(0, min(255, $onLevel));
            $speed = isset($input['speed']) ? (int)$input['speed'] : (isset($params['speed']) ? (int)$params['speed'] : 90);
            $speed = max(20, min(10000, $speed));

            $dev = (string)($input['dev'] ?? ($params['dev'] ?? 'ports'));
            if (!in_array($dev, array('ports', 'rgb', 'ic', 'megad', 'tuya', 'zigbee'), true)) $dev = 'ports';
            $devType = (string)($input['dev_type'] ?? ($params['dev_type'] ?? 'ports'));
            if (!in_array($devType, array('ports', 'rgb', 'ic', 'megad'), true)) $devType = 'ports';
            $wr = (string)($input['wr'] ?? ($params['wr'] ?? 'hex'));
            if ($wr !== 'rgb') $wr = 'hex';
            $icMode = (string)($input['ic_mode'] ?? ($params['ic_mode'] ?? 'cm'));
            if (!in_array($icMode, array('cm', 'wave', 'cm_wave', 'shuffle'), true)) $icMode = 'cm';
            $pixels = isset($input['pixels']) ? (int)$input['pixels'] : (isset($params['pixels']) ? (int)$params['pixels'] : 100);
            $pixels = max(1, min(512, $pixels));
            $end = (string)($input['end'] ?? ($params['end'] ?? 'off'));
            if (!in_array($end, array('off', 'on', 'keep'), true)) $end = 'off';

            $payload = array(
                'action' => $action,
                'dev' => $dev,
                'dev_type' => $devType,
                'targets' => $targets,
                'mode' => $mode,
                'out' => $out,
                'on_level' => $onLevel,
                'wr' => $wr,
                'ic_mode' => $icMode,
                'pixels' => $pixels,
                'speed' => $speed,
                'end' => $end,
            );
            $json = json_encode($payload);
            if ($json === false) return ['error' => 'bad payload'];
            $cmd = 'nohup php /var/www/html/modules/dashboard_pro/cm_engine.php ' . escapeshellarg($json) . ' >/dev/null 2>&1 &';
            @exec($cmd);
            $this->dLog('cmRun ' . $action . ' dev=' . $dev . ' targets=' . count($targets) . ' mode=' . $mode . ' out=' . $out . ' level=' . $onLevel . ' speed=' . $speed);
            return ['ok' => 1, 'action' => $action];
        }

        if ($params['request'][0] == 'objectSave') {
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $class = trim((string)($params['class'] ?? ($input['class'] ?? '')));
            $name = trim((string)($params['name'] ?? ($input['name'] ?? '')));
            $descr = trim((string)($params['descr'] ?? ($input['descr'] ?? '')));
            $props = $input['props'] ?? ($params['props'] ?? array());
            if (is_string($props)) {
                $decoded_props = json_decode($props, true);
                $props = is_array($decoded_props) ? $decoded_props : array();
            }
            if (!is_array($props)) $props = array();

            $existing = null;
            if ($name !== '') {
                if (!$this->isSafeObjectTitle($name)) return ['error' => 'invalid object name "' . $name . '"'];
                $existing = SQLSelectOne("SELECT o.ID, o.TITLE, o.DESCRIPTION, c.TITLE as CLASS_TITLE FROM objects o LEFT JOIN classes c ON o.CLASS_ID=c.ID WHERE o.TITLE='" . DBSafe($name) . "'");
                if ($existing && empty($existing['ID'])) $existing = null;
                if ($existing && $class !== '' && (string)$existing['CLASS_TITLE'] !== $class) return ['error' => 'object "' . $name . '" does not belong to class "' . $class . '"'];
            } else {
                if ($class === '') return ['error' => 'class is required to create a new object'];
                if (!$this->isSafeClassTitle($class)) return ['error' => 'invalid or not found class name "' . $class . '"'];
                $class_row = SQLSelectOne("SELECT ID FROM classes WHERE TITLE='" . DBSafe($class) . "'");
                if (!$class_row || empty($class_row['ID'])) return ['error' => 'class "' . $class . '" not found'];
                $index = 0;
                $rows = SQLSelect("SELECT o.TITLE FROM objects o JOIN classes c ON o.CLASS_ID=c.ID WHERE c.TITLE='" . DBSafe($class) . "'");
                if (is_array($rows)) {
                    foreach ($rows as $row) {
                        if (preg_match('/(\d+)/', (string)$row['TITLE'], $m)) {
                            $n = (int)$m[1];
                            if ($n > $index) $index = $n;
                        }
                    }
                }
                $index++;
                $name = $class . ($index < 10 ? '0' . $index : $index);
                $existing = SQLSelectOne("SELECT ID FROM objects WHERE TITLE='" . DBSafe($name) . "'");
                if ($existing && !empty($existing['ID'])) return ['error' => 'object "' . $name . '" already exists'];
            }

            $created = false;
            if (!$existing) {
                if ($class === '') return ['error' => 'class is required to create a new object'];
                if (!$this->isSafeClassTitle($class)) return ['error' => 'invalid or not found class name "' . $class . '"'];
                $class_row = SQLSelectOne("SELECT ID FROM classes WHERE TITLE='" . DBSafe($class) . "'");
                if (!$class_row || empty($class_row['ID'])) return ['error' => 'class "' . $class . '" not found'];
                $object_id = addClassObject($class, $name);
                if (!$object_id) return ['error' => 'cannot create object "' . $name . '"'];
                $created = true;
            }

            $has_descr = array_key_exists('descr', $input) || array_key_exists('descr', $params);
            if ($has_descr || $created) {
                SQLExec("UPDATE objects SET DESCRIPTION='" . DBSafe($descr) . "' WHERE TITLE='" . DBSafe($name) . "'");
            }

            $written = 0;
            foreach ($props as $property => $value) {
                $property = (string)$property;
                if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $property)) continue;
                if ($written >= 50) break;
                $value = substr((string)$value, 0, self::MAX_PROPERTY_CHARS);
                sg($name . '.' . $property, $value);
                $written++;
            }

            $injected = null;
            $inject = $input['inject'] ?? ($params['inject'] ?? null);
            if (is_string($inject)) {
                $decoded_inject = json_decode($inject, true);
                $inject = is_array($decoded_inject) ? $decoded_inject : null;
            }
            if (is_array($inject) && array_key_exists('code', $inject)) {
                $method = trim((string)($inject['method'] ?? 'AlarmRun'));
                $key = trim((string)($inject['key'] ?? 'dashboard'));
                if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $method)) $method = 'AlarmRun';
                if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $key)) $key = 'dashboard';
                injectObjectMethodCode($name . '.' . $method, $key, substr((string)$inject['code'], 0, self::MAX_PROPERTY_CHARS));
                $injected = $method;
            }

            postToWebSocket("DASHBOARD_PRO", array('COMMAND' => 'UpdateData'), "PostEvent");
            $this->dLog('objectSave ' . $name . ($created ? ' (new)' : '') . ' written=' . $written);
            return ['success' => true, 'object' => $name, 'created' => $created, 'updated' => !$created, 'written' => $written, 'injected' => $injected];
        }

        if ($params['request'][0] == 'objectDelete') {
            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $object = trim((string)($params['object'] ?? ($input['object'] ?? ($input['name'] ?? ''))));
            $class = trim((string)($params['class'] ?? ($input['class'] ?? '')));
            if ($object === '') return ['error' => 'object required'];
            if ($class !== '' && !$this->isSafeClassTitle($class)) return ['error' => 'invalid class name "' . $class . '"'];
            $rec = SQLSelectOne("SELECT o.ID, o.TITLE, c.TITLE as CLASS_TITLE FROM objects o LEFT JOIN classes c ON o.CLASS_ID=c.ID WHERE o.TITLE='" . DBSafe($object) . "' OR o.ID=" . (int)$object);
            if (!$rec || empty($rec['ID'])) return ['error' => 'object "' . $object . '" not found'];
            if ($class !== '' && (string)$rec['CLASS_TITLE'] !== $class) return ['error' => 'object "' . $object . '" does not belong to class "' . $class . '"'];
            deleteObject($rec['ID']);
            postToWebSocket("DASHBOARD_PRO", array('COMMAND' => 'UpdateData'), "PostEvent");
            $this->dLog('objectDelete ' . $rec['TITLE']);
            return ['success' => true, 'object' => $rec['TITLE'], 'class' => (string)($rec['CLASS_TITLE'] ?? '')];
        }

        if ($params['request'][0] == 'query') {
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method == 'POST') {
                $input = $this->bodyInput();
                $query = $input['query'] ?? '';
            } else {
                $query = $params['query'] ?? '';
            }
            $query = trim($query);
            if ($query === '') return ['data' => array(), 'error' => 'query required'];
            if (!preg_match('/^\s*SELECT/i', $query)) return ['data' => array(), 'error' => 'only SELECT queries are allowed'];
            $result = SQLSelect($query);
            return array('data' => is_array($result) ? $result : array());
        }

        if ($params['request'][0] == 'history') {
            $varname = $params['object'] ?? '';
            $property = $params['property'] ?? '';
            if ($varname && $property) $varname .= '.' . $property;
            if (!$varname) return ['error' => 'object required'];
            $hours = isset($params['hours']) ? (float)$params['hours'] : ((float)($params['days'] ?? 1)) * 24;
            $id = getHistoryValueId($varname);
            if (!$id) return ['data' => array()];
            $table_name = (defined('SEPARATE_HISTORY_STORAGE') && SEPARATE_HISTORY_STORAGE == 1) ? createHistoryTable($id) : 'phistory';
            $start_time = time() - $hours * 3600;
            $rows = SQLSelect("SELECT VALUE, ADDED FROM $table_name WHERE VALUE_ID='" . (int)$id . "' AND ADDED>=('" . date('Y-m-d H:i:s', $start_time) . "') ORDER BY ADDED, ID");
            $data = array();
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    if (!isset($row['ADDED'])) continue;
                    $ts = is_numeric($row['ADDED']) ? (int)$row['ADDED'] : strtotime($row['ADDED']);
                    $data[] = array('timestamp' => $ts, 'value' => (float)$row['VALUE'], 'time' => $row['ADDED']);
                }
            }
            return ['data' => $data];
        }

        if ($params['request'][0] == 'objects') {
            $objects = SQLSelect("SELECT ID, TITLE, DESCRIPTION FROM objects ORDER BY TITLE");
            return ['items' => $objects];
        }

        if ($params['request'][0] == 'widgets') {
            $this->ensureWidgetsTable();
            $widgets = SQLSelect("SELECT TYPE, ICON, TITLE, DESCRIPTION, PRIORITY, FILE, ENABLED FROM dashboard_widgets ORDER BY PRIORITY, ID");
            $systemTypes = array();
            foreach ($this->widgetDefaults() as $sd) {
                $systemTypes[strtolower($sd[0])] = true;
            }
            foreach ($widgets as &$row) {
                $row['IS_SYSTEM'] = isset($systemTypes[strtolower((string)$row['TYPE'])]) ? 1 : 0;
            }
            unset($row);
            return ['items' => $widgets];
        }

        if ($params['request'][0] == 'widgetSetEnabled') {
            $this->ensureWidgetsTable();
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method != 'POST') return ['error' => 'POST required'];

            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $type = trim($input['type'] ?? '');
            if ($type === '') return ['error' => 'type is required'];
            if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) return ['error' => 'invalid widget type'];

            $w = SQLSelectOne("SELECT ID, TYPE FROM dashboard_widgets WHERE TYPE LIKE '" . DBSafe($type) . "'");
            if (!$w) return ['error' => 'widget "' . $type . '" not found'];

            $enabled = ((int)($input['enabled'] ?? 1)) ? 1 : 0;
            if (!$enabled) {
                $info = $this->widgetUsageInfo($type);
                if ($info['count'] > 0) {
                    return ['error' => 'widget_in_use', 'type' => $type, 'count' => $info['count'], 'used_by' => $info['accounts']];
                }
            }

            SQLExec("UPDATE dashboard_widgets SET ENABLED=$enabled WHERE ID=" . (int)$w['ID']);

            return ['success' => true, 'type' => $type, 'enabled' => $enabled];
        }

        if ($params['request'][0] == 'widgetLoad') {
            /* the archive of a widget is only read here: nothing is written,
               the constructor opens the model and saves it when the user is ready */
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method != 'POST') return ['error' => 'POST required'];

            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();

            $zipB64 = $input['zip'] ?? '';
            if ($zipB64 === '' || $zipB64 === null) return ['error' => 'zip file (base64) is required'];

            $w = $this->readWidgetArchive($zipB64);
            if (isset($w['error'])) return $w;
            unset($w['desc']);

            $w['success'] = true;
            return $w;
        }

        if ($params['request'][0] == 'widgetInstall') {
            $this->ensureWidgetsTable();

            $method = $_SERVER['REQUEST_METHOD'];
            if ($method != 'POST') return ['error' => 'POST required'];

            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();

            $zipB64 = $input['zip'] ?? '';
            if ($zipB64 === '' || $zipB64 === null) return ['error' => 'zip file (base64) is required'];

            $w = $this->readWidgetArchive($zipB64);
            if (isset($w['error'])) return $w;
            $type = $w['type'];
            $jsContent = $w['js'];

            $exists = SQLSelectOne("SELECT ID FROM dashboard_widgets WHERE TYPE LIKE '" . DBSafe($type) . "'");
            if ($exists) {
                return ['error' => 'widget_exists', 'type' => $type];
            }

            $targetDir = DIR_TEMPLATES . $this->name . '/js/widgets';
            if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
            if (!is_dir($targetDir)) {
                return ['error' => 'cannot create widgets directory'];
            }
            file_put_contents($targetDir . '/' . $type . '.js', $jsContent);

            $priority = 0;
            $mx = SQLSelectOne("SELECT MAX(PRIORITY) as MX FROM dashboard_widgets");
            if (isset($mx['MX']) && $mx['MX'] !== null) $priority = (int)$mx['MX'] + 1;

            $rec = array(
                'TYPE' => $type,
                'ICON' => $w['icon'],
                'TITLE' => $w['title'],
                'DESCRIPTION' => $w['description'],
                'PRIORITY' => $priority,
                'FILE' => 'js/widgets/' . $type . '.js',
                'ENABLED' => 1
            );
            SQLInsert('dashboard_widgets', $rec);

            return ['success' => true, 'type' => $type];
        }

        if ($params['request'][0] == 'widgetCopy') {
            if (empty($session->data['DP_PRO_USERNAME']) || !empty($session->data['DP_PRO_LOGGED_OUT'])) return ['error' => 'not authorized'];
            $this->ensureWidgetsTable();
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method != 'POST') return ['error' => 'POST required'];

            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $type = trim((string)($input['type'] ?? ''));
            if ($type === '') return ['error' => 'type is required'];
            if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) return ['error' => 'invalid widget type'];

            $src = SQLSelectOne("SELECT ID, TYPE, ICON, TITLE, DESCRIPTION, PRIORITY, FILE, ENABLED FROM dashboard_widgets WHERE TYPE = '" . DBSafe($type) . "'");
            if (!$src) return ['error' => 'widget "' . $type . '" not found'];

            $taken = array();
            foreach (SQLSelect("SELECT TYPE FROM dashboard_widgets") as $r) {
                $taken[strtolower(trim((string)$r['TYPE']))] = true;
            }

            /* the copy number: dimmer becomes dimmer_1, dimmer_1 becomes dimmer_2 and so on */
            $base = $type;
            $last = 0;
            if (preg_match('/^(.*)_(\d+)$/', $type, $m)) {
                $base = $m[1];
                $last = (int)$m[2];
            }
            $newType = '';
            $num = $last;
            for ($i = 0; $i < 999; $i++) {
                $num++;
                $cand = $base . '_' . $num;
                if (!isset($taken[strtolower($cand)])) { $newType = $cand; break; }
            }
            if ($newType === '') return ['error' => 'cannot find a free name for the copy'];

            /* the title: "Relay" becomes "Relay (Копия 1)", "Relay (Копия 1)" becomes "Relay (Копия 2)" */
            $suffix = trim((string)($input['suffix'] ?? ''));
            if ($suffix === '') $suffix = 'Copy';
            $srcTitle = trim((string)$src['TITLE']);
            if ($srcTitle === '') $srcTitle = $type;
            if (preg_match('/^(.*)\s*\(([^()]*?)\s+(\d+)\)$/u', $srcTitle, $m)) {
                $newTitle = trim($m[1]) . ' (' . trim($m[2]) . ' ' . ((int)$m[3] + 1) . ')';
            } else {
                $newTitle = $srcTitle . ' (' . $suffix . ' 1)';
            }

            $targetDir = DIR_TEMPLATES . $this->name . '/js/widgets';
            if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
            if (!is_dir($targetDir)) return ['error' => 'cannot create widgets directory'];

            $srcFile = DIR_TEMPLATES . $this->name . '/' . ltrim(str_replace('..', '', (string)$src['FILE']), '/');
            if ($srcFile === '' || !is_file($srcFile)) $srcFile = $targetDir . '/' . $type . '.js';
            if (!is_file($srcFile)) return ['error' => 'cannot find the source file of widget "' . $type . '"'];

            $js = file_get_contents($srcFile);
            if ($js === false) return ['error' => 'cannot read the source file of widget "' . $type . '"'];

            /* every mention of the type has to point to the copy */
            $js = str_replace('DpWidgets.' . $type, 'DpWidgets.' . $newType, $js);
            $js = str_replace('DpBuilderModels["' . $type . '"]', 'DpBuilderModels["' . $newType . '"]', $js);
            $js = str_replace("DpBuilderModels['" . $type . "']", "DpBuilderModels['" . $newType . "']", $js);
            $js = str_replace('"type":"' . $type . '"', '"type":"' . $newType . '"', $js);
            $js = str_replace("'type':'" . $type . "'", "'type':'" . $newType . "'", $js);

            /* the design model keeps its own title, it has to follow the new one */
            $rawTitle = json_encode($srcTitle, JSON_UNESCAPED_UNICODE);
            $rawNew = json_encode($newTitle, JSON_UNESCAPED_UNICODE);
            if ($rawTitle !== false && $rawNew !== false) {
                $js = str_replace('"title":' . $rawTitle, '"title":' . $rawNew, $js);
                $js = str_replace('"title":' . json_encode($srcTitle), '"title":' . json_encode($newTitle), $js);
            }

            /* the top level const of the widget would clash with the original file in the global scope */
            if (preg_match('/^const\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*=/m', $js, $cm)) {
                $oldIdent = $cm[1];
                $newIdent = $oldIdent . '_copy' . $num;
                $js = preg_replace('/\b' . preg_quote($oldIdent, '/') . '\b/', $newIdent, $js);
            }

            $relFile = 'js/widgets/' . $newType . '.js';
            if (@file_put_contents($targetDir . '/' . $newType . '.js', $js) === false) {
                return ['error' => 'cannot write widget file "' . basename($relFile) . '"'];
            }

            $priority = 0;
            $mx = SQLSelectOne("SELECT MAX(PRIORITY) as MX FROM dashboard_widgets");
            if (isset($mx['MX']) && $mx['MX'] !== null) $priority = (int)$mx['MX'] + 1;

            $rec = array(
                'TYPE' => $newType,
                'ICON' => $src['ICON'],
                'TITLE' => $newTitle,
                'DESCRIPTION' => $src['DESCRIPTION'],
                'PRIORITY' => $priority,
                'FILE' => $relFile,
                'ENABLED' => 1
            );
            SQLInsert('dashboard_widgets', $rec);

            return ['success' => true, 'type' => $newType, 'title' => $newTitle];
        }

        if ($params['request'][0] == 'widgetDelete') {
            $this->ensureWidgetsTable();
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method != 'POST') return ['error' => 'POST required'];

            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $type = trim($input['type'] ?? '');
            if ($type === '') return ['error' => 'type is required'];
            if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) return ['error' => 'invalid widget type'];

            $w = SQLSelectOne("SELECT ID, TYPE FROM dashboard_widgets WHERE TYPE LIKE '" . DBSafe($type) . "'");
            if (!$w) return ['error' => 'widget "' . $type . '" not found'];

            $usage = $this->widgetUsageInfo($type);
            if ($usage['count'] > 0) {
                return ['error' => 'widget_in_use', 'type' => $type, 'count' => $usage['count'], 'used_by' => $usage['accounts']];
            }

            SQLExec("DELETE FROM dashboard_widgets WHERE ID=" . (int)$w['ID']);

            $target = DIR_TEMPLATES . $this->name . '/js/widgets/' . $type . '.js';
            if (is_file($target)) @unlink($target);

            return ['success' => true, 'type' => $type];
        }

        if ($params['request'][0] == 'widgetReorder') {
            $this->ensureWidgetsTable();
            $method = $_SERVER['REQUEST_METHOD'];
            if ($method != 'POST') return ['error' => 'POST required'];

            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();
            $order = $input['order'] ?? array();
            if (!is_array($order) || !count($order)) return ['error' => 'order array is required'];

            $priority = 0;
            foreach ($order as $type) {
                $type = trim((string)$type);
                if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) continue;
                SQLExec("UPDATE dashboard_widgets SET PRIORITY=$priority WHERE TYPE LIKE '" . DBSafe($type) . "'");
                $priority++;
            }

            return ['success' => true];
        }

        if ($params['request'][0] == 'widgetExport') {
            $this->ensureWidgetsTable();
            $type = trim((string)($params['type'] ?? ''));
            if ($type === '') return ['error' => 'type is required'];
            if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) return ['error' => 'invalid widget type "' . $type . '"'];

            $w = SQLSelectOne("SELECT TYPE, ICON, TITLE, DESCRIPTION FROM dashboard_widgets WHERE TYPE LIKE '" . DBSafe($type) . "'");
            if (!$w) return ['error' => 'widget "' . $type . '" not found'];

            $base = $type . '.js';
            $jsPath = DIR_TEMPLATES . $this->name . '/js/widgets/' . $base;
            $js = is_file($jsPath) ? file_get_contents($jsPath) : '';
            if ($js === false || trim($js) === '') {
                return ['error' => 'widget file "' . $base . '" not found or empty'];
            }

            $desc = $this->widgetArchiveDesc($type, $w['ICON'], $w['TITLE'], $w['DESCRIPTION']);
            $json = json_encode($desc, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if ($json === false) return ['error' => 'cannot encode widget description "' . $base . '"'];

            $tmp = tempnam(sys_get_temp_dir(), 'dpw');
            if ($tmp === false) return ['error' => 'cannot create temp file for archive'];
            $zip = new ZipArchive();
            if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
                @unlink($tmp);
                return ['error' => 'cannot create zip archive'];
            }
            $zip->addFromString($type . '.json', $json);
            $zip->addFromString($type . '.js', $js);
            $zip->close();
            $data = file_get_contents($tmp);
            @unlink($tmp);
            if ($data === false || $data === '') return ['error' => 'cannot read zip archive'];
            return ['success' => true, 'zip' => base64_encode($data), 'name' => $type . '.zip'];
        }

        if ($params['request'][0] == 'widgetBuild') {
            if (empty($session->data['DP_PRO_USERNAME']) || !empty($session->data['DP_PRO_LOGGED_OUT'])) return ['error' => 'not authorized'];
            $this->ensureWidgetsTable();

            $method = $_SERVER['REQUEST_METHOD'];
            if ($method != 'POST') return ['error' => 'POST required'];

            $input = $this->bodyInput();
            if (!is_array($input)) $input = array();

            $type = trim((string)($input['type'] ?? ''));
            if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) return ['error' => 'invalid widget type "' . $type . '" (only letters, digits, _ and - allowed)'];

            $title = trim((string)($input['title'] ?? ''));
            if ($title === '') $title = $type;
            $icon = trim((string)($input['icon'] ?? ''));
            $description = trim((string)($input['description'] ?? ''));
            $js = (string)($input['js'] ?? '');

            if (trim($js) === '') return ['error' => 'widget code (js) is empty'];
            if (strpos($js, 'DpWidgets') === false) return ['error' => 'widget code does not look like a widget (no DpWidgets registration found)'];

            $desc = $this->widgetArchiveDesc($type, $icon, $title, $description);
            $json = json_encode($desc, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if ($json === false) return ['error' => 'cannot encode widget description'];

            $zipTmp = tempnam(sys_get_temp_dir(), 'dpb');
            $zipData = '';
            if ($zipTmp !== false) {
                $zip = new ZipArchive();
                if ($zip->open($zipTmp, ZipArchive::OVERWRITE) === true) {
                    $zip->addFromString($type . '.json', $json);
                    $zip->addFromString($type . '.js', $js);
                    $zip->close();
                    $d = @file_get_contents($zipTmp);
                    if ($d !== false) $zipData = $d;
                }
                @unlink($zipTmp);
            }

            $mode = strtolower(trim((string)($input['mode'] ?? 'install')));
            if ($mode === 'zip') {
                if ($zipData === '') return ['error' => 'cannot create zip archive'];
                return array('success' => true, 'type' => $type, 'zip' => base64_encode($zipData), 'name' => $type . '.zip');
            }

            /* the title must stay unique across all other widgets */
            $dup = SQLSelectOne("SELECT TYPE FROM dashboard_widgets WHERE TITLE = '" . DBSafe($title) . "' AND TYPE <> '" . DBSafe($type) . "'");
            if ($dup) return ['error' => 'a widget named "' . $title . '" already exists (type: ' . $dup['TYPE'] . ')'];

            $targetDir = DIR_TEMPLATES . $this->name . '/js/widgets';
            if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);
            if (!is_dir($targetDir)) return ['error' => 'cannot create widgets directory'];

            $relFile = 'js/widgets/' . $type . '.js';
            $jsPath = DIR_TEMPLATES . $this->name . '/' . $relFile;
            if (@file_put_contents($jsPath, $js) === false) return ['error' => 'cannot write widget file "' . basename($relFile) . '"'];

            $out = array('success' => true, 'type' => $type);
            if ($zipData !== '') {
                $out['zip'] = base64_encode($zipData);
                $out['name'] = $type . '.zip';
            }

            $existing = SQLSelectOne("SELECT ID FROM dashboard_widgets WHERE TYPE = '" . DBSafe($type) . "'");
            if ($existing) {
                SQLUpdate('dashboard_widgets', array(
                    'ID' => (int)$existing['ID'],
                    'ICON' => $icon,
                    'TITLE' => $title,
                    'DESCRIPTION' => $description,
                    'FILE' => $relFile
                ));
                $out['updated'] = true;
                return $out;
            }

            $priority = 0;
            $mx = SQLSelectOne("SELECT MAX(PRIORITY) as MX FROM dashboard_widgets");
            if (isset($mx['MX']) && $mx['MX'] !== null) $priority = (int)$mx['MX'] + 1;

            $rec = array(
                'TYPE' => $type,
                'ICON' => $icon,
                'TITLE' => $title,
                'DESCRIPTION' => $description,
                'PRIORITY' => $priority,
                'FILE' => $relFile,
                'ENABLED' => 1
            );
            SQLInsert('dashboard_widgets', $rec);

            $out['updated'] = false;
            return $out;
        }

        if ($params['request'][0] == 'widgetModel') {
            if (empty($session->data['DP_PRO_USERNAME']) || !empty($session->data['DP_PRO_LOGGED_OUT'])) return ['error' => 'not authorized'];
            $this->ensureWidgetsTable();
            $type = trim((string)($params['type'] ?? ''));
            if ($type === '') return ['error' => 'type is required'];
            if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) return ['error' => 'invalid widget type'];

            $w = SQLSelectOne("SELECT TYPE, ICON, TITLE, DESCRIPTION, PRIORITY, FILE, ENABLED FROM dashboard_widgets WHERE TYPE = '" . DBSafe($type) . "'");
            if (!$w) return ['error' => 'widget "' . $type . '" not found'];

            $base = $type . '.js';
            $jsPath = DIR_TEMPLATES . $this->name . '/js/widgets/' . $base;
            $js = is_file($jsPath) ? @file_get_contents($jsPath) : '';
            if ($js === false || trim($js) === '') return ['error' => 'widget file "' . $base . '" not found or empty'];

            $model = '';
            if (preg_match('/\/\*\s*DPMODEL-BEGIN\s*\*\/([\s\S]*?)\/\*\s*DPMODEL-END\s*\*\//', $js, $mm)) $model = $mm[1];

            return array('success' => true, 'type' => $type, 'meta' => $w, 'js' => $js, 'model' => $model);
        }

        if ($params['request'][0] == 'properties') {
            $object_id = $params['object_id'] ?? 0;
            if (!$object_id) return ['error' => 'object_id required'];
            $obj = null;
            if (is_numeric($object_id)) {
                $obj = SQLSelectOne("SELECT ID, CLASS_ID FROM objects WHERE ID = " . (int)$object_id);
            } else {
                $obj = SQLSelectOne("SELECT ID, CLASS_ID FROM objects WHERE TITLE='" . DBSafe($object_id) . "'");
            }
            if ($obj && $obj['ID']) {
                $obj_id = (int)$obj['ID'];
                $class_ids = array();
                $cid = (int)$obj['CLASS_ID'];
                while ($cid > 0) {
                    $class_ids[] = $cid;
                    $row = SQLSelectOne("SELECT PARENT_ID FROM classes WHERE ID = $cid");
                    $cid = (int)($row['PARENT_ID'] ?? 0);
                }
                if (count($class_ids)) {
                    $class_where = "p.CLASS_ID IN (" . implode(',', $class_ids) . ")";
                } else {
                    $class_where = '0';
                }
                $properties = SQLSelect("SELECT DISTINCT p.ID, p.TITLE, p.DESCRIPTION FROM properties p WHERE p.OBJECT_ID = $obj_id OR ($class_where AND p.CLASS_ID > 0) ORDER BY p.TITLE");
            } else {
                $properties = array();
            }
            return ['items' => $properties];
        }

        if ($params['request'][0] == 'methods') {
            $object_id = $params['object_id'] ?? 0;
            if (!$object_id) return ['error' => 'object_id required'];
            $obj = null;
            if (is_numeric($object_id)) {
                $obj = SQLSelectOne("SELECT ID, CLASS_ID FROM objects WHERE ID = " . (int)$object_id);
            } else {
                $obj = SQLSelectOne("SELECT ID, CLASS_ID FROM objects WHERE TITLE='" . DBSafe($object_id) . "'");
            }
            if ($obj && $obj['ID']) {
                $class_ids = array();
                $cid = (int)$obj['CLASS_ID'];
                while ($cid > 0) {
                    $class_ids[] = $cid;
                    $row = SQLSelectOne("SELECT PARENT_ID FROM classes WHERE ID = $cid");
                    $cid = (int)($row['PARENT_ID'] ?? 0);
                }
                if (count($class_ids)) {
                    $class_where = "m.CLASS_ID IN (" . implode(',', $class_ids) . ")";
                } else {
                    $class_where = '0';
                }
                $methods = SQLSelect("SELECT DISTINCT m.ID, m.TITLE, m.DESCRIPTION FROM methods m WHERE m.OBJECT_ID=0 AND ($class_where) ORDER BY m.TITLE");
            } else {
                $methods = array();
            }
            return ['items' => $methods];
        }

        if ($params['request'][0] == 'scripts') {
            $scripts = SQLSelect("SELECT ID, TITLE, DESCRIPTION FROM scripts WHERE TYPE=0 ORDER BY TITLE");
            return ['items' => $scripts];
        }

        /* the folders of the tree, for picking one on the server. The walk never leaves
           the web root: the real path of the target has to start with the real path of the
           root, otherwise a name like "../.." would hand out the whole filesystem */
        if ($params['request'][0] == 'dirs') {
            $rootDir = defined('ROOT') ? ROOT : './';
            $rel = str_replace('\\', '/', (string)($params['dir'] ?? ''));
            $rel = trim($rel, '/');
            $base = realpath($rootDir);
            $target = $rel === '' ? $base : realpath($rootDir . $rel);
            $up = '';
            if ($base !== false && $target !== false && is_dir($target)) {
                $baseLen = strlen($base);
                $inside = ($baseLen === 0) ? false : (strncmp($target, $base, $baseLen) === 0 && ($target === $base || $target[$baseLen] === '/' || $target[$baseLen] === '\\'));
                if ($inside) {
                    $items = array();
                    $files = @scandir($target);
                    if (is_array($files)) {
                        foreach ($files as $file) {
                            if ($file === '.' || $file === '..') continue;
                            if (substr($file, 0, 1) === '.') continue;
                            $full = $target . DIRECTORY_SEPARATOR . $file;
                            if (!is_dir($full)) continue;
                            $items[] = array('NAME' => $file, 'PATH' => ($rel === '' ? '' : $rel . '/') . $file);
                        }
                    }
                    usort($items, function ($a, $b) { return strnatcasecmp($a['NAME'], $b['NAME']); });
                    if ($rel !== '') {
                        $slash = strrpos($rel, '/');
                        $up = $slash === false ? '' : substr($rel, 0, $slash);
                    }
                    return ['dir' => $rel, 'up' => $up, 'items' => $items];
                }
            }
            return ['error' => 'Folder not found', 'dir' => $rel, 'up' => '', 'items' => array()];
        }

        /* Картинки для выбора ссылки на изображение: подпапки и файлы текущей
           папки. Как и обход папок, он не выходит за пределы корня сайта, а
           адрес файла собирается от ROOTHTML, чтобы браузер открыл его с того
           же сайта, с которого пришёл запрос. */
        if ($params['request'][0] == 'images') {
            /* Список файлов нужен только вошедшему пользователю в редакторе:
               без логина он отдал бы имена и адреса картинок всему интернету. */
            if ($this->getUserLogin() === '') {
                return ['error' => 'not authorized', 'dir' => '', 'up' => '', 'dirs' => array(), 'files' => array()];
            }
            $rootDir = defined('ROOT') ? ROOT : './';
            $rootHtml = defined('ROOTHTML') ? ROOTHTML : '/';
            $rel = str_replace('\\', '/', (string)($params['dir'] ?? ''));
            $rel = trim($rel, '/');
            $base = realpath($rootDir);
            $target = $rel === '' ? $base : realpath($rootDir . $rel);
            $up = '';
            if ($base !== false && $target !== false && is_dir($target)) {
                $baseLen = strlen($base);
                $inside = ($baseLen === 0) ? false : (strncmp($target, $base, $baseLen) === 0 && ($target === $base || $target[$baseLen] === '/' || $target[$baseLen] === '\\'));
                if ($inside) {
                    $exts = array('png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'bmp', 'ico', 'avif');
                    $dirs = array();
                    $files = array();
                    $list = @scandir($target);
                    $prefix = ($rel === '' ? '' : $rel . '/');
                    if (is_array($list)) {
                        foreach ($list as $file) {
                            if ($file === '.' || $file === '..') continue;
                            if (substr($file, 0, 1) === '.') continue;
                            $full = $target . DIRECTORY_SEPARATOR . $file;
                            if (is_dir($full)) {
                                $dirs[] = array('NAME' => $file, 'PATH' => $prefix . $file);
                                continue;
                            }
                            $ext = strtolower((string)pathinfo($file, PATHINFO_EXTENSION));
                            if (!in_array($ext, $exts, true)) continue;
                            $files[] = array(
                                'NAME' => $file,
                                'PATH' => $prefix . $file,
                                'URL' => rtrim($rootHtml, '/') . '/' . $prefix . $file,
                                'SIZE' => (int)@filesize($full),
                            );
                        }
                    }
                    usort($dirs, function ($a, $b) { return strnatcasecmp($a['NAME'], $b['NAME']); });
                    usort($files, function ($a, $b) { return strnatcasecmp($a['NAME'], $b['NAME']); });
                    if ($rel !== '') {
                        $slash = strrpos($rel, '/');
                        $up = $slash === false ? '' : substr($rel, 0, $slash);
                    }
                    return ['dir' => $rel, 'up' => $up, 'dirs' => $dirs, 'files' => $files];
                }
            }
            return ['error' => 'Folder not found', 'dir' => $rel, 'up' => '', 'dirs' => array(), 'files' => array()];
        }

        if ($params['request'][0] == 'sounds') {
            $dir = (defined('ROOT') ? ROOT : './') . 'cms/sounds';
            $names = array();
            $files = is_dir($dir) ? scandir($dir) : array();
            if (is_array($files)) {
                foreach ($files as $file) {
                    if (preg_match('/^(.+)\.mp3$/i', (string)$file, $m)) $names[] = $m[1];
                }
            }
            natcasesort($names);
            $names = array_values($names);
            $items = array();
            foreach ($names as $name) $items[] = array('NAME' => $name);
            return ['items' => $items];
        }

        if ($params['request'][0] == 'media') {
            $rootDir = defined('ROOT') ? ROOT : './';
            $rel = str_replace('\\', '/', (string)($params['dir'] ?? 'cms/sounds'));
            $rel = trim(trim($rel), '/');
            if ($rel === '') $rel = 'cms/sounds';
            $exts = array('mp3', 'ogg', 'oga', 'opus', 'wav', 'flac', 'm4a', 'aac', 'wma', 'webm', 'aif', 'aiff', 'mid', 'midi', 'm3u', 'm3u8', 'pls');
            $maxFiles = 2000;
            $maxDepth = 3;
            $items = array();
            $base = realpath($rootDir);
            $target = realpath($rootDir . $rel);
            if ($base === false || $target === false || !is_dir($target)) return ['error' => 'Folder not found', 'dir' => $rel, 'items' => array()];
            $baseLen = strlen($base);
            $tail = substr($target, $baseLen, 1);
            if ($baseLen > 0 && strncmp($target, $base, $baseLen) !== 0) return ['error' => 'Folder not found', 'dir' => $rel, 'items' => array()];
            if ($tail !== '' && $tail !== '/' && $tail !== '\\') return ['error' => 'Folder not found', 'dir' => $rel, 'items' => array()];
            $stack = array(array($target, 0, ''));
            while (!empty($stack) && count($items) < $maxFiles) {
                list($dir, $depth, $prefix) = array_pop($stack);
                if ($depth > $maxDepth) continue;
                $files = @scandir($dir);
                if (!is_array($files)) continue;
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') continue;
                    if (substr($file, 0, 1) === '.') continue;
                    $full = $dir . DIRECTORY_SEPARATOR . $file;
                    if (is_dir($full)) {
                        $stack[] = array($full, $depth + 1, $prefix . $file . '/');
                        continue;
                    }
                    $ext = strtolower((string)pathinfo($file, PATHINFO_EXTENSION));
                    if (!in_array($ext, $exts, true)) continue;
                    $items[] = array(
                        'NAME' => $prefix . $file,
                        'PATH' => $rel . '/' . $prefix . $file,
                        'SIZE' => (int)@filesize($full),
                    );
                    if (count($items) >= $maxFiles) break;
                }
            }
            usort($items, function ($a, $b) { return strnatcasecmp($a['NAME'], $b['NAME']); });
            return ['dir' => $rel, 'items' => $items];
        }

        return ['error' => 'Unknown API endpoint'];
    }

    const MAX_PROPERTY_CHARS = 60000;
    const MAX_SHARDS = 50;

    function loadShardedProperty($login, $basePropName)
    {
        $data = gg("DashBoard_{$login}.{$basePropName}");
        if (!$data) return null;
        $full = $data;
        for ($i = 1; $i <= self::MAX_SHARDS; $i++) {
            $part = gg("DashBoard_{$login}.{$basePropName}{$i}");
            if ($part === false || $part === '') break;
            $full .= $part;
        }
        return $full;
    }

    function saveShardedProperty($login, $basePropName, $json)
    {
        $len = strlen($json);
        $total = 1;
        if ($len <= self::MAX_PROPERTY_CHARS) {
            sg("DashBoard_{$login}.{$basePropName}", $json);
        } else {
            $chunks = str_split($json, self::MAX_PROPERTY_CHARS);
            $total = count($chunks);
            foreach ($chunks as $i => $chunk) {
                $propName = $i === 0 ? $basePropName : "{$basePropName}{$i}";
                sg("DashBoard_{$login}.{$propName}", $chunk);
            }
        }
        $this->dropShards($login, $basePropName, $total);
    }

    function dropShards($login, $basePropName, $keep)
    {
        $objectTitle = "DashBoard_{$login}";
        $obj = SQLSelectOne("SELECT ID FROM objects WHERE TITLE='" . DBSafe($objectTitle) . "'");
        if (!$obj || empty($obj['ID'])) return;
        $oid = (int)$obj['ID'];
        $indices = array();
        $re = '/^' . preg_quote("DashBoard_{$login}.{$basePropName}", '/') . '(\d+)$/';
        $rows = SQLSelect("SELECT PROPERTY_NAME FROM pvalues WHERE OBJECT_ID={$oid} AND PROPERTY_NAME LIKE '" . DBSafe("DashBoard_{$login}.{$basePropName}") . "%'");
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (preg_match($re, $row['PROPERTY_NAME'], $m)) $indices[(int)$m[1]] = true;
            }
        }
        $reDef = '/^' . preg_quote($basePropName, '/') . '(\d+)$/';
        $defs = SQLSelect("SELECT TITLE FROM properties WHERE OBJECT_ID={$oid}");
        if (is_array($defs)) {
            foreach ($defs as $d) {
                if (preg_match($reDef, $d['TITLE'], $m)) $indices[(int)$m[1]] = true;
            }
        }
        foreach (array_keys($indices) as $idx) {
            $pn = "DashBoard_{$login}.{$basePropName}{$idx}";
            $val = SQLSelectOne("SELECT VALUE FROM pvalues WHERE OBJECT_ID={$oid} AND PROPERTY_NAME='" . DBSafe($pn) . "'");
            $isEmpty = (!$val || $val['VALUE'] === '' || $val['VALUE'] === null);
            if ($idx < $keep && !$isEmpty) continue;
            SQLExec("DELETE FROM pvalues WHERE OBJECT_ID={$oid} AND PROPERTY_NAME='" . DBSafe($pn) . "'");
            SQLExec("DELETE FROM properties WHERE OBJECT_ID={$oid} AND TITLE='" . DBSafe("{$basePropName}{$idx}") . "'");
        }
    }

    function getUserLogin()
    {
        global $session;
        if (!$session) {
            $session = new session("prj");
        }
        if (!empty($session->data['DP_PRO_USERNAME']) && empty($session->data['DP_PRO_LOGGED_OUT'])) {
            return $session->data['DP_PRO_USERNAME'];
        }
        return '';
    }

    /* Отладка панели: подробные сообщения уходят в Майор-дебмес только когда у
       текущего пользователя включён тумблер debug в настройках, ошибки пишутся
       всегда. Всё, что пишется модулем, складывается в один файл dashboard_pro.log;
       первый тег - уровень, второй говорит, откуда строка: [dashboard] - сервер
       модуля, <имя виджета> - клиент. */
    function dashDebug()
    {
        $s = $this->loadDashboardSettings();
        return is_array($s) && !empty($s['debug']);
    }

    function dLog($msg)
    {
        if (!$this->dashDebug()) return;
        if (function_exists('DebMes')) DebMes('[debug][dashboard] ' . $msg, 'dashboard_pro');
    }

    function dErr($msg)
    {
        if (function_exists('DebMes')) DebMes('[error][dashboard] ' . $msg, 'dashboard_pro');
    }

    function httpJson($code, $arr)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($arr);
        exit;
    }

    function hlsProcessAlive($dir)
    {
        $pidFile = $dir . '/run.pid';
        if (!is_file($pidFile)) return false;
        $pid = (int)trim((string)@file_get_contents($pidFile));
        if ($pid <= 0) return false;
        $out = trim((string)@shell_exec('kill -0 ' . $pid . ' 2>/dev/null && echo alive'));
        return $out === 'alive';
    }
    /* ffmpeg пишет stderr в файл стрима, потому что процесс detached - напрямую в
       DebMes его не увести. Поэтому файл служит только буфером: каждое обращение
       выгружает новые строки в DebMes (debug) и запоминает позицию чтения, файл
       перестаёт быть отдельным логом и тяжелеет только при реальных ошибках */
    function drainHlsLog($dir)
    {
        $f = $dir . '/ffmpeg.log';
        if (!is_file($f)) return;
        $size = @filesize($f);
        if ($size === false || $size <= 0) return;
        $pos = (int)@file_get_contents($dir . '/ffmpeg.log.pos');
        if ($pos > $size || $pos < 0) $pos = 0;
        if ($size <= $pos) return;
        $fh = @fopen($f, 'rb');
        if (!$fh) return;
        fseek($fh, $pos);
        $raw = (string)fread($fh, 65536);
        fclose($fh);
        @file_put_contents($dir . '/ffmpeg.log.pos', (string)($pos + strlen($raw)));
        $n = 0;
        foreach (preg_split('/\r?\n/', $raw) as $ln) {
            $ln = trim($ln, " \t\r\n\0");
            if ($ln === '') continue;
            $this->dLog('ffmpeg: ' . substr($ln, 0, 700));
            if (++$n >= 40) break;
        }
    }

    function histProbeRtsp($url)
    {
        $ffprobe = trim((string)@shell_exec('command -v ffprobe'));
        if ($ffprobe == '') return null;
        $cmd = 'timeout 8 ' . escapeshellcmd($ffprobe) . ' -v error -of json -show_format -show_streams -rw_timeout 4000000 -rtsp_transport tcp ' . escapeshellarg($url) . ' 2>&1';
        $out = @shell_exec($cmd);
        if ($out === null || trim((string)$out) === '') return null;
        $d = @json_decode($out, true);
        if (!is_array($d)) return null;
        $fmt = isset($d['format']) && is_array($d['format']) ? $d['format'] : array();
        $vs = null;
        foreach ((array)($d['streams'] ?? array()) as $s) {
            if (is_array($s) && ($s['codec_type'] ?? '') === 'video') {
                $vs = $s;
                break;
            }
        }
        if (!is_array($vs)) return null;
        $title = '';
        if (isset($fmt['tags']['title'])) $title = (string)$fmt['tags']['title'];
        return array(
            'codec' => (string)($vs['codec_name'] ?? ''),
            'width' => (int)($vs['width'] ?? 0),
            'height' => (int)($vs['height'] ?? 0),
            'afps' => (string)($vs['avg_frame_rate'] ?? ''),
            'start' => (string)($fmt['start_time'] ?? ''),
            'dur' => (string)($fmt['duration'] ?? ''),
            'title' => $title
        );
    }

    function histProbeSame($a, $b)
    {
        if (!is_array($a) || !is_array($b)) return false;
        if ($a['codec'] !== $b['codec']) return false;
        if ($a['width'] !== $b['width'] || $a['height'] !== $b['height']) return false;
        if ($a['afps'] !== '' && $b['afps'] !== '' && $a['afps'] !== $b['afps']) return false;
        $da = (string)$a['dur'];
        $db = (string)$b['dur'];
        if (($da === '') !== ($db === '')) return false;
        if ($da !== '' && $db !== '' && $da !== $db) return false;
        $sa = (float)$a['start'];
        $sb = (float)$b['start'];
        if (abs($sa - $sb) > 0.5) return false;
        return true;
    }

    function ensureHlsProcess($src, $dir, $view = 'full', $res = '', $fps = '')
    {
        $pl = $dir . '/index.m3u8';
        $this->drainHlsLog($dir);
        if (is_file($pl) && $this->hlsProcessAlive($dir)) {
            return;
        }
        if (is_file($pl)) {
            $done = @file_get_contents($pl);
            if ($done !== false && strpos($done, '#EXT-X-ENDLIST') !== false) {
                return;
            }
        }
        $ffmpeg = trim((string)@shell_exec('command -v ffmpeg'));
        if ($ffmpeg == '') return;
        $errLog = $dir . '/ffmpeg.log';
        $transport = (strpos($src, 'rtsp') === 0) ? ' -rtsp_transport tcp' : '';
        $vf = '';
        if ($view === 'cam1') {
            $vf = 'crop=if(gt(iw\,ih)\,iw/2\,iw):if(gt(iw\,ih)\,ih\,ih/2):0:0';
        } elseif ($view === 'cam2') {
            $vf = 'crop=if(gt(iw\,ih)\,iw/2\,iw):if(gt(iw\,ih)\,ih\,ih/2):if(gt(iw\,ih)\,iw/2\,0):if(gt(iw\,ih)\,0\,ih/2)';
        }
        if ($res == '720' || $res == '480' || $res == '360') {
            $vf = ($vf === '' ? '' : $vf . ',') . 'scale=-2:' . $res;
        }
        if ($fps == '15' || $fps == '10' || $fps == '5') {
            $vf = ($vf === '' ? '' : $vf . ',') . 'fps=' . $fps;
        }
        $vf = ($vf === '') ? '' : ' -vf "' . $vf . '"';
        $isPlayback = (strpos($src, 'playback') !== false);
        $hlsFlags = $isPlayback ? 'delete_segments' : 'delete_segments+omit_endlist';
        $inner = escapeshellcmd($ffmpeg) . ' -hide_banner -loglevel error' . $transport . ' -fflags nobuffer -flags low_delay -analyzeduration 1000000 -probesize 1000000 -i ' . escapeshellarg($src) . $vf . ' -map 0:v:0 -map 0:a:0? -c:v libx264 -preset veryfast -tune zerolatency -crf 23 -g 30 -keyint_min 30 -sc_threshold 0 -force_key_frames "expr:gte(t,n_forced*2)" -c:a aac -b:a 128k -f hls -hls_time 2 -hls_flags ' . $hlsFlags . ' -hls_list_size 20 -hls_segment_filename ' . escapeshellarg($dir . '/seg_%04d.ts') . ' ' . escapeshellarg($dir . '/index.m3u8') . ' > ' . escapeshellarg($errLog) . ' 2>&1';
        if ($isPlayback) {
            $cmd = 'nohup sh -c ' . escapeshellarg($inner) . ' > /dev/null 2>&1 < /dev/null & echo $!';
        } else {
            $loop = 'while true; do ' . $inner . ' & P=$!; while kill -0 $P 2>/dev/null; do sleep 5; [ -n "$(find ' . escapeshellarg($dir . '/.touch') . ' -mmin +1 -print -quit)" ] && { kill $P 2>/dev/null; exit 0; }; done; sleep 2; done';
            $cmd = 'nohup sh -c ' . escapeshellarg($loop) . ' > /dev/null 2>&1 < /dev/null & echo $!';
        }
        $pid = trim((string)@shell_exec($cmd));
        if ($pid != '') {
            @file_put_contents($dir . '/run.pid', $pid);
        }
        for ($i = 0; $i < 60; $i++) {
            $l = @file_get_contents($pl);
            if ($l !== false && strpos($l, '#EXTINF') !== false) break;
            usleep(150000);
        }
        if (!$this->hlsProcessAlive($dir)) {
            @unlink($dir . '/run.pid');
            $this->drainHlsLog($dir);
            $this->dLog('hls process died src=' . substr($src, 0, 160));
        }
    }

    function killHlsDir($dir)
    {
        $this->drainHlsLog($dir);
        $pat = '/hls_bridge/' . basename($dir) . '/';
        @shell_exec('pkill -9 -f ' . escapeshellarg($pat) . ' 2>/dev/null');
        @unlink($dir . '/run.pid');
    }

    function hlsTouch($dir, $tok)
    {
        $f = $dir . '/.clients';
        $map = array();
        $raw = @file_get_contents($f);
        if ($raw !== false && $raw != '') {
            $dec = @json_decode($raw, true);
            if (is_array($dec)) $map = $dec;
        }
        $now = time();
        if ($tok != '') $map[$tok] = $now;
        foreach ($map as $k => $ts) {
            if ($now - $ts > 90) unset($map[$k]);
        }
        if (count($map)) {
            @file_put_contents($f, json_encode($map), LOCK_EX);
        } elseif (is_file($f)) {
            @unlink($f);
        }
        @touch($dir . '/.touch');
    }

    function cleanupOldHls($root)
    {
        static $last = 0;
        if (time() - $last < 300) return;
        $last = time();
        foreach (glob($root . '/*') as $d) {
            if (!is_dir($d) || basename($d) == '') continue;
            $touch = $d . '/.touch';
            $idle = is_file($touch) ? time() - @filemtime($touch) : PHP_INT_MAX;
            if ($idle > 180 || time() - @filemtime($d) > 21600) {
                $this->killHlsDir($d);
                @exec('rm -rf ' . escapeshellarg($d) . ' 2>&1');
            }
        }
    }

    function ensureClassAndObject($login)
    {
        $objName = "DashBoard_{$login}";

        $class = SQLSelectOne("SELECT * FROM classes WHERE TITLE='DashBoard_Pro'");
        if (!$class) {
            $rec = array('TITLE' => 'DashBoard_Pro', 'DESCRIPTION' => LANG_DASHBOARD_PRO_USER_SETTINGS);
            SQLInsert('classes', $rec);
            $class = SQLSelectOne("SELECT * FROM classes WHERE TITLE='DashBoard_Pro'");
        }
        $classId = (int)$class['ID'];

        foreach (array('panels', 'settings', 'widgets') as $propName) {
            $p = SQLSelectOne("SELECT * FROM properties WHERE TITLE='" . DBSafe($propName) . "' AND CLASS_ID=" . $classId);
            if (!$p) {
                $rec = array('TITLE' => $propName, 'CLASS_ID' => $classId, 'DATA_KEY' => 0, 'DATA_TYPE' => 1);
                SQLInsert('properties', $rec);
            }
        }

        $obj = SQLSelectOne("SELECT * FROM objects WHERE TITLE='" . DBSafe($objName) . "'");
        if (!$obj) {
            $rec = array('TITLE' => $objName, 'CLASS_ID' => $classId);
            SQLInsert('objects', $rec);
        }
    }

    /* the description inside a widget archive: one .json next to one .js of the same
       name. Both the constructor (widgetBuild) and the export of an installed widget
       (widgetExport) write the archive through here, so the file looks the same
       whoever packed it. The four fields are the ones a widget carries with it;
       the place in the list and the path of the file are not in the archive - the
       first is MAX(PRIORITY)+1 of the installation, the second is always the file
       named after the type. */
    function widgetArchiveDesc($type, $icon, $title, $description)
    {
        return array(
            'TYPE' => (string)$type,
            'ICON' => (string)$icon,
            'TITLE' => (string)$title,
            'DESCRIPTION' => (string)$description
        );
    }

    /* the widget archive of a constructor: one .json and one .js with the same name.
       The archive is only read here, the caller decides what to do with the widget. */
    function readWidgetArchive($zipB64)
    {
        $zipData = base64_decode($zipB64);
        if ($zipData === false || $zipData === '') return ['error' => 'invalid zip file data'];

        $tmpDir = DIR_TEMPLATES . $this->name . '/tmp';
        if (!is_dir($tmpDir)) @mkdir($tmpDir, 0755, true);
        if (!is_dir($tmpDir)) return ['error' => 'cannot create temp directory'];

        $tmpFile = $tmpDir . '/widget_' . uniqid() . '.zip';
        file_put_contents($tmpFile, $zipData);

        $zip = new ZipArchive();
        $res = $zip->open($tmpFile);
        if ($res !== true) {
            @unlink($tmpFile);
            return ['error' => 'cannot open zip archive'];
        }

        $jsonFiles = array();
        $jsFiles = array();
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (substr($name, -1) == '/' || strpos($name, '__MACOSX') !== false) continue;
            $base = basename($name);
            $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
            if ($ext == 'json') $jsonFiles[] = $name;
            if ($ext == 'js') $jsFiles[] = $name;
        }

        if (count($jsonFiles) != 1) {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'archive must contain exactly one .json description file, found ' . count($jsonFiles)];
        }
        if (count($jsFiles) != 1) {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'archive must contain exactly one .js widget file, found ' . count($jsFiles)];
        }

        $jsonName = $jsonFiles[0];
        $jsName = $jsFiles[0];
        $type = basename($jsonName, '.json');
        if ($type !== basename($jsName, '.js')) {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'description file "' . $jsonName . '" and widget file "' . $jsName . '" must have the same base name (TYPE)'];
        }
        if (!preg_match('/^[a-z0-9_\-]{1,40}$/i', $type)) {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'invalid widget type "' . $type . '" (only letters, digits, _ and - allowed)'];
        }

        $descRaw = $zip->getFromName($jsonName);
        if ($descRaw === false || trim($descRaw) === '') {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'description file "' . $jsonName . '" is empty'];
        }
        $desc = json_decode($descRaw, true);
        if (!is_array($desc)) {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'description file "' . $jsonName . '" contains invalid JSON: ' . json_last_error_msg()];
        }

        $descType = '';
        foreach (array('TYPE', 'type') as $k) { if (!empty($desc[$k])) { $descType = $desc[$k]; break; } }
        if ($descType !== $type) {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'description file "' . $jsonName . '" TYPE (' . $descType . ') does not match file name "' . $type . '"'];
        }

        $jsContent = $zip->getFromName($jsName);
        if ($jsContent === false || trim($jsContent) === '') {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'widget file "' . $jsName . '" is empty'];
        }
        if (stripos($jsContent, 'DpWidgets') === false) {
            $zip->close(); @unlink($tmpFile);
            return ['error' => 'widget file "' . $jsName . '" does not look like a widget (no DpWidgets registration found)'];
        }

        $title = '';
        foreach (array('TITLE', 'title') as $k) { if (!empty($desc[$k])) { $title = $desc[$k]; break; } }
        $icon = '';
        foreach (array('ICON', 'icon') as $k) { if (!empty($desc[$k])) { $icon = $desc[$k]; break; } }
        $description = '';
        foreach (array('DESCRIPTION', 'description', 'desc') as $k) { if (!empty($desc[$k])) { $description = $desc[$k]; break; } }

        $zip->close();
        @unlink($tmpFile);

        return array(
            'type' => $type,
            'title' => $title,
            'icon' => $icon,
            'description' => $description,
            'js' => $jsContent,
            'desc' => $desc
        );
    }

    function loadPanels()
    {
        $login = $this->getUserLogin();
        /* Панели есть только у конкретного пользователя. Без логина читать
           нечего: общего набора нет намеренно, иначе анонимный (или потерявший
           сессию) клиент сохранил бы пустоту поверх чужих панелей. */
        if (!$login) {
            return array();
        }
        $this->ensureClassAndObject($login);
        $data = $this->loadShardedProperty($login, 'panels');
        if ($data !== null) {
            $decoded = json_decode($data, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return array();
    }

    function savePanels($panels)
    {
        $login = $this->getUserLogin();
        /* Запись без логина отклоняется: сохранять чужому некуда, а молчаливая
           запись в общий набор как раз и стирала панели при потерянной сессии. */
        if (!$login) {
            return false;
        }
        $this->ensureClassAndObject($login);
        /* Пустой набор поверх непустого не сохраняем. Панель шлёт "сохранить" на
           каждое своё действие, и одного раза с пустым состоянием (например,
           данные ещё не загрузились) хватило бы, чтобы стереть всё. Если нужно
           действительно очистить - панели удаляются по одной, и набор остаётся
           непустым; полностью пустой набор ставит только явный сброс, который
           идёт мимо этой ветки. */
        $incoming = is_array($panels) ? $panels : array();
        $existing = $this->loadShardedProperty($login, 'panels');
        $decoded = $existing !== null ? json_decode($existing, true) : null;
        if (count($incoming) === 0) {
            if (is_array($decoded) && count($decoded) > 0) {
                $this->dErr('panels: отклонена запись пустого набора поверх '
                    . count($decoded) . ' панелей');
                return false;
            }
        }
        /* A tab opened before the vacuum editor was updated posts its old copy
           of the panels. Keep the rich command rows from the stored copy:
           target, target_object and the three-part level format must not be
           downgraded to "1,2,3" or "1|Low,2|Medium,3|High" by a stale save. */
        if (is_array($decoded) && count($incoming) > 0) {
            foreach ($incoming as $pi => $panel) {
                if (empty($panel['widgets']) || !is_array($panel['widgets'])) continue;
                foreach ($panel['widgets'] as $wi => $widget) {
                    $id = $widget['id'] ?? null;
                    if ($id === null) continue;
                    $oldWidget = null;
                    foreach ($decoded as $oldPanel) {
                        foreach (($oldPanel['widgets'] ?? array()) as $cand) {
                            if (($cand['id'] ?? null) === $id) { $oldWidget = $cand; break 2; }
                        }
                    }
                    if (!$oldWidget) continue;
                    $oldRows = json_decode((string)($oldWidget['codes'] ?? ''), true);
                    $newRows = json_decode((string)($widget['codes'] ?? ''), true);
                    if (!is_array($oldRows) || !is_array($newRows)) continue;
                    foreach ($newRows as $ri => $row) {
                        $key = (string)($row['key'] ?? '');
                        $oldRow = null;
                        foreach ($oldRows as $cand) {
                            if ((string)($cand['key'] ?? '') === $key) { $oldRow = $cand; break; }
                        }
                        if (!$oldRow) continue;
                        $oldCode = (string)($oldRow['code'] ?? '');
                        $newCode = (string)($row['code'] ?? '');
                        if (substr_count($oldCode, '|') > substr_count($newCode, '|')) {
                            $newRows[$ri]['code'] = $oldCode;
                        }
                        $stale = !array_key_exists('target', $row) && !empty($oldRow['target']);
                        if (!$stale) continue;
                        foreach (array('target', 'target_object') as $k) {
                            if (isset($oldRow[$k])) $newRows[$ri][$k] = $oldRow[$k];
                        }
                    }
                    $incoming[$pi]['widgets'][$wi]['codes'] = json_encode($newRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }
        }
        $this->saveShardedProperty($login, 'panels', json_encode($incoming));
        return true;
    }

function countWidgetUsage($type)
{
    $info = $this->widgetUsageInfo($type);
    return $info['count'];
}

function widgetUsageInfo($type)
{
    $accounts = array();
    $count = 0;
    $collections = array();

    $global = gg('dashboard_pro_panels');
    /* the shared panels belong to nobody, they come without a login */
    if ($global !== '' && $global !== false) $collections[] = array('', $global);

    $class = SQLSelectOne("SELECT ID FROM classes WHERE TITLE='DashBoard_Pro'");
    if ($class && $class['ID']) {
        $objs = SQLSelect("SELECT TITLE FROM objects WHERE CLASS_ID=" . (int)$class['ID']);
        if (is_array($objs)) {
            foreach ($objs as $obj) {
                $title = trim((string)($obj['TITLE'] ?? ''));
                if (preg_match('/^DashBoard_(.+)$/i', $title, $m)) {
                    $login = trim($m[1]);
                    if ($login === '') continue;
                    $data = $this->loadShardedProperty($login, 'panels');
                    if ($data !== null && $data !== '') $collections[] = array($login, $data);
                }
            }
        }
    }

    foreach ($collections as $entry) {
        $login = $entry[0];
        $panels = json_decode($entry[1], true);
        if (!is_array($panels)) continue;
        foreach ($panels as $panel) {
            if (!is_array($panel) || empty($panel['widgets']) || !is_array($panel['widgets'])) continue;
            foreach ($panel['widgets'] as $w) {
                if (is_array($w) && isset($w['type']) && $w['type'] === $type) {
                    $count++;
                    $accounts[$login] = isset($accounts[$login]) ? $accounts[$login] + 1 : 1;
                }
            }
        }
    }

    return array('count' => $count, 'accounts' => $accounts);
}

    function widgetRefKeys()
    {
        return array('object', 'level_object', 'object_info', 'object_on', 'object_off', 'object_switch', 'object_color', 'object_open', 'object_close', 'object_stop', 'callback_method', 'mode_object', 'status_object', 'power_object', 'value_object', 'alarm_object', 'notify_object', 'link_object');
    }

    function auditIssue($panel, $id, $type, $title, $soft, $reasons, $path = null)
    {
        return array('panel' => $panel, 'id' => $id, 'type' => $type, 'title' => $title, 'soft' => (bool)$soft, 'reasons' => $reasons, 'path' => $path);
    }

    function jsonCutPoints($raw)
    {
        $cuts = array();
        $len = strlen($raw);
        $depth = 0;
        $inStr = false;
        $esc = false;
        for ($i = 0; $i < $len; $i++) {
            $c = $raw[$i];
            if ($inStr) {
                if ($esc) $esc = false;
                elseif ($c === '\\') $esc = true;
                elseif ($c === '"') $inStr = false;
                continue;
            }
            if ($c === '"') {
                $inStr = true;
                continue;
            }
            if ($c === '{' || $c === '[') {
                $depth++;
            } elseif ($c === '}' || $c === ']') {
                $depth--;
                if ($depth < 0) $depth = 0;
                if ($depth === 0) $cuts[] = $i + 1;
            }
        }
        return $cuts;
    }

    function autoCloseJson($s)
    {
        $len = strlen($s);
        $stack = array();
        $inStr = false;
        $esc = false;
        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];
            if ($inStr) {
                if ($esc) $esc = false;
                elseif ($c === '\\') $esc = true;
                elseif ($c === '"') $inStr = false;
                continue;
            }
            if ($c === '"') {
                $inStr = true;
                continue;
            }
            if ($c === '{' || $c === '[') {
                $stack[] = $c;
            } elseif ($c === '}' || $c === ']') {
                $open = count($stack) ? $stack[count($stack) - 1] : '';
                if ($open === '{' && $c === '}') array_pop($stack);
                elseif ($open === '[' && $c === ']') array_pop($stack);
            }
        }
        $tail = '';
        if ($inStr) {
            $tail = $esc ? '\\' : '';
            $tail .= '"';
        }
        for ($j = count($stack) - 1; $j >= 0; $j--) {
            $tail .= $stack[$j] === '{' ? '}' : ']';
        }
        return $s . $tail;
    }

    function repairTruncatedJson($raw)
    {
        if ($raw === '') return false;
        $raw = rtrim($raw);
        $decoded = json_decode($raw, true);
        if ($decoded !== null) return false;

        // 1) try to close dangling quotes/brackets on the whole payload
        $cand = $this->autoCloseJson($raw);
        $d = json_decode($cand, true);
        if (is_array($d)) return $cand;

        // 2) cut an unterminated trailing string fragment, then close brackets
        $stripped = $this->trimTrailingFragment($raw);
        if ($stripped !== $raw) {
            $cand = $this->autoCloseJson($stripped);
            $d = json_decode($cand, true);
            if (is_array($d)) return $cand;
        }

        // 3) drop a leading fragment with missing opening bracket, then close
        $leading = $this->trimLeadingFragment($stripped);
        if ($leading !== $stripped) {
            $cand = $this->autoCloseJson($leading);
            $d = json_decode($cand, true);
            if (is_array($d)) return $cand;
        }

        // 4) fall back to cut-point recovery on complete entries
        $cuts = $this->jsonCutPoints($raw);
        $cuts = array_reverse($cuts);
        $seen = array();
        foreach ($cuts as $cut) {
            if ($cut < 1) continue;
            $key = $cut;
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $prefix = rtrim(substr($raw, 0, $cut), " \t\r\n,");
            if ($prefix === '') continue;
            $candidate = $this->autoCloseJson($prefix);
            $d = json_decode($candidate, true);
            if (is_array($d) || is_object($d)) return $candidate;
        }

        // 5) last resort on the whole payload
        $candidate = $this->autoCloseJson($raw);
        $d = json_decode($candidate, true);
        if (is_array($d) || is_object($d)) return $candidate;
        return false;
    }

    function trimTrailingFragment($raw)
    {
        $len = strlen($raw);
        $inStr = false;
        $esc = false;
        $openQuote = -1;
        for ($i = 0; $i < $len; $i++) {
            $c = $raw[$i];
            if ($inStr) {
                if ($esc) $esc = false;
                elseif ($c === '\\') $esc = true;
                elseif ($c === '"') {
                    $inStr = false;
                    $openQuote = -1;
                }
                continue;
            }
            if ($c === '"') {
                $inStr = true;
                $openQuote = $i;
            }
        }
        if (!$inStr) return $raw;
        return rtrim(substr($raw, 0, $openQuote), " \t\r\n,");
    }

    function trimLeadingFragment($raw)
    {
        $len = strlen($raw);
        $openIdx = -1;
        for ($i = 0; $i < $len; $i++) {
            $c = $raw[$i];
            if ($c === '{' || $c === '[') {
                $openIdx = $i;
                break;
            }
        }
        if ($openIdx <= 0) return $raw;
        return substr($raw, $openIdx);
    }

    function restorePanels()
    {
        $login = $this->getUserLogin();
        if (!$login) {
            return array('error' => 'no_login');
        }
        $raw = $this->loadShardedProperty($login, 'panels');
        if ($raw === null || trim($raw) === '') {
            return array('error' => 'empty');
        }
        $repaired = $this->repairTruncatedJson($raw);
        if ($repaired === false) {
            $this->saveShardedProperty($login, 'panels', '[]');
            return array('restored' => true, 'reset' => true, 'tail' => 0, 'widgets' => 0);
        }
        $this->saveShardedProperty($login, 'panels', $repaired);
        $tail = strlen($raw) - strlen($repaired);
        $decoded = json_decode($repaired, true);
        return array('restored' => true, 'tail' => $tail, 'widgets' => is_array($decoded) ? count($decoded) : 0);
    }

    function wizardBuild($input)
    {
        $devices = SQLSelect("SELECT TITLE, LINKED_OBJECT, TYPE FROM devices WHERE SYSTEM_DEVICE=0 AND ARCHIVED=0 AND LINKED_OBJECT<>'' ORDER BY TYPE, LINKED_OBJECT");
        if (!is_array($devices)) $devices = array();

        $locTitles = array();
        $locations = SQLSelect("SELECT ID, TITLE FROM locations ORDER BY ID");
        if (is_array($locations)) {
            foreach ($locations as $l) {
                if (isset($l['ID']) && $l['ID'] !== null) {
                    $locTitles[(int)$l['ID']] = trim((string)($l['TITLE'] ?? ''));
                }
            }
        }

        $byLoc = array();
        $usedTitles = 0;
        $widgetsTotal = 0;
        $typeStats = array();
        foreach ($devices as $d) {
            $title = trim((string)($d['LINKED_OBJECT'] ?? ''));
            if ($title === '') continue;
            $name = trim((string)($d['TITLE'] ?? ''));
            if ($name === '') $name = $title;
            $type = trim((string)($d['TYPE'] ?? ''));
            $widgets = $this->wizardWidgetsForType($type, $title, $name);
            if (empty($widgets)) continue;
            $locId = 0;
            $obj = SQLSelectOne("SELECT LOCATION_ID FROM objects WHERE TITLE='" . DBSafe($title) . "'");
            if ($obj && isset($obj['LOCATION_ID']) && (int)$obj['LOCATION_ID'] > 0) {
                $locId = (int)$obj['LOCATION_ID'];
            } else {
                $room = gg($title . '.linkedRoom');
                if ($room !== false && $room !== '' && is_numeric($room)) $locId = (int)$room;
            }
            if (!isset($byLoc[$locId])) $byLoc[$locId] = array();
            foreach ($widgets as $w) {
                $byLoc[$locId][] = $w;
                $widgetsTotal++;
                $wt = $w['type'] ?? '';
                $typeStats[$wt] = isset($typeStats[$wt]) ? $typeStats[$wt] + 1 : 1;
            }
            $usedTitles++;
        }
        ksort($byLoc);

        $panels = array();
        $ts = (int)round(microtime(true) * 1000);
        $cols = 6;
        $w = 280;
        $h = 90;
        $gap = 10;
        foreach ($byLoc as $locId => $wlist) {
            $ptitle = isset($locTitles[$locId]) && $locTitles[$locId] !== '' ? $locTitles[$locId] : (LANG_DASHBOARD_PRO_LOCATION . ' ' . $locId);
            $widgets = array();
            $i = 0;
            foreach ($wlist as $wd) {
                $wd['x'] = ($i % $cols) * ($w + $gap);
                $wd['y'] = (int)floor($i / $cols) * ($h + $gap);
                $wd['width'] = $w;
                $widgets[] = $wd;
                $i++;
            }
            $name = 'p_' . $ts;
            $ts++;
            $panels[] = array(
                'name' => $name,
                'title' => $ptitle,
                'panelType' => 'panel',
                'parentGroup' => 'root',
                'widgets' => $widgets,
            );
        }

        return array(
            'success' => true,
            'panels' => $panels,
            'panelsCount' => count($panels),
            'devices' => $usedTitles,
            'widgets' => $widgetsTotal,
            'types' => $typeStats,
        );
    }

    function wizardWidgetId()
    {
        static $ms = null;
        if ($ms === null) $ms = (int)round(microtime(true) * 1000);
        return 'w_' . $ms++ . '_' . mt_rand(0, 999);
    }

    function widgetDefaultHeight($type)
    {
        static $cache = array();
        if (isset($cache[$type])) return $cache[$type];
        $cache[$type] = 170;
        $path = DIR_TEMPLATES . $this->name . '/js/widgets/' . $type . '.js';
        if (is_file($path)) {
            $content = file_get_contents($path);
            foreach (preg_split('/\R/', $content) as $line) {
                if (strpos($line, 'defaults:') === false) continue;
                if (preg_match('/\bheight\s*:\s*(\d+)/', $line, $m)) $cache[$type] = (int)$m[1];
                break;
            }
        }
        return $cache[$type];
    }

    function wizardWidgetsForType($type, $object, $name)
    {
        $title = $object;
        $base = array('icon_type' => 'icon', 'width' => 280, 'height' => $this->widgetDefaultHeight($type));
        static $withUpdated = null;
        if ($withUpdated === null) {
            $withUpdated = array();
            $rows = SQLSelect("SELECT PROPERTY_NAME FROM pvalues WHERE PROPERTY_NAME LIKE '%.updated'");
            if (is_array($rows)) {
                foreach ($rows as $r) {
                    $pn = trim((string)($r['PROPERTY_NAME'] ?? ''));
                    $dot = strrpos($pn, '.');
                    if ($dot !== false) $withUpdated[strtolower(substr($pn, 0, $dot))] = true;
                }
            }
        }
        $info = isset($withUpdated[strtolower($title)]) ? array('object_info' => $title, 'property_info' => 'updated') : array();
        switch ($type) {
            case 'relay':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'relay', 'title' => $name,
                    'icon' => 'fas fa-power-off',
                    'object' => $title, 'property' => 'status',
                    'object_on' => $title . '/turnOn',
                    'object_off' => $title . '/turnOff',
                ), $info));
            case 'dimmer':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'dimmer', 'title' => $name,
                    'icon' => 'fas fa-lightbulb',
                    'object' => $title, 'property' => 'status',
                    'object_level' => $title, 'property_level' => 'level',
                    'object_on' => $title . '/turnOn',
                    'object_off' => $title . '/turnOff',
                    'level_min' => 0, 'level_max' => 100, 'level_step' => 1,
                ), $info));
            case 'rgb':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'rgb', 'title' => $name,
                    'icon' => 'fas fa-palette',
                    'object' => $title, 'property' => 'status',
                    'object_on' => $title . '/turnOn',
                    'object_off' => $title . '/turnOff',
                )));
            case 'motion':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'status', 'title' => $name,
                    'icon' => 'fas fa-running',
                    'object_status' => $title, 'property_status' => 'status',
                    'statuses' => json_encode(array(
                        array('status' => '0', 'title' => LANG_DASHBOARD_PRO_MOTION_NONE, 'icon' => 'fas fa-user', 'color' => '#64748b'),
                        array('status' => '1', 'title' => LANG_DASHBOARD_PRO_MOTION_YES, 'icon' => 'fas fa-running', 'color' => '#22c55e'),
                    )),
                )));
            case 'sensor_temp':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'value', 'title' => $name,
                    'icon' => 'fas fa-thermometer-half',
                    'object' => $title, 'property' => 'value', 'unit' => '°C',
                ), $info));
            case 'sensor_light':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'value', 'title' => $name,
                    'icon' => 'fas fa-sun',
                    'object' => $title, 'property' => 'value', 'unit' => 'lx',
                ), $info));
            case 'sensor_temphum':
                return array(
                    array_merge($base, array(
                        'id' => $this->wizardWidgetId(), 'type' => 'value', 'title' => $name . ' (' . LANG_DASHBOARD_PRO_TEMP_SHORT . ')',
                        'icon' => 'fas fa-thermometer-half',
                        'object' => $title, 'property' => 'value', 'unit' => '°C',
                    ), $info),
                    array_merge($base, array(
                        'id' => $this->wizardWidgetId(), 'type' => 'value', 'title' => $name . ' (' . LANG_DASHBOARD_PRO_HUM_SHORT . ')',
                        'icon' => 'fas fa-tint',
                        'object' => $title, 'property' => 'valueHumidity', 'unit' => '%',
                    ), $info),
                );
            case 'thermostat':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'thermostat', 'title' => $name,
                    'icon' => 'fas fa-temperature-high',
                    'object' => $title, 'property' => 'status',
                    'object_current' => $title, 'property_current' => 'value',
                    'object_target' => $title, 'property_target' => 'currentTargetValue',
                    'min' => 5, 'max' => 35,
                )));
            case 'roborock_vacuum':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'status', 'title' => $name,
                    'icon' => 'fas fa-robot',
                    'object_status' => $title, 'property_status' => 'status',
                )));
            case 'openable':
                return array(array_merge($base, array(
                    'id' => $this->wizardWidgetId(), 'type' => 'status', 'title' => $name,
                    'icon' => 'fas fa-door-open',
                    'object_status' => $title, 'property_status' => 'status',
                    'statuses' => json_encode(array(
                        array('status' => '0', 'title' => LANG_DASHBOARD_PRO_STATE_CLOSED, 'icon' => 'fas fa-door-closed', 'color' => '#64748b'),
                        array('status' => '1', 'title' => LANG_DASHBOARD_PRO_STATE_OPEN, 'icon' => 'fas fa-door-open', 'color' => '#22c55e'),
                    )),
                )));
            case 'button':
            default:
                return array();
        }
    }

    function auditWidgetsReport()
    {
        $panels = $this->loadPanels();

        $defTypes = array();
        $defs = SQLSelect("SELECT TYPE, TITLE, FILE FROM dashboard_widgets");
        if (is_array($defs)) {
            foreach ($defs as $d) {
                $defTypes[trim((string)$d['TYPE'])] = true;
            }
        }

        $objSet = array();
        $objs = SQLSelect("SELECT TITLE FROM objects");
        if (is_array($objs)) {
            foreach ($objs as $o) {
                $objSet[trim((string)$o['TITLE'])] = true;
            }
        }

        $refObjKeys = $this->widgetRefKeys();
        $items = array();
        $messages = array();
        $restorable = false;

        $panelsRaw = $this->loadShardedProperty($this->getUserLogin(), 'panels');
        $panelsDecoded = ($panelsRaw !== null && $panelsRaw !== '') ? json_decode($panelsRaw, true) : null;
        if ($panelsRaw !== null && $panelsRaw !== '' && $panelsDecoded === null) {
            $repaired = $this->repairTruncatedJson($panelsRaw);
            if ($repaired !== false) {
                $messages[] = array('message' => 'store_truncated', 'store' => 'panels', 'tail' => strlen($panelsRaw) - strlen($repaired));
                $panelsDecoded = json_decode($repaired, true);
                if (is_array($panelsDecoded)) {
                    $panels = $panelsDecoded;
                    $restorable = true;
                }
            } else {
                $messages[] = array('message' => 'store_corrupt', 'store' => 'panels');
                $restorable = true;
            }
        }

        foreach (array('settings', 'widgets') as $storeName) {
            $storeData = $this->loadShardedProperty($this->getUserLogin(), $storeName);
            if ($storeData === null || trim($storeData) === '') continue;
            $decoded = json_decode($storeData, true);
            if ($decoded === null) {
                $messages[] = array('message' => 'store_corrupt', 'store' => $storeName);
            }
        }

        if (is_array($panels)) {
            foreach ($panels as $panel) {
                if (!is_array($panel)) {
                    $items[] = $this->auditIssue('', '', '', '', true, array(array('reason' => 'broken_panel')));
                    continue;
                }
                $pname = trim((string)($panel['name'] ?? ($panel['title'] ?? '')));
                if ($pname === '') $pname = '';
                if (empty($panel['name'])) {
                    $items[] = $this->auditIssue($pname, '', '', '', true, array(array('reason' => 'panel_no_name')));
                }
                $widgets = $panel['widgets'] ?? null;
                if ($widgets !== null && !is_array($widgets)) {
                    $items[] = $this->auditIssue($pname, '', '', '', true, array(array('reason' => 'panel_widgets_bad')));
                    continue;
                }
                if (!is_array($widgets)) continue;
                $seen = array();
                $this->auditWalkWidgets($widgets, $pname, $defTypes, $objSet, $refObjKeys, $seen, $items, array());
            }
        }

        $orphan = array();
        if (is_array($defs)) {
            $defaultTypes = array();
            foreach ($this->widgetDefaults() as $wd) {
                $defaultTypes[trim((string)$wd[0])] = true;
            }
            foreach ($defs as $d) {
                $type = trim((string)$d['TYPE']);
                if ($type === '') continue;
                if (isset($defaultTypes[$type])) continue;
                if (!$this->countWidgetUsage($type)) {
                    $orphan[] = array('type' => $type, 'title' => (string)$d['TITLE'], 'file' => (string)$d['FILE']);
                }
            }
        }

        return array('items' => $items, 'orphanDefs' => $orphan, 'messages' => $messages, 'restorable' => $restorable);
    }

    function auditWalkWidgets($widgets, $pname, $defTypes, $objSet, $refObjKeys, &$seen, &$items, $pathPrefix)
    {
        foreach ($widgets as $i => $w) {
            $path = $pathPrefix;
            $path[] = (int)$i;
            if (!is_array($w)) {
                $items[] = $this->auditIssue($pname, '', '', '', false, array(array('reason' => 'broken_entry')), $path);
                continue;
            }
            $id = isset($w['id']) ? trim((string)$w['id']) : '';
            $type = isset($w['type']) ? trim((string)$w['type']) : '';
            $reasons = array();
            $soft = false;

            if ($id === '') {
                $reasons[] = array('reason' => 'empty_id');
            } elseif (isset($seen[$id])) {
                $reasons[] = array('reason' => 'dup_id', 'detail' => $id);
            }
            if ($id !== '') $seen[$id] = true;

            if ($type === '') {
                $reasons[] = array('reason' => 'missing_type');
            } elseif (!isset($defTypes[$type])) {
                $reasons[] = array('reason' => 'unknown_type', 'detail' => $type);
            }

            if (trim((string)($w['title'] ?? '')) === '') {
                $reasons[] = array('reason' => 'missing_title');
            }

            foreach (array('x', 'y', 'width', 'height') as $k) {
                $v = $w[$k] ?? '';
                if ($v === '' || $v === null) {
                    $reasons[] = array('reason' => 'missing_fields', 'detail' => $k);
                    continue;
                }
                if (!is_numeric($v)) {
                    $reasons[] = array('reason' => 'non_numeric', 'detail' => $k . '=' . $v);
                }
            }
            $x = (isset($w['x']) && is_numeric($w['x'])) ? (float)$w['x'] : null;
            $y = (isset($w['y']) && is_numeric($w['y'])) ? (float)$w['y'] : null;
            $wd = (isset($w['width']) && is_numeric($w['width'])) ? (float)$w['width'] : null;
            $ht = (isset($w['height']) && is_numeric($w['height'])) ? (float)$w['height'] : null;
            if ($wd !== null && $wd <= 0) $reasons[] = array('reason' => 'bad_size', 'detail' => 'width=' . $wd);
            if ($ht !== null && $ht <= 0) $reasons[] = array('reason' => 'bad_size', 'detail' => 'height=' . $ht);
            if ($x !== null && $y !== null) {
                if ($x < 0 || $y < 0) $reasons[] = array('reason' => 'bad_pos');
                if ($x > 10000 || $y > 10000) $reasons[] = array('reason' => 'offscreen');
            }

            foreach ($refObjKeys as $rk) {
                if (!array_key_exists($rk, $w)) continue;
                $val = trim((string)$w[$rk]);
                if ($val === '') continue;
                $parts = explode('/', $val);
                $objName = trim($parts[0]);
                if (!isset($objSet[$objName])) {
                    $reasons[] = array('reason' => 'object_missing', 'detail' => $val);
                }
            }

            if (count($reasons)) {
                $items[] = $this->auditIssue($pname, $id, $type, isset($w['title']) ? $w['title'] : '', $soft, $reasons, $path);
            }

            if (!empty($w['children']) && is_array($w['children'])) {
                $childPrefix = $path;
                $childPrefix[] = 'children';
                $this->auditWalkWidgets($w['children'], $pname, $defTypes, $objSet, $refObjKeys, $seen, $items, $childPrefix);
            }
        }
    }

    function visitedPanelPaths($paths)
    {
        $set = array();
        foreach ($paths as $p) {
            if (is_array($p) && count($p)) {
                $key = implode('/', $p);
                $set[$key] = true;
            }
        }
        return $set;
    }

    function filterPaths(&$widgets, $base, $pathSet, &$removed)
    {
        if (!is_array($widgets)) return $widgets;
        $out = array();
        foreach ($widgets as $i => $w) {
            $cur = $base;
            $cur[] = $i;
            $key = implode('/', $cur);
            if (isset($pathSet[$key])) {
                $removed++;
                continue;
            }
            if (is_array($w) && !empty($w['children']) && is_array($w['children'])) {
                $cb = $cur;
                $cb[] = 'children';
                $w['children'] = $this->filterPaths($w['children'], $cb, $pathSet, $removed);
            }
            $out[] = $w;
        }
        return $out;
    }

    function countWidgetIdRec($widgets, $id)
    {
        if (!is_array($widgets)) return 0;
        $count = 0;
        foreach ($widgets as $w) {
            if (!is_array($w)) continue;
            if (isset($w['id']) && (string)$w['id'] === $id) $count++;
            if (!empty($w['children']) && is_array($w['children'])) {
                $count += $this->countWidgetIdRec($w['children'], $id);
            }
        }
        return $count;
    }

    function removeWidgetByIdRec(&$widgets, $id)
    {
        if (!is_array($widgets)) return 0;
        foreach ($widgets as $i => $w) {
            if (is_array($w) && isset($w['id']) && (string)$w['id'] === $id) {
                array_splice($widgets, $i, 1);
                return 1;
            }
        }
        foreach ($widgets as $i => $w) {
            if (is_array($w) && !empty($w['children']) && is_array($w['children'])) {
                if ($this->removeWidgetByIdRec($w['children'], $id)) {
                    $widgets[$i]['children'] = $w['children'];
                    return 1;
                }
            }
        }
        return 0;
    }

    function cleanupWidgetsData($input)
    {
        $ids = isset($input['ids']) && is_array($input['ids']) ? $input['ids'] : array();
        $types = isset($input['types']) && is_array($input['types']) ? $input['types'] : array();
        $removed = 0;

        if (count($ids)) {
            $panels = $this->loadPanels();
            if (is_array($panels)) {
                foreach ($panels as $pi => $panel) {
                    if (!is_array($panel)) continue;
                    $pname = trim((string)($panel['name'] ?? ''));
                    if ($pname === '' || empty($panel['widgets']) || !is_array($panel['widgets'])) continue;
                    $paths = array();
                    $idsOnly = array();
                    foreach ($ids as $r) {
                        if (!is_array($r)) continue;
                        if (isset($r['path']) && is_array($r['path']) && count($r['path'])) {
                            if (trim((string)($r['panel'] ?? '')) === $pname) $paths[] = $r['path'];
                        } elseif (isset($r['id']) && trim((string)$r['id']) !== '') {
                            if (trim((string)($r['panel'] ?? '')) === $pname) $idsOnly[] = trim((string)$r['id']);
                        }
                    }
                    if (!count($paths) && !count($idsOnly)) continue;
                    if (count($paths)) {
                        $pathSet = $this->visitedPanelPaths($paths);
                        $panel['widgets'] = $this->filterPaths($panel['widgets'], array(), $pathSet, $removed);
                    }
                    foreach ($idsOnly as $wid) {
                        if ($this->countWidgetIdRec($panel['widgets'], $wid) === 1) {
                            $removed += $this->removeWidgetByIdRec($panel['widgets'], $wid);
                        }
                    }
                    $panels[$pi] = $panel;
                }
                $this->savePanels($panels);
            }
        }

        $typesRemoved = 0;
        $defaultTypes = array();
        foreach ($this->widgetDefaults() as $wd) {
            $defaultTypes[trim((string)$wd[0])] = true;
        }
        foreach ($types as $type) {
            $type = trim((string)$type);
            if ($type === '') continue;
            if (isset($defaultTypes[$type])) continue;
            if ($this->countWidgetUsage($type)) continue;
            SQLExec("DELETE FROM dashboard_widgets WHERE TYPE LIKE '" . DBSafe($type) . "'");
            $typesRemoved++;
        }

        return array('removed' => $removed, 'typesRemoved' => $typesRemoved);
    }

    function loadDashboardSettings()
    {
        $login = $this->getUserLogin();
        /* Общего набора настроек нет: без логина отдаём только базовые
           значения для внутренней работы, в ThisComputer.* не лезем. */
        if (!$login) {
            return $this->defaultSettings();
        }
        $this->ensureClassAndObject($login);
        $data = $this->loadShardedProperty($login, 'settings');
        if ($data !== null) {
            $decoded = json_decode($data, true);
            if (is_array($decoded)) return $decoded;
        }
        return $this->defaultSettings();
    }

    function saveDashboardSettings($settings)
    {
        $login = $this->getUserLogin();
        /* Настройки тоже принадлежат конкретному пользователю: без логина
           сохранять их некуда и незачем, поэтому запись отклоняется. */
        if (!$login) {
            return false;
        }
        $this->ensureClassAndObject($login);
        $this->saveShardedProperty($login, 'settings', json_encode($settings));
        return true;
    }

    function defaultSettings()
    {
        return array(
            'theme' => 'light',
            'language' => 'ru',
            'notifAvatar' => ''
        );
    }

    /* --- Главная страница сайта открывает дашборд ---------------------------

       Правило пишется в .htaccess в корне сайта. Модуль не правит файл целиком,
       а держит свой блок между метками BEGIN/END и трогает только его, так что
       чужое правило рядом (а их там несколько: pda, api, nf) остаётся целым.
       Состояние читается из самого файла: переключатель в настройках показывает
       то, что реально записано, даже если .htaccess правили мимо модуля.

       Отдельно хранится намерение (включено/выключено) в конфигурации модуля:
       обновление Majordomo распаковывает в корень сайта свой .htaccess и стирает
       наш блок. При открытии настроек блок возвращается, если переключатель был
       включён, - иначе обновление выглядело бы как сброс настройки.

       Адрес дашборда собирается из ROOTHTML, чтобы сработало и при установке
       сайта не в корень домена. 302, а не 301: браузеры держат 301 в кэше годами,
       и выключенный переключатель иначе не сразу даст себя знать. */

    /* Настройки для интерфейса: личные плюс фактическое состояние .htaccess,
       чтобы переключатель сразу показывал то, что записано, а не что записано
       в личных настройках (лишние ключи оттуда вычищаются при сохранении). */
    function settingsForUi()
    {
        $out = $this->loadDashboardSettings();
        /* Перед показом возвращаем блок, если его стёрло обновление системы:
           намерение включённого переключателя хранится отдельно от .htaccess. */
        $mainPage = $this->syncMainPageRedirect();
        $out['mainPageRedirect'] = $mainPage['enabled'] ? 1 : 0;
        /* Список установленных модулей озвучки отдаём в интерфейс, чтобы поле
           выбора показывало только их. Поле серое, когда модуль один: выбирать
           не из чего, а второй вариант появится, как только его поставят. */
        $list = array();
        foreach ($this->ttsEngines() as $key => $src) {
            $list[] = array('value' => $key, 'label' => ($key === 'sanotts') ? 'sanoTTS' : 'Piper TTS');
        }
        $out['ttsModules'] = $list;
        $out['ttsEngine'] = $this->ttsEngineChoice($out);
        /* Центр уведомлений: порог показа и раскраска уровней. Список уровней
           всегда отдаём непустым - иначе окно настроек открывалось бы без единой
           строки, и добавить уровень было бы не от чего. */
        $out['notifyLevel'] = isset($out['notifyLevel']) ? max(0, (int)$out['notifyLevel']) : 0;
        $out['levels'] = $this->normalizeNotifLevels(isset($out['levels']) ? $out['levels'] : null);
        /* Адрес websocket отдаёт сам сервер: панель может быть открыта через
           проброс портов, и тогда "хост панели + 8001" указывает на чужой
           сервер. Здесь же стоит настоящий адрес этого сервера, поэтому
           фронтенд не угадывает порт, а спрашивает его. */
        $out['wsPort'] = $this->ttsWsPort();
        /* Выключатель "адрес сервера" в настройках панели связан со свойством
           ThisComputer.websockets_server: заполнено - включено, пусто -
           выключено. Отдельного флага нет намеренно - то же свойство читает
           ядро и сама страница дашборда, и разойтись им негде. Когда оно
           пустое, wsHost не отдаём: фронтенд остаётся на прежнем поведении
           "хост панели + порт". */
        $out['wsUseServer'] = $this->websocketServerAddress() !== '' ? 1 : 0;
        $ws_host = gg('ThisComputer.websockets_server');
        if ($ws_host) {
            $out['wsHost'] = $ws_host;
        } else {
            unset($out['wsHost']);
        }
        return $out;
    }

    /* Адрес сервера для подключения к websocket. Пусто - выключатель выключен,
       и панель ходит по адресу открытой страницы. */
    function websocketServerAddress()
    {
        $ip = gg('ThisComputer.websockets_server');
        return $ip ? (string)$ip : '';
    }

    /* Запись выключателя: включён - в свойство кладём реальный локальный IP
       этого сервера, выключен - очищаем. Значение не приходит со страницы и
       потому не может быть подделано. */
    function applyWebsocketServerAddress($enabled)
    {
        if ($enabled) {
            $ip = $this->serverLocalIp();
            if ($ip) {
                sg('ThisComputer.websockets_server', $ip);
                return;
            }
            /* IP определить не удалось: свойство не трогаем, иначе выключили бы
               то, что включено, из-за разовой осечки сети. */
            return;
        }
        sg('ThisComputer.websockets_server', '');
    }

    /* Реальный локальный адрес сервера: спрашиваем у ядра, а если функция
       недоступна (ядро старой версии), определяем сами тем же способом -
       через UDP-сокет к внешнему адресу, он не шлёт пакетов, но даёт имя
       исходящего интерфейса. */
    function serverLocalIp()
    {
        if (function_exists('getLocalIp')) {
            $ip = @getLocalIp();
            if ($ip) return $ip;
        }
        if (!empty($_SERVER['SERVER_ADDR']) && $_SERVER['SERVER_ADDR'] !== '127.0.0.1') {
            return $_SERVER['SERVER_ADDR'];
        }
        if (function_exists('socket_create')) {
            $s = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
            if ($s) {
                if (@socket_connect($s, '8.8.8.8', 53)) {
                    $ip = '';
                    $port = 0;
                    @socket_getsockname($s, $ip, $port);
                    @socket_close($s);
                    if ($ip) return $ip;
                } else {
                    @socket_close($s);
                }
            }
        }
        return '';
    }

    /* --- Уровни уведомлений -------------------------------------------------

       Как в mboard: у каждого уровня свой цвет и иконка, а "уровень оповещения"
       задаёт порог - строки ниже него в центр уведомлений не попадают. Набор по
       умолчанию повторяет цвета светофора: чем важнее, тем "горячее". */

    function defaultNotifLevels()
    {
        return array(
            array('level' => 0, 'color' => '#607d8b', 'icon' => 'fas fa-bell'),
            array('level' => 1, 'color' => '#4caf50', 'icon' => 'fas fa-bell'),
            array('level' => 2, 'color' => '#ff9800', 'icon' => 'fas fa-bell'),
            array('level' => 3, 'color' => '#f44336', 'icon' => 'fas fa-bell'),
        );
    }

    function normalizeNotifLevels($levels)
    {
        if (!is_array($levels)) return $this->defaultNotifLevels();
        $out = array();
        foreach ($levels as $l) {
            if (!is_array($l)) continue;
            $lvl = isset($l['level']) ? (int)$l['level'] : 0;
            if ($lvl < 0) $lvl = 0;
            $color = isset($l['color']) ? trim((string)$l['color']) : '';
            if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) $color = '#607d8b';
            $icon = isset($l['icon']) ? trim((string)$l['icon']) : '';
            $icon = trim(preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $icon));
            if ($icon === '') $icon = 'fas fa-bell';
            $out[] = array('level' => $lvl, 'color' => $color, 'icon' => $icon);
        }
        if (empty($out)) return $this->defaultNotifLevels();
        return $out;
    }

    /* Цвет и иконка для строки: берём самый "старший" уровень, не превышающий
       уровень строки. Если список уровней пуст, остаётся цвет по типу. */
    function notifLevelStyle($level, $levels, $type = 'info')
    {
        $best = null;
        foreach ($levels as $l) {
            if ((int)$l['level'] <= $level && ($best === null || (int)$l['level'] > (int)$best['level'])) {
                $best = $l;
            }
        }
        if ($best) return array('color' => $best['color'], 'icon' => $best['icon']);
        $map = array('danger' => '#f44336', 'error' => '#f44336', 'warning' => '#ff9800', 'success' => '#4caf50', 'info' => '#2196f3');
        return array('color' => isset($map[$type]) ? $map[$type] : '#2196f3', 'icon' => 'fas fa-bell');
    }

    /* --- Модули озвучки в браузере ------------------------------------------

       Плеер фраз даёт либо Piper, либо sanoTTS. Наличие модуля определяем по
       тем же двум файлам, по которым его подключает ядро: prepend.php в
       modules/<мод> и js в templates/<мод>/js. Piper идёт первым, поэтому он и
       выбор по умолчанию. */

    function ttsEngines()
    {
        $engines = array();
        $piperPrepend = DIR_MODULES . 'piper_tts/prepend.php';
        $piperJs = DIR_TEMPLATES . 'piper_tts/js/piper_tts.js';
        if (is_file($piperPrepend) && is_file($piperJs)) {
            $engines['piper_tts'] = '/templates/piper_tts/js/piper_tts.js?' . filemtime($piperJs);
        }
        $sanoPrepend = DIR_MODULES . 'sanotts/prepend.php';
        $sanoJs = DIR_TEMPLATES . 'sanotts/js/sanotts.js';
        if (is_file($sanoPrepend) && is_file($sanoJs)) {
            $engines['sanotts'] = '/templates/sanotts/js/sanotts.js?' . filemtime($sanoJs);
        }
        return $engines;
    }

    function ttsEngineChoice($settings = null)
    {
        $engines = $this->ttsEngines();
        if (!$engines) return '';
        if ($settings === null) $settings = $this->loadDashboardSettings();
        $choice = isset($settings['ttsEngine']) ? (string)$settings['ttsEngine'] : '';
        if ($choice !== '' && isset($engines[$choice])) return $choice;
        return isset($engines['piper_tts']) ? 'piper_tts' : 'sanotts';
    }

    function ttsWsPort()
    {
        return (defined('WEBSOCKETS_PORT') && (int)WEBSOCKETS_PORT > 0) ? (int)WEBSOCKETS_PORT : 8001;
    }

    function voiceTerminal()
    {
        global $session;
        if (is_object($session) && isset($session->data['TERMINAL'])) {
            return (string)$session->data['TERMINAL'];
        }
        if (isset($_SESSION['DATA']) && is_string($_SESSION['DATA'])) {
            $d = @unserialize($_SESSION['DATA'], array('allowed_classes' => false));
            if (is_array($d) && isset($d['TERMINAL'])) return (string)$d['TERMINAL'];
        }
        return '';
    }

    function mainPageHtaccessFile()
    {
        return dirname(__DIR__, 2) . '/.htaccess';
    }

    function mainPageRedirectUrl()
    {
        $base = defined('ROOTHTML') ? ROOTHTML : '/';
        return rtrim($base, '/') . '/templates/dashboard_pro/';
    }

    function mainPageRedirectBlock()
    {
        $lines = array(
            '# BEGIN dashboard_pro main page',
            '<IfModule mod_rewrite.c>',
            'RewriteEngine on',
            'RewriteRule ^$ ' . $this->mainPageRedirectUrl() . ' [R=302,L]',
            '</IfModule>',
            '# END dashboard_pro main page'
        );
        return implode("\n", $lines) . "\n";
    }

    function mainPageBlockIn($text)
    {
        return strpos($text, '# BEGIN dashboard_pro main page') !== false
            && strpos($text, '# END dashboard_pro main page') !== false;
    }

    /* Вырезается только блок модуля, остальные строки и порядок сохраняются. */
    function mainPageStripBlock($text)
    {
        $eol = strpos($text, "\r\n") !== false ? "\r\n" : "\n";
        $lines = preg_split("/\r\n|\n|\r/", $text);
        $out = array();
        $inside = false;
        foreach ($lines as $line) {
            if (!$inside && strpos($line, '# BEGIN dashboard_pro main page') !== false) {
                $inside = true;
                continue;
            }
            if ($inside) {
                if (strpos($line, '# END dashboard_pro main page') !== false) $inside = false;
                continue;
            }
            $out[] = $line;
        }
        while (count($out) && trim(end($out)) === '') array_pop($out);
        return implode($eol, $out) . $eol;
    }

    function mainPageRedirectState()
    {
        $file = $this->mainPageHtaccessFile();
        $text = is_file($file) ? (string)file_get_contents($file) : '';
        return array(
            'file' => $file,
            'enabled' => $this->mainPageBlockIn($text),
            'exists' => is_file($file)
        );
    }

    /* Намерение переключателя: переживает обновление Majordomo, когда оно
       заново распаковывает корневой .htaccess из своего архива. Хранится в
       конфигурации модуля (project_modules.DATA), а не в личных настройках:
       главная страница у сайта одна. null - намерения ещё нет (старая
       установка, где правило включали до появления этого ключа). */
    function mainPageIntent()
    {
        $this->getConfig();
        if (!array_key_exists('MAIN_PAGE_REDIRECT', $this->config)) return null;
        return (bool)$this->config['MAIN_PAGE_REDIRECT'];
    }

    function saveMainPageIntent($enabled)
    {
        $this->getConfig();
        $this->config['MAIN_PAGE_REDIRECT'] = $enabled ? 1 : 0;
        $this->saveConfig();
    }

    /* Приведение .htaccess к сохранённому намерению. Правило уже стоит -
       просто запоминаем включённое состояние (в том числе для установок,
       где намерения ещё не было). Правило пропало, а намерение "включено" -
       возвращаем его. Намерение "выключено" ничего не восстанавливает. */
    function syncMainPageRedirect()
    {
        $state = $this->mainPageRedirectState();
        $intent = $this->mainPageIntent();
        if ($state['enabled']) {
            if ($intent !== true) $this->saveMainPageIntent(true);
            return array('enabled' => true, 'restored' => false);
        }
        if ($intent === true) {
            $res = $this->applyMainPageRedirect(true);
            if (!empty($res['changed'])) {
                $this->dLog('main page rule restored in .htaccess');
            }
            return array('enabled' => !empty($res['ok']), 'restored' => !empty($res['changed']));
        }
        return array('enabled' => false, 'restored' => false);
    }

    function applyMainPageRedirect($enable)
    {
        $enable = (bool)$enable;
        $file = $this->mainPageHtaccessFile();
        $out = array(
            'file' => $file,
            'enabled' => $enable,
            'ok' => false,
            'changed' => false,
            'error' => ''
        );
        if (is_file($file)) {
            if (!is_writable($file)) {
                $out['error'] = LANG_DASHBOARD_PRO_HTACCESS_DENIED . ': ' . $file;
                return $out;
            }
            $text = (string)file_get_contents($file);
        } elseif (!$enable) {
            /* Выключать нечего: файла нет, значит и правила в нём нет. Создавать
               пустой .htaccess ради этого не надо - ничего бы не изменилось. */
            $out['ok'] = true;
            return $out;
        } elseif (!is_dir(dirname($file)) || !is_writable(dirname($file))) {
            $out['error'] = LANG_DASHBOARD_PRO_HTACCESS_DENIED . ': ' . $file;
            return $out;
        } else {
            $text = '';
        }
        $stripped = $this->mainPageStripBlock($text);
        $base = trim($stripped) === '' ? '' : rtrim($stripped, "\r\n") . "\n\n";
        $wanted = $enable ? $base . $this->mainPageRedirectBlock() : $stripped;
        if ($wanted === $text) {
            $out['ok'] = true;
            return $out;
        }
        /* Копия прежнего содержимого - на случай, если файл дописывали руками.
           Свою метку модуль снимает сам, но лишняя страховка не мешает. */
        if (is_file($file)) @copy($file, sys_get_temp_dir() . '/dashboard_pro_htaccess_' . date('Ymd_His') . '.bak');
        if (@file_put_contents($file, $wanted, LOCK_EX) === false) {
            $out['error'] = LANG_DASHBOARD_PRO_HTACCESS_DENIED . ': ' . $file;
            return $out;
        }
        clearstatcache(true, $file);
        $check = (string)file_get_contents($file);
        $out['ok'] = $this->mainPageBlockIn($check) === $enable;
        $out['changed'] = true;
        if (!$out['ok']) {
            $out['error'] = LANG_DASHBOARD_PRO_HTACCESS_FAILED;
        }
        return $out;
    }

    function widgetDefaults()
    {
        return array(
            array('relay', 'fas fa-power-off', 'Relay', 'On/off control'),
            array('dimmer', 'fas fa-lightbulb', 'Dimmer', 'Brightness control'),
            array('value', 'fas fa-hashtag', 'Value', 'Display numeric value'),
            array('text', 'fas fa-font', 'Text', 'Display text'),
            array('slider', 'fas fa-sliders-h', 'Slider', 'Slider for control'),
            array('select', 'fas fa-list', 'Select', 'Select from options'),
            array('button', 'fas fa-play', 'Button', 'Execute method'),
            array('clock', 'fas fa-clock', 'Clock', 'Digital clock'),
            array('iframe', 'fas fa-window-maximize', 'iFrame', 'Embedded page'),
            array('image', 'fas fa-image', 'Image', 'Display image'),
            array('panellink', 'fas fa-link', 'Panel link', 'Go to another panel'),
            array('rgb', 'fas fa-palette', 'RGB', 'Color control'),
            array('progressbar', 'fas fa-chart-bar', 'Progress bar', 'Progress bar'),
            array('gauge', 'fas fa-gauge-high', 'Gauge', 'Circular gauge'),
            array('test', 'fas fa-flask', 'Test', 'Test widget'),
            array('unknown', 'fas fa-question-circle', 'Unknown', 'Unknown widget type'),
            array('sendtext', 'fas fa-paper-plane', 'Send text', 'Send text to URL'),
            array('analogclock', 'fas fa-clock', 'Analog clock', 'Analog clock'),
            array('status', 'fas fa-info-circle', 'Status', 'Object status display'),
            array('datepicker', 'fas fa-calendar-alt', 'Date picker', 'Date picker'),
            array('timepicker', 'fas fa-clock', 'Time picker', 'Time picker'),
            array('roundslider', 'fas fa-circle', 'Round slider', 'Round slider'),
            array('graph', 'fas fa-chart-line', 'Graph', 'Value graph'),
            array('weather', 'fas fa-cloud-sun', 'Weather', 'Weather forecast'),
            array('table', 'fas fa-table', 'Table', 'Data table'),
            array('timeline', 'fas fa-stream', 'Timeline', 'Event timeline'),
            array('group', 'fas fa-layer-group', 'Group', 'Widget group'),
            array('map', 'fas fa-map-marker-alt', 'Map', 'Map with marker'),
            array('calendar', 'fas fa-calendar-alt', 'Calendar', 'Calendar'),
            array('colorslider', 'fas fa-palette', 'Color slider', 'Color with hue slider'),
            array('empty', 'fas fa-square', 'Empty', 'Empty separator'),
            array('keypad', 'fas fa-th', 'Keypad', 'Numeric keypad'),
            array('roominfo', 'fas fa-home', 'Room info', 'Room indicators'),
            array('slideshow', 'fas fa-images', 'Slideshow', 'Image slideshow'),
            array('sliderbuttons', 'fas fa-plus-minus', 'Slider with buttons', 'Slider with +/- buttons'),
            array('gradient-slider', 'fas fa-fill-drip', 'Gradient slider', 'Slider with gradient scale'),
            array('thermostat', 'fas fa-thermometer-half', 'Thermostat', 'Temperature control'),
            array('trend', 'fas fa-chart-line', 'Trend', 'Value trend'),
            array('tvremote', 'fas fa-tv', 'TV remote', 'TV remote control'),
            array('musicremote', 'fas fa-music', 'Music remote', 'Music center remote control'),
            array('acremote', 'fas fa-snowflake', 'AC remote', 'Air conditioner remote control'),
            array('chat', 'fas fa-comments', 'Chat', 'Chat widget (SAY history)'),
            array('video', 'fas fa-video', 'Video', 'Video player (MP4, WebM, OGG, HLS)'),
            array('stream', 'fas fa-satellite-dish', 'Stream', 'Streaming video (go2rtc, ONVIF, RTSP)'),
            array('alarmclock', 'fas fa-bell', 'Alarm clock', 'Alarm clock: time, days, sound, script, PHP code'),
            array('musicplayer', 'fas fa-music', 'Music player', 'Music player: playlist, spectrum analyzer, color output by frequency bands'),
            array('curtain', 'fas fa-warehouse', 'Gates / Blinds / Curtains', 'Open/close by percentage'),
            array('vacuum', 'fas fa-robot', 'Robot vacuum', 'Robot vacuum status and control'),
            array('kettle', 'fas fa-mug-hot', 'Electric kettle', 'Electric kettle temperature, modes and power'),
            array('electricmeter', 'fas fa-bolt', 'Electricity meter', 'Meter'),
            array('boiler', 'fas fa-fire', 'Boiler', 'Heating boiler control'),
            array('sensor', 'fas fa-microchip', 'Sensor', 'Sensor readings: motion, light, gas, battery and more'),
        );
    }

    function ensureWidgetsTable()
    {
        $tables = SQLSelect("SHOW TABLES LIKE 'dashboard_widgets'");
        if (count($tables) == 0) {
            SQLExec("CREATE TABLE dashboard_widgets (
                ID int(10) unsigned NOT NULL auto_increment,
                TYPE varchar(100) NOT NULL DEFAULT '',
                ICON varchar(100) NOT NULL DEFAULT '',
                TITLE varchar(255) NOT NULL DEFAULT '',
                DESCRIPTION varchar(255) NOT NULL DEFAULT '',
                PRIORITY int(10) NOT NULL DEFAULT '0',
                FILE varchar(255) NOT NULL DEFAULT '',
                ENABLED int(10) NOT NULL DEFAULT '1',
                PRIMARY KEY (ID)
            )");
        }
        $fields = SQLGetFields('dashboard_widgets');
        $hasFile = false;
        $hasEnabled = false;
        if (is_array($fields)) {
            foreach ($fields as $f) {
                if ($f['Field'] == 'FILE') $hasFile = true;
                if ($f['Field'] == 'ENABLED') $hasEnabled = true;
            }
        }
        if (!$hasFile) {
            SQLExec("ALTER TABLE dashboard_widgets ADD FILE varchar(255) NOT NULL DEFAULT ''");
        }
        if (!$hasEnabled) {
            SQLExec("ALTER TABLE dashboard_widgets ADD ENABLED int(10) NOT NULL DEFAULT '1'");
        }
        $cnt = SQLSelectOne("SELECT COUNT(*) as CNT FROM dashboard_widgets");
        if (!$cnt || $cnt['CNT'] == 0) {
            $priority = 0;
            foreach ($this->widgetDefaults() as $w) {
                $rec = array(
                    'TYPE' => $w[0],
                    'ICON' => $w[1],
                    'TITLE' => $w[2],
                    'DESCRIPTION' => $w[3],
                    'PRIORITY' => $priority++,
                    'FILE' => 'js/widgets/' . $w[0] . '.js'
                );
                SQLInsert('dashboard_widgets', $rec);
            }
        } else {
            $priority = (int)SQLSelectOne("SELECT MAX(PRIORITY) as MX FROM dashboard_widgets")['MX'] + 1;
            foreach ($this->widgetDefaults() as $w) {
                $exists = SQLSelectOne("SELECT ID FROM dashboard_widgets WHERE TYPE LIKE '" . DBSafe($w[0]) . "'");
                if (!$exists) {
                    $rec = array(
                        'TYPE' => $w[0],
                        'ICON' => $w[1],
                        'TITLE' => $w[2],
                        'DESCRIPTION' => $w[3],
                        'PRIORITY' => $priority++,
                        'FILE' => 'js/widgets/' . $w[0] . '.js'
                    );
                    SQLInsert('dashboard_widgets', $rec);
                }
            }
            SQLExec("UPDATE dashboard_widgets SET FILE = CONCAT('js/widgets/', TYPE, '.js') WHERE FILE = '' OR FILE IS NULL");
        }
    }

    function install($data = '')
    {
        parent::install();
    }

    function bodyInput()
    {
        if (is_array($GLOBALS['input'] ?? null)) return $GLOBALS['input'];
        $raw = file_get_contents('php://input');
        return $raw ? json_decode($raw, true) : array();
    }

    function isSafeClassTitle($title)
    {
        $title = (string)$title;
        return $title !== '' && strlen($title) <= 64 && preg_match('/^[\p{L}\p{N}_\-. ]{1,64}$/u', $title) === 1;
    }

    function isSafeObjectTitle($title)
    {
        $title = (string)$title;
        return $title !== '' && preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $title) === 1;
    }

    /* Панель открыта долго и может простаивать: системный чистильщик сессий
       (phpsessionclean раз в полчаса) удаляет файлы старше 24 минут простоя, и
       вместе с файлом пропадает логин панели - пользователь внезапно остаётся
       без своих панелей. Продлеваем жизнь сессии сами: пока к панели есть
       авторизованное обращение, переписываем метку времени в сессии, а вместе с
       ней обновляется и время правки файла, по которому чистильщик считает
       сессию свежей. Это надёжнее правки php.ini: настройка живёт рядом с
       панелью и не зависит от версии PHP на сервере. */
    function touchPanelSession()
    {
        global $session;
        if (!$session) return;
        $session->data['DP_PRO_TOUCH'] = time();
        $session->save();
    }

    function ensureRememberTable()
    {
        static $rememberTableReady = false;
        if ($rememberTableReady) return;
        SQLExec("CREATE TABLE IF NOT EXISTS `dashboard_pro_remember` (
            `ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `TOKEN` varchar(64) NOT NULL DEFAULT '',
            `USERNAME` varchar(50) NOT NULL DEFAULT '',
            `CREATED` int(10) unsigned NOT NULL DEFAULT '0',
            PRIMARY KEY (`ID`),
            UNIQUE KEY `TOKEN` (`TOKEN`)
        ) DEFAULT CHARSET=utf8mb4");
        $rememberTableReady = true;
    }

    function issueRememberToken($username)
    {
        $this->ensureRememberTable();
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        SQLExec("DELETE FROM dashboard_pro_remember WHERE USERNAME LIKE '" . DBSafe($username) . "'");
        SQLExec("INSERT INTO dashboard_pro_remember (TOKEN, USERNAME, CREATED) VALUES ('" . $hash . "', '" . DBSafe($username) . "', " . time() . ")");
        setcookie('dp_remember', $token, array(
            'expires'  => time() + 2592000,
            'path'     => '/',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Lax'
        ));
    }

    function clearRememberToken()
    {
        if (empty($_COOKIE['dp_remember'])) return;
        $this->ensureRememberTable();
        $hash = hash('sha256', $_COOKIE['dp_remember']);
        SQLExec("DELETE FROM dashboard_pro_remember WHERE TOKEN LIKE '" . $hash . "'");
        setcookie('dp_remember', '', array(
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Lax'
        ));
    }

    function restoreRememberedUser()
    {
        if (empty($_COOKIE['dp_remember'])) return false;
        $this->ensureRememberTable();
        $hash = hash('sha256', $_COOKIE['dp_remember']);
        $row = SQLSelectOne("SELECT * FROM dashboard_pro_remember WHERE TOKEN LIKE '" . $hash . "'");
        if (!$row) return false;
        $user = SQLSelectOne("SELECT * FROM users WHERE USERNAME LIKE '" . DBSafe($row['USERNAME']) . "'");
        if (!$user || empty($user['USERNAME'])) {
            SQLExec("DELETE FROM dashboard_pro_remember WHERE ID=" . (int)$row['ID']);
            return false;
        }
        return $user;
    }

    function dbInstall($data)
    {
        $data = <<<EOD
dashboard_widgets: ID int(10) unsigned NOT NULL auto_increment
dashboard_widgets: TYPE varchar(100) NOT NULL DEFAULT ''
dashboard_widgets: ICON varchar(100) NOT NULL DEFAULT ''
dashboard_widgets: TITLE varchar(255) NOT NULL DEFAULT ''
dashboard_widgets: DESCRIPTION varchar(255) NOT NULL DEFAULT ''
dashboard_widgets: PRIORITY int(10) NOT NULL DEFAULT '0'
dashboard_widgets: FILE varchar(255) NOT NULL DEFAULT ''
dashboard_widgets: ENABLED int(10) NOT NULL DEFAULT '1'

EOD;
        parent::dbInstall($data);
        $this->ensureWidgetsTable();
    }

    function uninstall()
    {
        $class = SQLSelectOne("SELECT * FROM classes WHERE TITLE='DashBoard_Pro'");
        if ($class) {
            SQLExec("DELETE FROM properties WHERE CLASS_ID=" . (int)$class['ID']);
            SQLExec("DELETE FROM objects WHERE CLASS_ID=" . (int)$class['ID']);
            SQLExec("DELETE FROM classes WHERE ID=" . (int)$class['ID']);
        }
        $tables = SQLSelect("SHOW TABLES LIKE 'dashboard_widgets'");
        if (count($tables) > 0) {
            SQLExec("DROP TABLE dashboard_widgets");
        }
        $tables = SQLSelect("SHOW TABLES LIKE 'dashboard_pro_remember'");
        if (count($tables) > 0) {
            SQLExec("DROP TABLE dashboard_pro_remember");
        }
        parent::uninstall();
    }
}
