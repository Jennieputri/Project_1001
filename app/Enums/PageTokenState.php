<?php

namespace App\Enums;

enum PageTokenState
{
    case Valid;
    case Stale;
    case Forged;
}
