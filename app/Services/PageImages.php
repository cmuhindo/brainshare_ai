<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/** Sends one PDF page as a picture stamped with the reader's name. The PDF itself never leaves the server. */
class PageImages
{
    public function response(string $pdf, int $page, string $stamp)
    {
        $folder = Storage::path('pages/'.md5($pdf));
        $file = "{$folder}/{$page}.png";

        if (! is_file($file)) {
            if (! is_dir($folder)) {
                mkdir($folder, 0775, true);
            }
            Process::timeout(60)->run([
                config('brainshare.pdftoppm'), '-f', (string) $page, '-l', (string) $page, '-r', '100', '-png', '-singlefile',
                Storage::path($pdf), "{$folder}/{$page}",
            ])->throw();
        }

        $image = imagecreatefrompng($file);
        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        $grey = imagecolorallocatealpha($image, 110, 110, 110, 90);
        $text = mb_convert_encoding($stamp, 'ISO-8859-1', 'UTF-8');
        for ($y = 60; $y < imagesy($image); $y += 180) {
            for ($x = 20 + ($y % 360 ? 90 : 0); $x < imagesx($image); $x += 360) {
                imagestring($image, 5, $x, $y, $text, $grey);
            }
        }
        ob_start();
        imagejpeg($image, null, 80);

        return response(ob_get_clean(), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'no-store, private']);
    }
}
