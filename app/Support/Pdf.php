<?php

namespace App\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * One place that turns a Blade view into a PDF with mPDF (Arabic letters and right-to-left included).
 *
 * Every PDF is made in the app's language. `?lang=fr` or `?lang=ar` makes it in the other one,
 * for the day someone generates it in the wrong language by mistake.
 */
class Pdf
{
    public const LOCALES = ['fr', 'ar'];

    /** The language asked in the URL, or the app's current language. */
    public static function locale(Request $request): string
    {
        $asked = (string) $request->query('lang');

        return in_array($asked, self::LOCALES, true) ? $asked : (App::getLocale() === 'ar' ? 'ar' : 'fr');
    }

    /** Run $callback with the app (and dates) switched to $locale, then switch back. */
    public static function inLocale(string $locale, Closure $callback): mixed
    {
        $previous = App::getLocale();
        App::setLocale($locale);

        try {
            return $callback();
        } finally {
            App::setLocale($previous);
        }
    }

    /**
     * @param  Closure(): array{view: string, data: array<string, mixed>, title: string}  $build  runs in the PDF's language
     */
    public static function response(string $locale, Closure $build, string $fileName, bool $download = false): Response
    {
        $bytes = self::inLocale($locale, function () use ($build, $locale) {
            $doc = $build();

            $tempDir = storage_path('framework/cache/mpdf');
            File::ensureDirectoryExists($tempDir);

            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_top' => 14,
                'margin_bottom' => 14,
                'tempDir' => $tempDir,
                'autoScriptToLang' => true, // detect Arabic text...
                'autoLangToFont' => true,   // ...and switch to a font that has Arabic letters
            ]);
            $mpdf->SetTitle($doc['title']);
            $mpdf->WriteHTML(view($doc['view'], [...$doc['data'], 'isRtl' => $locale === 'ar'])->render());

            return $mpdf->Output('', Destination::STRING_RETURN);
        });

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$fileName.'"',
        ]);
    }
}
