<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Uploaded files keep the name they had on the uploader's computer, so they download with that name.
 * Each file gets its own folder with a random name ("assignments/<random>/Brief 01.docx"), so two files with the
 * same name never replace each other. Files uploaded before this have a random file name: they are offered with
 * a readable name made from the title instead.
 */
class UploadNames
{
    /** Extensions a saved file may end with (everything the upload forms accept). */
    private const ALLOWED = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'csv', 'txt', 'zip', 'rar',
        'jpg', 'jpeg', 'png', 'mp3', 'mp4', 'mov', 'avi', 'mkv'];

    /** Types the browser shows itself; the others are always downloaded. */
    private const SHOWN_IN_BROWSER = ['pdf', 'jpg', 'jpeg', 'png', 'txt', 'mp3', 'mp4'];

    /** Saves the upload on the public disk and returns the path to keep in the database. */
    public static function store(UploadedFile $file, string $folder): string
    {
        $original = $file->getClientOriginalName();

        // a name that ends in something unexpected gets the extension that matches the real content
        if (! in_array(strtolower(pathinfo($original, PATHINFO_EXTENSION)), self::ALLOWED, true)) {
            $original .= '.'.($file->guessExtension() ?: 'bin');
        }

        return $file->storeAs($folder.'/'.Str::random(24), self::clean($original), 'public');
    }

    /** Removes anything that could break a web address or a folder, and keeps the name reasonably short. */
    public static function clean(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\?#%:*"<>|]+/', ' ', mb_scrub($name, 'UTF-8'));
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = $extension === '' ? $name : substr($name, 0, -strlen($extension) - 1);

        // "x.php.pdf" must never look like a program to the web server
        $base = preg_replace('/\.(?=(php\d?|phtml|phar|pht|phps|cgi|pl|py|sh|asp|aspx|jsp)(\.|\s|$))/i', '_', $base);
        $base = trim(preg_replace('/\s+/', ' ', $base), ' .');
        $base = rtrim(mb_strcut($base, 0, 150, 'UTF-8'), ' .') ?: 'file';

        return $extension === '' ? $base : $base.'.'.$extension;
    }

    /**
     * The name a saved file should download as.
     *
     * @param  string  $title  used for older files that only have a random name (for example the assignment title)
     */
    public static function downloadName(?string $path, string $title = ''): string
    {
        $name = basename((string) $path);

        if ($title !== '' && preg_match('/^[A-Za-z0-9]{40}\.\w+$/', $name)) {
            return self::clean($title.'.'.pathinfo($name, PATHINFO_EXTENSION));
        }

        return preg_replace('/^\d{9,}_(?=.)/', '', $name); // very old uploads start with a time number
    }

    /**
     * ' download="Name.docx"' for a link to a file the browser cannot show (it downloads under that name).
     * Empty for PDFs, pictures and the like, so "View" still opens them.
     */
    public static function linkAttribute(?string $path, string $title = ''): HtmlString
    {
        if (! $path || in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::SHOWN_IN_BROWSER, true)) {
            return new HtmlString('');
        }

        return new HtmlString(' download="'.e(self::downloadName($path, $title)).'"');
    }
}
