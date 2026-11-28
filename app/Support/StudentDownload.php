<?php

namespace App\Support;

use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

class StudentDownload
{
    public static function filename(string $student, string $document): string
    {
        $clean = fn (string $value) => trim(preg_replace('/[\p{C}<>:"\/\\\\|?*%]+/u', ' ', $value), " .");

        $name = $clean($document) ?: 'Document';
        $extension = preg_match('/\.[a-z0-9]{1,10}$/i', $name, $match) ? $match[0] : '';
        $title = $extension ? substr($name, 0, -strlen($extension)) : $name;

        return Str::limit($clean($student) ?: 'Student', 90, '').' - '.Str::limit($title, 100, '').$extension;
    }

    public static function disposition(string $filename): string
    {
        $fallback = str_replace(['%', '/', '\\'], '-', Str::ascii($filename));

        return HeaderUtils::makeDisposition('attachment', $filename, $fallback);
    }
}
