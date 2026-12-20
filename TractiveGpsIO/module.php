<?php

declare(strict_types=1);

require_once __DIR__ . '/../libs/common.php';
require_once __DIR__ . '/../libs/local.php';

class TractiveGpsIO extends IPSModuleStrict
{
    use TractiveGps\StubsCommonLib;
    use TractiveGpsLocalLib;

    private static $x_tractive_client = '6671ac0e3c527688feb5fe80';
    // private static $x_tractive_client = '625e533dc3c3b41c28a669f0';

    private static $api_base_url = 'https://graph.tractive.com/4';
    private static $aps_api_base_url = 'https://aps-api.tractive.com/api/1';

    private $SemaphoreID;

    private function GetSemaphoreTM()
    {
        $curl_exec_timeout = $this->ReadPropertyInteger('curl_exec_timeout');
        $curl_exec_attempts = $this->ReadPropertyInteger('curl_exec_attempts');
        $curl_exec_delay = $this->ReadPropertyFloat('curl_exec_delay');
        $semaphoreTM = ((($curl_exec_timeout + ceil($curl_exec_delay)) * $curl_exec_attempts) + 1) * 1000;

        //$this->SendDebug(__FUNCTION__, 'semaphoreTM='.$semaphoreTM, 0);
        return $semaphoreTM;
    }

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

        $this->RegisterPropertyString('user', '');
        $this->RegisterPropertyString('password', '');

        $this->RegisterPropertyInteger('curl_exec_timeout', 15);
        $this->RegisterPropertyInteger('curl_exec_attempts', 3);
        $this->RegisterPropertyFloat('curl_exec_delay', 1);

        $this->RegisterPropertyBoolean('collectApiCallStats', true);

        $this->RegisterAttributeString('UpdateInfo', json_encode([]));
        $this->RegisterAttributeString('ModuleStats', json_encode([]));
    }

    private function CheckModuleConfiguration(): array
    {
        $r = [];

        $user = $this->ReadPropertyString('user');
        if ($user == '') {
            $this->SendDebug(__FUNCTION__, '"user" is needed', 0);
            $r[] = $this->Translate('Username must be specified');
        }

        $password = $this->ReadPropertyString('password');
        if ($password == '') {
            $this->SendDebug(__FUNCTION__, '"password" is needed', 0);
            $r[] = $this->Translate('Password must be specified');
        }

        return $r;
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
        $formElements = $this->GetCommonFormElements('Tractive GPS I/O');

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
                    'type'    => 'Label',
                    'caption' => 'Account from https://my.tractive.com'
                ],
                [
                    'type'    => 'ValidationTextBox',
                    'name'    => 'user',
                    'caption' => 'Username'
                ],
                [
                    'type'    => 'PasswordTextBox',
                    'name'    => 'password',
                    'caption' => 'Password'
                ]
            ],
        ];

        $formElements[] = [
            'type'    => 'ExpansionPanel',
            'items'   => [
                [
                    'type'    => 'Label',
                    'caption' => 'Behavior of HTTP requests at the technical level'
                ],
                [
                    'type'    => 'NumberSpinner',
                    'minimum' => 0,
                    'suffix'  => 'Seconds',
                    'name'    => 'curl_exec_timeout',
                    'caption' => 'Timeout of an HTTP call'
                ],
                [
                    'type'    => 'NumberSpinner',
                    'minimum' => 0,
                    'name'    => 'curl_exec_attempts',
                    'caption' => 'Number of attempts after communication failure'
                ],
                [
                    'type'     => 'NumberSpinner',
                    'minimum'  => 0.1,
                    'maximum'  => 60,
                    'digits'   => 1,
                    'suffix'   => 'Seconds',
                    'name'     => 'curl_exec_delay',
                    'caption'  => 'Delay between attempts'
                ],
            ],
            'caption' => 'Communication'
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
            'onClick' => 'IPS_RequestAction(' . $this->InstanceID . ', "TestAccess", "");',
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
        $this->SendDebug(__FUNCTION__, 'data=' . print_r($jdata, true), 0);

        $callerID = $jdata['CallerID'];
        $this->SendDebug(__FUNCTION__, 'caller=' . $callerID . '(' . IPS_GetName($callerID) . ')', 0);
        $_IPS['CallerID'] = $callerID;

        $ret = '';
        if (isset($jdata['Function'])) {
            switch ($jdata['Function']) {
                case 'GetIndex':
                    $r = $this->GetIndex($ret);
                    break;
                case 'GetDeviceData':
                    $tracker_id = $jdata['tracker_id'];
                    $pet_id = $jdata['pet_id'];
                    $this->SendDebug(__FUNCTION__, 'function=' . $jdata['Function'] . ', tracker_id=' . $tracker_id . ', pet_id=' . $pet_id, 0);
                    $r = $this->GetDeviceData($tracker_id, $pet_id, $ret);
                    break;
                case 'GetPetHealth':
                    $pet_id = $jdata['pet_id'];
                    $this->SendDebug(__FUNCTION__, 'function=' . $jdata['Function'] . ', pet_id=' . $pet_id, 0);
                    $r = $this->GetPetHealth($pet_id, $ret);
                    break;
                case 'GetTrackerHistory':
                    $tracker_id = $jdata['tracker_id'];
                    $time_from = $jdata['time_from'];
                    $time_to = $jdata['time_to'];
                    $this->SendDebug(__FUNCTION__, 'function=' . $jdata['Function'] . ', tracker_id=' . $tracker_id . ', time_from=' . $time_from . ', time_to=' . $time_to, 0);
                    $r = $this->GetTrackerHistory($tracker_id, $time_from, $time_to, $ret);
                    break;
                case 'SwitchBuzzer':
                    $tracker_id = $jdata['tracker_id'];
                    $mode = (bool) $jdata['payload']['mode'] ? 'on' : 'off';
                    $cmd = 'buzzer_control/' . $mode;
                    $this->SendDebug(__FUNCTION__, 'function=' . $jdata['Function'] . ', tracker_id=' . $tracker_id . ', cmd=' . $cmd, 0);
                    $r = $this->ExecuteTrackerCommand($tracker_id, $cmd, $ret);
                    break;
                case 'SwitchLight':
                    $tracker_id = $jdata['tracker_id'];
                    $mode = (bool) $jdata['payload']['mode'] ? 'on' : 'off';
                    $cmd = 'led_control/' . $mode;
                    $this->SendDebug(__FUNCTION__, 'function=' . $jdata['Function'] . ', tracker_id=' . $tracker_id . ', cmd=' . $cmd, 0);
                    $r = $this->ExecuteTrackerCommand($tracker_id, $cmd, $ret);
                    break;
                case 'SwitchLiveTracking':
                    $tracker_id = $jdata['tracker_id'];
                    $mode = (bool) $jdata['payload']['mode'] ? 'on' : 'off';
                    $cmd = 'live_tracking/' . $mode;
                    $this->SendDebug(__FUNCTION__, 'function=' . $jdata['Function'] . ', tracker_id=' . $tracker_id . ', cmd=' . $cmd, 0);
                    $r = $this->ExecuteTrackerCommand($tracker_id, $cmd, $ret);
                    break;
                default:
                    $this->SendDebug(__FUNCTION__, 'unknown function "' . $jdata['Function'] . '"', 0);
                    break;
            }
        } else {
            $this->SendDebug(__FUNCTION__, 'unknown message-structure', 0);
        }

        $this->SendDebug(__FUNCTION__, 'ret=' . print_r($ret, true), 0);
        return $ret;
    }

    // nach HTTP 429 (too many requests) bis zum Ablauf der Sperre keine Anfragen schicken
    private function IsRateLimited(): bool
    {
        $until = (int) $this->GetBuffer('RateLimitedUntil');
        if ($until > time()) {
            $this->SendDebug(__FUNCTION__, 'rate limited until ' . date('d.m.y H:i:s', $until) . ' => skip', 0);
            return true;
        }
        return false;
    }

    private function SetRateLimit($retry_after)
    {
        // Retry-After: Sekunden oder HTTP-Datum; ohne Angabe 5 Minuten, höchstens 1 Stunde
        $sec = 0;
        if (is_numeric($retry_after)) {
            $sec = (int) $retry_after;
        } elseif ($retry_after != '') {
            $tstamp = strtotime($retry_after);
            if ($tstamp !== false) {
                $sec = $tstamp - time();
            }
        }
        if ($sec <= 0) {
            $sec = 300;
        }
        $sec = min($sec, 3600);
        $this->SetBuffer('RateLimitedUntil', (string) (time() + $sec));
        return $sec;
    }

    private function GetAccessToken(): false|string
    {
        if ($this->IsRateLimited()) {
            return false;
        }

        $user = $this->ReadPropertyString('user');
        $password = $this->ReadPropertyString('password');

        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        $token = $this->GetBuffer('AccessToken');
        $jtoken = json_decode($token, true);
        $access_token = isset($jtoken['access_token']) ? $jtoken['access_token'] : '';
        $expiration = isset($jtoken['expiration']) ? $jtoken['expiration'] : 0;
        if ($expiration < time()) {
            $this->SendDebug(__FUNCTION__, 'access_token expired', 0);
            $access_token = '';
        }
        if ($access_token == '') {
            $header = [
                'content-type: application/json;charset=UTF-8',
                'accept: application/json, text/plain, */*',
                'x-tractive-client: ' . self::$x_tractive_client,
            ];
            $postdata = [
                'platform_email' => $user,
                'platform_token' => $password,
                'grant_type'     => 'tractive',
            ];

            $url = self::$api_base_url . '/auth/token';
            $data = '';
            $err = '';
            $statuscode = $this->do_HttpRequest($url, $header, $postdata, 'POST', $data);
            if ($statuscode == 0) {
                $params = json_decode($data, true);
                $this->SendDebug(__FUNCTION__, 'params=' . $this->MaskSecrets($params), 0);
                if ($params['access_token'] == '') {
                    $statuscode = self::$IS_INVALIDDATA;
                    $err = "no 'access_token' in response";
                }
            }

            if ($statuscode) {
                $this->LogMessage('statuscode=' . $statuscode . ', err=' . $err, KL_WARNING);
                $this->SendDebug(__FUNCTION__, $err, 0);
                IPS_SemaphoreLeave($this->SemaphoreID);
                $this->MaintainStatus($statuscode);
                return false;
            }

            $access_token = $params['access_token'];
            $user_id = $params['user_id'];
            $client_id = $params['client_id'];
            $expires_at = $params['expires_at'];
            $expiration = $expires_at - 60;
            $this->SendDebug(__FUNCTION__, 'new ' . $this->MaskSecrets('access_token=' . $access_token, [$access_token]) . ', valid until ' . date('d.m.y H:i:s', $expiration), 0);
            $jtoken = [
                'user_id'      => $user_id,
                'client_id'    => $client_id,
                'access_token' => $access_token,
                'expiration'   => $expiration,
            ];
            $token = json_encode($jtoken);
            $this->SetBuffer('AccessToken', $token);
            $this->MaintainStatus(IS_ACTIVE);
        }

        IPS_SemaphoreLeave($this->SemaphoreID);
        return $token;
    }

    private function do_HttpRequest($url, $header, $postdata, $mode, &$data)
    {
        $curl_exec_timeout = $this->ReadPropertyInteger('curl_exec_timeout');
        $curl_exec_attempts = $this->ReadPropertyInteger('curl_exec_attempts');
        $curl_exec_delay = $this->ReadPropertyFloat('curl_exec_delay');

        $this->SendDebug(__FUNCTION__, 'http-' . $mode . ': url=' . $url, 0);
        $this->SendDebug(__FUNCTION__, '    header=' . $this->MaskSecrets($header), 0);
        if ($postdata != false) {
            $this->SendDebug(__FUNCTION__, '    postdata=' . $this->MaskSecrets($postdata, [$this->ReadPropertyString('password')]), 0);
        }

        $time_start = microtime(true);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        switch ($mode) {
            case 'GET':
                break;
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
                break;
            case 'PUT':
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $mode);
                break;
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $mode);
                break;
        }
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $curl_exec_timeout);
        $retry_after = '';
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $line) use (&$retry_after)
        {
            if (preg_match('/^HTTP\//i', $line) === 1) {
                $retry_after = '';
            } elseif (preg_match('/^Retry-After:\s*(.*)$/i', trim($line), $r) === 1) {
                $retry_after = trim($r[1]);
            }
            return strlen($line);
        });

        $attempt = 1;
        do {
            $cdata = curl_exec($ch);
            $cerrno = curl_errno($ch);
            $cerror = $cerrno ? curl_error($ch) : '';
            if ($cerrno) {
                $this->SendDebug(__FUNCTION__, ' => attempt=' . $attempt . ', got curl-errno ' . $cerrno . ' (' . $cerror . ')', 0);
                IPS_Sleep((int) floor($curl_exec_delay * 1000));
            }
        } while ($cerrno && $attempt++ <= $curl_exec_attempts);

        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $redirect_url = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        if (IPS_GetKernelVersion() < 8.5) {
            curl_close($ch);
        }

        $duration = round(microtime(true) - $time_start, 2);
        $this->SendDebug(__FUNCTION__, ' => errno=' . $cerrno . ', httpcode=' . $httpcode . ', duration=' . $duration . 's, attempts=' . $attempt, 0);
        $this->SendDebug(__FUNCTION__, ' => cdata=' . $this->MaskSecrets($cdata), 0);

        $statuscode = 0;
        $err = '';
        $data = '';

        if ($cerrno) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got curl-errno ' . $cerrno . ' (' . $cerror . ')';
        } elseif ($httpcode == 200 || $httpcode == 204) {
            $data = $cdata;
        } elseif ($httpcode == 401) {
            $statuscode = self::$IS_UNAUTHORIZED;
            $err = 'got http-code ' . $httpcode . ' (unauthorized)';
        } elseif ($httpcode == 403) {
            $jdata = json_decode($cdata, true);
            $statuscode = self::$IS_UNAUTHORIZED;
            $err = 'got http-code ' . $httpcode . ' (unauthorized)';
        } elseif ($httpcode == 429) {
            $sec = $this->SetRateLimit($retry_after);
            $statuscode = self::$IS_HTTPERROR;
            $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . '), pause until ' . date('d.m.y H:i:s', time() + $sec);
        } elseif ($httpcode >= 500 && $httpcode <= 599) {
            $statuscode = self::$IS_SERVERERROR;
            $err = 'got http-code ' . $httpcode . ' (server error)';
        } else {
            $statuscode = self::$IS_HTTPERROR;
            $err = 'got http-code ' . $httpcode . ' (' . $this->HttpCode2Text($httpcode) . ')';
        }

        if ($statuscode) {
            $this->LogMessage('url=' . $url . ' => statuscode=' . $statuscode . ', err=' . $err, KL_WARNING);
            $this->SendDebug(__FUNCTION__, ' => statuscode=' . $statuscode . ', err=' . $err, 0);
        }

        $collectApiCallStats = $this->ReadPropertyBoolean('collectApiCallStats');
        if ($collectApiCallStats) {
            $this->ApiCallCollect($url, $err, $statuscode);
        }

        return $statuscode;
    }

    private function GetTracker(&$data)
    {
        $token = $this->GetAccessToken();
        if ($token == false) {
            return false;
        }

        $jtoken = json_decode($token, true);
        $user_id = $jtoken['user_id'];

        $url = self::$api_base_url . '/user/' . $user_id . '/trackers';
        return $this->do_ApiCall($url, false, $data);
    }

    private function GetData4User($func, &$data)
    {
        $token = $this->GetAccessToken();
        if ($token == false) {
            return false;
        }

        $jtoken = json_decode($token, true);
        $user_id = $jtoken['user_id'];

        $url = self::$api_base_url . '/user/' . $user_id . $func;
        return $this->do_ApiCall($url, false, $data);
    }

    private function GetUserData()
    {
        return $this->GetData4User('/', $data);
    }

    private function GetData4Pet($func, $pet_id, &$data)
    {
        $url = self::$api_base_url . '/pet/' . $pet_id . $func;
        return $this->do_ApiCall($url, false, $data);
    }

    private function GetPetData($pet_id, &$data)
    {
        return $this->GetData4Pet('/', $pet_id, $data);
    }

    private function GetPetHealth($pet_id, &$data)
    {
        $url = self::$aps_api_base_url . '/pet/' . $pet_id . '/health/overview';
        return $this->do_ApiCall($url, false, $data);
    }

    private function GetData4Tracker($func, $tracker_id, &$data)
    {
        $url = self::$api_base_url . '/tracker/' . $tracker_id . $func;
        return $this->do_ApiCall($url, false, $data);
    }

    private function GetTrackerHistory($tracker_id, $time_from, $time_to, &$data)
    {
        $url = self::$api_base_url . '/tracker/' . $tracker_id . '/positions'
            . '?time_from=' . $time_from
            . '&time_to=' . $time_to
            . '&format=json_segments';
        return $this->do_ApiCall($url, false, $data);
    }

    private function GetTrackerData($tracker_id, &$data)
    {
        return $this->GetData4Tracker('/', $tracker_id, $data);
    }

    private function GetDataBulk($postdata, &$data)
    {
        $url = self::$api_base_url . '/bulk?schema=flat';
        return $this->do_ApiCall($url, $postdata, $data);
    }

    private function ExecuteTrackerCommand($tracker_id, $cmd, &$data)
    {
        $url = self::$api_base_url . '/tracker/' . $tracker_id . '/command/' . $cmd;
        return $this->do_ApiCall($url, false, $data);
    }

    private function GetDeviceData($tracker_id, $pet_id, &$data)
    {
        $postdata = [
            [
                '_type' => 'device_hw_report',
                '_id'   => $tracker_id
            ],
            [
                '_type' => 'device_pos_report',
                '_id'   => $tracker_id
            ],
            [
                '_type' => 'tracker',
                '_id'   => $tracker_id
            ],
            [
                '_type' => 'tracker_command_state',
                '_id'   => $tracker_id . '_buzzer_control',
            ],
            [
                '_type' => 'tracker_command_state',
                '_id'   => $tracker_id . '_led_control',
            ],
            [
                '_type' => 'tracker_command_state',
                '_id'   => $tracker_id . '_live_tracking',
            ],
        ];
        return $this->GetDataBulk($postdata, $data);
    }

    private function GetGeofences($tracker_id, &$data)
    {
        $r = $this->GetData4Tracker('/geofences', $tracker_id, $data);
        if ($r == false) {
            return $r;
        }
        $jdata = json_decode($r, true);

        $postdata = [
            [
                '_type' => $r['_type'],
                '_id'   => $r['_id']
            ]
        ];
        return $this->GetDataBulk($postdata, $data);
    }

    private function GetPets(&$data)
    {
        return $this->GetData4User('/trackable_objects', $data);
    }

    private function GetTrackers(&$data)
    {
        return $this->GetData4User('/trackers', $data);
    }

    private function GetIndex(&$data): bool
    {
        $r = $this->GetTrackers($data);
        if ($r == false) {
            return false;
        }
        $trackers = @json_decode($data, true);
        if (is_array($trackers) == false) {
            $this->SendDebug(__FUNCTION__, 'malformed tracker list', 0);
            return false;
        }
        $r = $this->GetPets($data);
        if ($r == false) {
            return false;
        }
        $pets = @json_decode($data, true);
        if (is_array($pets) == false) {
            $this->SendDebug(__FUNCTION__, 'malformed pet list', 0);
            return false;
        }

        $elems = [];
        if ($trackers != [] && $pets != []) {
            // Details aller Tiere und Tracker in einem Abruf
            $postdata = [];
            foreach (array_merge($pets, $trackers) as $obj) {
                $postdata[] = [
                    '_type' => $obj['_type'] ?? '',
                    '_id'   => $obj['_id'] ?? '',
                ];
            }
            $r = $this->GetDataBulk($postdata, $data);
            if ($r == false) {
                return false;
            }
            $objs = @json_decode($data, true);
            if (is_array($objs) == false) {
                $this->SendDebug(__FUNCTION__, 'malformed bulk data', 0);
                return false;
            }

            $pet_map = [];
            $tracker_map = [];
            foreach ($objs as $obj) {
                $_id = $obj['_id'] ?? '';
                switch ($obj['_type'] ?? '') {
                    case 'tracker':
                        $tracker_map[$_id] = $obj;
                        break;
                    default:
                        $pet_map[$_id] = $obj;
                        break;
                }
            }

            foreach ($trackers as $tracker) {
                $tracker_id = $tracker['_id'] ?? '';
                foreach ($pets as $pet) {
                    $pet_id = $pet['_id'] ?? '';
                    $_pet = $pet_map[$pet_id] ?? [];
                    if (($_pet['device_id'] ?? '') != $tracker_id) {
                        continue;
                    }
                    $_tracker = $tracker_map[$tracker_id] ?? [];
                    $elem = [];
                    $elem['tracker_id'] = $tracker_id;
                    $elem['model_number'] = $this->GetArrayElem($_tracker, 'model_number', '');
                    $elem['pet_id'] = $pet_id;
                    $elem['pet_name'] = $this->GetArrayElem($_pet, 'details.name', '');
                    $elems[] = $elem;
                }
            }
        }
        $data = json_encode($elems);
        return true;
    }

    private function do_ApiCall($url, $postdata, &$data)
    {
        $token = $this->GetAccessToken();
        if ($token == false) {
            return false;
        }

        $jtoken = json_decode($token, true);
        $user_id = $jtoken['user_id'];
        $access_token = $jtoken['access_token'];

        $header = [
            'content-type: application/json;charset=UTF-8',
            'accept: application/json, text/plain, */*',
            'authorization: Bearer ' . $access_token,
            'x-tractive-client: ' . self::$x_tractive_client,
            'x-tractive-user: ' . $user_id,
        ];

        $mode = $postdata == false ? 'GET' : 'POST';

        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        $statuscode = $this->do_HttpRequest($url, $header, $postdata, $mode, $data);

        IPS_SemaphoreLeave($this->SemaphoreID);

        $this->MaintainStatus($statuscode ? $statuscode : IS_ACTIVE);
        return $statuscode ? false : true;
    }

    private function TestAccess(): void
    {
        if ($this->GetStatus() == IS_INACTIVE) {
            $this->SendDebug(__FUNCTION__, $this->GetStatusText() . ' => skip', 0);
            $this->PopupMessage($this->GetStatusText());
            return;
        }

        if ($this->IsRateLimited()) {
            $this->PopupMessage($this->Translate('Too many requests, please try again later'));
            return;
        }

        $txt = '';
        $data = '';
        $r = $this->GetTrackers($data);
        if ($r == false) {
            $txt .= $this->Translate('invalid account-data') . PHP_EOL;
            $txt .= PHP_EOL;
        } else {
            $txt = $this->Translate('valid account-data') . PHP_EOL;
            $tracker = (array) json_decode($data, true);
            $n_tracker = count($tracker);
            $txt .= $n_tracker . ' ' . $this->Translate('registered tracker found');
        }
        $this->SendDebug(__FUNCTION__, 'txt=' . $txt, 0);
        $this->PopupMessage($txt);
    }

    private function ClearToken()
    {
        if (IPS_SemaphoreEnter($this->SemaphoreID, $this->GetSemaphoreTM()) == false) {
            $this->SendDebug(__FUNCTION__, 'unable to lock sempahore ' . $this->SemaphoreID, 0);
            return false;
        }

        $access_token = $this->GetAccessToken();
        $this->SendDebug(__FUNCTION__, 'clear token=' . $this->MaskSecrets($access_token), 0);
        $this->SetBuffer('AccessToken', '');

        IPS_SemaphoreLeave($this->SemaphoreID);
    }

    private function LocalRequestAction($ident, $value)
    {
        $r = true;
        switch ($ident) {
            case 'TestAccess':
                $this->TestAccess();
                break;
            case 'ClearToken':
                $this->ClearToken();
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
        switch ($ident) {
            default:
                $this->SendDebug(__FUNCTION__, 'invalid ident ' . $ident, 0);
                break;
        }
    }
}
