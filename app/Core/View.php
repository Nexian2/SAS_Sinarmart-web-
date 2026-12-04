<?php

declare(strict_types=1);

namespace App\Core;

use Illuminate\Http\Exceptions\HttpResponseException;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'app', int $status = 200): never
    {
        $data['title'] = $data['title'] ?? config('app.name');
        $data['flashMessages'] = Flash::pull();
        $data['currentUser'] = Auth::user();

        $content = view($view, $data)->render();

        $response = response()->view('layouts.' . $layout, array_merge($data, [
            'content' => $content,
        ]), $status);

        throw new HttpResponseException($response);
    }
}
