<?php

namespace App\Http\Controllers;

use App\Support\Seo\Llms;
use Illuminate\Http\Response;

class LlmsController extends Controller
{
    public function short(): Response
    {
        return $this->text(Llms::short());
    }

    public function full(): Response
    {
        return $this->text(Llms::full());
    }

    private function text(string $content): Response
    {
        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
