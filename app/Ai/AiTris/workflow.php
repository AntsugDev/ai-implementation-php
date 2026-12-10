<?php

namespace App\Ai\AiTris;

enum Workflow: int
{
    case start = 0;
    case update = 1;
    case exc = 2;
    case end = 3;
    case max_mosse=4;
}


