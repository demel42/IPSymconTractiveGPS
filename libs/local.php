<?php

declare(strict_types=1);

trait TractiveGpsLocalLib
{
    public static $IS_UNAUTHORIZED = IS_EBASE + 10;
    public static $IS_SERVERERROR = IS_EBASE + 11;
    public static $IS_HTTPERROR = IS_EBASE + 12;
    public static $IS_INVALIDDATA = IS_EBASE + 13;
    public static $IS_NODEVICE = IS_EBASE + 14;
    public static $IS_DEVICEMISSING = IS_EBASE + 15;

    private function GetFormStatus()
    {
        $formStatus = $this->GetCommonFormStatus();

        $formStatus[] = ['code' => self::$IS_UNAUTHORIZED, 'icon' => 'error', 'caption' => 'Instance is inactive (unauthorized)'];
        $formStatus[] = ['code' => self::$IS_SERVERERROR, 'icon' => 'error', 'caption' => 'Instance is inactive (server error)'];
        $formStatus[] = ['code' => self::$IS_HTTPERROR, 'icon' => 'error', 'caption' => 'Instance is inactive (http error)'];
        $formStatus[] = ['code' => self::$IS_INVALIDDATA, 'icon' => 'error', 'caption' => 'Instance is inactive (invalid data)'];
        $formStatus[] = ['code' => self::$IS_NODEVICE, 'icon' => 'error', 'caption' => 'Instance is inactive (no device)'];
        $formStatus[] = ['code' => self::$IS_DEVICEMISSING, 'icon' => 'error', 'caption' => 'Instance is inactive (device missing)'];

        return $formStatus;
    }

    public static $STATUS_INVALID = 0;
    public static $STATUS_VALID = 1;
    public static $STATUS_RETRYABLE = 2;

    private function CheckStatus()
    {
        switch ($this->GetStatus()) {
            case IS_ACTIVE:
                $class = self::$STATUS_VALID;
                break;
            case self::$IS_UNAUTHORIZED:
            case self::$IS_SERVERERROR:
            case self::$IS_HTTPERROR:
            case self::$IS_INVALIDDATA:
                $class = self::$STATUS_RETRYABLE;
                break;
            default:
                $class = self::$STATUS_INVALID;
                break;
        }

        return $class;
    }

    // Definition der Variablenprofile des Moduls (auch Grundlage der Darstellungen)
    private function ModuleVarProfile(string $ident): false|array
    {
        switch ($ident) {
            case 'TractiveGps.Switch':
                $associations = [
                    ['Wert' => false, 'Name' => $this->Translate('Off'), 'Farbe' => -1],
                    ['Wert' => true, 'Name' => $this->Translate('On'), 'Farbe' => -1],
                ];
                $def = [
                    'varType'      => VARIABLETYPE_BOOLEAN,
                    'suffix'       => '',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => $associations,
                ];
                break;
            case 'TractiveGps.BatteryLevel':
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' %',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'TractiveGps.Altitude':
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' m',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'TractiveGps.Speed':
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' km/h',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'TractiveGps.Course':
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' °',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'TractiveGps.Location':
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' °',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 5,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'TractiveGps.Uncertainty':
                $def = [
                    'varType'      => VARIABLETYPE_FLOAT,
                    'suffix'       => ' m',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            case 'TractiveGps.Minutes':
                $def = [
                    'varType'      => VARIABLETYPE_INTEGER,
                    'suffix'       => ' min',
                    'min'          => 0,
                    'max'          => 0,
                    'stepSize'     => 0,
                    'digits'       => 0,
                    'icon'         => '',
                    'associations' => [],
                ];
                break;
            default:
                $def = false;
                break;
        }
        return $def;
    }

    private function ModuleVarProfileNames(): array
    {
        return [
            'TractiveGps.Switch',
            'TractiveGps.BatteryLevel',
            'TractiveGps.Altitude',
            'TractiveGps.Speed',
            'TractiveGps.Course',
            'TractiveGps.Location',
            'TractiveGps.Uncertainty',
            'TractiveGps.Minutes',
        ];
    }

    private function InstallVarProfiles(bool $reInstall = false): void
    {
        if ($reInstall) {
            $this->SendDebug(__FUNCTION__, 'reInstall=' . $this->bool2str($reInstall), 0);
        }

        $idents = $this->ModuleVarProfileNames();
        foreach ($idents as $ident) {
            $def = $this->ModuleVarProfile($ident);
            $this->CreateVarProfile($ident, $def['varType'], $def['suffix'], $def['min'], $def['max'], $def['stepSize'], $def['digits'], $def['icon'], $def['associations'], $reInstall);
        }
    }

    // Darstellung statt Variablenprofil (aufgerufen von CommonMaintainVariable(), nur wenn Darstellungen gewählt sind)
    private function ModuleMaintainVariable(string $ident, string $profile, bool $withAction)
    {
        switch ($profile) {
            case 'TractiveGps.Switch':
                // Signalton, Signallicht, Live-Tracking: bedienbar als Schalter
                if ($withAction) {
                    return [
                        'PRESENTATION' => VARIABLE_PRESENTATION_SWITCH,
                    ];
                }
                break;
            case 'TractiveGps.Minutes':
                // Dauer: min, ab 1 Stunde in h
                return $this->DurationPresentation('min', 'h');
            default:
                break;
        }

        $def = $this->ModuleVarProfile($profile);
        if ($def == false) {
            return null;
        }
        return $this->VarProfile2Presentation($def, $withAction);
    }
}
