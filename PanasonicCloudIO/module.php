<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class PanasonicCloudIO extends IPSModuleStrict
{
    use PanasonicCloud\StubsCommonLib;
    use PanasonicCloudLocalLib;

    // Panasonic Comfort-Cloud
    private static $base_url_cc = 'https://accsmart.panasonic.com';

    private static $base_auth_url_cc = 'https://authglb.digital.panasonic.com';
    private static $auth_endpoint_cc = '/authorize';

    private static $login_callback_cc = '/login/callback';

    private static $token_endpoint_cc = '/oauth/token';

    private static $auth_v2_login_endpoint_cc = '/auth/v2/login';

    private static $group_endpoint_cc = '/device/group';

    // +guid
    private static $device_status_endpoint_cc = '/deviceStatus/';
    private static $device_status_now_endpoint_cc = '/deviceStatus/now/';

    private static $device_control_endpoint_cc = '/deviceStatus/control/';

    private static $device_history_endpoint_cc = '/deviceHistoryData';

    private static $app_client_id_cc = 'Xmy6xIYIitMxngjB2rHvlm6HSDNnaMJx';
    private static $auth0_client_cc = 'eyJuYW1lIjoiQXV0aDAuQW5kcm9pZCIsImVudiI6eyJhbmRyb2lkIjoiMzAifSwidmVyc2lvbiI6IjIuOS4zIn0=';

    private static $x_app_type_cc = '1';
    private static $x_app_version_cc = '3.0.0';
    private static $x_app_name_cc = 'Comfort Cloud';
    private static $user_agent_cc = 'G-RAC';

    private static $user_agent_auth_cc = 'okhttp/4.10.0';
    private static $user_agent_form_cc = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/113.0.0.0 Mobile Safari/537.36';

    private static $login_interval = 125 * 24 * 60 * 60; // 125 Tage

    // Modul
    private static $semaphoreTM = 5 * 1000;

    private $SemaphoreID;

    public function __construct(int $InstanceID)
    {
        parent::__construct($InstanceID);

        $this->CommonConstruct(__DIR__);
        $this->SemaphoreID = __CLASS__ . '_' . $InstanceID;
    }

    public function __destruct()
    {
        $this->CommonDestruct();
    }

    public function Create(): void
    {
        parent::Create();

        $this->RegisterPropertyBoolean('module_disable', false);

        $this->RegisterPropertyString('username', '');
        $this->RegisterPropertyString('password', '');

        $this->RegisterPropertyBoolean('collectApiCallStats', true);

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));

        $this->RegisterAttributeString('AccessToken_CC', '');
        $this->RegisterAttributeString('AppVersion_CC', '');

        $this->RegisterMessage(0, IPS_KERNELMESSAGE);
    }

    public function MessageSink(int $timestamp, int $senderID, int $message, array $data): void
    {
        parent::MessageSink($timestamp, $senderID, $message, $data);
    }

    private function CheckModuleConfiguration(): array
    {
        $r = [];

        $username = $this->ReadPropertyString('username');
        if ($username == '') {
            $this->SendDebug(__FUNCTION__, '"username" is needed', 0);
            $r[] = $this->Translate('Username must be specified');
        }
        $password = $this->ReadPropertyString('password');
        if ($password == '') {
            $this->SendDebug(__FUNCTION__, '"password" is needed', 0);
            $r[] = $this->Translate('Password must be specified');
        }

        return $r;
    }

    private function CheckModuleUpdate(array $oldInfo, array $newInfo): array
    {
        $r = [];

        if ($this->version2num($oldInfo) < $this->version2num('3.0')) {
            $r[] = $this->Translate('Delete unused variableprofiles of the Aquarea Smart Cloud (\'PanasonicCloud.*_ASC\')');
        }

        return $r;
    }

    private function CompleteModuleUpdate(array $oldInfo, array $newInfo): string
    {
        if ($this->version2num($oldInfo) < $this->version2num('3.0')) {
            $profiles = [
                'PanasonicCloud.OperationMode_ASC',
                'PanasonicCloud.WorkingMode_ASC',
                'PanasonicCloud.DeviceActivity_ASC',
                'PanasonicCloud.QuietMode_ASC',
                'PanasonicCloud.PowerMode_ASC',
            ];
            foreach ($profiles as $profile) {
                if (IPS_VariableProfileExists($profile)) {
                    IPS_DeleteVariableProfile($profile);
                }
            }
        }

        return '';
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();

        $this->MaintainReferences();

        if ($this->CheckPrerequisites() != false) {
            $this->MaintainStatus(self::$IS_INVALIDPREREQUISITES);
            return;
        }

        if ($this->CheckUpdate() != false) {
            $this->MaintainStatus(self::$IS_UPDATEUNCOMPLETED);
            return;
        }

        if ($this->CheckConfiguration() != false) {
            $this->MaintainStatus(self::$IS_INVALIDCONFIG);
            return;
        }

        $vpos = 1000;
        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        $this->MaintainMedia('ApiCallStats', $this->Translate('API call statistics'), MEDIATYPE_DOCUMENT, '.txt', false, $vpos++, $collectApiCallStats);

        $module_disable = $this->ReadPropertyBoolean('module_disable');
        if ($module_disable) {
            $this->MaintainStatus(IS_INACTIVE);
            return;
        }

        $this->MaintainStatus(IS_ACTIVE);
    }

    private function GetFormElements()
    {
        $formElements = $this->GetCommonFormElements('Panasonic ComfortCloud I/O');

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            return $formElements;
        }

        $formElements[] = [
            'type'    => 'CheckBox',
            'name'    => 'module_disable',
            'caption' => 'Disable instance'
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'caption' => 'Access data',
            'items'   => [
                [
                    'name'    => 'username',
                    'type'    => 'ValidationTextBox',
                    'caption' => 'User-ID (email)'
                ],
                [
                    'name'    => 'password',
                    'type'    => 'PasswordTextBox',
                    'caption' => 'Password'
                ],
            ],
        ];

        $formElements = array_merge($formElements, $this->GetLoggingDebugFormElements(true));

        return $formElements;
    }

    private function GetFormActions()
    {
        $formActions = [];

        if ($this->GetStatus() == self::$IS_UPDATEUNCOMPLETED) {
            $formActions[] = $this->GetCompleteUpdateFormAction();

            $formActions[] = $this->GetInformationFormItem();
            $formActions[] = $this->GetReferencesFormAction();

            return $formActions;
        }

        $formActions[] = [
            'type'    => 'Button',
            'caption' => 'Test access',
            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "TestAccount", "");',
        ];

        $formActions[] = [
            'type'      => 'ExpansionPanel',
            'caption'   => 'Expert area',
            'expanded'  => false,
            'items'     => [
                [
                    'type'    => 'Button',
                    'caption' => 'Clear token',
                    'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "ClearToken", "");',
                ],
                $this->GetInformationFormItem(),
            ],
        ];

        $formActions[] = $this->GetReferencesFormAction();

        return $formActions;
    }

    private function LocalRequestAction($ident, $value)
    {
        $r = true;
        switch ($ident) {
            case 'ClearToken':
                $this->ClearToken();
                break;
            case 'TestAccount':
                $this->TestAccount();
                break;
            default:
                $r = false;
                break;
        }
        return $r;
    }

    public function RequestAction(string $ident, mixed $value): void
    {
        if ($this->LocalRequestAction($ident, $value)) {
            return;
        }
        if ($this->CommonRequestAction($ident, $value)) {
            return;
        }

        if ($this->GetStatus() == IS_INACTIVE) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return;
        }

        $this->SendDebug(__FUNCTION__, 'ident=' . $ident . ', value=' . $value, 0);

        $r = false;
        switch ($ident) {
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
        if ($r) {
            $this->SetValue($ident, $value);
        }
    }

    private function ClearToken()
    {
        if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        $jtoken = json_decode($this->ReadAttributeString('AccessToken_CC'), true);
        $access_token = $jtoken['access_token'] ?? '';
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('clear access_token=' . $access_token), 0);
        $this->WriteAttributeString('AccessToken_CC', '');

        IPS_SemaphoreLeave($this->SemaphoreID);
    }

    protected function SendData($data)
    {
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('data=' . print_r($data, true)), 0);
        $this->CommonSendDataToChildren(['DataID' => '{FE8D32D1-6A63-D55B-FC77-8C34A637A5E0}', 'Buffer' => $data]);
    }

    public function ForwardData(string $data): string
    {
        return $this->DataFlowEncodeResult($this->ProcessForwardData($data));
    }

    private function ProcessForwardData(string $data): string
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            return '';
        }

        $jdata = $this->DataFlowDecode($data);
        if ($jdata == false) {
            $this->SendDebug(__FUNCTION__, 'invalid data => skip', 0);
            return '';
        }
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('data=' . print_r($jdata, true)), 0);

        $callerID = $jdata['CallerID'];
        $this->SendDebug(__FUNCTION__, 'caller=' . $callerID . '(' . IPS_GetName($callerID) . ')', 0);

        $ret = '';
        if (isset($jdata['Function'])) {
            switch ($jdata['Function']) {
                case 'GetGroups':
                    $ret = $this->GetGroups();
                    break;
                case 'GetDeviceStatus':
                    $now = (bool) ($jdata['Now'] ?? false);
                    $ret = $this->GetDeviceStatus($jdata['Guid'], $now);
                    break;
                case 'ControlDevice':
                    $ret = $this->ControlDevice($jdata['Guid'], $jdata['Parameters']);
                    break;
                case 'GetDeviceHistory':
                    $ret = $this->GetDeviceHistory($jdata['Guid'], (int) $jdata['DataMode'], (int) $jdata['Timestamp']);
                    break;
                default:
                    $this->SendDebug(__FUNCTION__, 'unknown function "' . $jdata['Function'] . '"', 0);
                    break;
            }
        } else {
            $this->SendDebug(__FUNCTION__, 'unknown message-structure', 0);
        }

        $this->SendDebug(__FUNCTION__, $this->MaskDebug('ret=' . print_r($ret, true)), 0);
        return $ret;
    }

    private function do_HttpRequest($endpoint, $postfields, $params, $header_add)
    {
        $url = self::$base_url_cc . $endpoint;
        if ($params != '') {
            $url .= '?' . http_build_query($params);
        }

        $tstamp = time();
        $header_base = [
            'Accept'          => 'application/json; charset=utf-8',
            'Content-Type'    => 'application/json; charset=utf-8',
            'User-Agent'      => self::$user_agent_cc,
            'x-app-type'      => self::$x_app_type_cc,
            'x-app-version'   => $this->GetAppVersion_CC(false),
            'x-app-name'      => self::$x_app_name_cc,
            'x-app-timestamp' => gmdate('Y-m-d H:i:s', $tstamp),
        ];
        if (isset($header_add['x-user-authorization-v2'])) {
            $header_base['x-cfc-api-key'] = $this->get_cfc_api_key($tstamp, $header_add['x-user-authorization-v2']);
        }
        if (is_array($header_add)) {
            $header_base = array_merge($header_base, $header_add);
        }
        $header = $this->build_header($header_base);

        $mode = $postfields != '' ? 'POST' : 'GET';
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('url=' . $url . ', mode=' . $mode), 0);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('... header=' . print_r($header, true)), 0);
        if ($postfields != '') {
            if (isset($header_base['Content-Type']) && preg_match('#application/json#', $header_base['Content-Type'])) {
                $postdata = json_encode($postfields);
            } else {
                $postdata = http_build_query($postfields);
            }
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('... postdata=' . $postdata), 0);
        }

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        switch ($mode) {
            case 'GET':
                break;
            case 'POST':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $mode);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
                break;
            case 'PUT':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $mode);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
                break;
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $mode);
                break;
        }
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);

        $response = curl_exec($ch);

        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug(' => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug(' => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, ' => body potentially contains binary data, size=' . strlen($body), 0);
            }

            if ($httpcode == 401) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (unauthorized)';
                $this->WriteAttributeString('AccessToken_CC', '');
            } elseif ($httpcode == 403) {
                $statuscode = self::$IS_UNAUTHORIZED;
                $err = 'got http-code ' . $httpcode . ' (forbidden)';
                $this->WriteAttributeString('AccessToken_CC', '');
            } elseif ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 200) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        if ($statuscode == 0) {
            if ($body == 'Token expires') {
                $this->WriteAttributeString('AccessToken_CC', '');
                $statuscode = self::$IS_UNAUTHORIZED;
            }
        }
        if ($statuscode == 0) {
            $jbody = json_decode($body, true);
            if ($jbody == '') {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            }
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $this->MaintainStatus(IS_ACTIVE);

        return $jbody;
    }

    private function RefreshAccessToken_CC()
    {
        $jtoken = @json_decode($this->ReadAttributeString('AccessToken_CC'), true);
        if (isset($jtoken['refresh_token']) == false) {
            return false;
        }

        $refresh_token = $jtoken['refresh_token'];

        $url = self::$base_auth_url_cc . self::$token_endpoint_cc;
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('url=' . $url), 0);

        $header_base = [
            'Auth0-Client'    => self::$auth0_client_cc,
            'User-Agent'      => self::$user_agent_auth_cc,
            'Content-Type'    => 'application/json; charset=utf-8',
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('header=' . print_r($header, true)), 0);

        $postfields = [
            'scope'         => 'openid offline_access comfortcloud.control a2w.control',
            'client_id'     => self::$app_client_id_cc,
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refresh_token,
        ];
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('postfields=' . print_r($postfields, true)), 0);
        $postdata = json_encode($postfields);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('postdata=' . $postdata), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug(' => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug(' => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, ' => body potentially contains binary data, size=' . strlen($body), 0);
            }

            if ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 200) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        if ($statuscode == 0) {
            $jbody = @json_decode($body, true);
            if ($jbody == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            }
        }
        if ($statuscode == 0) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('jbody=' . print_r($jbody, true)), 0);
            foreach (['access_token', 'refresh_token', 'expires_in'] as $key) {
                if (isset($jbody[$key]) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'missing element "' . $key . '" in "' . $body . '"' . PHP_EOL;
                    break;
                }
            }
        }
        if ($statuscode == 0) {
            $access_token = $jbody['access_token'];
            $refresh_token = $jbody['refresh_token'];
            $expires_in = $jbody['expires_in'];
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $this->MaintainStatus(IS_ACTIVE);

        $jtoken['access_token'] = $access_token;
        $jtoken['refresh_token'] = $refresh_token;
        $jtoken['expires'] = time() + $expires_in - 60;
        return $jtoken;
    }

    private function GetAppVersion_CC($force)
    {
        $version = $this->ReadAttributeString('AppVersion_CC');

        if ($force || $version == '') {
            $version = '';
            $options = [
                'http' => [
                    'timeout' => 30,
                ],
            ];
            $context = stream_context_create($options);
            $content = @file_get_contents('https://play.google.com/store/apps/details?id=com.panasonic.ACCsmart', false, $context);
            if ($content === false) {
                $this->SendDebug(__FUNCTION__, 'got error=' . print_r(error_get_last(), true), 0);
            } else {
                if (preg_match('/(\[\"(\d+\.\d+\.\d+)\"\])/', $content, $r)) {
                    $version = $r[2];
                    $this->SendDebug(__FUNCTION__, 'determined version=' . $version . ' from the panasonic app in google store', 0);
                    $this->WriteAttributeString('AppVersion_CC', $version);
                }
            }
        }

        if ($version == '') {
            $version = self::$x_app_version_cc;
        }

        return $version;
    }

    private function FetchAccessToken_CC()
    {
        $username = $this->ReadPropertyString('username');
        $password = $this->ReadPropertyString('password');

        $ret = $this->RefreshAccessToken_CC();
        if ($ret != false) {
            return $ret;
        }

        # Setting up PKCS data
        $code_verifier = $this->random_string(43);
        $code_challenge = $this->urlsafe_b64encode(hash('sha256', $code_verifier, true));
        $state = $this->random_string(20);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('code_verifier=' . $code_verifier . ', code_challenge=' . $code_challenge . ', state=' . $state), 0);

        $pre = 'step 1';
        $this->SendDebug(__FUNCTION__, '*** ' . $pre, 0);

        $params = [
            'scope'                => 'openid offline_access comfortcloud.control a2w.control',
            'audience'             => 'https://digital.panasonic.com/' . self::$app_client_id_cc . '/api/v1/',
            'protocol'             => 'oauth2',
            'response_type'        => 'code',
            'code_challenge'       => $code_challenge,
            'code_challenge_method'=> 'S256',
            'auth0Client'          => self::$auth0_client_cc,
            'client_id'            => self::$app_client_id_cc,
            'redirect_uri'         => 'panasonic-iot-cfc://authglb.digital.panasonic.com/android/com.panasonic.ACCsmart/callback',
            'state'                => $state,
        ];

        $url = self::$base_auth_url_cc . self::$auth_endpoint_cc . '?' . http_build_query($params);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' url=' . $url), 0);

        $header_base = [
            'User-Agent' => self::$user_agent_auth_cc,
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' header=' . print_r($header, true)), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, $pre . '  => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, $pre . '  => body potentially contains binary data, size=' . strlen($body), 0);
            }

            if ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 302) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        if ($statuscode == 0) {
            if (preg_match('|Location: (.*)|i', $head, $matches) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "Location" in header';
            } else {
                $location = str_replace(PHP_EOL, '', $matches[1]);
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' location="' . $location . '"'), 0);
                $location_query = parse_url($location, PHP_URL_QUERY);
                parse_str((string) $location_query, $query);
                if (isset($query['state']) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'no "state" in "Location"';
                } else {
                    $state = $query['state'];
                    $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' state=' . $state), 0);
                }
            }
        }
        if ($statuscode == 0) {
            if (preg_match_all('|Set-Cookie: auth0=(.*);|Ui', $head, $matches) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "auth0" in header';
            } else {
                $auth0 = $matches[1][0];
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' auth0=' . $auth0), 0);
            }
            if (preg_match_all('|Set-Cookie: auth0_compat=(.*);|Ui', $head, $matches) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "auth0_compat" in header';
            } else {
                $auth0_compat = $matches[1][0];
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' auth0_compat=' . $auth0_compat), 0);
            }
            if (preg_match_all('|Set-Cookie: did=(.*);|Ui', $head, $matches) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "did" in header';
            } else {
                $did = $matches[1][0];
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' did=' . $did), 0);
            }
            if (preg_match_all('|Set-Cookie: did_compat=(.*);|Ui', $head, $matches) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "did_compat" in header';
            } else {
                $did_compat = $matches[1][0];
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' did_compat=' . $did_compat), 0);
            }
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }
        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $pre = 'step 2';
        $this->SendDebug(__FUNCTION__, '*** ' . $pre, 0);

        $url = $curl_info['redirect_url'];
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' url=' . $url), 0);

        $header_base = [
            'User-Agent' => self::$user_agent_auth_cc,
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' header=' . print_r($header, true)), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, $pre . '  => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, $pre . '  => body potentially contains binary data, size=' . strlen($body), 0);
            }

            if ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 200) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        if ($statuscode == 0) {
            if (preg_match_all('|Set-Cookie: _csrf=(.*);|Ui', $head, $matches) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "_csrf" in header';
            } else {
                $csrf = $matches[1][0];
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' csrf=' . $csrf), 0);
            }
        }
        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }
        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $pre = 'step 3';
        $this->SendDebug(__FUNCTION__, '*** ' . $pre, 0);

        $url = self::$base_auth_url_cc . '/usernamepassword/login';
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' url=' . $url), 0);

        $cookies = [
            '_csrf=' . $csrf,
            'auth0=' . $auth0,
            'auth0_compat=' . $auth0_compat,
            'did=' . $did,
            'did_compat=' . $did_compat,
        ];
        $header_base = [
            'Auth0-Client' => self::$auth0_client_cc,
            'User-Agent'   => self::$user_agent_auth_cc,
            'Cookie'       => implode('; ', $cookies),
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' header=' . print_r($header, true)), 0);

        $postfields = [
            'client_id'    => self::$app_client_id_cc,
            'redirect_uri' => 'panasonic-iot-cfc://authglb.digital.panasonic.com/android/com.panasonic.ACCsmart/callback',
            'tenant'       => 'pdpauthglb-a1',
            'response_type'=> 'code',
            'scope'        => 'openid offline_access comfortcloud.control a2w.control',
            'audience'     => 'https://digital.panasonic.com/' . self::$app_client_id_cc . '/api/v1/',
            '_csrf'        => $csrf,
            'state'        => $state,
            '_intstate'    => 'deprecated',
            'username'     => $username,
            'password'     => $password,
            'lang'         => 'en',
            'connection'   => 'PanasonicID-Authentication',
        ];
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' postfields=' . print_r($postfields, true)), 0);

        //$postdata = json_encode($postfields);
        $postdata = http_build_query($postfields);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' postdata=' . $postdata), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, $pre . '  => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => head=' . $head), 0);
            // die Antwort ist ein HTML-Formular mit dem Anmelde-Ergebnis; ausgegeben werden nur die (maskierten) Formularfelder
            $this->SendDebug(__FUNCTION__, $pre . '  => body size=' . strlen($body), 0);

            if ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 200) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }

        if ($statuscode == 0) {
            $form_data = [];
            if (preg_match_all('|<input([^>]*)>|Ui', $body, $matches)) {
                // $this->SendDebug(__FUNCTION__, $pre . ' matches='.print_r($matches,true).PHP_EOL;
                foreach ($matches[1] as $match) {
                    // $this->SendDebug(__FUNCTION__, $pre . ' match='.print_r($match,true).PHP_EOL;
                    $name = false;
                    $value = false;
                    if (preg_match('| name="([^"]*)"|Ui', $match, $r)) {
                        $name = $r[1];
                    }
                    if (preg_match('| value="([^"]*)"|Ui', $match, $r)) {
                        $value = $r[1];
                    }
                    if ($name !== false && $value !== false) {
                        $form_data[$name] = htmlspecialchars_decode($value);
                    }
                }
            }
            if ($form_data == []) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "input" in body';
            } else {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' form_data=' . print_r($form_data, true)), 0);
            }
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $pre = 'step 4';
        $this->SendDebug(__FUNCTION__, '*** ' . $pre, 0);

        $url = self::$base_auth_url_cc . self::$login_callback_cc;
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' url=' . $url), 0);

        $cookies = [
            '_csrf=' . $csrf,
            'auth0=' . $auth0,
            'auth0_compat=' . $auth0_compat,
            'did=' . $did,
            'did_compat=' . $did_compat,
        ];
        $header_base = [
            'Content-Type' => 'application/x-www-form-urlencoded',
            'User-Agent'   => self::$user_agent_form_cc,
            'Cookie'       => implode('; ', $cookies),
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' header=' . print_r($header, true)), 0);

        $postdata = http_build_query($form_data);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' postdata=' . $postdata), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, $pre . '  => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, $pre . '  => body potentially contains binary data, size=' . strlen($body), 0);
            }

            if ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 302) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }
        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $pre = 'step 5';
        $this->SendDebug(__FUNCTION__, '*** ' . $pre, 0);

        $url = $curl_info['redirect_url'];
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' url=' . $url), 0);

        $cookies = [
            '_csrf=' . $csrf,
            'auth0=' . $auth0,
            'auth0_compat=' . $auth0_compat,
            'did=' . $did,
            'did_compat=' . $did_compat,
        ];
        $header_base = [
            'User-Agent'   => self::$user_agent_form_cc,
            'Cookie'       => implode('; ', $cookies),
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' header=' . print_r($header, true)), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, $pre . '  => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, $pre . '  => body potentially contains binary data, size=' . strlen($body), 0);
            }
        }
        if ($statuscode == 0) {
            if (preg_match('|Location: (.*)|i', $head, $matches) == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'no "Location" in header';
            } else {
                $location = str_replace(PHP_EOL, '', $matches[1]);
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' location="' . $location . '"'), 0);
                $location_query = parse_url($location, PHP_URL_QUERY);
                parse_str((string) $location_query, $query);
                if (isset($query['code']) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'no "code" in "Location"';
                } else {
                    $code = $query['code'];
                    $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' code=' . $code), 0);
                }
            }
        }
        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');

        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $pre = 'step 6';
        $this->SendDebug(__FUNCTION__, '*** ' . $pre, 0);

        $url = self::$base_auth_url_cc . self::$token_endpoint_cc;
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' url=' . $url), 0);

        $header_base = [
            'Auth0-Client'    => self::$auth0_client_cc,
            'User-Agent'      => self::$user_agent_auth_cc,
            'Content-Type'    => 'application/json; charset=utf-8',
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' header=' . print_r($header, true)), 0);

        $postfields = [
            'scope'        => 'openid',
            'client_id'    => self::$app_client_id_cc,
            'grant_type'   => 'authorization_code',
            'code'         => $code,
            'redirect_uri' => 'panasonic-iot-cfc://authglb.digital.panasonic.com/android/com.panasonic.ACCsmart/callback',
            'code_verifier'=> $code_verifier,
        ];
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' postfields=' . print_r($postfields, true)), 0);
        $postdata = json_encode($postfields);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' postdata=' . $postdata), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, $pre . '  => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, $pre . '  => body potentially contains binary data, size=' . strlen($body), 0);
            }

            if ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 200) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        if ($statuscode == 0) {
            $jbody = @json_decode($body, true);
            if ($jbody == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            }
        }
        if ($statuscode == 0) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' jbody=' . print_r($jbody, true)), 0);
            foreach (['access_token', 'refresh_token', 'expires_in'] as $key) {
                if (isset($jbody[$key]) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'missing element "' . $key . '" in "' . $body . '"' . PHP_EOL;
                    break;
                }
            }
        }
        if ($statuscode == 0) {
            $access_token = $jbody['access_token'];
            $refresh_token = $jbody['refresh_token'];
            $expires_in = $jbody['expires_in'];
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $pre = 'step 7';
        $this->SendDebug(__FUNCTION__, '*** ' . $pre, 0);

        $url = self::$base_url_cc . self::$auth_v2_login_endpoint_cc;
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' url=' . $url), 0);

        $tstamp = time();
        $header_base = [
            //'Accept'                  => 'application/json; charset=utf-8',
            'Content-Type'            => 'application/json; charset=utf-8',
            'User-Agent'              => self::$user_agent_cc,
            'x-app-type'              => self::$x_app_type_cc,
            'x-app-version'           => $this->GetAppVersion_CC(true),
            'x-app-name'              => self::$x_app_name_cc,
            'x-app-timestamp'         => gmdate('Y-m-d H:i:s', $tstamp),
            'x-cfc-api-key'           => $this->get_cfc_api_key($tstamp, 'Bearer ' . $access_token),
            'x-user-authorization-v2' => 'Bearer ' . $access_token,
        ];
        $header = $this->build_header($header_base);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' header=' . print_r($header, true)), 0);

        $postfields = [
            'language'=> 0,
        ];
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' postfields=' . print_r($postfields, true)), 0);
        $postdata = json_encode($postfields);
        $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' postdata=' . $postdata), 0);

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLINFO_HEADER_OUT, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

        $response = curl_exec($ch);
        $cerrno = curl_errno($ch);
        $cerror = $cerrno ? curl_error($ch) : '';
        $curl_info = curl_getinfo($ch);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }
        $httpcode = $curl_info['http_code'];
        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, $pre . '  => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's', 0);

        $statuscode = 0;
        $err = '';
        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } else {
            $header_size = $curl_info['header_size'];
            $head = substr($response, 0, $header_size);
            $body = substr($response, $header_size);

            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => head=' . $head), 0);
            if ($body == '' || ctype_print($body)) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . '  => body=' . $body), 0);
            } else {
                $this->SendDebug(__FUNCTION__, $pre . '  => body potentially contains binary data, size=' . strlen($body), 0);
            }

            if ($httpcode >= 500 && $httpcode <= 599) {
                $statuscode = self::$IS_SERVERERROR;
                $err = 'got http-code ' . $httpcode . ' (server error)';
            } elseif ($httpcode != 200) {
                $statuscode = self::$IS_HTTPERROR;
                $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
            }
        }
        if ($statuscode == 0) {
            $jbody = @json_decode($body, true);
            if ($jbody == false) {
                $statuscode = self::$IS_INVALIDDATA;
                $err = 'malformed response';
            }
        }
        if ($statuscode == 0) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug($pre . ' jbody=' . print_r($jbody, true)), 0);
            foreach (['clientId'] as $key) {
                if (isset($jbody[$key]) == false) {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = 'missing element "' . $key . '" in "' . $body . '"' . PHP_EOL;
                    break;
                }
            }
        }
        if ($statuscode == 0) {
            $client_id = $jbody['clientId'];
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        if ($statuscode) {
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('    statuscode=' . $statuscode . ', err=' . $err), 0);
            $this->MaintainStatus($statuscode);
            return false;
        }

        $this->MaintainStatus(IS_ACTIVE);

        $ret = [
            'access_token'  => $access_token,
            'refresh_token' => $refresh_token,
            'client_id'     => $client_id,
            'expires'       => time() + $expires_in - 60,
        ];
        return $ret;
    }

    private function GetAccessToken_CC()
    {
        if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        $data = $this->ReadAttributeString('AccessToken_CC');
        if ($data != '') {
            $jtoken = json_decode($data, true);
            $access_token = $jtoken['access_token'] ?? '';
            $expires = $jtoken['expires'] ?? 0;
            if ($expires < time()) {
                $this->SendDebug(__FUNCTION__, 'access_token expired', 0);
                $access_token = '';
            }
            if ($access_token != '') {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug('access_token=' . $access_token . ', valid until ' . date('d.m.y H:i:s', $expires)), 0);
                IPS_SemaphoreLeave($this->SemaphoreID);
                return $access_token;
            }
        } else {
            $this->SendDebug(__FUNCTION__, 'no saved access_token', 0);
        }

        $jtoken = $this->FetchAccessToken_CC();
        if ($jtoken != false) {
            $access_token = $jtoken['access_token'];
            $expires = $jtoken['expires'];
            $this->SendDebug(__FUNCTION__, $this->MaskDebug('new access_token=' . $access_token . ', valid until ' . date('d.m.y H:i:s', $expires)), 0);
            $this->WriteAttributeString('AccessToken_CC', json_encode($jtoken));
        } else {
            $access_token = '';
        }
        IPS_SemaphoreLeave($this->SemaphoreID);
        return $access_token;
    }

    private function GetClientID_CC()
    {
        $jtoken = @json_decode($this->ReadAttributeString('AccessToken_CC'), true);
        return $jtoken['client_id'] ?? false;
    }

    private function TestAccount(): void
    {
        if ($this->CheckStatus() == self::$STATUS_INVALID) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            $msg = $this->GetStatusText() . PHP_EOL;
            $this->PopupMessage($msg);
            return;
        }

        $access_token = $this->GetAccessToken_CC();
        if ($access_token == false) {
            $this->MaintainStatus(self::$IS_UNAUTHORIZED);
            $msg = $this->Translate('Invalid login-data at Panasonic Comfort Cloud') . PHP_EOL;
            $this->PopupMessage($msg);
            return;
        }

        $r = $this->GetGroups();
        if ($r == false) {
            $msg = $this->Translate('Unable to get group list') . PHP_EOL;
            $this->PopupMessage($msg);
            return;
        }

        $msg = $this->Translate('valid account-data') . PHP_EOL;
        $msg .= PHP_EOL;

        $groups = json_decode($r, true);
        if (is_array($groups)) {
            foreach ($groups as $group) {
                $this->SendDebug(__FUNCTION__, $this->MaskDebug('group=' . print_r($group, true)), 0);
                $groupName = $this->GetArrayElem($group, 'groupName', '');
                $msg .= $groupName . PHP_EOL;
                $devices = $this->GetArrayElem($group, 'deviceList', '');
                if (is_array($devices)) {
                    foreach ($devices as $device) {
                        $this->SendDebug(__FUNCTION__, $this->MaskDebug('device=' . print_r($device, true)), 0);
                        $deviceName = $this->GetArrayElem($device, 'deviceName', '');
                        $deviceType = $this->GetArrayElem($device, 'deviceType', 0);
                        $deviceModule = $this->GetArrayElem($device, 'deviceModuleNumber', '');
                        $deviceGuid = $this->GetArrayElem($device, 'deviceGuid', '');
                        $msg .= ' - ' . $deviceName . ' (' . $deviceModule . ')' . PHP_EOL;
                    }
                }
            }
        }
        $this->PopupMessage($msg);
    }

    private function GetGroups(): false|string
    {
        $access_token = $this->GetAccessToken_CC();
        if ($access_token == false) {
            return false;
        }

        $client_id = $this->GetClientID_CC();

        $url = self::$group_endpoint_cc;

        $header_add = [
            'x-client-id'             => $client_id,
            'x-user-authorization-v2' => 'Bearer ' . $access_token,
        ];

        if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }
        $jdata = $this->do_HttpRequest($url, '', '', $header_add);
        IPS_SemaphoreLeave($this->SemaphoreID);
        if ($jdata == false) {
            return false;
        }
        $groups = $this->GetArrayElem($jdata, 'groupList', '');
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('groups=' . print_r($groups, true)), 0);
        return json_encode($groups);
    }

    private function GetDeviceStatus(string $guid, bool $now): false|string
    {
        $access_token = $this->GetAccessToken_CC();
        if ($access_token == false) {
            return false;
        }

        $client_id = $this->GetClientID_CC();

        $url = ($now ? self::$device_status_now_endpoint_cc : self::$device_status_endpoint_cc) . $guid;

        $header_add = [
            'x-client-id'             => $client_id,
            'x-user-authorization-v2' => 'Bearer ' . $access_token,
        ];

        if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }
        $jdata = $this->do_HttpRequest($url, '', '', $header_add);
        IPS_SemaphoreLeave($this->SemaphoreID);
        if ($jdata == false) {
            return false;
        }
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('jdata=' . print_r($jdata, true)), 0);
        return json_encode($jdata);
    }

    private function ControlDevice(string $guid, string $parameters): false|string
    {
        $access_token = $this->GetAccessToken_CC();
        if ($access_token == false) {
            return false;
        }

        $client_id = $this->GetClientID_CC();

        $url = self::$device_control_endpoint_cc;

        $postfields = [
            'deviceGuid' => $guid,
            'parameters' => json_decode($parameters, true),
        ];

        $header_add = [
            'x-client-id'             => $client_id,
            'x-user-authorization-v2' => 'Bearer ' . $access_token,
        ];

        if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }
        $jdata = $this->do_HttpRequest($url, $postfields, '', $header_add);
        IPS_SemaphoreLeave($this->SemaphoreID);
        if ($jdata == false) {
            return false;
        }
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('jdata=' . print_r($jdata, true)), 0);
        return json_encode($jdata);
    }

    private function GetDeviceHistory(string $guid, int $dataMode, int $tstamp): false|string
    {
        $access_token = $this->GetAccessToken_CC();
        if ($access_token == false) {
            return false;
        }

        $client_id = $this->GetClientID_CC();

        $url = self::$device_history_endpoint_cc;

        $header_add = [
            'x-client-id'             => $client_id,
            'x-user-authorization-v2' => 'Bearer ' . $access_token,
        ];

        $postfields = [
            'deviceGuid' => $guid,
            'dataMode'   => $dataMode,
            'date'       => date('Ymd', $tstamp),
            'osTimezone' => date('P', $tstamp),
        ];

        if (IPS_SemaphoreEnter($this->SemaphoreID, self::$semaphoreTM) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }
        $jdata = $this->do_HttpRequest($url, $postfields, '', $header_add);
        IPS_SemaphoreLeave($this->SemaphoreID);
        if ($jdata == false) {
            return false;
        }
        $this->SendDebug(__FUNCTION__, $this->MaskDebug('jdata=' . print_r($jdata, true)), 0);
        return json_encode($jdata);
    }

    private function get_cfc_api_key($tstamp, $auth)
    {
        $buf = 'Comfort Cloud' . '521325fb2dd486bf4831b47644317fca' . strval($tstamp * 1000) . $auth;
        $hash = hash('sha256', $buf);
        $cfc = substr($hash, 0, 9) . 'cfc' . substr($hash, 9);
        return $cfc;
    }

    private function random_string(int $length)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randstring = '';
        for ($i = 0; $i < $length; $i++) {
            $randstring .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $randstring;
    }

    private function urlsafe_b64encode($string)
    {
        $data = base64_encode($string);
        $data = str_replace(['+', '/'], ['-', '_'], $data);
        $data = rtrim($data, '=');
        return $data;
    }

    // Geheimnisse in Debug-Ausgaben ausblenden (Passwort, Token, Cookies, Einmal-Code der Anmeldung)
    private function MaskDebug($str, array $secrets = [])
    {
        $password = $this->ReadPropertyString('password');
        if ($password != '') {
            $secrets[] = $password;
        }
        $jtoken = @json_decode($this->ReadAttributeString('AccessToken_CC'), true);
        if (is_array($jtoken)) {
            foreach (['access_token', 'refresh_token'] as $key) {
                if (isset($jtoken[$key])) {
                    $secrets[] = $jtoken[$key];
                }
            }
        }
        return $this->MaskSecrets($str, $secrets, ['code', 'code_verifier', 'did', 'did_compat', 'wresult', 'wctx']);
    }

    private function build_header($headerfields)
    {
        $header = [];
        foreach ($headerfields as $key => $value) {
            $header[] = $key . ': ' . $value;
        }
        return $header;
    }
}
