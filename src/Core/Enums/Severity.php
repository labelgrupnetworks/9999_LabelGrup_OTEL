<?php

namespace LokiLogging\Core\Enums;

enum Severity: string
{
    case ALERT = 'alert';
    case CRITICAL = 'critical';
    case DEBUG = 'debug';
    case EMERGENCY = 'emergency';
    case ERROR = 'error';
    case INFO = 'info';
    case NOTICE = 'notice';
    case WARNING = 'warning';
}
