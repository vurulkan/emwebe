<?php

namespace App;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class MediaUpload
{
    private function ensure(bool $ok, ?string $message = null): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['file' => $message ?? __('The file is damaged or its contents do not match the extension.')]);
        }
    }

    /**
     * The video ID of an HTTPS YouTube watch, short, embed or youtu.be link, or null for any other address.
     */
    public static function youtubeId(string $url): ?string
    {
        $parts = parse_url(trim($url));
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port'])) {
            return null;
        }
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);
        $id = match (strtolower($parts['host'] ?? '')) {
            'youtu.be' => substr($path, 1),
            'youtube.com','www.youtube.com','m.youtube.com' => $path === '/watch' ? ($query['v'] ?? '') : (preg_match('~^/(?:embed|shorts)/([^/]+)$~D', $path, $match) ? $match[1] : ''),
            default => ''
        };

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) ? $id : null;
    }

    public function youtube(string $url): array
    {
        $this->ensure(str_starts_with(strtolower(trim($url)), 'https://'), __('Use an HTTPS YouTube link.'));
        $id = self::youtubeId($url);
        $this->ensure($id !== null, __('Enter a valid YouTube video link.'));

        return ['kind' => 'youtube', 'youtube' => $id, 'name' => 'YouTube · '.$id, 'bytes' => 0];
    }

    private function run(array $args, string $message): string
    {
        try {
            $result = Process::timeout(35)->run($args);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['file' => $message]);
        }
        $this->ensure($result->successful(), $message);

        return $result->output();
    }

    public function store(UploadedFile $file, string $path): array
    {
        $source = $file->getRealPath();
        $name = mb_substr(preg_replace('/[^\pL\pN ._-]/u', '_', $file->getClientOriginalName()), -180);
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();
        $head = file_get_contents($source, false, null, 0, 1024);
        $this->ensure(in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'pdf', 'docx', 'pptx', 'doc', 'ppt'], true), __('Choose a photo, MP4, PDF, Word or PowerPoint file.'));
        $this->run([config('media.scanner'), '--stream', '--no-summary', $source], __('Security scan failed. Check the file or contact your administrator.'));
        $disk = Storage::disk('local');
        $thumb = null;
        $kind = 'file';
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $expected = 'image/'.($ext === 'jpg' ? 'jpeg' : $ext);
            $info = @getimagesize($source);
            $this->ensure($info && $mime === $expected && $info['mime'] === $mime && $info[0] * $info[1] <= 16000000, __('Choose a valid photo of up to 16 megapixels.'));
            $photo = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($source),
                'image/png' => @imagecreatefrompng($source),
                'image/webp' => @imagecreatefromwebp($source)
            };
            $this->ensure((bool) $photo);
            $orientation = $mime === 'image/jpeg' && function_exists('exif_read_data') ? (@exif_read_data($source)['Orientation'] ?? 1) : 1;
            if (in_array($orientation, [2, 4, 5, 7])) {
                imageflip($photo, IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) {
                3,4 => 180,5,8 => 90,6,7 => -90,default => 0
            };
            if ($angle) {
                $photo = imagerotate($photo, $angle, 0);
            }
            $kind = 'image';
            $mime = 'image/jpeg';
            $name = pathinfo($name, PATHINFO_FILENAME).'.jpg';
            $thumb = $path.'.thumb';
            foreach ([$path => 2400, $thumb => 640] as $target => $limit) {
                $scale = min(1, $limit / max(imagesx($photo), imagesy($photo)));
                $w = max(1, round(imagesx($photo) * $scale));
                $h = max(1, round(imagesy($photo) * $scale));
                $canvas = imagecreatetruecolor($w, $h);
                imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
                imagecopyresampled($canvas, $photo, 0, 0, 0, 0, $w, $h, imagesx($photo), imagesy($photo));
                ob_start();
                imagejpeg($canvas, null, 87);
                $jpeg = ob_get_clean();
                $this->ensure($jpeg && $disk->put($target, $jpeg), __('Could not save the photo.'));
                unset($canvas);
            }
        } else {
            if ($ext === 'mp4') {
                $this->ensure($mime === 'video/mp4' && substr($head, 4, 4) === 'ftyp', __('Choose an MP4 with H.264 video. If it has audio, use AAC.'));
                $kind = 'video';
                if (config('media.ffmpeg')) {
                    $out = $this->run(['ffprobe', '-v', 'error', '-protocol_whitelist', 'file', '-f', 'mov', '-show_entries', 'stream=codec_name,codec_type:format=duration', '-of', 'json', $source], __('Cannot read this MP4.'));
                    $info = json_decode($out, true);
                    $streams = collect($info['streams'] ?? []);
                    $this->ensure(($info['format']['duration'] ?? 0) > 0 && $streams->where('codec_type', 'video')->pluck('codec_name')->all() === ['h264'] && $streams->where('codec_type', 'audio')->every(fn ($s) => $s['codec_name'] === 'aac'), __('Choose an MP4 with H.264 video. If it has audio, use AAC.'));
                }
            } elseif ($ext === 'pdf') {
                $this->ensure($mime === 'application/pdf' && str_starts_with($head, '%PDF-') && str_contains(file_get_contents($source, false, null, -min(1024, $file->getSize())), '%%EOF'));
            } elseif (in_array($ext, ['docx', 'pptx'])) {
                $part = $ext === 'docx' ? 'word/document.xml' : 'ppt/presentation.xml';
                $expected = 'application/vnd.openxmlformats-officedocument.'.($ext === 'docx' ? 'wordprocessingml.document' : 'presentationml.presentation');
                $zip = new ZipArchive;
                $this->ensure(in_array($mime, [$expected, 'application/zip']) && str_starts_with($head, "PK\x03\x04") && $zip->open($source) === true);
                $this->ensure($zip->numFiles < 5000 && $zip->locateName($part) !== false && str_contains((string) $zip->getFromName('[Content_Types].xml', 262144), '/'.$part));
                $total = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    $total += $stat['size'];
                    $this->ensure($total < 100 * 1024 * 1024 && ! $stat['encryption_method'] && ! str_ends_with(strtolower($stat['name']), 'vbaproject.bin'));
                }
                $zip->close();
                $mime = $expected;
            } else {
                $expected = $ext === 'doc' ? 'application/msword' : 'application/vnd.ms-powerpoint';
                $marker = mb_convert_encoding($ext === 'doc' ? 'WordDocument' : 'PowerPoint Document', 'UTF-16LE');
                $this->ensure(in_array($mime, [$expected, 'application/x-ole-storage', 'application/CDFV2']) && str_starts_with($head, hex2bin('d0cf11e0a1b11ae1')) && str_contains(file_get_contents($source), $marker));
                $mime = $expected;
            }
            $this->ensure($disk->put($path, fopen($source, 'rb')), __('Could not store this file.'));
        }
        $bytes = $disk->size($path);

        return compact('name', 'mime', 'bytes', 'kind', 'thumb');
    }
}
