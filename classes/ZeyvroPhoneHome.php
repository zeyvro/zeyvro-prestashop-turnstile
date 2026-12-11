<?php
/**
 * Zeyvro PrestaShop Module
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/*
 * ZeyvroPhoneHome — aviso de instalación con consentimiento (opt-in RGPD/LSSI).
 *
 * Canon en modulos-prestashop/_shared/; se copia tal cual en classes/ de cada módulo gratis.
 * - Nada se envía si el comerciante no marca la casilla y guarda.
 * - Al marcar: POST firmado (HMAC-SHA256) a zeyvro.com con dominio, nombre de tienda, correo,
 *   versión del módulo, PrestaShop, PHP e idioma, más un token aleatorio de esta instalación.
 * - Al desmarcar: DELETE firmado con el mismo token; el servidor borra el registro.
 * - Sin red: guarda el estado y reintenta como mucho una vez por hora al abrir la configuración.
 * - No toca la función del módulo ni se engancha a ningún hook.
 */
if (!class_exists('ZeyvroPhoneHome', false)) {
    class ZeyvroPhoneHome
    {
        const ENDPOINT = 'https://zeyvro.com/wp-json/zeyvro/v1/instalacion';
        const PRIVACY_ES = 'https://zeyvro.com/politica-de-privacidad/';
        const PRIVACY_EN = 'https://zeyvro.com/en/privacy-policy/';
        const SUBMIT = 'submitZeyvroPhoneHome';
        const RETRY_SECONDS = 3600;
        const SRC = 'zeyvrophonehome';

        /** @var Module */
        private $module;

        /** @var string */
        private $prefix;

        /** @var Context|null */
        private $context;

        /**
         * @param Module $module
         * @param Context|null $context contexto de PrestaShop del que llama ($this->context)
         */
        public function __construct($module, $context = null)
        {
            $this->module = $module;
            $this->context = $context;
            $this->prefix = 'ZVPH_' . strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string) $module->name)) . '_';
        }

        private function cfg($key)
        {
            return Configuration::getGlobalValue($this->prefix . $key);
        }

        private function setCfg($key, $value)
        {
            Configuration::updateGlobalValue($this->prefix . $key, $value);
        }

        private function delCfg($key)
        {
            Configuration::deleteByName($this->prefix . $key);
        }

        private function l($s)
        {
            return $this->module->l($s, self::SRC);
        }

        /**
         * Procesa el formulario (si se envió) y los reintentos pendientes.
         *
         * @param bool $canEdit el empleado tiene permiso de editar
         *
         * @return array{confirmations: string[], errors: string[]}
         */
        public function process($canEdit = true)
        {
            $out = ['confirmations' => [], 'errors' => []];

            if (Tools::isSubmit(self::SUBMIT)) {
                if (!$canEdit) {
                    $out['errors'][] = $this->l('You do not have permission to edit this.');

                    return $out;
                }
                $consent = (int) Tools::getValue('zvph_consent') === 1;
                $email = trim((string) Tools::getValue('zvph_email'));

                if ($consent) {
                    if (!Validate::isEmail($email)) {
                        $out['errors'][] = $this->l('Please enter a valid email address.');

                        return $out;
                    }
                    if (!$this->cfg('TOKEN')) {
                        $this->setCfg('TOKEN', bin2hex(random_bytes(32)));
                    }
                    $this->setCfg('CONSENT', 1);
                    $this->setCfg('EMAIL', $email);
                    $this->setCfg('SENT', 0);
                    $this->setCfg('REVOKE_PENDING', 0);
                    if ($this->send('POST')) {
                        $this->setCfg('SENT', 1);
                        $out['confirmations'][] = $this->l('Thank you. You will receive news about new versions by email.');
                    } else {
                        $this->setCfg('LAST_TRY', time());
                        $out['errors'][] = $this->l('Your choice was saved but zeyvro.com could not be reached. It will be retried automatically.');
                    }
                } else {
                    $hadToken = (bool) $this->cfg('TOKEN');
                    if (!$hadToken || $this->send('DELETE')) {
                        $this->clearAll();
                        $out['confirmations'][] = $this->l('Consent withdrawn. Your data has been deleted from zeyvro.com.');
                    } else {
                        $this->setCfg('CONSENT', 0);
                        $this->setCfg('REVOKE_PENDING', 1);
                        $this->setCfg('LAST_TRY', time());
                        $out['errors'][] = $this->l('Consent withdrawn. zeyvro.com could not be reached; the deletion will be retried automatically.');
                    }
                }

                return $out;
            }

            // Reintentos (como mucho uno por hora, solo al abrir la configuración del módulo).
            $due = (time() - (int) $this->cfg('LAST_TRY')) >= self::RETRY_SECONDS;
            if ($due && (int) $this->cfg('REVOKE_PENDING') === 1 && $this->cfg('TOKEN')) {
                if ($this->send('DELETE')) {
                    $this->clearAll();
                } else {
                    $this->setCfg('LAST_TRY', time());
                }
            } elseif ($due && (int) $this->cfg('CONSENT') === 1 && (int) $this->cfg('SENT') !== 1 && $this->cfg('TOKEN')) {
                if ($this->send('POST')) {
                    $this->setCfg('SENT', 1);
                } else {
                    $this->setCfg('LAST_TRY', time());
                }
            }

            return $out;
        }

        private function clearAll()
        {
            foreach (['CONSENT', 'EMAIL', 'TOKEN', 'SENT', 'REVOKE_PENDING', 'LAST_TRY'] as $k) {
                $this->delCfg($k);
            }
        }

        /**
         * Clave HMAC: constante ZEYVRO_PHONEHOME_KEY o fichero classes/zeyvro_phonehome_key.php
         * (fuera del repositorio público; se empaqueta solo en el ZIP).
         */
        private function getKey()
        {
            if (defined('ZEYVRO_PHONEHOME_KEY') && is_string(ZEYVRO_PHONEHOME_KEY) && strlen(ZEYVRO_PHONEHOME_KEY) >= 32) {
                return ZEYVRO_PHONEHOME_KEY;
            }
            $file = dirname(__FILE__) . '/zeyvro_phonehome_key.php';
            if (is_file($file)) {
                $k = include $file;
                if (is_string($k) && strlen($k) >= 32) {
                    return $k;
                }
            }

            return '';
        }

        private function endpoint()
        {
            return defined('ZEYVRO_PHONEHOME_URL') ? (string) ZEYVRO_PHONEHOME_URL : self::ENDPOINT;
        }

        private function payload($method)
        {
            $domain = strtolower((string) Tools::getShopDomainSsl());
            $data = [
                'modulo' => (string) $this->module->name,
                'dominio' => $domain,
                'token' => (string) $this->cfg('TOKEN'),
            ];
            if ($method === 'POST') {
                $lang = ($this->context && isset($this->context->language)) ? $this->context->language : null;
                $data += [
                    'version_modulo' => (string) $this->module->version,
                    'nombre_tienda' => (string) Configuration::get('PS_SHOP_NAME'),
                    'ps_version' => (string) _PS_VERSION_,
                    'php_version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION,
                    'consentimiento' => 1,
                    'email' => (string) $this->cfg('EMAIL'),
                    'idioma' => $lang ? (string) $lang->iso_code : '',
                ];
            }

            return $data;
        }

        /**
         * @param string $method POST (alta) o DELETE (baja)
         *
         * @return bool true si el servidor respondió 200 {ok:true}
         */
        private function send($method)
        {
            $key = $this->getKey();
            if ($key === '' || !function_exists('curl_init')) {
                return false;
            }
            $body = json_encode($this->payload($method));
            $ts = (string) time();
            $sig = hash_hmac('sha256', $ts . '.' . $body, $key);

            $ch = curl_init($this->endpoint());
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'X-Zeyvro-Timestamp: ' . $ts,
                    'X-Zeyvro-Signature: ' . $sig,
                ],
            ]);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code !== 200 || !is_string($resp)) {
                return false;
            }
            $json = json_decode($resp, true);

            return is_array($json) && !empty($json['ok']);
        }

        /**
         * Panel del formulario (HTML escapado). Se envía a la misma URL (con su token de admin).
         */
        public function render()
        {
            $e = function ($s) {
                return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
            };
            $consent = (int) $this->cfg('CONSENT') === 1;
            $email = (string) $this->cfg('EMAIL');
            if ($email === '' && !$consent) {
                $email = (string) Configuration::get('PS_SHOP_EMAIL');
            }
            $iso = ($this->context && isset($this->context->language->iso_code)) ? $this->context->language->iso_code : 'en';
            $privacy = $iso === 'es' ? self::PRIVACY_ES : self::PRIVACY_EN;
            $id = 'zvph_' . $e($this->module->name);

            $h = '<form method="post" action="" class="defaultForm form-horizontal" id="' . $id . '_form">';
            $h .= '<div class="panel" id="' . $id . '">';
            $h .= '<div class="panel-heading"><i class="icon-envelope"></i> ' . $e($this->l('Product news by email')) . '</div>';
            $h .= '<div class="form-wrapper">';
            $h .= '<div class="form-group"><div class="col-lg-9 col-lg-offset-3"><div class="checkbox"><label for="' . $id . '_consent">';
            $h .= '<input type="checkbox" name="zvph_consent" id="' . $id . '_consent" value="1"' . ($consent ? ' checked="checked"' : '') . '> ';
            $h .= $e($this->l('Notify me by email about new versions and news')) . '</label></div></div></div>';
            $h .= '<div class="form-group"><label class="control-label col-lg-3" for="' . $id . '_email">' . $e($this->l('Email')) . '</label>';
            $h .= '<div class="col-lg-6"><input type="email" name="zvph_email" id="' . $id . '_email" value="' . $e($email) . '" maxlength="190"></div></div>';
            $h .= '<div class="form-group"><div class="col-lg-9 col-lg-offset-3"><p class="help-block">';
            $h .= $e($this->l('If you tick this box and save, this module sends to zeyvro.com your shop domain, shop name, this email, the module version and your PrestaShop and PHP versions, only to tell you about new versions and news of Zeyvro modules. Nothing is sent if the box is not ticked. Untick it and save at any time to withdraw consent and delete your record.'));
            $h .= '</p><p class="help-block">' . $e($this->l('Controller: Zeyvro (zeyvro.com). Legal basis: your consent (GDPR art. 6.1.a). More information and your rights in the')) . ' ';
            $h .= '<a href="' . $e($privacy) . '" target="_blank" rel="noopener noreferrer">' . $e($this->l('Privacy policy')) . '</a>.</p>';
            if ($consent && (int) $this->cfg('SENT') === 1) {
                $h .= '<p class="help-block"><strong>' . $e($this->l('Subscribed with:')) . '</strong> ' . $e($email) . '</p>';
            }
            $h .= '</div></div></div>';
            $h .= '<div class="panel-footer"><button type="submit" name="' . self::SUBMIT . '" value="1" class="btn btn-default pull-right"><i class="process-icon-save"></i> ' . $e($this->l('Save')) . '</button></div>';
            $h .= '</div></form>';

            return $h;
        }

        /**
         * Cadenas en inglés (fuente) para generar translations/es.php.
         */
        public static function strings()
        {
            return [
                'You do not have permission to edit this.',
                'Please enter a valid email address.',
                'Thank you. You will receive news about new versions by email.',
                'Your choice was saved but zeyvro.com could not be reached. It will be retried automatically.',
                'Consent withdrawn. Your data has been deleted from zeyvro.com.',
                'Consent withdrawn. zeyvro.com could not be reached; the deletion will be retried automatically.',
                'Product news by email',
                'Notify me by email about new versions and news',
                'Email',
                'If you tick this box and save, this module sends to zeyvro.com your shop domain, shop name, this email, the module version and your PrestaShop and PHP versions, only to tell you about new versions and news of Zeyvro modules. Nothing is sent if the box is not ticked. Untick it and save at any time to withdraw consent and delete your record.',
                'Controller: Zeyvro (zeyvro.com). Legal basis: your consent (GDPR art. 6.1.a). More information and your rights in the',
                'Privacy policy',
                'Subscribed with:',
                'Save',
            ];
        }
    }
}
