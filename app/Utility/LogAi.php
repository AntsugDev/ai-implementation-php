<?php

namespace App\Utility;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class LogAi
{

    protected \Illuminate\Contracts\Filesystem\Filesystem $base;
    protected string $nameFile;
    protected bool $isType;

    public function __construct(bool $isType = true)
    {
        $this->base = Storage::disk('log');
        $this->isType = $isType;
        if ($this->isType)
            $this->nameFile = 'chat_log.md';
        else
            $this->nameFile = 'chat_log.txt';
    }

    public function insert(string $text)
    {
        $msg = $text;
        if (!$this->isType) {
            $msg = "[" . Carbon::now()->toDateTimeString() . "]\t" . $text;
        }
        $this->base->append($this->nameFile, $msg);
    }

    public function start(): void
    {
        $text = "\n**START:" . Carbon::now()->format('Y-m-d H:i:s') . "**\n\n";
        if (!$this->isType) $text = "Start";
        $this->insert($text);
    }

    public function end(): void
    {
        $text = "\n**END:" . Carbon::now()->format('Y-m-d H:i:s') . "**\n\n";
        if (!$this->isType) $text = "End";
        $this->insert($text);
    }
}
