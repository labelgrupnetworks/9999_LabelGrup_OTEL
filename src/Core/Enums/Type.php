<?php

namespace LokiLogging\Core\Enums;

enum Type: string
{
    case EXCEPTION = 'EXCEPTION';
    case LOG = 'LOG';
    case MIDDLEWARE = 'MIDDLEWARE';
}
