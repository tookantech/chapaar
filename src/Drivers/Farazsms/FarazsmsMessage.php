<?php

namespace TookanTech\Chapaar\Drivers\Farazsms;

use TookanTech\Chapaar\Contracts\DriverMessage;
use TookanTech\Chapaar\Enums\Drivers;

class FarazsmsMessage implements DriverMessage
{
    public Drivers $driver = Drivers::FARAZSMS;

    protected string $content = '';

    protected string $from = '';

    protected array|string $to = '';

    protected string $template = '';

    protected array $tokens = [];

    protected ?string $date = null;

    protected ?string $number_format = null;

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function getFrom(): string
    {
        return $this->from;
    }

    public function setFrom($from): self
    {
        $this->from = $from;

        return $this;
    }

    public function getTo(): array|string
    {
        return $this->to;
    }

    public function setTo(array|string $to): static
    {
        if (is_array($to) && $this->getTemplate()) {
            $to = reset($to);
        }

        $this->to = $to;

        return $this;
    }

    public function getTemplate(): string
    {
        return $this->template;
    }

    public function setTemplate($template): self
    {
        $this->template = (string) $template;

        return $this;
    }

    public function getTokens(): array
    {
        return $this->tokens;
    }

    public function setTokens(array $tokens): self
    {
        $token_array = [];
        foreach ($tokens as $key => $token) {
            $key_name = is_numeric($key) ? sprintf('var%s', $key + 1) : $key;
            $token_array[$key_name] = $token;
        }

        $this->tokens = $token_array;

        return $this;
    }

    public function getDate(): ?string
    {
        return $this->date;
    }

    public function setDate(string $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getNumberFormat(): ?string
    {
        return $this->number_format;
    }

    public function setNumberFormat(string $number_format): self
    {
        $this->number_format = $number_format;

        return $this;
    }

    public function getDriver(): Drivers
    {
        return $this->driver;
    }
}
