<?php
/**
 * ManagerColors plugin
 * Customize Evolution CMS Default Manager theme colors
 * version    4.2.0
 * Events: OnManagerLoginFormPrerender,OnManagerMainFrameHeaderHTMLBlock,OnManagerTopPrerender
 * Compatible with Evolution CMS 1.4.x, 3.1.x, 3.5.x - PHP 7.4 / 8.x
 */

if (!defined('MODX_BASE_PATH')) { die('What are you doing? Get out of here!'); }

if (!class_exists('ManagerColors')) {
class ManagerColors {
    private $modx;
    private $params;
    private $config = [];
    private $modules = [];
    private $isEvo35 = false;

    public function __construct($modx) {
        $this->modx = $modx;
        $this->params = (isset($modx->event->params) && is_array($modx->event->params)) ? $modx->event->params : [];
        $version = method_exists($modx, 'getVersionData') ? (string)$modx->getVersionData('version') : '';
        $this->isEvo35 = $version !== '' && version_compare($version, '3.5', '>=');
        $this->initModules();
        $this->loadConfig();
    }

    /* ---------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------- */

    private function getParamValue($key, $default = '') {
        if (!isset($this->params[$key])) return $default;
        $value = is_string($this->params[$key]) ? trim($this->params[$key]) : $this->params[$key];
        return $value;
    }

    // Colore: valore vuoto = fallback
    private function getColor($key, $fallback = '') {
        $value = $this->sanitizeColor($this->getParamValue($key, ''));
        return $value !== '' ? $value : $fallback;
    }

    // Accetta solo caratteri validi per un colore CSS (#hex, rgb(), rgba(), hsl(), nomi)
    private function sanitizeColor($value) {
        if (!is_string($value)) return '';
        return trim(preg_replace('/[^#a-zA-Z0-9(),.%\s-]/', '', $value));
    }

    private function sanitizeUrl($value) {
        if (!is_string($value)) return '';
        return trim(str_replace(['"', "'", '<', '>', '\\', "\r", "\n", '(', ')'], '', $value));
    }

    private function hexToRgb($hex) {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) return null;
        return hexdec(substr($hex, 0, 2)).', '.hexdec(substr($hex, 2, 2)).', '.hexdec(substr($hex, 4, 2));
    }

    // Restituisce "proprietà: valore" solo se il valore non è vuoto
    private function decl($property, $value, $important = true) {
        if ($value === '' || $value === null) return '';
        return $property.': '.$value.($important ? ' !important' : '').';';
    }

    // Regola CSS solo se contiene almeno una dichiarazione
    private function rule($selectors, array $declarations) {
        $body = implode(' ', array_filter($declarations));
        if ($body === '') return '';
        return "\n".$selectors.' { '.$body.' }';
    }

    /* ---------------------------------------------------------------
     * Setup
     * ------------------------------------------------------------- */

    private function initModules() {
        $this->modules = [
            'navbar'    => $this->getParamValue('mc_enable_navbar_styles', 'yes') !== 'no',
            'tree'      => $this->getParamValue('mc_enable_tree_styles', 'yes') !== 'no',
            'mainframe' => $this->getParamValue('mc_enable_main_styles', 'yes') !== 'no',
            'dashboard' => $this->getParamValue('mc_enable_dashboard_styles', 'yes') !== 'no',
            'login'     => $this->getParamValue('mc_enable_login_styles', 'yes') !== 'no'
        ];
    }

    private function loadConfig() {
        $primary = $this->getColor('PrimaryColor', '#0e80cb');

        $loginBoxBg = $this->getColor('LoginBoxBgColor', $primary);
        $opacity = (float)str_replace(',', '.', (string)$this->getParamValue('LoginBoxOpacity', '0.8'));
        $opacity = max(0, min(1, $opacity));

        $this->config = [
            'PrimaryColor'         => $primary,

            // Navbar
            'NavBgColor'           => $this->getColor('NavBgColor', $primary),
            'NavLinkColor'         => $this->getColor('NavLinkColor', '#e5eef5'),
            'NavLinkHColor'        => $this->getColor('NavLinkHColor', '#fff'),
            'NavLinkLActColor'     => $this->getColor('NavLinkLActColor', '#222'),
            'NavDropBgHColor'      => $this->getColor('NavDropBgHColor', $primary),

            // Tree
            'TreeButtC'            => $this->getColor('TreeButtC', $primary),
            'ElTreeButtC'          => $this->getColor('ElTreeButtC', $primary),
            'TLinkColor'           => $this->getColor('TLinkColor', ''),
            'TDarkLinkColor'       => $this->getColor('TDarkLinkColor', ''),

            // Main frame
            'PrimaryButtonsColor'  => $this->getColor('PrimaryButtonsColor', $primary),
            'PrimaryButtonsHColor' => $this->getColor('PrimaryButtonsHColor', ''),
            'MainLinkColor'        => $this->getColor('MainLinkColor', ''),

            // Dashboard
            'WelcomeButtonsColor'  => $this->getColor('WelcomeButtonsColor', ''),
            'WelcomeButtonsHColor' => $this->getColor('WelcomeButtonsHColor', ''),
            'WidgetHeaderBg'       => $this->getColor('WidgetHeaderBg', ''),
            'WidgetHeaderColor'    => $this->getColor('WidgetHeaderColor', ''),

            // Login
            'LoginBgColor'         => $this->getColor('LoginBgColor', ''),
            'LoginBoxBgColor'      => $loginBoxBg,
            'LoginBoxBgRGB'        => $this->hexToRgb($loginBoxBg),
            'LoginBoxOpacity'      => $opacity,
            'LoginBoxTxtColor'     => $this->getColor('LoginBoxTxtColor', '#FFFFFF'),
            'ShowLoginLogo'        => $this->getParamValue('ShowLoginLogo', 'show'),

            // Sempre disponibili
            'ShowNavLogo'          => $this->getParamValue('ShowNavLogo', 'default'),
            'CustomLogoPath'       => $this->sanitizeUrl($this->getParamValue('CustomLogoPath', '')),
            'buttonsColor'         => $this->getParamValue('buttonsColor', 'no'),

            // Chunk con stili personalizzati
            'CustomLoginStyle'     => $this->getParamValue('CustomLoginStyle', ''),
            'CustomNavStyle'       => $this->getParamValue('CustomNavStyle', ''),
            'CustomMainStyle'      => $this->getParamValue('CustomMainStyle', '')
        ];
    }

    // Opzione "Run for" (All, AdminOnly, AdminExcluded, ThisRoleOnly, ThisUserOnly)
    public function isAllowedForCurrentUser() {
        $mode = $this->getParamValue('plgVisibility', 'All');
        $role = isset($_SESSION['mgrRole']) ? (int)$_SESSION['mgrRole'] : 0;
        $user = isset($_SESSION['mgrShortname']) ? (string)$_SESSION['mgrShortname'] : '';

        switch ($mode) {
            case 'AdminOnly':
                return $role === 1;
            case 'AdminExcluded':
                return $role !== 1;
            case 'ThisRoleOnly':
                $roles = array_map('intval', array_filter(array_map('trim', explode(',', (string)$this->getParamValue('ThisRole', '')))));
                return in_array($role, $roles, true);
            case 'ThisUserOnly':
                $users = array_filter(array_map('trim', explode(',', (string)$this->getParamValue('ThisUser', ''))));
                return $user !== '' && in_array($user, $users, true);
            default:
                return true;
        }
    }

    /* ---------------------------------------------------------------
     * Login page
     * ------------------------------------------------------------- */

    public function handleLogin() {
        $output = '';

        if ($this->modules['login']) {
            if ($this->config['LoginBgColor'] !== '') {
                $output .= '
        /* Login Background */
        html body, html body.lightness, html body.light, html body.dark, html body.darkness {
            background: '.$this->config['LoginBgColor'].' none !important;
            background-image: none !important;
        }
        html body div.page { background-color: '.$this->config['LoginBgColor'].'; }';
            }

            if ($this->config['LoginBoxBgColor'] !== '') {
                $bg = $this->config['LoginBoxBgRGB'] !== null
                    ? 'rgba('.$this->config['LoginBoxBgRGB'].', '.$this->config['LoginBoxOpacity'].')'
                    : $this->config['LoginBoxBgColor'];
                $txt = $this->config['LoginBoxTxtColor'];
                $output .= '
        /* Login Box */
        .loginbox, .loginbox.loginbox-light, .loginbox.loginbox-dark, .dark .loginbox, .darkness .loginbox {
            '.$this->decl('color', $txt).'
            background-color: '.$bg.' !important;
        }'.$this->rule('.loginbox.loginbox-dark label.text-muted, .loginbox.loginbox-dark label#FMP-email_label,
        .loginbox.loginbox-light label.text-muted, .loginbox.loginbox-light label#FMP-email_label,
        .loginbox label, .loginbox form a, .loginbox .FMP-message:not(.error), a#ForgotManagerPassword-show_form', [$this->decl('color', $txt)]);
            }

            if ($this->config['ShowLoginLogo'] === 'hide') {
                $output .= '
        /* Hide Login Logo */
        img#logo, .loginbox a.logo { display: none !important; }';
            }
        }

        return $this->wrapStyles($output, 'LoginFormPrerender');
    }

    /* ---------------------------------------------------------------
     * Navbar + Tree (frame principale)
     * ------------------------------------------------------------- */

    public function handleNavbar() {
        $output = '';

        if ($this->modules['navbar']) {
            $output .= $this->generateNavbarStyles();
        }

        $output .= $this->isEvo35 ? $this->getLogoStyle35() : $this->getLogoStyle();

        if ($this->modules['tree']) {
            $output .= $this->generateTreeStyles();
        }

        return $this->wrapStyles($output, 'TopPrerender');
    }

    private function generateNavbarStyles() {
        $c = $this->config;
        return '
        /* Main Navbar Styles */
        body #mainMenu, body.navbar-left #mainMenu,
        #mainMenu [data-evocp="bgmColor"] {
            background-color: '.$c['NavBgColor'].' !important;
            color: '.$c['NavLinkColor'].';
        }

        /* Navbar Links */
        .lightness #mainMenu [data-evocp="bgmColor"] .nav > li > a,
        #mainMenu [data-evocp="bgmColor"] .nav > li > a,
        #mainMenu .nav .label_searchid,
        #mainMenu [data-evocp="bgmColor"] .nav > li > a svg {
            color: '.$c['NavLinkColor'].' !important;
        }

        /* Hover States */
        #mainMenu [data-evocp="bgmColor"] .nav > li > a:hover,
        #mainMenu [data-evocp="bgmColor"] .nav > li > a:hover svg,
        #mainMenu .nav .label_searchid:hover {
            color: '.$c['NavLinkHColor'].' !important;
        }

        /* Dropdown and Active States */
        .dark #mainMenu.show [data-evocp="bgmColor"] .nav > li.dropdown.hover > a,
        .light #mainMenu.show [data-evocp="bgmColor"] .nav > li.dropdown.hover > a,
        .lightness #mainMenu.show [data-evocp="bgmColor"] .nav > li.dropdown.hover > a,
        .lightness #mainMenu.show [data-evocp="bgmColor"] .nav > li.dropdown.hover > a svg {
            color: '.$c['NavLinkLActColor'].' !important;
        }
        .lightness #mainMenu.show [data-evocp="bgmColor"] .nav > li.dropdown.hover > a {
            background-color: #FFF !important;
        }

        /* Active State */
        .lightness #mainMenu [data-evocp="bgmColor"] .nav > li.active > a {
            background: rgba(255, 255, 255, 0.07);
        }

        /* Dropdown Menu */
        #mainMenu [data-evocp="bgmColor"] .nav > li.dropdown.hover > ul {
            background-color: #fff;
            box-shadow: 0 3px 5px rgba(0,0,0,0.2);
        }
        #mainMenu [data-evocp="bgmColor"] .nav > li > ul > li > a,
        #mainMenu [data-evocp="bgmColor"] .nav > li > ul > li > a svg {
            color: #333 !important;
        }

        /* Darkness Theme Dropdown Menu */
        .darkness #mainMenu [data-evocp="bgmColor"] .nav > li.dropdown.hover > ul {
            background-color: #343942;
            box-shadow: 0 3px 5px rgba(0,0,0,0.5);
        }
        .darkness #mainMenu [data-evocp="bgmColor"] .nav > li > ul > li > a,
        .darkness #mainMenu [data-evocp="bgmColor"] .nav > li > ul > li > a svg {
            color: #c2c2c2 !important;
        }

        /* Hover Effects for all themes */
        #mainMenu [data-evocp="bgmColor"] .nav > li > ul > li.hover > a,
        #mainMenu [data-evocp="bgmColor"] .nav > li > ul > li.hover > a svg {
            color: #fff !important;
        }
        #mainMenu [data-evocp="bgmColor"] .nav > li > ul > li.hover > a {
            background-color: '.$c['NavDropBgHColor'].' !important;
        }

        /* Search Input */
        #mainMenu [data-evocp="bgmColor"] #searchform input:focus {
            color: '.$c['NavLinkColor'].';
            border-color: rgba(255,255,255,0.4);
        }';
    }

    private function generateTreeStyles() {
        $c = $this->config;
        $output = '
        /* Tree Buttons */
        .treeButton i, .treeButtonDisabled i, #mx_contextmenu .menuLink i,
        #treeMenu .treeButton svg, #mx_contextmenu .menuLink svg,
        div#treeHolder a i:hover, .treeButton i:hover, .treeButtonDisabled i:hover,
        #treeMenu .treeButton:hover svg {
            color: '.$c['TreeButtC'].' !important;
        }';

        // Plugin ElementsInTree
        $output .= $this->rule('.treeframebody .tab-row h2.tab span i, .treeframebody .tab-row h2.tab span svg, .treeframebody .tab-row h2.tab > svg', [$this->decl('color', $c['ElTreeButtC'])]);

        // Link dell'albero (#treeRoot in 1.4/3.1, .treeRoot in 3.5)
        $output .= $this->rule('.treeframebody .tab-pane input.form-control,
        #treeRoot a:not(.deleted):not(.unpublished):not(.hidemenu) .title,
        .treeRoot a:not(.deleted):not(.unpublished):not(.hidemenu) .title', [$this->decl('color', $c['TLinkColor'])]);

        // Dark mode
        $output .= $this->rule('.dark #treeMenu .treeButton,
        .dark .treeframebody .tab-pane input.form-control,
        .dark #treeRoot a:not(.deleted):not(.unpublished):not(.hidemenu) .title,
        .dark .treeRoot a:not(.deleted):not(.unpublished):not(.hidemenu) .title,
        .darkness #treeMenu .treeButton,
        .darkness .treeframebody .tab-pane input.form-control,
        .darkness #treeRoot a:not(.deleted):not(.unpublished):not(.hidemenu) .title,
        .darkness .treeRoot a:not(.deleted):not(.unpublished):not(.hidemenu) .title', [$this->decl('color', $c['TDarkLinkColor'])]);

        $output .= '
        /* Context Menu */
        #mx_contextmenu #nameHolder,
        #mx_contextmenu a i,
        #mx_contextmenu .menuLink:hover i,
        #mx_contextmenu .menuLink:hover svg,
        #mx_contextmenu .menuLink:hover {
            background: '.$c['PrimaryColor'].';
            color: #FFF !important;
        }';

        return $output;
    }

    /* Logo navbar - Evo 1.4.x / 3.1.x (pseudo-elemento #site::before) */
    private function getLogoStyle() {
        $sel = 'body #mainMenu [data-evocp="bgmColor"] #nav #site::before,
        #mainMenu #nav #site::before,
        body.lightness #mainMenu #nav #site::before';
        $img = 'media/style/default/images/misc/';
        $custom = $this->config['CustomLogoPath'];

        switch ($this->config['ShowNavLogo']) {
            case 'hide':
                return '
        '.$sel.' { display: none; }
        @media (min-width: 1200px) { #mainMenu #nav #site a { margin-left: 0; } }';
            case 'blacktext':
                return "\n".$sel.' { background: url("'.$img.'logo-navbar.png") 0 50% no-repeat; background-size: 8rem; }';
            case 'whitetext':
                return "\n".$sel.' { background: url("'.$img.'logo-navbar-white.png") 0 50% no-repeat; background-size: 8rem; }';
            case 'smallblack':
            case 'smallwhite':
                $file = $this->config['ShowNavLogo'] === 'smallblack' ? 'logo-navbar-left.png' : 'logo-navbar-left-white.png';
                return '
        '.$sel.' { left: 0; top: 0.25rem; width: 100%; height: 2.0rem; background: url("'.$img.$file.'") no-repeat 0 50%; background-size: 2.0rem; }
        @media (min-width: 1200px) { #mainMenu #nav #site a { margin-left: 3.0rem; } }';
            case 'customwide':
                if ($custom === '') return '';
                return '
        '.$sel.' { background: url("'.$custom.'") 0 50% no-repeat; background-size: 8rem; }
        @media (min-width: 1200px) { #mainMenu #nav #site a { margin-left: 8.5rem; } }';
            case 'customsquare':
                if ($custom === '') return '';
                return '
        '.$sel.' { left: 0; top: 0.25rem; width: 100%; height: 2.0rem; background: url("'.$custom.'") 0 50% no-repeat; background-size: 2.0rem; }
        @media (min-width: 1200px) { #mainMenu #nav #site a { margin-left: 3.0rem; } }';
        }
        return '';
    }

    /* Logo navbar - Evo 3.5.x (icona SVG .menu-icon-evo dentro #site) */
    private function getLogoStyle35() {
        $icon = '#mainMenu #nav #site .menu-icon-evo';
        $img = 'media/style/default/images/misc/';
        $custom = $this->config['CustomLogoPath'];

        $replace = function ($url, $wide) use ($icon) {
            $css = '
        '.$icon.' { background: url("'.$url.'") left center / contain no-repeat; }
        '.$icon.' svg { visibility: hidden; }';
            if ($wide) {
                // Il logo largo solo con la navbar in alto (non nella barra laterale)
                $css .= '
        body:not(.navbar-left) '.$icon.' { width: 9rem; }';
            }
            return $css;
        };

        switch ($this->config['ShowNavLogo']) {
            case 'hide':
                return "\n".$icon.' { display: none !important; }';
            case 'blacktext':
                return $replace($img.'logo-navbar.png', true);
            case 'whitetext':
                return $replace($img.'logo-navbar-white.png', true);
            case 'smallblack':
                return $replace($img.'logo-navbar-left.png', false);
            case 'smallwhite':
                return $replace($img.'logo-navbar-left-white.png', false);
            case 'customwide':
                return $custom === '' ? '' : $replace($custom, true);
            case 'customsquare':
                return $custom === '' ? '' : $replace($custom, false);
        }
        return '';
    }

    /* ---------------------------------------------------------------
     * Main frame + Dashboard
     * ------------------------------------------------------------- */

    public function handleMainFrame() {
        $c = $this->config;
        $output = '';

        if ($c['buttonsColor'] === 'yes') {
            $output .= $this->generateColoredButtonsStyle();
        }

        if ($this->modules['mainframe']) {
            $output .= $this->rule('.elements_description :not(.disabledPlugin) a.man_el_name,
        .container-body .card a,
        td a', [$this->decl('color', $c['MainLinkColor'], false)]);

            $output .= '
        /* Buttons and inputs */
        input[type="button"], input[type="submit"] {
            border-color: '.$c['PrimaryColor'].';
        }'.$this->rule('button.btn-primary, a.btn-primary, .darkness button.btn-primary, .darkness a.btn-primary', [
                $this->decl('background', $c['PrimaryButtonsColor'], false),
                $this->decl('border-color', $c['PrimaryButtonsColor'], false),
                'color: #FFF !important;'
            ]).($c['PrimaryButtonsHColor'] !== '' ? $this->rule('button.btn-primary:hover, a.btn-primary:hover, .darkness button.btn-primary:hover, .darkness a.btn-primary:hover', [
                $this->decl('background', $c['PrimaryButtonsHColor'], false),
                $this->decl('border-color', $c['PrimaryButtonsHColor'], false),
                'color: #FFF !important;'
            ]) : '').'

        /* Tabs */
        .dynamic-tab-pane-control.tab-pane .tab-row h2.tab.selected.hover,
        .dynamic-tab-pane-control.tab-pane .tab-row .tab.selected,
        .dynamic-tab-pane-control.tab-pane .tab-row .tab.selected.hover,
        .dynamic-tab-pane-control .tab-row .tab.selected,
        .dynamic-tab-pane-control .tab-row .tab.selected.hover {
            color: '.$c['PrimaryColor'].' !important;
        }

        /* Elements list */
        .resourceTable ul.elements > li:hover {
            border-left-color: '.$c['PrimaryColor'].' !important;
        }

        /* Icons and other elements */
        ul li span a:not(.man_el_name),
        span.pagetitle-icon,
        h1 .fa, h1 > i, h1 > svg {
            color: '.$c['PrimaryColor'].' !important;
        }';
        }

        if ($this->modules['dashboard']) {
            $output .= $this->rule('.widgets .card .wm_buttons .wm_button a i, .widgets .card .wm_buttons .wm_button a svg', [$this->decl('color', $c['WelcomeButtonsColor'])])
                . $this->rule('.widgets .card .wm_buttons .wm_button a:hover i, .widgets .card .wm_buttons .wm_button a:hover svg', [$this->decl('color', $c['WelcomeButtonsHColor'])])
                . $this->rule('.widgets .card .card-header, .dark .widgets .card .card-header, .darkness .widgets .card .card-header', [
                    $this->decl('background', $c['WidgetHeaderBg']),
                    $this->decl('color', $c['WidgetHeaderColor'])
                ]);
        }

        return $this->wrapStyles($output, 'MainFrameHeaderHTMLBlock');
    }

    private function generateColoredButtonsStyle() {
        return '
        /* Colored Buttons */
        /* duplicate button */
        #actions a#Button6.btn.btn-secondary { color: #FFF !important; border-color: #337ab7; background: #337ab7; }
        #actions a#Button6.btn.btn-secondary:hover { color: #fff; border-color: #285e8d; background: #285e8d; }
        /* delete button */
        #actions a#Button3.btn.btn-secondary { color: #FFF !important; border-color: #e77755; background-color: #e77755; }
        #actions a#Button3.btn.btn-secondary:hover { color: #fff; border-color: #bc3423; background: #bc3423; }
        /* cancel button */
        #actions a#Button5.btn.btn-secondary { color: #FFF !important; border-color: #f0ad4e; background: #f0ad4e !important; }
        #actions a#Button5.btn.btn-secondary:hover { color: #FFF; border-color: #e18a13; background: #e18a13 !important; }';
    }

    /* ---------------------------------------------------------------
     * Output
     * ------------------------------------------------------------- */

    private function wrapStyles($styles, $section) {
        $chunkKey = [
            'LoginFormPrerender'       => 'CustomLoginStyle',
            'TopPrerender'             => 'CustomNavStyle',
            'MainFrameHeaderHTMLBlock' => 'CustomMainStyle'
        ];
        $customStyles = '';
        if (isset($chunkKey[$section]) && $this->config[$chunkKey[$section]] !== '') {
            $customStyles = (string)$this->modx->getChunk($this->config[$chunkKey[$section]]);
        }

        if (trim($styles) === '' && trim($customStyles) === '') return '';

        return '
    <!-- ManagerColors '.$section.' -->
    <style>'.$styles.'
    '.$customStyles.'
    </style>
    <!-- /ManagerColors -->
    ';
    }
}
}

// Plugin execution
$e = &$modx->Event;

$managerTheme = method_exists($modx, 'getConfig') ? $modx->getConfig('manager_theme') : ($modx->config['manager_theme'] ?? '');

if ($managerTheme === 'default') {
    $managerColors = new ManagerColors($modx);
    $output = '';

    switch ($e->name) {
        case 'OnManagerLoginFormPrerender':
            // nessun utente collegato: l'opzione "Run for" non si applica alla pagina di login
            $output = $managerColors->handleLogin();
            break;

        case 'OnManagerTopPrerender':
            if ($managerColors->isAllowedForCurrentUser()) {
                $output = $managerColors->handleNavbar();
            }
            break;

        case 'OnManagerMainFrameHeaderHTMLBlock':
            if ($managerColors->isAllowedForCurrentUser()) {
                $output = $managerColors->handleMainFrame();
            }
            break;
    }

    if ($output !== '') {
        $e->output($output);
    }
}
